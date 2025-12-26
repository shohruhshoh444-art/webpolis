<?php

use yii\db\Migration;

/**
 * Database-based atomic counter for import jobs
 * FileCache parallel queue workerlar bilan ishlamaydi,
 * shuning uchun database ishlatamiz
 */
class m251225_180000_create_import_counter_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%import_counter}}', [
            'id' => $this->primaryKey(),
            'post_id' => $this->integer()->notNull(),
            'counter_type' => $this->string(20)->notNull(), // 'job' yoki 'item'
            'value' => $this->integer()->notNull()->defaultValue(0),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // Unique constraint for atomic upsert
        $this->createIndex(
            'idx_import_counter_unique',
            '{{%import_counter}}',
            ['post_id', 'counter_type'],
            true
        );

        // Index for cleanup
        $this->createIndex(
            'idx_import_counter_post_id',
            '{{%import_counter}}',
            'post_id'
        );
    }

    public function safeDown()
    {
        $this->dropTable('{{%import_counter}}');
    }
}