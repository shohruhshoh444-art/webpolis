<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%notification}}`.
 */
class m250808_140750_create_notification_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%notification}}', [
            'id' => $this->primaryKey(),
            'title' => $this->string(),
            'payload' => $this->text()->null(),
            'to_user_id' => $this->integer()->null(),
            'is_read' => $this->boolean()->defaultValue(false),
            'image' => $this->string(),
            'topics' => $this->string(),
            'revision_model_id' => $this->integer(),
            'from_user_id' => $this->integer()->null(),
            'created_at' => $this->timestamp(),
            'updated_at' => $this->timestamp()
        ]);

        $this->addForeignKey(
            'fk-notification-revision_model_id-user-id',
            '{{%notification}}',
            'revision_model_id',
            '{{%contest_winners}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-notification-to_user_id-user-id',
            '{{%notification}}',
            'to_user_id',
            '{{%user}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-notification-from_user_id-user-id',
            '{{%notification}}',
            'from_user_id',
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
        $this->dropTable('{{%notification}}');
    }
}
