<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%sms_otp}}`.
 */
class m250927_100441_create_sms_otp_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%sms_otp}}', [
            'id' => $this->primaryKey(),
            'phone' => $this->string()->notNull(),
            'code' => $this->string()->notNull(),
            'status' => $this->smallInteger()->defaultValue(0),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%sms_otp}}');
    }
}