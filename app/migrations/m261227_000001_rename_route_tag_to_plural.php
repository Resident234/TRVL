<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * The route tag of the forum title pass is plural: rename the already stored
 * "маршрут" row so its forum links survive the rule change.
 */
final class m261227_000001_rename_route_tag_to_plural extends Migration
{
    public function safeUp(): void
    {
        $this->update(
            '{{%tag}}',
            ['name' => 'маршруты', 'updated_at' => gmdate('Y-m-d H:i:s')],
            ['name' => 'маршрут'],
        );
    }

    public function safeDown(): void
    {
        $this->update(
            '{{%tag}}',
            ['name' => 'маршрут', 'updated_at' => gmdate('Y-m-d H:i:s')],
            ['name' => 'маршруты'],
        );
    }
}
