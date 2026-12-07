<?php

declare(strict_types=1);

namespace app\shared\Llm\Contract;

/**
 * Storage of the prompt templates a reader saved from the AI dialog. This is
 * user content in a table of its own, not one of the tunables of the settings
 * page, so the settings form never reads or overwrites it.
 */
interface LlmPromptTemplateRepositoryInterface
{
    /**
     * Every saved template as code => title, text and whether it is active.
     *
     * @return array<string, array{title: string, text: string, active: bool}>
     */
    public function all(): array;

    /**
     * Writes one template, identified by the digest of its text. A repeat of
     * the same code only refreshes the title, the text and the timestamp; a
     * row written this way is active, because a save names a template the
     * reader wants to use.
     */
    public function save(string $code, string $title, string $text, string $now): void;

    /**
     * Rewrites one template. Its code follows the digest of its new text, so
     * an edit that changes the words moves the row rather than leaving a code
     * that no longer names it. The activation state is left as it was.
     */
    public function update(string $code, string $newCode, string $title, string $text, string $now): void;

    /**
     * Removes one template by its code. Answers whether a row was there, so a
     * repeated request of a template already gone is not an error.
     */
    public function delete(string $code): bool;

    /**
     * Turns a template on or off. Answers whether the row was there, so a
     * toggle of a template another tab has just deleted is not mistaken for a
     * write that happened.
     */
    public function setActive(string $code, bool $active, string $now): bool;
}
