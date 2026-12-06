<?php

declare(strict_types=1);

namespace app\tests\Unit\shared\Llm\Service;

use app\shared\Llm\Contract\LlmPromptTemplateRepositoryInterface;

/**
 * The template table without PostgreSQL: codes, titles and texts live in a
 * property, a save overwrites the row of the same code just like the UPSERT
 * does, and a delete answers whether the row was there.
 */
final class InMemoryLlmPromptTemplateRepository implements LlmPromptTemplateRepositoryInterface
{
    /** @var array<string, array{title: string, text: string}> code => title and text */
    public array $values = [];

    /** @var int how many times a save was asked for */
    public int $saves = 0;

    /** @var int how many times an update was asked for */
    public int $updates = 0;

    /** @var int how many times a delete was asked for */
    public int $deletes = 0;

    /**
     * @param array<string, array{title: string, text: string}> $values
     */
    public function __construct(array $values = [])
    {
        $this->values = $values;
    }

    /**
     * @return array<string, array{title: string, text: string}>
     */
    public function all(): array
    {
        return $this->values;
    }

    public function save(string $code, string $title, string $text, string $now): void
    {
        $this->saves++;
        $this->values[$code] = ['title' => $title, 'text' => $text];
    }

    public function update(string $code, string $newCode, string $title, string $text, string $now): void
    {
        $this->updates++;
        unset($this->values[$code]);
        $this->values[$newCode] = ['title' => $title, 'text' => $text];
    }

    public function delete(string $code): bool
    {
        $this->deletes++;

        if (!isset($this->values[$code])) {
            return false;
        }

        unset($this->values[$code]);

        return true;
    }
}
