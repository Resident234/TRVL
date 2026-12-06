<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var array<int, array{code: string, label: string, hint: string, text: string}> $settingsPrompts */
/** @var array<string, array{title: string, text: string}> $templates */

use app\shared\Llm\Service\LlmPromptTemplateService;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Промты LLM';

$settingsCount = count($settingsPrompts);
$templateCount = count($templates);

$templateSaveUrl = Url::to(['site/llm-template-save']);
$templateTitleUrl = Url::to(['site/llm-template-title']);
$templateSaveUrlJson = (string)json_encode($templateSaveUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$templateTitleUrlJson = (string)json_encode($templateTitleUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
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
                    лежат в разных местах и показаны здесь рядом.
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
                                <?php foreach ($templates as $template): ?>
                                    <div class="border rounded-3 p-3 h-100">
                                        <h6 class="fw-bold mb-2"><?= Html::encode($template['title']) ?></h6>
                                        <pre class="mb-0 small bg-light border rounded p-2" style="white-space: pre-wrap; word-break: break-word;"><?= Html::encode($template['text']) ?></pre>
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

<?php
$this->registerJs(<<<JS
(function () {
    'use strict';

    var saveUrl = {$templateSaveUrlJson};
    var titleUrl = {$templateTitleUrlJson};

    var form = document.getElementById('llmTemplateForm');
    if (!form) {
        return;
    }

    var titleInput = document.getElementById('llmTemplateTitle');
    var textInput = document.getElementById('llmTemplateText');
    var suggestButton = document.getElementById('llmTemplateSuggestTitle');
    var submitButton = document.getElementById('llmTemplateSubmit');
    var errorBox = document.getElementById('llmTemplateError');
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

    document.getElementById('llmTemplateModal').addEventListener('show.bs.modal', function () {
        form.reset();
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

        clearError();
        var original = submitButton.innerHTML;
        submitButton.disabled = true;
        submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Сохраняю…';

        post(saveUrl, { llmCommand: text, llmTitle: titleInput.value.trim() }).then(function () {
            window.location.reload();
        }).catch(function (error) {
            showError(error.message);
            submitButton.disabled = false;
            submitButton.innerHTML = original;
        });
    });
})();
JS);
?>
