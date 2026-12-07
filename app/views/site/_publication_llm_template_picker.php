<?php

declare(strict_types=1);

/**
 * The searchable list of the prompt templates the dialog offers. A chosen
 * template can be put into the field for reading before a send, opened in the
 * block of the template for a full edit, or sent to the model at once. A new
 * template starts from the same button row and opens the block empty, so the
 * block stays out of the page until the reader asks for it. The server draws
 * the list, so the page opens with it, and the page redraws it whenever a
 * template is saved, renamed, switched or removed.
 *
 * @var array<string, array{title: string, text: string, active: bool}> $llmTemplateRows
 */

use yii\helpers\Html;

?>
<div class="publication-llm-template-picker publication-llm-ask-tools mt-3 mb-2"
     id="publicationLlmTemplatePicker">
    <label class="form-label small text-muted mb-1"
           for="publicationLlmTemplateSelect">
        <i class="bi bi-journal-text me-1"></i>Шаблон промта
    </label>
    <select class="form-select form-select-sm"
            id="publicationLlmTemplateSelect"
            aria-label="Поиск шаблона промта по заголовку или тексту">
        <option value="">Найти шаблон по заголовку или тексту</option>
        <?php foreach ($llmTemplateRows as $templateCode => $templateRow): ?>
            <option value="<?= Html::encode($templateCode) ?>"
                    data-text="<?= Html::encode($templateRow['text']) ?>"
                    data-active="<?= $templateRow['active'] ? '1' : '0' ?>">
                <?= Html::encode($templateRow['title']) ?><?= $templateRow['active'] ? '' : ' — выключен' ?>
            </option>
        <?php endforeach ?>
    </select>
    <div class="d-flex flex-wrap gap-1 mt-2">
        <button type="button" class="btn btn-outline-primary btn-sm"
                id="publicationLlmTemplateNew"
                title="Открыть пустой блок и сохранить новый шаблон промта">
            <i class="bi bi-plus-lg me-1"></i>Добавить шаблон
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm"
                id="publicationLlmTemplateToField"
                title="Поставить текст шаблона в поле ввода, не отправляя его">
            <i class="bi bi-input-cursor-text me-1"></i>В поле
        </button>
        <button type="button" class="btn btn-outline-success btn-sm"
                id="publicationLlmTemplateToBlock"
                title="Открыть шаблон в блоке управления: заголовок, текст, активность, удаление">
            <i class="bi bi-pencil-square me-1"></i>В блок шаблона
        </button>
        <button type="button" class="btn btn-outline-info btn-sm"
                id="publicationLlmTemplateSendNow"
                title="Отправить текст шаблона модели как команду прямо сейчас">
            <i class="bi bi-send me-1"></i>Отправить в диалог
        </button>
    </div>
</div>
