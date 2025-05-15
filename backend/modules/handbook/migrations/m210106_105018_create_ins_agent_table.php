<?php

namespace backend\modules\handbook\migrations;

use yii\db\Migration;

/**
 * Handles the creation of table `{{%ins_agent}}`.
 */
class m210106_105018_create_ins_agent_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%ins_agent}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->bigInteger()->null(),
            'login' => $this->string()->null(),
            'division_id' => $this->bigInteger()->null(),
            'division_name' => $this->string()->null(),
            'phone' => $this->string()->null(),
            'promo_code' => $this->string()->null(),
            'promo_count' => $this->integer()->defaultValue(0),
            'promo_code_tr' => $this->string()->null(),
            'promo_count_tr' => $this->integer()->defaultValue(0),
            'token' => $this->string()->null(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ]);

        $this->createTable('{{%ins_agent_log}}', [
            'id' => $this->primaryKey(),
            'ins_agent_id' => $this->bigInteger()->null(),
            'device_id' => $this->string(),
            'model_name' => $this->string(),
            'location' => $this->string(),
            'ip_address' => $this->string(),
            'ip_host' => $this->string(),
            'policy_series' => $this->string(),
            'policy_number' => $this->string(),
            'created_at' => $this->dateTime(),
        ]);

        // creates index for column `ins_agent_id`
        $this->createIndex(
            '{{%idx-ins_agent_log-ins_agent_id}}',
            '{{%ins_agent_log}}',
            'ins_agent_id'
        );

        // add foreign key for table `{{%ins_agent}}`
        $this->addForeignKey(
            '{{%fk-ins_agent_log-ins_agent_id}}',
            '{{%ins_agent_log}}',
            'ins_agent_id',
            '{{%ins_agent}}',
            'id',
            'CASCADE'
        );

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // drops foreign key for table `{{%ins_agent}}`
        $this->dropForeignKey(
            '{{%fk-ins_agent_log-ins_agent_id}}',
            '{{%ins_agent_log}}'
        );

        // drops index for column `ins_agent_id`
        $this->dropIndex(
            '{{%idx-ins_agent_log-ins_agent_id}}',
            '{{%ins_agent_log}}'
        );

        $this->dropTable('{{%ins_agent}}');
    }
}
