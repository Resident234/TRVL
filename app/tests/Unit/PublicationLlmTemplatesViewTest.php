<?php

declare(strict_types=1);

namespace app\tests\Unit;

use app\shared\Llm\Service\LlmPromptTemplateService;
use Codeception\Test\Unit;
use Yii;
use yii\web\Controller;
use yii\web\View;

/**
 * The dialog of the publications page carries the searchable list of the prompt
 * templates and, under the card, the block that manages one template: the
 * preview, the title, the text, the switch, the save and the bin.
 */
final class PublicationLlmTemplatesViewTest extends Unit
{
    /**
     * @param array<string, array{title: string, text: string, active: bool}> $rows
     */
    private function render(string $partial, array $data = []): string
    {
        $previous = Yii::$app->controller;
        Yii::$app->controller = new Controller('site', Yii::$app);

        try {
            $view = new View();

            return $view->renderFile(__DIR__ . '/../../views/site/' . $partial . '.php', $data);
        } finally {
            Yii::$app->controller = $previous;
        }
    }

    public function testTheListSearchesOverTitlesAndTextsAndOffersThreeHandles(): void
    {
        $activeCode = LlmPromptTemplateService::promptTemplateCode('Сократи текст');
        $offCode = LlmPromptTemplateService::promptTemplateCode('Перепиши короче');
        $html = $this->render('_publication_llm_template_picker', [
            'llmTemplateRows' => [
                $activeCode => ['title' => 'Сокращение', 'text' => 'Сократи текст', 'active' => true],
                $offCode => ['title' => 'Пересказ', 'text' => 'Перепиши короче', 'active' => false],
            ],
        ]);

        $this->assertStringContainsString('id="publicationLlmTemplatePicker"', $html);
        $this->assertStringContainsString('id="publicationLlmTemplateSelect"', $html);
        // The query reaches the text of a template, not only its title, so the
        // words of the row travel with the option.
        $this->assertStringContainsString('value="' . $activeCode . '"', $html);
        $this->assertStringContainsString('data-text="Сократи текст"', $html);
        $this->assertStringContainsString('data-active="1"', $html);
        $this->assertStringContainsString('data-active="0"', $html);
        $this->assertStringContainsString('Пересказ — выключен', $html);

        $this->assertStringContainsString('id="publicationLlmTemplateToField"', $html);
        $this->assertStringContainsString('id="publicationLlmTemplateToBlock"', $html);
        $this->assertStringContainsString('id="publicationLlmTemplateSendNow"', $html);
        $this->assertStringContainsString('В поле', $html);
        $this->assertStringContainsString('В блок шаблона', $html);
        $this->assertStringContainsString('Отправить в диалог', $html);
    }

    public function testTheListEscapesWhatATemplateHolds(): void
    {
        $code = LlmPromptTemplateService::promptTemplateCode('Сократи <b>текст</b>');
        $html = $this->render('_publication_llm_template_picker', [
            'llmTemplateRows' => [
                $code => ['title' => 'Сократи <b>текст</b>', 'text' => 'Сократи <b>текст</b>', 'active' => true],
            ],
        ]);

        $this->assertStringNotContainsString('<b>текст</b>', $html);
        $this->assertStringContainsString('Сократи &lt;b&gt;текст&lt;/b&gt;', $html);
    }

    public function testTheBlockCarriesThePreviewTheFieldsTheSwitchAndTheBin(): void
    {
        $html = $this->render('_publication_llm_template_box');

        $this->assertStringContainsString('id="publicationLlmTemplateBox"', $html);
        $this->assertMatchesRegularExpression(
            '/class="card publication-llm-template-box d-none[^"]*"\s+id="publicationLlmTemplateBox"/',
            $html,
        );
        $this->assertStringContainsString('id="publicationLlmTemplateBadge"', $html);
        $this->assertStringContainsString('id="publicationLlmTemplateClose"', $html);
        $this->assertStringContainsString('id="publicationLlmTemplatePreviewTitle"', $html);
        $this->assertStringContainsString('id="publicationLlmTemplatePreviewText"', $html);
        $this->assertStringContainsString('id="publicationLlmTemplateTitle"', $html);
        $this->assertStringContainsString('maxlength="120"', $html);
        $this->assertStringContainsString('id="publicationLlmTemplateText"', $html);
        $this->assertStringContainsString('id="publicationLlmTemplateActive"', $html);
        $this->assertStringContainsString('role="switch"', $html);
        $this->assertStringContainsString('id="publicationLlmTemplateSave"', $html);
        $this->assertStringContainsString('id="publicationLlmTemplateSaveWord"', $html);
        $this->assertStringContainsString('Сохранить шаблон', $html);
        $this->assertStringContainsString('id="publicationLlmTemplateDelete"', $html);
        $this->assertStringContainsString('id="publicationLlmTemplateSuggest"', $html);
        $this->assertStringContainsString('Придумать заголовок', $html);
        $this->assertStringContainsString('id="publicationLlmTemplateError"', $html);
    }

    public function testThePageRendersBothPartsOfTheTemplateWork(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../../views/site/publications.php');

        $this->assertStringContainsString(
            "render('_publication_llm_template_picker'",
            $source,
        );
        $this->assertStringContainsString(
            "render('_publication_llm_template_box'",
            $source,
        );
        $this->assertStringContainsString('id="publicationLlmDoSave"', $source);
        $this->assertStringContainsString('id="publicationLlmDoSaveBlock"', $source);
    }

    public function testTheEditorLoadsTheSearchableFieldOfTheUiKit(): void
    {
        $asset = new \app\assets\PublicationEditorAsset();

        $this->assertContains('ui-kit/assets/vendor/select2/select2.min.css', $asset->css);
        $this->assertContains('ui-kit/assets/vendor/select2/select2.min.js', $asset->js);
    }
}
