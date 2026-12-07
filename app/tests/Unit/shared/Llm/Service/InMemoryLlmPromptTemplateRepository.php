<?php

declare(strict_types=1);

namespace app\tests\Unit\shared\Llm\Service;

use app\shared\Llm\Contract\LlmPromptTemplateRepositoryInterface;

/**
 * The template table without PostgreSQL: codes, titles and texts live in a
 * property, a save overwrites the row of the same code just like the UPSERT
 * does, and a delete answers whether the row was there. The activation state
 * is kept beside the rows so a fixture written before the switch existed is
 * active, which is what the column default says.
 */
final class InMemoryLlmPromptTemplateRepository implements LlmPromptTemplateRepositoryInterface
{
    /** @var array<string, array{title: string, text: string}> code => title and text */
    public array $values = [];

    /** @var array<string, bool> code => whether the template is switched on */
    public array $active = [];

    /** @var int how many times a save was asked for */
    public int $saves = 0;

    /** @var int how many times an update was asked for */
    public int $updates = 0;

    /** @var int how many times a delete was asked for */
    public int $deletes = 0;

    /** @var int how many times a toggle was asked for */
    public int $activations = 0;

    /**
     * @param array<string, array{title: string, text: string}> $values
     */
    public function __construct(array $values = [])
    {
        $this->values = $values;
    }

    /**
     * @return array<string, array{title: string, text: string, active: bool}>
     */
    public function all(): array
    {
        $templates = [];
        foreach ($this->values as $code => $template) {
            $templates[$code] = [
                'title' => $template['title'],
                'text' => $template['text'],
                'active' => $this->active[$code] ?? true,
            ];
        }

        return $templates;
    }

    public function save(string $code, string $title, string $text, string $now): void
    {
        $this->saves++;
        $this->values[$code] = ['title' => $title, 'text' => $text];
        $this->active[$code] = true;
    }

    public function update(string $code, string $newCode, string $title, string $text, string $now): void
    {
        $this->updates++;
        $active = $this->active[$code] ?? true;
        unset($this->values[$code], $this->active[$code]);
        $this->values[$newCode] = ['title' => $title, 'text' => $text];
        $this->active[$newCode] = $active;
    }

    public function delete(string $code): bool
    {
        $this->deletes++;

        if (!isset($this->values[$code])) {
            return false;
        }

        unset($this->values[$code], $this->active[$code]);

        return true;
    }

    public function setActive(string $code, bool $active, string $now): bool
    {
        $this->activations++;

        if (!isset($this->values[$code])) {
            return false;
        }

        $this->active[$code] = $active;

        return true;
    }
}
