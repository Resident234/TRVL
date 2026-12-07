<?php

declare(strict_types=1);

namespace app\tests\Unit;

use app\controllers\SiteController;
use app\shared\Forum\Contract\ForumRepositoryInterface;
use app\shared\Publications\Service\PublicationsService;
use app\shared\Llm\Service\LlmPromptTemplateService;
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
 * Saving a line of the dialog as a prompt template is a local write and does
 * not need the model: the same action answers even when the proxy is dark.
 */
final class SiteControllerLlmTemplateSaveTest extends Unit
{
    private const CHANNEL_ID = '@gsu_travels';

    private function controller(InMemoryLlmPromptTemplateRepository $repository): SiteController
    {
        $request = new Request();
        $request->setBodyParams(['llmCommand' => 'Сократи текст']);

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

    public function testTheFirstSaveWritesATemplateAndTheSecondOneIsANoOp(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $controller = $this->controller($repository);

        $first = $this->data($controller->actionLlmTemplateSave());
        $second = $this->data($this->controller($repository)->actionLlmTemplateSave());

        $this->assertTrue($first['ok']);
        $this->assertTrue($first['created']);
        $this->assertFalse($first['reactivated']);
        $this->assertTrue($second['ok']);
        $this->assertFalse($second['created']);
        $this->assertFalse($second['reactivated']);
        $this->assertSame($first['code'], $second['code']);
        $this->assertSame('Сократи текст', $first['title']);
        $this->assertSame(
            ['title' => 'Сократи текст', 'text' => 'Сократи текст'],
            $repository->values[$first['code']],
        );
    }

    public function testAnEmptyLineIsRefused(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $controller = $this->controller($repository);
        $controller->request->setBodyParams(['llmCommand' => '   ']);

        $data = $this->data($controller->actionLlmTemplateSave());

        $this->assertFalse($data['ok']);
        $this->assertSame('Текст шаблона не написан.', $data['error']);
    }

    public function testTheTitleTypedInTheFormIsSaved(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $controller = $this->controller($repository);
        $controller->request->setBodyParams([
            'llmCommand' => 'Проверь орфографию и пунктуацию',
            'llmTitle' => 'Проверка орфографии',
        ]);

        $data = $this->data($controller->actionLlmTemplateSave());

        $this->assertTrue($data['ok']);
        $this->assertSame('Проверка орфографии', $data['title']);
        $this->assertSame(
            ['title' => 'Проверка орфографии', 'text' => 'Проверь орфографию и пунктуацию'],
            $repository->values[$data['code']],
        );
    }

    public function testSavingASwitchedOffTextTurnsTheSameRowBackOn(): void
    {
        $code = LlmPromptTemplateService::promptTemplateCode('Сократи текст');
        $repository = new InMemoryLlmPromptTemplateRepository([
            $code => ['title' => 'Сокращение', 'text' => 'Сократи текст'],
        ]);
        $repository->active[$code] = false;
        $controller = $this->controller($repository);

        $data = $this->data($controller->actionLlmTemplateSave());

        $this->assertTrue($data['ok']);
        $this->assertFalse($data['created']);
        $this->assertTrue($data['reactivated']);
        $this->assertSame('Сокращение', $data['title']);
        $this->assertTrue($repository->all()[$code]['active']);
        $this->assertSame(0, $repository->saves);
        $this->assertSame(1, $repository->activations);
    }
}
