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

    public function testTheRowsOfTheHistoryOpenASavedTemplateInTheBlock(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../../views/site/publications.php');

        // A row of the history finds the active template that keeps its words,
        // shows the second handle only for such a row, and opens that row in the
        // block with its title, its text and its switch.
        $this->assertStringContainsString('function llmTemplateOfText(text)', $source);
        $this->assertStringContainsString('function llmTemplateRefreshRowButtons()', $source);
        $this->assertStringContainsString('llmTemplateRefreshRowButtons();', $source);
        $this->assertStringContainsString('Открыть в блоке шаблона', $source);
        $this->assertStringContainsString("open.classList.toggle('d-none', !saved);", $source);
        $this->assertStringContainsString(
            'llmTemplateRowButtons.push({ element: wrap, refresh: refresh });',
            $source,
        );
        $this->assertStringContainsString('active: saved.row.active !== false,', $source);
    }

    public function testTheRowsOfTheHistoryMarkAndManageASavedTemplate(): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../../views/site/publications.php');

        // A row whose words are a template wears the badge and the title of that
        // row and carries the switch, the copy and the bin; the bin asks first,
        // and the copy opens a modal, because the same text would make the same
        // code and no new row.
        $this->assertStringContainsString('function llmTemplateOfText(text)', $source);
        $this->assertStringContainsString('function llmTemplateRefreshRowButtons()', $source);
        $this->assertStringContainsString('llmTemplateRefreshRowButtons();', $source);
        $this->assertStringContainsString(
            "badge.textContent = active ? 'Шаблон' : 'Шаблон выключен';",
            $source,
        );
        $this->assertStringContainsString("save.textContent = 'Сохранить как шаблон';", $source);
        $this->assertStringContainsString(
            "toggleWord.textContent = active ? 'Деактивировать' : 'Активировать';",
            $source,
        );
        $this->assertStringContainsString("document.createTextNode('Копировать')", $source);
        $this->assertStringContainsString("document.createTextNode('Удалить')", $source);
        $this->assertStringContainsString('llmTemplateAskCopy(saved.code, status);', $source);
        $this->assertStringContainsString(
            "llmTemplateAskDelete(saved.code, status, saved.row.title || '');",
            $source,
        );
        $this->assertStringContainsString(
            'llmTemplateRowButtons.push({ element: wrap, refresh: refresh });',
            $source,
        );

        // The copy is saved in place: the modal carries the title and the text,
        // and the page refuses to send the words it started from.
        $this->assertStringContainsString('id="publicationLlmTemplateCopyModal"', $source);
        $this->assertStringContainsString('id="publicationLlmTemplateCopyTitle"', $source);
        $this->assertStringContainsString('id="publicationLlmTemplateCopyText"', $source);
        $this->assertStringContainsString('id="publicationLlmTemplateCopySave"', $source);
        $this->assertStringContainsString('text === llmTemplateCopySourceText', $source);
        $this->assertStringContainsString("payload.created !== true", $source);
    }

    public function testThePickerStartsANewTemplateInTheHiddenBlock(): void
    {
        $picker = (string) file_get_contents(
            __DIR__ . '/../../views/site/_publication_llm_template_picker.php',
        );
        $block = (string) file_get_contents(
            __DIR__ . '/../../views/site/_publication_llm_template_box.php',
        );
        $source = (string) file_get_contents(__DIR__ . '/../../views/site/publications.php');

        // The block is out of the page until it is asked for.
        $this->assertStringContainsString('id="publicationLlmTemplateBox"', $block);
        $this->assertStringContainsString('publication-llm-template-box d-none', $block);

        // The list carries a button of its own for a new row, and that button
        // opens the block with no code and no words, so the save starts a row
        // instead of rewriting one.
        $this->assertStringContainsString('id="publicationLlmTemplateNew"', $picker);
        $this->assertStringContainsString('Добавить шаблон', $picker);
        $this->assertStringContainsString(
            "llmTemplateOpen({ code: '', title: '', text: '', active: true });",
            $source,
        );
        $this->assertStringContainsString(
            "llmTemplateNewBtn.addEventListener('click'",
            $source,
        );
    }

    public function testTheEditorLoadsTheSearchableFieldOfTheUiKit(): void
    {
        $asset = new \app\assets\PublicationEditorAsset();

        $this->assertContains('ui-kit/assets/vendor/select2/select2.min.css', $asset->css);
        $this->assertContains('ui-kit/assets/vendor/select2/select2.min.js', $asset->js);
    }
}
