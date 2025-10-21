<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%rent}}`.
 */
class m250613_122242_create_rent_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%rent}}', [
            'id' => $this->primaryKey(),
            'item_name' => $this->string(255)->null(),
            'item_price' => $this->integer()->null(),
            'due_date' => $this->date()->null(),
            'given_date' => $this->date()->null(),
            'to_user_id' => $this->integer()->null(),
            'from_user_id' => $this->integer()->null()
        ]);

        $this->addForeignKey(
            'fk-rent-from_user-to-user_id',
            '{{%rent}}',
            'from_user_id',
            '{{%user}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-rent-to_user-to-user_id',
            '{{%rent}}',
            'to_user_id',
            '{{%user}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%rent}}');
        $this->dropForeignKey('fk-rent-from_user-to-user_id', '{{%rent}}');
        $this->dropForeignKey('fk-rent-to_user-to-user_id', '{{%rent}}');
    }
}
