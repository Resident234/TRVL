<?php

declare(strict_types=1);

namespace app\tests\Unit;

use Codeception\Test\Unit;
use Yii;
use yii\web\Controller;
use yii\web\View;

/**
 * The board of prompts carries the form that adds a template: a title, the
 * text and the button that asks the model for a title.
 */
final class LlmPromptsViewTest extends Unit
{
    private ?View $_view = null;

    private function html(): string
    {
        $previous = Yii::$app->controller;
        Yii::$app->controller = new Controller('site', Yii::$app);

        try {
            $this->_view = new View();

            return $this->_view->renderFile(__DIR__ . '/../../views/site/llm-prompts.php', [
                'settingsPrompts' => [],
                'templates' => [],
            ]);
        } finally {
            Yii::$app->controller = $previous;
        }
    }

    public function testTheBoardHasTheAddTemplateButtonAndModal(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('data-bs-target="#llmTemplateModal"', $html);
        $this->assertStringContainsString('id="llmTemplateForm"', $html);
        $this->assertStringContainsString('id="llmTemplateTitle"', $html);
        $this->assertStringContainsString('id="llmTemplateText"', $html);
        $this->assertStringContainsString('id="llmTemplateSuggestTitle"', $html);
        $this->assertStringContainsString('Придумать заголовок', $html);
    }

    public function testTheModalScriptKnowsBothAddresses(): void
    {
        $this->html();

        $scripts = (string)json_encode($this->_view?->js);

        $this->assertStringContainsString('llm-template-save', $scripts);
        $this->assertStringContainsString('llm-template-title', $scripts);
    }
}
