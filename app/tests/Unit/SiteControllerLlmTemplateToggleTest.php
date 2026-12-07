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
 * Switching a template on or off is a local write: the board sends the code
 * and the state, and no model is involved. Nothing is deleted, and a code of
 * another shape never reaches the table.
 */
final class SiteControllerLlmTemplateToggleTest extends Unit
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

    public function testTheNamedTemplateIsSwitchedOffWithoutLeavingTheTable(): void
    {
        $code = LlmPromptTemplateService::promptTemplateCode('Сократи текст');
        $repository = new InMemoryLlmPromptTemplateRepository([
            $code => ['title' => 'Сокращение', 'text' => 'Сократи текст'],
        ]);
        $controller = $this->controller($repository);
        $controller->request->setBodyParams(['llmCode' => $code, 'llmActive' => '0']);

        $data = $this->data($controller->actionLlmTemplateToggle());

        $this->assertTrue($data['ok']);
        $this->assertFalse($data['active']);
        $this->assertSame(1, $repository->activations);
        $this->assertSame(['title' => 'Сокращение', 'text' => 'Сократи текст'], $repository->values[$code]);
        $this->assertFalse($repository->all()[$code]['active']);
    }

    public function testTheNamedTemplateIsSwitchedBackOn(): void
    {
        $code = LlmPromptTemplateService::promptTemplateCode('Сократи текст');
        $repository = new InMemoryLlmPromptTemplateRepository([
            $code => ['title' => 'Сокращение', 'text' => 'Сократи текст'],
        ]);
        $repository->active[$code] = false;
        $controller = $this->controller($repository);
        $controller->request->setBodyParams(['llmCode' => $code, 'llmActive' => '1']);

        $data = $this->data($controller->actionLlmTemplateToggle());

        $this->assertTrue($data['ok']);
        $this->assertTrue($data['active']);
        $this->assertTrue($repository->all()[$code]['active']);
    }

    public function testAnEmptyCodeIsRefused(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository();
        $controller = $this->controller($repository);
        $controller->request->setBodyParams(['llmCode' => '   ', 'llmActive' => '0']);

        $data = $this->data($controller->actionLlmTemplateToggle());

        $this->assertFalse($data['ok']);
        $this->assertSame('Шаблон не назван.', $data['error']);
        $this->assertSame(0, $repository->activations);
    }

    public function testACodeOfAnotherShapeIsRefused(): void
    {
        $repository = new InMemoryLlmPromptTemplateRepository([
            'anotherCode' => ['title' => 'Другой шаблон', 'text' => 'другой шаблон'],
        ]);
        $controller = $this->controller($repository);
        $controller->request->setBodyParams(['llmCode' => 'anotherCode', 'llmActive' => '0']);

        $data = $this->data($controller->actionLlmTemplateToggle());

        $this->assertFalse($data['ok']);
        $this->assertSame('Код шаблона неверен.', $data['error']);
        $this->assertSame(0, $repository->activations);
    }

    public function testATemplateAlreadyGoneIsNotPaintedAsSwitched(): void
    {
        $code = LlmPromptTemplateService::promptTemplateCode('Сократи текст');
        $repository = new InMemoryLlmPromptTemplateRepository();
        $controller = $this->controller($repository);
        $controller->request->setBodyParams(['llmCode' => $code, 'llmActive' => '0']);

        $data = $this->data($controller->actionLlmTemplateToggle());

        $this->assertFalse($data['ok']);
        $this->assertSame('Шаблон не найден.', $data['error']);
    }
}
