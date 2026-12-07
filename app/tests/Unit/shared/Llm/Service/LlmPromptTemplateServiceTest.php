<?php

declare(strict_types=1);

namespace app\tests\Unit\shared\Llm\Service;

use app\shared\Llm\Service\LlmPromptTemplateService;
use Codeception\Test\Unit;
use InvalidArgumentException;

/**
 * The templates a reader saves from the dialog live in a table of their own.
 * Their codes are stable, repeating a line writes nothing, and none of this
 * touches the tunables or the two prompts edited on the settings page.
 */
final class LlmPromptTemplateServiceTest extends Unit
{
    private function service(InMemoryLlmPromptTemplateRepository $repository): LlmPromptTemplateService
    {
        return new LlmPromptTemplateService($repository);
    }

    public function testTheCodeIsStableAndFitsTheColumn(): void
    {
        $code = LlmPromptTemplateService::promptTemplateCode('  Сократи текст  ');

        $this->assertStringStartsWith(LlmPromptTemplateService::PROMPT_TEMPLATE_PREFIX, $code);
        $this->assertLessThanOrEqual(64, strlen($code));
        $this->assertSame(
            LlmPromptTemplateService::promptTemplateCode('Сократи текст'),
            $code,
        );
        $this->assertNotSame(
            LlmPromptTemplateService::promptTemplateCode('Сократи текст.'),
            $code,
        );
    }

    public function testTheFirstSaveCreatesTheRowAndTheSecondOneDoesNot(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $service = $this->service($repository);

        $first = $service->savePromptTemplate('  Сократи текст  ');
        $second = $service->savePromptTemplate('Сократи текст');

        $this->assertTrue($first['created']);
        $this->assertFalse($second['created']);
        $this->assertSame($first['code'], $second['code']);
        $this->assertSame('Сократи текст', $first['title']);
        $this->assertSame(
            ['title' => 'Сократи текст', 'text' => 'Сократи текст'],
            $repository->values[$first['code']],
        );
        $this->assertSame(1, $repository->saves);
        $this->assertTrue($service->hasPromptTemplate('Сократи текст'));
    }

    public function testTheListComesFromTheTemplateTable(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository([
            'anotherCode' => ['title' => 'Другой шаблон', 'text' => 'другой шаблон'],
        ]);
        $service = $this->service($repository);
        $saved = $service->savePromptTemplate('Сократи текст');

        $this->assertSame(
            [
                'anotherCode' => ['title' => 'Другой шаблон', 'text' => 'другой шаблон', 'active' => true],
                $saved['code'] => ['title' => 'Сократи текст', 'text' => 'Сократи текст', 'active' => true],
            ],
            $service->promptTemplates(),
        );
        $this->assertSame(['другой шаблон', 'Сократи текст'], $service->promptTemplateTexts());
    }

    public function testTheModelTitleIsKeptAndAnEmptyOneFallsBackToTheText(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $service = $this->service($repository);

        $saved = $service->savePromptTemplate(
            'Проверь орфографию и пунктуацию в тексте',
            '  «Проверка орфографии»  ',
        );

        $this->assertSame('Проверка орфографии', $saved['title']);
        $this->assertSame(
            ['title' => 'Проверка орфографии', 'text' => 'Проверь орфографию и пунктуацию в тексте'],
            $repository->values[$saved['code']],
        );

        $untitled = $service->savePromptTemplate('Перепиши текст короче');

        $this->assertSame('Перепиши текст короче', $untitled['title']);
    }

    public function testADeleteRemovesOnlyTheNamedTemplateAndForgivesARepeat(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $service = $this->service($repository);
        $saved = $service->savePromptTemplate('Сократи текст');

        $this->assertTrue($service->deletePromptTemplate($saved['code']));
        $this->assertFalse($service->hasPromptTemplate('Сократи текст'));
        $this->assertSame([], $service->promptTemplates());
        $this->assertFalse($service->deletePromptTemplate($saved['code']));
        $this->assertSame(2, $repository->deletes);
    }

