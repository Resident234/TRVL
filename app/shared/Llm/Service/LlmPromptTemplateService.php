<?php

declare(strict_types=1);

namespace app\shared\Llm\Service;

use app\shared\Llm\Contract\LlmPromptTemplateRepositoryInterface;
use InvalidArgumentException;

/**
 * The prompt templates a reader keeps from the dialog of the AI. They live in
 * their own table, apart from the tunables and from the two prompts edited on
 * the settings page: the latter are the configuration of the model, these are
 * the text the reader wants to reuse.
 *
 * The code is a digest of the text, so keeping the same words twice finds the
 * same row. The prefix is kept from the time templates were rows of the
 * settings table, so the migration could move them without changing a code.
 *
 * A template can be switched off without deleting it. It stays on the board
 * with its title and text, but the dialog stops treating those words as
 * already kept; keeping them again switches the row back on.
 */
final class LlmPromptTemplateService
{
    public const PROMPT_TEMPLATE_PREFIX = 'llmPromptTemplate_';
    public const PROMPT_TEMPLATE_MAX_CHARS = 4000;
    public const PROMPT_TEMPLATE_TITLE_MAX_CHARS = 120;

    /** How much of the text a template without a model-written title borrows. */
    private const FALLBACK_TITLE_CHARS = 60;

    public function __construct(
        private readonly LlmPromptTemplateRepositoryInterface $repository,
    ) {
    }

    public static function promptTemplateCode(string $text): string
    {
        return self::PROMPT_TEMPLATE_PREFIX . md5(trim($text));
    }

    /**
     * Whether the string is the code of a template: the prefix and the digest
     * of the text, nothing else. A delete refuses anything of another shape
     * before the code reaches the table.
     */
    public static function isPromptTemplateCode(string $code): bool
    {
        return preg_match(
            '/^' . preg_quote(self::PROMPT_TEMPLATE_PREFIX, '/') . '[a-f0-9]{32}$/',
            $code,
        ) === 1;
    }

    /**
     * The templates already saved, active and inactive alike, as code => title,
     * text and whether the template is switched on. The board of prompts shows
     * both, because a switched-off template is still the reader's text.
     *
     * @return array<string, array{title: string, text: string, active: bool}>
     */
    public function promptTemplates(): array
    {
        return $this->repository->all();
    }

    /**
     * The texts of the active templates, for the dialog that only needs to know
     * whether a line is already kept. A switched-off template does not count:
     * the reader can keep the same words again, which turns that row back on
     * instead of writing a second one under the same code.
     *
     * @return string[]
     */
    public function promptTemplateTexts(): array
    {
        $texts = [];
        foreach ($this->repository->all() as $template) {
            if ($template['active']) {
                $texts[] = $template['text'];
            }
        }

        return $texts;
    }

    public function hasPromptTemplate(string $text): bool
    {
        return isset($this->repository->all()[self::promptTemplateCode($text)]);
    }

    /**
     * Stores the text of a dialog line as a prompt template if it is not
     * there yet. A repeat answers with the same code and writes nothing.
     * A line whose template was switched off turns that row back on, because
     * keeping the text again is the reader asking for it in the dialog.
     *
     * The title comes from the model; when it is missing or empty, the start of
     * the text stands in, so a template is never saved without a heading.
     *
     * @return array{code: string, title: string, text: string, created: bool, reactivated: bool}
     */
    public function savePromptTemplate(string $text, string $title = ''): array
    {
        $normalized = trim($text);
        if ($normalized === '' || mb_strlen($normalized) > self::PROMPT_TEMPLATE_MAX_CHARS) {
            throw new InvalidArgumentException(
                'Шаблон промта не может быть пустым или длиннее '
                . self::PROMPT_TEMPLATE_MAX_CHARS . ' знаков.',
            );
        }

        $code = self::promptTemplateCode($normalized);
        $existing = $this->repository->all()[$code] ?? null;
        $created = $existing === null;
        $reactivated = false;
        $now = gmdate('Y-m-d H:i:s');
        if ($created) {
            $title = self::normalizeTitle($title, $normalized);
            $this->repository->save($code, $title, $normalized, $now);
        } elseif (!$existing['active']) {
            $this->repository->setActive($code, true, $now);
            $reactivated = true;
        }

        return [
            'code' => $code,
            'title' => $existing['title'] ?? $title,
            'text' => $normalized,
            'created' => $created,
            'reactivated' => $reactivated,
        ];
    }

    /**
     * Rewrites one saved template. The title and the text are the reader's;
     * the code follows the text, because it is the digest of it. A text that
     * already belongs to another template is refused rather than merged, so
     * no row loses its own title behind the reader's back.
     *
     * @return array{code: string, title: string, text: string}
     */
    public function updatePromptTemplate(string $code, string $text, string $title = ''): array
    {
        if (!self::isPromptTemplateCode($code)) {
            throw new InvalidArgumentException('Код шаблона неверен.');
        }

        $normalized = trim($text);
        if ($normalized === '' || mb_strlen($normalized) > self::PROMPT_TEMPLATE_MAX_CHARS) {
            throw new InvalidArgumentException(
                'Шаблон промта не может быть пустым или длиннее '
                . self::PROMPT_TEMPLATE_MAX_CHARS . ' знаков.',
            );
        }

        $templates = $this->repository->all();
        if (!isset($templates[$code])) {
            throw new InvalidArgumentException('Шаблон не найден.');
        }

        $newCode = self::promptTemplateCode($normalized);
        if ($newCode !== $code && isset($templates[$newCode])) {
            throw new InvalidArgumentException('Такой текст уже сохранён в другом шаблоне.');
        }

        $title = self::normalizeTitle($title, $normalized);
        $this->repository->update($code, $newCode, $title, $normalized, gmdate('Y-m-d H:i:s'));

        return [
            'code' => $newCode,
            'title' => $title,
            'text' => $normalized,
        ];
    }

    /**
     * Deletes one saved template by its code. A code of another shape is
     * refused before it reaches the table; a template that is already gone is
     * not an error, so two open tabs can both ask for the same deletion.
     */
    public function deletePromptTemplate(string $code): bool
    {
        if (!self::isPromptTemplateCode($code)) {
            throw new InvalidArgumentException('Код шаблона неверен.');
        }

        return $this->repository->delete($code);
    }

    /**
     * Turns one saved template on or off without touching its title or text.
     * A code of another shape is refused before it reaches the table, and a
     * template already gone answers false, so the board does not paint a state
     * that no row carries.
     */
    public function setPromptTemplateActive(string $code, bool $active): bool
    {
        if (!self::isPromptTemplateCode($code)) {
            throw new InvalidArgumentException('Код шаблона неверен.');
        }

        return $this->repository->setActive($code, $active, gmdate('Y-m-d H:i:s'));
    }

    /**
     * One line, no markdown and no surrounding quotes, no longer than the
     * column. An empty title borrows the opening words of the template.
     */
    public static function normalizeTitle(string $title, string $text): string
    {
        $title = trim((string)preg_replace('/\s+/u', ' ', $title));
        $title = trim((string)preg_replace('/^[\s"\'`«»“”„]+|[\s"\'`«»“”„]+$/u', '', $title));

        if ($title === '') {
            $title = trim((string)preg_replace('/\s+/u', ' ', $text));
            if (mb_strlen($title) > self::FALLBACK_TITLE_CHARS) {
                $title = mb_substr($title, 0, self::FALLBACK_TITLE_CHARS - 1) . '…';
            }
        }

        return mb_substr($title, 0, self::PROMPT_TEMPLATE_TITLE_MAX_CHARS);
    }
}
