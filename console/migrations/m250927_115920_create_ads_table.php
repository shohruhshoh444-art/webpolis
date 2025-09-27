<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%ads}}`.
 */
class m250927_115920_create_ads_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%ads}}', [
            'id' => $this->primaryKey(),
            'title' => $this->string(),
            'agent_id' => $this->integer(),
            'is_active' => $this->boolean()->defaultValue(true),
            'given_date' => $this->date(),
            'finish_date' => $this->date(),
        ]);

        $this->addForeignKey(
            'fk-ads-agent_id',
            '{{%ads}}',
            'agent_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-ads-agent_id', '{{%ads}}');
        $this->dropTable('{{%ads}}');
    }
}