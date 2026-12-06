<?php

declare(strict_types=1);

namespace app\tests\Unit;

use app\controllers\SiteController;
use app\shared\Forum\Contract\ForumRepositoryInterface;
use app\shared\Llm\Service\LlmTextService;
use app\shared\Llm\Service\TextStyleSampleReader;
use app\shared\Publications\Service\PublicationsService;
use app\shared\Settings\Service\PublicationSettingsService;
use app\shared\Telegram\Contract\PublishedDescriptionRepositoryInterface;
use app\shared\Telegram\Contract\TelegramChannelClientInterface;
use app\shared\Telegram\Service\ChannelService;
use app\tests\Unit\shared\Llm\Service\LlmClientStub;
use app\tests\Unit\shared\Settings\Service\InMemorySettingsRepository;
use app\tests\Unit\shared\Settings\Service\ListedStylesStub;
use Codeception\Test\Unit;
use Yii;
use yii\base\Security;
use yii\mail\MailerInterface;
use yii\web\Request;
use yii\web\Response;

/**
 * The modal of the board asks the model for a title before the reader saves
 * the template. The answer is free prose, not the JSON contract of editing.
 */
final class SiteControllerLlmTemplateTitleTest extends Unit
{
    private const CHANNEL_ID = '@gsu_travels';

    private function settings(): PublicationSettingsService
    {
        return new PublicationSettingsService(
            new InMemorySettingsRepository([]),
            new ListedStylesStub(['Ватник в Америке']),
        );
    }

    private function controller(?LlmTextService $llmText = null): SiteController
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
            $llmText,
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

    public function testTheModelNamesTheTemplateFromItsText(): void
    {
        $stub = new LlmClientStub(['  «Сокращение без потери смысла»  ']);
        $service = new LlmTextService(
            $stub,
            $this->settings(),
            new TextStyleSampleReader(sys_get_temp_dir() . '/llm-service-no-styles'),
        );
        $controller = $this->controller($service);
        $controller->request->setBodyParams(['llmCommand' => 'Сократи текст вдвое, сохранив смысл']);

        $data = $this->data($controller->actionLlmTemplateTitle());

        $this->assertTrue($data['ok']);
        $this->assertSame('Сокращение без потери смысла', $data['title']);
        $this->assertSame('user', $stub->seen[0][1]['role']);
        $this->assertSame('Сократи текст вдвое, сохранив смысл', $stub->seen[0][1]['content']);
    }

    public function testAnEmptyTextIsRefusedBeforeTheModelIsCalled(): void
    {
        $stub = new LlmClientStub(['Не должно быть прочитано']);
        $service = new LlmTextService(
            $stub,
            $this->settings(),
            new TextStyleSampleReader(sys_get_temp_dir() . '/llm-service-no-styles'),
        );
        $controller = $this->controller($service);
        $controller->request->setBodyParams(['llmCommand' => '   ']);

        $data = $this->data($controller->actionLlmTemplateTitle());

        $this->assertFalse($data['ok']);
        $this->assertSame('Сначала напишите текст шаблона.', $data['error']);
        $this->assertSame(0, $stub->calls);
    }

    public function testTheTitleIsRefusedWithoutTheModel(): void
    {
        $controller = $this->controller();
        $controller->request->setBodyParams(['llmCommand' => 'Сократи текст']);

        $data = $this->data($controller->actionLlmTemplateTitle());

        $this->assertFalse($data['ok']);
        $this->assertSame('Модель недоступна.', $data['error']);
    }
}
