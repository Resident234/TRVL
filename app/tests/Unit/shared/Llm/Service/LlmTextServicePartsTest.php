<?php

declare(strict_types=1);

namespace app\tests\Unit\shared\Llm\Service;

use app\shared\Llm\Infrastructure\LlmRequestException;
use app\shared\Llm\Service\LlmTextService;
use app\shared\Settings\Service\PublicationSettingsService;
use app\tests\Unit\shared\Settings\Service\InMemorySettingsRepository;
use app\tests\Unit\shared\Settings\Service\ListedStylesStub;
use Codeception\Test\Unit;

/**
 * The all-parts requests: one call carries every part, the model sees the split,
 * and the answer is refused unless it brings exactly one text per part.
 */
final class LlmTextServicePartsTest extends Unit
{
    private const STYLE = 'Ватник в Америке';

    private const PORTRAIT = 'Автор рубит предложения коротко, любит обращение «братишка».';

    private const ANSWER = '{"parts":[{"text":"Первая часть."},{"text":"Вторая часть."}]}';

    private LlmClientStub $_stub;

    private LlmTextService $_service;

    private StyleSampleFolder $_folder;

    protected function _before(): void
    {
        parent::_before();

        $this->_folder = StyleSampleFolder::create(self::STYLE);
    }

    protected function _after(): void
    {
        parent::_after();

        $this->_folder->purge();
    }

    /**
     * @param string[] $answers
     * @param array<string, string> $values
     */
    private function service(array $answers, array $values = []): void
    {
        $this->_stub = new LlmClientStub($answers);
        $settings = new PublicationSettingsService(
            new InMemorySettingsRepository($values + [
                'llmApiKey' => 'ключ',
                'llmModel' => 'auto',
                'llmModelChat' => 'auto',
                'llmTimeoutSeconds' => '180',
                'activeTextStyle' => self::STYLE,
            ]),
            new ListedStylesStub([self::STYLE]),
        );

        $this->_service = new LlmTextService($this->_stub, $settings, $this->_folder->reader());
    }

    /**
     * @return array<int, array{text: string, formatting: string}>
     */
    private function parts(): array
    {
        return [
            ['text' => 'Привет, мир.', 'formatting' => '[]'],
            ['text' => 'Второй абзац.', 'formatting' => '[]'],
        ];
    }

    public function testSpellingPartsSendsEveryPartAndOneContractForTheCount(): void
    {
        $this->service([self::ANSWER]);

        $answers = $this->_service->spellingParts($this->parts());

        $this->assertSame(1, $this->_stub->calls);
        $this->assertCount(2, $answers);
        $this->assertSame('Первая часть.', $answers[0]->text);
        $this->assertSame('Вторая часть.', $answers[1]->text);

        $messages = $this->_stub->seen[0];
        $this->assertStringContainsString('массив ровно из 2 элементов', (string) $messages[0]['content']);
        $this->assertStringContainsString('<parts count="2">', (string) $messages[1]['content']);
        $this->assertStringContainsString('<part n="1">', (string) $messages[1]['content']);
        $this->assertStringContainsString('<part n="2">', (string) $messages[1]['content']);
        $this->assertStringContainsString('Привет, мир.', (string) $messages[1]['content']);
        $this->assertStringContainsString('Второй абзац.', (string) $messages[1]['content']);
    }

    public function testChatPartsCarriesTheSplitTheHistoryAndTheCommand(): void
    {
        $this->service([self::ANSWER]);

        $answers = $this->_service->chatParts(
            'сократи текст',
            $this->parts(),
            [
                ['role' => 'user', 'content' => 'прошлая команда'],
                ['role' => 'assistant', 'content' => 'прошлый ответ', 'status' => 'rejected'],
            ],
        );

        $this->assertCount(2, $answers);
        $this->assertSame(1, $this->_stub->calls);

        $messages = $this->_stub->seen[0];
        $this->assertStringContainsString(
            'менять нельзя',
            (string) $messages[0]['content'],
        );
        $user = (string) $messages[1]['content'];
        $this->assertStringContainsString('прошлая команда', $user);
        $this->assertStringContainsString('прошлый ответ', $user);
        $this->assertStringContainsString('ПОСЛЕДНЯЯ КОМАНДА', $user);
        $this->assertStringContainsString('сократи текст', $user);
        $this->assertStringContainsString('<parts count="2">', $user);
    }

    public function testStylizePartsReadsThePortraitOnceForTheWholePublication(): void
    {
        $this->service([self::PORTRAIT, self::ANSWER]);

        $answers = $this->_service->stylizePartsIn(self::STYLE, $this->parts());

        $this->assertSame(2, $this->_stub->calls);
        $this->assertCount(2, $answers);

        $second = $this->_stub->seen[1];
        $this->assertStringContainsString('Разбор образца стиля «Ватник в Америке»', (string) $second[1]['content']);
        $this->assertStringContainsString('<parts count="2">', (string) $second[1]['content']);
        $this->assertStringContainsString('массив ровно из 2 элементов', (string) $second[0]['content']);
        $this->assertStringContainsString(
            'Ответ выдавай без HTML-тегов',
            (string) $second[0]['content'],
            'Запрет HTML-тегов дописывается и к стилизации всех частей одним запросом.',
        );
        $this->assertStringContainsString(
            'Ссылки записывай просто URL-адресом в тексте',
            (string) $second[0]['content'],
            'Ссылки в ответе идут обычным текстом, а не HTML-тегом и не сущностью.',
        );
    }

    public function testAPartCountThatDoesNotMatchIsRefused(): void
    {
        $wrong = '{"parts":[{"text":"Одна часть."}]}';
        $this->service(array_fill(0, 4, $wrong));

        $this->expectException(LlmRequestException::class);
        $this->expectExceptionMessageMatches('/част/');

        $this->_service->spellingParts($this->parts());
    }

    public function testMarksThatDoNotFitTheirOwnPartAreRefused(): void
    {
        $broken = '{"parts":[{"text":"Коротко.","entities":[{"type":"bold","offset":0,"length":99}]},'
            . '{"text":"Вторая."}]}';
        $this->service(array_fill(0, 4, $broken));

        $this->expectException(LlmRequestException::class);
        $this->expectExceptionMessageMatches('/не сходятся/');

        $this->_service->spellingParts($this->parts());
    }

    public function testTheAnswerMayLeaveTheMarksOut(): void
    {
        $this->service([self::ANSWER]);

        $answers = $this->_service->spellingParts($this->parts());

        $this->assertTrue($answers[0]->entities->isEmpty());
        $this->assertSame('[]', $answers[1]->formattingJson());
    }
}
