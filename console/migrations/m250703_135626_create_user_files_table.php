<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%user_files}}`.
 */
class m250703_135626_create_user_files_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%user_files}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'file_name' => $this->string()->notNull(),
            'file_path' => $this->string()->notNull(),
            'uploaded_at' => $this->timestamp()->defaultExpression('CURRENT_TIMESTAMP'),
        ]);

        $this->createIndex(
            '{{%idx-user_files-user_id}}',
            '{{%user_files}}',
            'user_id'
        );

        $this->addForeignKey(
            '{{%fk-user_files-user_id}}',
            '{{%user_files}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey(
            '{{%fk-user_files-user_id}}',
            '{{%user_files}}'
        );

        $this->dropIndex(
            '{{%idx-user_files-user_id}}',
            '{{%user_files}}'
        );

        $this->dropTable('{{%user_files}}');
    }
}
