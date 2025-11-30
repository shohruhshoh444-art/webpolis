<?php

use yii\db\Migration;

class m251122_130933_create_region_prefix_map extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%region_prefix_map}}', [
            'id' => $this->primaryKey(),
            'region_id' => $this->integer()->notNull(),
            'territory_id' => $this->integer()->notNull(),
            'prefix' => $this->integer()->notNull(),
        ]);

        $this->createIndex('idx_prefix_unique', '{{%region_prefix_map}}', 'prefix', true);

        $map = [
            10 => [1 => [1,2,3,4,5,6,7,8,9]],
            11 => [2 => [10,11,12,13,14,15,16,17,18,19]],
            12 => [11 => [20,21,22,23,24]],
            13 => [5 => [25,26,27,28,29]],
            14 => [10 => [30,31,32,33,34,35,36,37,38,39]],
            15 => [13 => [40,41,42,43,44,45,46,47,48,49]],
            16 => [9 => [50,51,52,53,54,55,56,57,58,59]],
            17 => [3 => [60,61,62,63,64,65,66,67,68,69]],
            18 => [6 => [70,71,72,73,74]],
            19 => [12 => [75,76,77,78,79]],
            20 => [4 => [80,81,82,83,84]],
            21 => [8 => [85,86,87,88,89]],
            22 => [14 => [90,91,92,93,94]],
            23 => [7 => [95,96,97,98,99]],
        ];

        foreach ($map as $region_id => $list) {
            foreach ($list as $territory_id => $prefixes) {
                foreach ($prefixes as $p) {
                    $this->insert('{{%region_prefix_map}}', [
                        'region_id' => $region_id,
                        'territory_id' => $territory_id,
                        'prefix' => $p
                    ]);
                }
            }
        }
    }

    public function safeDown()
    {
        $this->dropTable('{{%region_prefix_map}}');
    }
}
