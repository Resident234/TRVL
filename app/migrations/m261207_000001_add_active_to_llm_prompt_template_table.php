<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Lets a saved prompt template be switched off without deleting it. An
 * inactive template stays on the board of prompts with its text and title,
 * but the dialog of the AI stops counting its line as already saved, so the
 * reader can keep the same words again and turn the row back on. Rows saved
 * before this column are active, because they were in use until now.
 */
final class m261207_000001_add_active_to_llm_prompt_template_table extends Migration
{
    public function safeUp(): void
    {
        $this->addColumn(
            '{{%llm_prompt_template}}',
            'is_active',
            $this->boolean()->notNull()->defaultValue(true),
        );
    }

    public function safeDown(): void
    {
        $this->dropColumn('{{%llm_prompt_template}}', 'is_active');
    }
}