    public function testACodeOfAnotherShapeIsRefusedBeforeTheTable(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository([
            'anotherCode' => ['title' => 'Другой шаблон', 'text' => 'другой шаблон'],
        ]);
        $service = $this->service($repository);

        try {
            $service->deletePromptTemplate('anotherCode');
            $this->fail('Код другого вида должен отвергаться.');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, $repository->deletes);
            $this->assertArrayHasKey('anotherCode', $repository->values);
        }
    }

    public function testAnEmptyOrTooLongTemplateIsRefused(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $service = $this->service($repository);

        try {
            $service->savePromptTemplate('   ');
            $this->fail('Пустой шаблон должен отвергаться.');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, $repository->saves);
        }

        try {
            $service->savePromptTemplate(str_repeat('а', LlmPromptTemplateService::PROMPT_TEMPLATE_MAX_CHARS + 1));
            $this->fail('Слишком длинный шаблон должен отвергаться.');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, $repository->saves);
        }
    }

    public function testAnEditRewritesTheRowAndTheCodeFollowsTheText(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $service = $this->service($repository);
        $saved = $service->savePromptTemplate('Сократи текст', 'Сокращение');

        $edited = $service->updatePromptTemplate(
            $saved['code'],
            'Перепиши текст короче',
            'Короткий пересказ',
        );

        $newCode = LlmPromptTemplateService::promptTemplateCode('Перепиши текст короче');
        $this->assertNotSame($saved['code'], $edited['code']);
        $this->assertSame($newCode, $edited['code']);
        $this->assertSame(
            ['title' => 'Короткий пересказ', 'text' => 'Перепиши текст короче'],
            $repository->values[$newCode],
        );
        $this->assertArrayNotHasKey($saved['code'], $repository->values);
        $this->assertSame(1, $repository->updates);
        $this->assertTrue($service->hasPromptTemplate('Перепиши текст короче'));
        $this->assertFalse($service->hasPromptTemplate('Сократи текст'));
    }

    public function testAnEditThatKeepsTheTextOnlyRenamesTheRow(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $service = $this->service($repository);
        $saved = $service->savePromptTemplate('Сократи текст', 'Сокращение');

        $edited = $service->updatePromptTemplate($saved['code'], 'Сократи текст', 'Новое имя');

        $this->assertSame($saved['code'], $edited['code']);
        $this->assertSame(
            ['title' => 'Новое имя', 'text' => 'Сократи текст'],
            $repository->values[$saved['code']],
        );
        $this->assertSame(1, $repository->updates);
    }

    public function testAnEditRefusesAnEmptyTextAnUnknownCodeAndTheTextOfAnotherTemplate(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $service = $this->service($repository);
        $first = $service->savePromptTemplate('Первый текст');
        $service->savePromptTemplate('Второй текст');

        try {
            $service->updatePromptTemplate($first['code'], '   ');
            $this->fail('Пустой текст должен отвергаться.');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, $repository->updates);
        }

        try {
            $service->updatePromptTemplate('не код', 'Новый текст');
            $this->fail('Код другого вида должен отвергаться.');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, $repository->updates);
        }

        try {
            $service->updatePromptTemplate(
                LlmPromptTemplateService::promptTemplateCode('Нет такого шаблона'),
                'Новый текст',
            );
            $this->fail('Неизвестный шаблон должен отвергаться.');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, $repository->updates);
        }

        try {
            $service->updatePromptTemplate($first['code'], 'Второй текст');
            $this->fail('Текст другого шаблона должен отвергаться.');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, $repository->updates);
        }
    }

    public function testASwitchedOffTemplateLeavesTheDialogListAndComesBackWhenSavedAgain(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $service = $this->service($repository);
        $saved = $service->savePromptTemplate('Сократи текст', 'Сокращение');

        $this->assertTrue($service->setPromptTemplateActive($saved['code'], false));
        $this->assertSame(1, $repository->activations);
        $this->assertSame([], $service->promptTemplateTexts());
        $this->assertTrue($service->hasPromptTemplate('Сократи текст'));
        $this->assertFalse($service->promptTemplates()[$saved['code']]['active']);

        $again = $service->savePromptTemplate('Сократи текст');

        $this->assertFalse($again['created']);
        $this->assertTrue($again['reactivated']);
        $this->assertSame('Сокращение', $again['title']);
        $this->assertSame(['Сократи текст'], $service->promptTemplateTexts());
        $this->assertTrue($service->promptTemplates()[$saved['code']]['active']);
        $this->assertSame(2, $repository->activations);
    }

    public function testASecondSaveOfAnActiveTemplateTouchesNoSwitch(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $service = $this->service($repository);
        $service->savePromptTemplate('Сократи текст');

        $again = $service->savePromptTemplate('Сократи текст');

        $this->assertFalse($again['created']);
        $this->assertFalse($again['reactivated']);
        $this->assertSame(0, $repository->activations);
        $this->assertSame(1, $repository->saves);
    }

    public function testAToggleRefusesACodeOfAnotherShapeAndReportsAGoneTemplate(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository([
            'anotherCode' => ['title' => 'Другой шаблон', 'text' => 'другой шаблон'],
        ]);
        $service = $this->service($repository);

        try {
            $service->setPromptTemplateActive('anotherCode', false);
            $this->fail('Код другого вида должен отвергаться.');
        } catch (InvalidArgumentException) {
            $this->assertSame(0, $repository->activations);
            $this->assertArrayNotHasKey('anotherCode', $repository->active);
        }

        $this->assertFalse($service->setPromptTemplateActive(
            LlmPromptTemplateService::promptTemplateCode('Нет такого шаблона'),
            false,
        ));
        $this->assertSame(1, $repository->activations);
    }
}
