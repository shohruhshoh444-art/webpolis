<?php

namespace backend\modules\policy\migrations;

use yii\db\Migration;

/**
 * Handles the creation of table `{{%policy_accident_tariff}}`.
 */
class m230215_132335_create_policy_accident_tariff_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%policy_accident_tariff}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string(),
            'ins_id' => $this->integer()->null(),
            'value' => $this->float()->null(),
            'weight' => $this->integer()->defaultValue(0),
            'status' => $this->integer()->defaultValue(1),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        $this->batchInsert('policy_accident_tariff',
            ['name', 'value', 'weight', 'status', 'created_at', 'updated_at'],
            [
                ['NS', 1, 1, 1, time(), time()],
                ['SPORT', 1, 1, 1, time(), time()],
            ]
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%policy_accident_tariff}}');
    }
}
