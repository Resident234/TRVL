<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Gives a saved prompt template a title of its own: the board of prompts shows
 * it above the text, and the title is written by the model when the reader
 * keeps a line of the dialog. Rows saved before this column get the start of
 * their text, so no template is left without a heading.
 */
final class m261205_000001_add_title_to_llm_prompt_template_table extends Migration
{
    public function safeUp(): void
    {
        $this->addColumn(
            '{{%llm_prompt_template}}',
            'title',
            $this->string(120)->notNull()->defaultValue(''),
        );

        $this->execute(
            'UPDATE {{%llm_prompt_template}}'
            . " SET title = btrim(left(regexp_replace(text, '\\s+', ' ', 'g'), 60))"
            . " WHERE title = ''",
        );
    }

    public function safeDown(): void
    {
        $this->dropColumn('{{%llm_prompt_template}}', 'title');
    }
}
