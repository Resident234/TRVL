<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var array<int, array{code: string, label: string, hint: string, text: string}> $settingsPrompts */
/** @var array<string, array{title: string, text: string, active: bool}> $templates */

use app\shared\Llm\Service\LlmPromptTemplateService;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Промты LLM';

$settingsCount = count($settingsPrompts);
$templateCount = count($templates);

$templateSaveUrl = Url::to(['site/llm-template-save']);
$templateTitleUrl = Url::to(['site/llm-template-title']);
$templateUpdateUrl = Url::to(['site/llm-template-update']);
$templateDeleteUrl = Url::to(['site/llm-template-delete']);
$templateToggleUrl = Url::to(['site/llm-template-toggle']);
$templateSaveUrlJson = (string)json_encode($templateSaveUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$templateTitleUrlJson = (string)json_encode($templateTitleUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$templateUpdateUrlJson = (string)json_encode($templateUpdateUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$templateDeleteUrlJson = (string)json_encode($templateDeleteUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$templateToggleUrlJson = (string)json_encode($templateToggleUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<!-- Row start -->
<div class="row gx-4">
    <div class="col-12">
        <div class="card">
            <!-- The header strip of the Tasks card in the UI kit -->
            <div class="card-header d-flex justify-content-between align-items-center mt-2">
                <h5 class="card-title">Промты LLM</h5>
                <div class="d-flex gap-2">
                    <?= Html::a('<i class="bi bi-gear me-1"></i>Настройки промтов', ['site/settings'], ['class' => 'btn btn-outline-secondary']) ?>
                    <?= Html::a('<i class="bi bi-chat-dots me-1"></i>Диалог с ИИ', ['site/publications'], ['class' => 'btn btn-primary']) ?>
                </div>
            </div>
            <div class="card-body">
                <div class="text-muted small mb-3">
                    Промты, которыми пользуется портал, и шаблоны, которые сохранил пользователь в диалоге с ИИ,
                    лежат в разных местах и показаны здесь рядом. Выключенный шаблон остаётся на доске, но диалог
                    перестаёт считать его текст сохранённым, пока шаблон не включат снова.
                </div>

                <!-- Row start -->
                <div class="row gx-4 kanban-board">
                    <div class="col-xxl-4 col-sm-4 col-12">
                        <div class="card h-100 border border-warning">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="icon-box sm bg-warning-subtle border border-warning rounded-circle">
                                        <i class="bi bi-sliders text-warning"></i>
                                    </span>
                                    <h5 class="text-warning fw-semibold m-0">Промты из настроек</h5>
                                </div>
                                <span class="badge rounded-pill bg-warning-subtle text-warning px-3 py-2">
                                    <?= str_pad((string)$settingsCount, 2, '0', STR_PAD_LEFT) ?>
                                </span>
                            </div>
                            <div class="card-body d-flex flex-column gap-3">
                                <?php foreach ($settingsPrompts as $prompt): ?>
                                    <div class="border rounded-3 p-3 h-100">
                                        <h6 class="fw-bold mb-2"><?= Html::encode($prompt['label']) ?></h6>
                                        <?php if ($prompt['hint'] !== ''): ?>
                                            <div class="text-muted small mb-2"><?= Html::encode($prompt['hint']) ?></div>
                                        <?php endif ?>
                                        <pre class="mb-0 small bg-light border rounded p-2" style="white-space: pre-wrap; word-break: break-word;"><?= Html::encode($prompt['text']) ?></pre>
                                    </div>
                                <?php endforeach ?>
                                <?php if ($settingsPrompts === []): ?>
                                    <div class="text-muted small">В настройках нет ни одного промта.</div>
                                <?php endif ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-xxl-8 col-sm-8 col-12">
                        <div class="card h-100 border border-success">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="icon-box sm bg-success-subtle border border-success rounded-circle">
                                        <i class="bi bi-bookmarks text-success"></i>
                                    </span>
                                    <h5 class="text-success fw-semibold m-0">Шаблоны пользователя</h5>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button"
                                            class="btn btn-success btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#llmTemplateModal">
                                        <i class="bi bi-plus-lg me-1"></i>Добавить шаблон
                                    </button>
                                    <span class="badge rounded-pill bg-success-subtle text-success px-3 py-2">
                                        <?= str_pad((string)$templateCount, 2, '0', STR_PAD_LEFT) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="card-body d-flex flex-column gap-3">
                                <?php foreach ($templates as $code => $template): ?>
                                    <?php $isActive = $template['active'] ?? true; ?>
                                    <div class="border rounded-3 p-3 h-100<?= $isActive ? '' : ' bg-light' ?>"
                                         data-template-card>
                                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <h6 class="fw-bold mb-0"><?= Html::encode($template['title']) ?></h6>
                                                <span class="badge rounded-pill <?= $isActive ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"
                                                      data-template-badge>
                                                    <?= $isActive ? 'Активен' : 'Неактивен' ?>
                                                </span>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="form-check form-switch mb-0"
                                                     title="<?= $isActive
                                                         ? 'Диалог считает этот текст сохранённым'
                                                         : 'Диалог снова предложит сохранить этот текст' ?>">
                                                    <input class="form-check-input"
                                                           type="checkbox"
                                                           role="switch"
                                                           id="llmTemplateActive-<?= Html::encode($code) ?>"
                                                           data-template-code="<?= Html::encode($code) ?>"
                                                           data-template-switch
                                                           <?= $isActive ? 'checked' : '' ?>>
                                                    <label class="form-check-label small"
                                                           for="llmTemplateActive-<?= Html::encode($code) ?>">
                                                        Активен
                                                    </label>
                                                </div>
                                                <button type="button"
                                                        class="btn btn-outline-success btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#llmTemplateModal"
                                                        data-template-code="<?= Html::encode($code) ?>"
                                                        data-template-title="<?= Html::encode($template['title']) ?>"
                                                        data-template-text="<?= Html::encode($template['text']) ?>"
                                                        title="Редактировать шаблон"
                                                        aria-label="Редактировать шаблон">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button type="button"
                                                        class="btn btn-outline-primary btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#llmTemplateModal"
                                                        data-template-copy
                                                        data-template-title="<?= Html::encode($template['title']) ?>"
                                                        data-template-text="<?= Html::encode($template['text']) ?>"
                                                        title="Копировать шаблон"
                                                        aria-label="Копировать шаблон">
                                                    <i class="bi bi-files"></i>
                                                </button>
                                                <button type="button"
                                                        class="btn btn-outline-danger btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#llmTemplateDeleteModal"
                                                        data-template-code="<?= Html::encode($code) ?>"
                                                        data-template-title="<?= Html::encode($template['title']) ?>"
                                                        title="Удалить шаблон"
                                                        aria-label="Удалить шаблон">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <pre class="mb-0 small bg-light border rounded p-2" style="white-space: pre-wrap; word-break: break-word;"><?= Html::encode($template['text']) ?></pre>
                                        <div class="alert alert-danger d-none small mt-2 mb-0"
                                             role="alert"
                                             data-template-error></div>
                                    </div>
                                <?php endforeach ?>
                                <?php if ($templates === []): ?>
                                    <div class="text-muted small">
                                        Шаблонов пока нет. Нажмите «Добавить шаблон» или сохраните реплику
                                        пользователя в диалоге с ИИ.
                                    </div>
                                <?php endif ?>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Row end -->
            </div>
        </div>
    </div>
</div>

<!-- Row end -->

<!-- Modal of the UI kit: title, text and the model-written title -->
<div class="modal fade" id="llmTemplateModal" tabindex="-1" aria-labelledby="llmTemplateModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <form class="modal-content" id="llmTemplateForm"
              data-csrf-param="<?= Html::encode(Yii::$app->request->csrfParam) ?>"
              data-csrf-token="<?= Html::encode(Yii::$app->request->csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title" id="llmTemplateModalLabel">Новый шаблон промта</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="llmTemplateTitle">Заголовок</label>
                    <div class="input-group">
                        <input type="text"
                               class="form-control"
                               id="llmTemplateTitle"
                               name="llmTitle"
                               maxlength="<?= LlmPromptTemplateService::PROMPT_TEMPLATE_TITLE_MAX_CHARS ?>"
                               placeholder="Например: Сокращение без потери смысла"
                               autocomplete="off">
                        <button type="button" class="btn btn-outline-success" id="llmTemplateSuggestTitle">
                            <i class="bi bi-stars me-1"></i>Придумать заголовок
                        </button>
                    </div>
                    <div class="form-text">
                        Заголовок можно написать самим или попросить у модели по тексту шаблона.
                        Пустой заголовок будет взят из начала текста.
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="llmTemplateText">Текст шаблона</label>
                    <textarea class="form-control"
                              id="llmTemplateText"
                              name="llmCommand"
                              rows="6"
                              maxlength="<?= LlmPromptTemplateService::PROMPT_TEMPLATE_MAX_CHARS ?>"
                              placeholder="Команда, которую вы хотите сохранить и потом повторять"
                              aria-required="true"></textarea>
                </div>

                <div class="alert alert-danger d-none mb-0" id="llmTemplateError" role="alert"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                <button type="submit" class="btn btn-success" id="llmTemplateSubmit">
                    <i class="bi bi-check2 me-1"></i>Сохранить
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Confirmation of the UI kit: one template goes away for good -->
<div class="modal fade" id="llmTemplateDeleteModal" tabindex="-1"
     aria-labelledby="llmTemplateDeleteModalLabel" aria-hidden="true"
     data-csrf-param="<?= Html::encode(Yii::$app->request->csrfParam) ?>"
     data-csrf-token="<?= Html::encode(Yii::$app->request->csrfToken) ?>">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-danger d-flex align-items-center" id="llmTemplateDeleteModalLabel">
                    <i class="bi bi-trash me-2"></i>Удалить шаблон?
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">
                    Шаблон <strong id="llmTemplateDeleteTitle"></strong> будет удалён без возможности
                    восстановления.
                </p>
                <div class="alert alert-danger d-none mb-0" id="llmTemplateDeleteError" role="alert"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                <button type="button" class="btn btn-danger" id="llmTemplateDeleteConfirm">
                    <i class="bi bi-trash me-1"></i>Удалить
                </button>
            </div>
        </div>
    </div>
</div>

<?php
$this->registerJs(<<<JS
(function () {
    'use strict';

    var saveUrl = {$templateSaveUrlJson};
    var titleUrl = {$templateTitleUrlJson};
    var updateUrl = {$templateUpdateUrlJson};
    var deleteUrl = {$templateDeleteUrlJson};
    var toggleUrl = {$templateToggleUrlJson};

    var form = document.getElementById('llmTemplateForm');
    if (!form) {
        return;
    }

    var titleInput = document.getElementById('llmTemplateTitle');
    var textInput = document.getElementById('llmTemplateText');
    var suggestButton = document.getElementById('llmTemplateSuggestTitle');
    var submitButton = document.getElementById('llmTemplateSubmit');
    var errorBox = document.getElementById('llmTemplateError');
    var modal = document.getElementById('llmTemplateModal');
    var modalLabel = document.getElementById('llmTemplateModalLabel');
    var editingCode = '';
    var copying = false;
    var copySourceText = '';
    var csrfParam = form.getAttribute('data-csrf-param');
    var csrfToken = form.getAttribute('data-csrf-token');

    function showError(message) {
        errorBox.textContent = message;
        errorBox.classList.remove('d-none');
    }

    function clearError() {
        errorBox.textContent = '';
        errorBox.classList.add('d-none');
    }

    function post(url, fields) {
        var body = new FormData();
        Object.keys(fields).forEach(function (key) {
            body.append(key, fields[key]);
        });
        body.append(csrfParam, csrfToken);

        return fetch(url, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: body,
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().catch(function () {
                return { ok: false, error: 'HTTP ' + response.status };
            });
        }).then(function (payload) {
            if (!payload || !payload.ok) {
                throw new Error((payload && payload.error) || 'Не удалось выполнить запрос.');
            }

            return payload;
        });
    }

    // The same modal adds a template, edits one and copies one. The button
    // that opens it says which: a code means the row is being changed, the
    // copy flag means a new row starts with the title and text of another,
    // and no flag at all means an empty form for a new template.
    modal.addEventListener('show.bs.modal', function (event) {
        var trigger = event.relatedTarget;
        editingCode = trigger ? (trigger.getAttribute('data-template-code') || '') : '';
        copying = trigger ? trigger.hasAttribute('data-template-copy') : false;
        copySourceText = '';

        if (editingCode !== '') {
            titleInput.value = trigger.getAttribute('data-template-title') || '';
            textInput.value = trigger.getAttribute('data-template-text') || '';
            modalLabel.textContent = 'Редактирование шаблона';
        } else if (copying) {
            titleInput.value = trigger.getAttribute('data-template-title') || '';
            textInput.value = trigger.getAttribute('data-template-text') || '';
            copySourceText = textInput.value.trim();
            modalLabel.textContent = 'Копия шаблона';
        } else {
            form.reset();
            modalLabel.textContent = 'Новый шаблон промта';
        }

        clearError();
    });

    suggestButton.addEventListener('click', function () {
        var text = textInput.value.trim();
        if (text === '') {
            showError('Сначала напишите текст шаблона.');
            textInput.focus();
            return;
        }

        clearError();
        var original = suggestButton.innerHTML;
        suggestButton.disabled = true;
        suggestButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Придумываю…';

        post(titleUrl, { llmCommand: text }).then(function (payload) {
            titleInput.value = payload.title;
        }).catch(function (error) {
            showError(error.message);
        }).finally(function () {
            suggestButton.disabled = false;
            suggestButton.innerHTML = original;
        });
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();

        var text = textInput.value.trim();
        if (text === '') {
            showError('Напишите текст шаблона.');
            textInput.focus();
            return;
        }

        // The code of a template is the digest of its text, so a copy has to
        // carry different words. Sending the source text unchanged would only
        // find that row again, so the form says so before the request instead
        // of touching the row it was asked to copy.
        if (copying && text === copySourceText) {
            showError('Измените текст шаблона: у копии он должен отличаться от исходного.');
            textInput.focus();
            return;
        }

        clearError();
        var original = submitButton.innerHTML;
        submitButton.disabled = true;
        submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Сохраняю…';

        var fields = { llmCommand: text, llmTitle: titleInput.value.trim() };
        var url = saveUrl;
        if (editingCode !== '') {
            fields.llmCode = editingCode;
            url = updateUrl;
        }

        post(url, fields).then(function (payload) {
            // A new template is named by the digest of its text, so the same
            // words cannot stand in two rows. An unchanged save of a saved
            // text writes no new row: outside the copy form that may mean a
            // switched-off template came back, which the board shows on
            // reload, but a copy must produce a row of its own.
            if (editingCode === '') {
                var accepted = payload.created === true;
                if (!accepted && !copying && payload.reactivated === true) {
                    accepted = true;
                }

                if (!accepted) {
                    showError(copying
                        ? 'Такой текст уже сохранён в другом шаблоне. Измените его, чтобы получить копию.'
                        : 'Такой текст уже сохранён в шаблоне. Измените его или откройте шаблон для правки.');
                    submitButton.disabled = false;
                    submitButton.innerHTML = original;
                    return;
                }
            }

            window.location.reload();
        }).catch(function (error) {
            showError(error.message);
            submitButton.disabled = false;
            submitButton.innerHTML = original;
        });
    });

    var deleteModal = document.getElementById('llmTemplateDeleteModal');
    if (deleteModal) {
        var deleteTitle = document.getElementById('llmTemplateDeleteTitle');
        var deleteError = document.getElementById('llmTemplateDeleteError');
        var deleteButton = document.getElementById('llmTemplateDeleteConfirm');
        var deleteCode = '';

        deleteModal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            deleteCode = trigger ? (trigger.getAttribute('data-template-code') || '') : '';
            deleteTitle.textContent = '«' + (trigger ? (trigger.getAttribute('data-template-title') || '') : '') + '»';
            deleteError.textContent = '';
            deleteError.classList.add('d-none');
            deleteButton.disabled = false;
            deleteButton.innerHTML = '<i class="bi bi-trash me-1"></i>Удалить';
        });

        deleteButton.addEventListener('click', function () {
            if (deleteCode === '') {
                return;
            }

            deleteError.textContent = '';
            deleteError.classList.add('d-none');
            var original = deleteButton.innerHTML;
            deleteButton.disabled = true;
            deleteButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Удаляю…';

            post(deleteUrl, { llmCode: deleteCode }).then(function () {
                window.location.reload();
            }).catch(function (error) {
                deleteError.textContent = error.message;
                deleteError.classList.remove('d-none');
                deleteButton.disabled = false;
                deleteButton.innerHTML = original;
            });
        });
    }

    // A switch turns one template on or off without deleting it. The card
    // paints its own state: the badge, the muted background and the hint of
    // the switch all follow the answer of the server, so a failed request
    // puts the switch back where it was instead of leaving a state the table
    // does not carry.
    Array.prototype.forEach.call(document.querySelectorAll('[data-template-switch]'), function (input) {
        input.addEventListener('change', function () {
            var card = input.closest('[data-template-card]');
            var badge = card ? card.querySelector('[data-template-badge]') : null;
            var errorBox = card ? card.querySelector('[data-template-error]') : null;
            var code = input.getAttribute('data-template-code') || '';
            var wanted = input.checked;

            input.disabled = true;
            if (errorBox) {
                errorBox.textContent = '';
                errorBox.classList.add('d-none');
            }

            post(toggleUrl, { llmCode: code, llmActive: wanted ? '1' : '0' }).then(function (payload) {
                var active = payload.active === true;
                input.checked = active;
                input.title = active
                    ? 'Диалог считает этот текст сохранённым'
                    : 'Диалог снова предложит сохранить этот текст';
                if (card) {
                    card.classList.toggle('bg-light', !active);
                }
                if (badge) {
                    badge.textContent = active ? 'Активен' : 'Неактивен';
                    badge.className = 'badge rounded-pill '
                        + (active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary');
                }
            }).catch(function (failure) {
                input.checked = !wanted;
                if (errorBox) {
                    errorBox.textContent = failure.message;
                    errorBox.classList.remove('d-none');
                }
            }).finally(function () {
                input.disabled = false;
            });
        });
    });
})();
JS);
?>
