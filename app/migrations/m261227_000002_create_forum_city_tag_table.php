<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Stores the city tags the LLM extracted from a forum section title, together
 * with the title they were extracted from. The tag pass uses the cached list
 * while the title stays the same and asks the model again only after the
 * title changes.
 */
final class m261227_000002_create_forum_city_tag_table extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('{{%forum_city_tag}}', [
            'forum_id' => $this->integer()->notNull(),
            'source_title' => $this->string(1000)->notNull(),
            'cities' => $this->json()->notNull()->defaultValue('[]'),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime()->notNull(),
            'PRIMARY KEY ([[forum_id]])',
        ]);
        $this->addForeignKey(
            'fk_forum_city_tag_forum',
            '{{%forum_city_tag}}',
            'forum_id',
            '{{%forum}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown(): void
    {
        $this->dropForeignKey('fk_forum_city_tag_forum', '{{%forum_city_tag}}');
        $this->dropTable('{{%forum_city_tag}}');
    }
}
