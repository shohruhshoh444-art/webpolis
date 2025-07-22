<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%user_company}}`.
 */
class m250722_104840_create_user_company_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%user_company}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->bigInteger(),
            'company_id' => $this->bigInteger(),
        ]);
        $this->createIndex(
            '{{%idx-user_company-user_id}}',
            '{{%user_company}}',
            'user_id'
        );

        $this->addForeignKey(
            '{{%fk-user_company-user_id}}',
            '{{%user_company}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );

        $this->createIndex(
            '{{%idx-user_company-company_id}}',
            '{{%user_company}}',
            'company_id'
        );

        $this->addForeignKey(
            '{{%fk-user_company-company_id}}',
            '{{%user_company}}',
            'company_id',
            '{{%company}}',
            'id',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%user_company}}');
    }
}
