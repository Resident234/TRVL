<?php

declare(strict_types=1);

namespace app\tests\Unit;

use app\controllers\SiteController;
use app\shared\Forum\Contract\ForumRepositoryInterface;
use app\shared\Llm\Service\LlmPromptTemplateService;
use app\shared\Publications\Service\PublicationsService;
use app\shared\Telegram\Contract\PublishedDescriptionRepositoryInterface;
use app\shared\Telegram\Contract\TelegramChannelClientInterface;
use app\shared\Telegram\Service\ChannelService;
use app\tests\Unit\shared\Llm\Service\InMemoryLlmPromptTemplateRepository;
use Codeception\Test\Unit;
use Yii;
use yii\base\Security;
use yii\mail\MailerInterface;
use yii\web\Request;
use yii\web\Response;

/**
 * Editing a template the reader saved from the dialog rewrites the same row:
 * the title and the text are the reader's, and the code follows the text.
 */
final class SiteControllerLlmTemplateUpdateTest extends Unit
{
    private const CHANNEL_ID = '@gsu_travels';

    /**
     * @param array<string, mixed> $body
     */
    private function controller(InMemoryLlmPromptTemplateRepository $repository, array $body): SiteController
    {
        $request = new Request();
        $request->setBodyParams($body);

        $controller = new SiteController(
            'site',
            Yii::$app,
            $this->createMock(MailerInterface::class),
            new Security(),
            new ChannelService(
                $this->createMock(TelegramChannelClientInterface::class),
                self::CHANNEL_ID,
                $this->createMock(PublishedDescriptionRepositoryInterface::class),
            ),
            Yii::createObject(PublicationsService::class),
            $this->createMock(ForumRepositoryInterface::class),
            null,
            null,
            null,
            null,
            null,
            null,
            new LlmPromptTemplateService($repository),
        );
        $controller->request = $request;

        return $controller;
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Response $response): array
    {
        /** @var array<string, mixed> $data */
        $data = $response->data;

        return $data;
    }

    public function testAnEditRewritesTheTitleAndTheText(): void
    {
        $code = LlmPromptTemplateService::promptTemplateCode('Сократи текст');
        $repository = new InMemoryLlmPromptTemplateRepository([
            $code => ['title' => 'Сокращение', 'text' => 'Сократи текст'],
        ]);
        $controller = $this->controller($repository, [
            'llmCode' => $code,
            'llmCommand' => 'Перепиши текст короче',
            'llmTitle' => 'Короткий пересказ',
        ]);

        $data = $this->data($controller->actionLlmTemplateUpdate());

        $newCode = LlmPromptTemplateService::promptTemplateCode('Перепиши текст короче');
        $this->assertTrue($data['ok']);
        $this->assertSame($newCode, $data['code']);
        $this->assertSame('Короткий пересказ', $data['title']);
        $this->assertSame(
            ['title' => 'Короткий пересказ', 'text' => 'Перепиши текст короче'],
            $repository->values[$newCode],
        );
        $this->assertArrayNotHasKey($code, $repository->values);
    }

    public function testAnEmptyTextIsRefused(): void
    {
        $code = LlmPromptTemplateService::promptTemplateCode('Сократи текст');
        $repository = new InMemoryLlmPromptTemplateRepository([
            $code => ['title' => 'Сокращение', 'text' => 'Сократи текст'],
        ]);
        $controller = $this->controller($repository, [
            'llmCode' => $code,
            'llmCommand' => '   ',
        ]);

        $data = $this->data($controller->actionLlmTemplateUpdate());

        $this->assertFalse($data['ok']);
        $this->assertSame('Текст шаблона не написан.', $data['error']);
        $this->assertSame(0, $repository->updates);
    }

    public function testAMissingCodeIsRefused(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $controller = $this->controller($repository, [
            'llmCommand' => 'Перепиши текст короче',
        ]);

        $data = $this->data($controller->actionLlmTemplateUpdate());

        $this->assertFalse($data['ok']);
        $this->assertSame('Шаблон не назван.', $data['error']);
    }

    public function testAnUnknownTemplateIsRefused(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $controller = $this->controller($repository, [
            'llmCode' => LlmPromptTemplateService::promptTemplateCode('Нет такого шаблона'),
            'llmCommand' => 'Перепиши текст короче',
        ]);

        $data = $this->data($controller->actionLlmTemplateUpdate());

        $this->assertFalse($data['ok']);
        $this->assertSame('Шаблон не найден.', $data['error']);
        $this->assertSame(0, $repository->updates);
    }
}
