<?php

declare(strict_types=1);

namespace app\tests\Unit;

use app\shared\Llm\Service\LlmPromptTemplateService;
use Codeception\Test\Unit;
use Yii;
use yii\web\Controller;
use yii\web\View;

/**
 * The board of prompts carries the form that adds a template (a title, the
 * text and the button that asks the model for a title), the same modal that
 * edits one, and a confirmation modal that removes one template.
 */
final class LlmPromptsViewTest extends Unit
{
    private ?View $_view = null;

    /**
     * @param array<string, array{title: string, text: string, active?: bool}> $templates
     */
    private function html(array $templates = []): string
    {
        $previous = Yii::$app->controller;
        Yii::$app->controller = new Controller('site', Yii::$app);

        try {
            $this->_view = new View();

            return $this->_view->renderFile(__DIR__ . '/../../views/site/llm-prompts.php', [
                'settingsPrompts' => [],
                'templates' => $templates,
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

    public function testEveryTemplateWearsADeleteButtonAndTheBoardHasTheConfirmation(): void
    {
        $code = LlmPromptTemplateService::promptTemplateCode('Сократи текст');
        $html = $this->html([
            $code => ['title' => 'Сократи текст', 'text' => 'Сократи текст', 'active' => true],
        ]);

        $this->assertStringContainsString('data-bs-target="#llmTemplateDeleteModal"', $html);
        $this->assertStringContainsString('data-template-code="' . $code . '"', $html);
        $this->assertStringContainsString('id="llmTemplateDeleteModal"', $html);
        $this->assertStringContainsString('id="llmTemplateDeleteTitle"', $html);
        $this->assertStringContainsString('id="llmTemplateDeleteConfirm"', $html);
        $this->assertStringContainsString('Удалить шаблон?', $html);
    }

    public function testEveryTemplateWearsAnEditButtonThatOpensTheSameModal(): void
    {
        $code = LlmPromptTemplateService::promptTemplateCode('Сократи текст');
        $html = $this->html([
            $code => ['title' => 'Сокращение', 'text' => 'Сократи текст', 'active' => true],
        ]);

        $this->assertStringContainsString('data-bs-target="#llmTemplateModal"', $html);
        $this->assertStringContainsString('data-template-code="' . $code . '"', $html);
        $this->assertStringContainsString('data-template-title="Сокращение"', $html);
        $this->assertStringContainsString('data-template-text="Сократи текст"', $html);
        $this->assertStringContainsString('Редактировать шаблон', $html);
    }

    public function testEveryTemplateWearsASwitchThatPaintsItsState(): void
    {
        $activeCode = LlmPromptTemplateService::promptTemplateCode('Сократи текст');
        $offCode = LlmPromptTemplateService::promptTemplateCode('Перепиши короче');
        $html = $this->html([
            $activeCode => ['title' => 'Сокращение', 'text' => 'Сократи текст', 'active' => true],
            $offCode => ['title' => 'Пересказ', 'text' => 'Перепиши короче', 'active' => false],
        ]);

        $this->assertStringContainsString('data-template-switch', $html);
        $this->assertStringContainsString('id="llmTemplateActive-' . $activeCode . '"', $html);
        $this->assertStringContainsString('id="llmTemplateActive-' . $offCode . '"', $html);
        $this->assertStringContainsString('Активен', $html);
        $this->assertStringContainsString('Неактивен', $html);
        $this->assertStringContainsString('Выключенный шаблон остаётся на доске', $html);

        $this->assertMatchesRegularExpression(
            '/id="llmTemplateActive-' . preg_quote($activeCode, '/') . '"\s+data-template-code="'
            . preg_quote($activeCode, '/') . '"\s+data-template-switch\s+checked>/',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/id="llmTemplateActive-' . preg_quote($offCode, '/') . '"\s+data-template-code="'
            . preg_quote($offCode, '/') . '"\s+data-template-switch\s+>/',
            $html,
        );
    }

    public function testEveryTemplateWearsACopyButtonThatPrefillsTheAddForm(): void
    {
        $code = LlmPromptTemplateService::promptTemplateCode('Сократи текст');
        $html = $this->html([
            $code => ['title' => 'Сокращение', 'text' => 'Сократи текст', 'active' => true],
        ]);

        $this->assertSame(1, preg_match('/<button[^>]*data-template-copy[^>]*>/s', $html, $match));
        $button = $match[0];
        $this->assertStringContainsString('data-template-title="Сокращение"', $button);
        $this->assertStringContainsString('data-template-text="Сократи текст"', $button);
        $this->assertStringContainsString('Копировать шаблон', $button);
        $this->assertStringNotContainsString('data-template-code', $button);

        $scripts = (string)json_encode($this->_view?->js, JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Копия шаблона', $scripts);
        $this->assertStringContainsString('data-template-copy', $scripts);
    }

    public function testTheModalScriptKnowsEveryAddress(): void
    {
        $this->html();

        $scripts = (string)json_encode($this->_view?->js);

        $this->assertStringContainsString('llm-template-save', $scripts);
        $this->assertStringContainsString('llm-template-title', $scripts);
        $this->assertStringContainsString('llm-template-update', $scripts);
        $this->assertStringContainsString('llm-template-delete', $scripts);
        $this->assertStringContainsString('llm-template-toggle', $scripts);
    }
}
