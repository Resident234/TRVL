<?php

declare(strict_types=1);

/**
 * The block that manages one template, apart from the conversation: it shows
 * the title and the text, lets both be changed, turns the template on or off
 * and removes it. It opens from the searchable list — with a saved row, where
 * the save rewrites it — or from the field of the dialog, where the text of a
 * command is not saved at once but waits here for its title and its last
 * corrections. A brand-new text has no row behind it yet, so the switch and
 * the bin stay away until the first save gives it a code.
 */

?>
<div class="card publication-llm-template-box d-none mt-3 mb-0"
     id="publicationLlmTemplateBox">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h5 class="card-title mb-0">
            <i class="bi bi-journal-check me-1"></i>Блок шаблона
        </h5>
        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill bg-success-subtle text-success"
                  id="publicationLlmTemplateBadge">Новый</span>
            <button type="button" class="btn-close"
                    id="publicationLlmTemplateClose"
                    aria-label="Закрыть блок шаблона"></button>
        </div>
    </div>
    <div class="card-body">
        <?php /* The preview keeps the saved shape of the row in sight while the
               fields change: the title on the first line, the text under it,
               cut to two lines. */ ?>
        <div class="border rounded-3 bg-light p-2 mb-3">
            <div class="small fw-semibold text-truncate"
                 id="publicationLlmTemplatePreviewTitle"></div>
            <div class="small text-muted publication-llm-template-preview"
                 id="publicationLlmTemplatePreviewText"></div>
        </div>
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label small"
                       for="publicationLlmTemplateTitle">Заголовок</label>
                <input type="text" class="form-control form-control-sm"
                       id="publicationLlmTemplateTitle"
                       maxlength="120" autocomplete="off"
                       placeholder="Заголовок шаблона">
                <div class="form-check form-switch mt-3"
                     id="publicationLlmTemplateActiveBox">
                    <input class="form-check-input" type="checkbox" role="switch"
                           id="publicationLlmTemplateActive">
                    <label class="form-check-label small"
                           for="publicationLlmTemplateActive">Активен</label>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button type="button"
                            class="btn btn-outline-success btn-sm"
                            id="publicationLlmTemplateSave">
                        <i class="bi bi-check2 me-1"></i><span
                                id="publicationLlmTemplateSaveWord">Сохранить шаблон</span>
                    </button>
                    <button type="button"
                            class="btn btn-outline-danger btn-sm"
                            id="publicationLlmTemplateDelete">
                        <i class="bi bi-trash me-1"></i>Удалить
                    </button>
                </div>
            </div>
            <div class="col-md-7">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <label class="form-label small mb-0"
                           for="publicationLlmTemplateText">Текст</label>
                    <button type="button"
                            class="btn btn-link btn-sm p-0 text-decoration-none"
                            id="publicationLlmTemplateSuggest"
                            title="Попросить модель придумать заголовок по тексту шаблона">
                        Придумать заголовок
                    </button>
                </div>
                <textarea class="form-control mt-1" rows="6"
                          id="publicationLlmTemplateText"
                          placeholder="Текст шаблона"></textarea>
            </div>
        </div>
        <div class="alert alert-danger d-none mb-0 mt-3"
             id="publicationLlmTemplateError" role="alert"></div>
    </div>
</div>
