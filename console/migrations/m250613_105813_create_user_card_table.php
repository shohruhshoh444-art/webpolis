<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%user_card}}`.
 */
class m250613_105813_create_user_card_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%user_card}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull()->comment('User ID'),
            'card_number' => $this->string(16)->notNull()->comment('16 honalik karta raqami'),
            'card_name' => $this->string(255)->comment('Karta nomi'),
            'created_at' => $this->integer()->comment('Yaratilgan vaqt'),
            'updated_at' => $this->integer()->comment('Yangilangan vaqt'),
        ]);

        // Foreign key
        $this->addForeignKey(
            'fk-user_card-user_id',
            '{{%user_card}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );

        // Unique constraint
        $this->createIndex(
            'idx-user_card-card_number-unique',
            '{{%user_card}}',
            'card_number',
            true
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-user_card-user_id', '{{%user_card}}');
        $this->dropIndex('idx-user_card-card_number-unique', '{{%user_card}}');
        $this->dropTable('{{%user_card}}');
    }
}
