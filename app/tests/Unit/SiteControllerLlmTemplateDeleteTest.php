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
 * Deleting a template is a local write: it needs the code the board sent and
 * no model. A template already gone does not turn the second tab into an
 * error, and a code of another shape never reaches the table.
 */
final class SiteControllerLlmTemplateDeleteTest extends Unit
{
    private const CHANNEL_ID = '@gsu_travels';

    private function controller(InMemoryLlmPromptTemplateRepository $repository): SiteController
    {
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
        $controller->request = new Request();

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

    public function testTheNamedTemplateLeavesTheTable(): void
    {
        $code = LlmPromptTemplateService::promptTemplateCode('Сократи текст');
        $repository = new InMemoryLlmPromptTemplateRepository([
            $code => ['title' => 'Сократи текст', 'text' => 'Сократи текст'],
        ]);
        $controller = $this->controller($repository);
        $controller->request->setBodyParams(['llmCode' => $code]);

        $data = $this->data($controller->actionLlmTemplateDelete());

        $this->assertTrue($data['ok']);
        $this->assertTrue($data['deleted']);
        $this->assertSame([], $repository->values);
    }

    public function testARepeatedDeleteIsNotAnError(): void
    {
        $code = LlmPromptTemplateService::promptTemplateCode('Сократи текст');
        $repository = new InMemoryLlmPromptTemplateRepository();
        $controller = $this->controller($repository);
        $controller->request->setBodyParams(['llmCode' => $code]);

        $data = $this->data($controller->actionLlmTemplateDelete());

        $this->assertTrue($data['ok']);
        $this->assertFalse($data['deleted']);
    }

    public function testAnEmptyCodeIsRefused(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $controller = $this->controller($repository);
        $controller->request->setBodyParams(['llmCode' => '   ']);

        $data = $this->data($controller->actionLlmTemplateDelete());

        $this->assertFalse($data['ok']);
        $this->assertSame('Шаблон не назван.', $data['error']);
        $this->assertSame(0, $repository->deletes);
    }

    public function testACodeOfAnotherShapeIsRefused(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository([
            'anotherCode' => ['title' => 'Другой шаблон', 'text' => 'другой шаблон'],
        ]);
        $controller = $this->controller($repository);
        $controller->request->setBodyParams(['llmCode' => 'anotherCode']);

        $data = $this->data($controller->actionLlmTemplateDelete());

        $this->assertFalse($data['ok']);
        $this->assertSame('Код шаблона неверен.', $data['error']);
        $this->assertSame(0, $repository->deletes);
        $this->assertArrayHasKey('anotherCode', $repository->values);
    }
}
