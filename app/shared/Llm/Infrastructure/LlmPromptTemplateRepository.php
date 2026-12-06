<?php

declare(strict_types=1);

namespace app\shared\Llm\Infrastructure;

use app\shared\Llm\Contract\LlmPromptTemplateRepositoryInterface;
use PDO;
use yii\db\Connection;

/**
 * PostgreSQL storage of the prompt templates of the AI dialog.
 */
final class LlmPromptTemplateRepository implements LlmPromptTemplateRepositoryInterface
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return array<string, array{title: string, text: string}>
     */
    public function all(): array
    {
        $rows = $this->db
            ->createCommand('SELECT code, title, text FROM {{%llm_prompt_template}} ORDER BY code')
            ->queryAll(PDO::FETCH_ASSOC);

        $templates = [];
        foreach ($rows as $row) {
            $templates[(string)$row['code']] = [
                'title' => (string)$row['title'],
                'text' => (string)$row['text'],
            ];
        }

        return $templates;
    }

    public function save(string $code, string $title, string $text, string $now): void
    {
        $this->db
            ->createCommand(
                'INSERT INTO {{%llm_prompt_template}} (code, title, text, created_at, updated_at)'
                . ' VALUES (:code, :title, :text, :now, :now)'
                . ' ON CONFLICT (code) DO UPDATE'
                . ' SET title = EXCLUDED.title, text = EXCLUDED.text, updated_at = EXCLUDED.updated_at',
            )
            ->bindValues([
                ':code' => $code,
                ':title' => $title,
                ':text' => $text,
                ':now' => $now,
            ])
            ->execute();
    }

    public function update(string $code, string $newCode, string $title, string $text, string $now): void
    {
        $this->db
            ->createCommand(
                'UPDATE {{%llm_prompt_template}}'
                . ' SET code = :newCode, title = :title, text = :text, updated_at = :now'
                . ' WHERE code = :code',
            )
            ->bindValues([
                ':code' => $code,
                ':newCode' => $newCode,
                ':title' => $title,
                ':text' => $text,
                ':now' => $now,
            ])
            ->execute();
    }

    public function delete(string $code): bool
    {
        return $this->db
            ->createCommand('DELETE FROM {{%llm_prompt_template}} WHERE code = :code')
            ->bindValue(':code', $code)
            ->execute() > 0;
    }
}
