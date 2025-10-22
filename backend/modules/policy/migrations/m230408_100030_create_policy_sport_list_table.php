<?php

namespace backend\modules\policy\migrations;

use yii\db\Migration;

/**
 * Handles the creation of table `{{%policy_sport_list}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%policy_sport_program}}`
 */
class m230408_100030_create_policy_sport_list_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%policy_sport_list}}', [
            'id' => $this->primaryKey(),
            'name_uz' => $this->string(),
            'name_ru' => $this->string(),
            'name_en' => $this->string(),
            'program_id' => $this->integer()->null(),
            'ins_id' => $this->integer()->null(),
            'weight' => $this->integer()->defaultValue(0),
            'status' => $this->integer()->defaultValue(1),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
        ]);

        // creates index for column `program_id`
        $this->createIndex(
            '{{%idx-policy_sport_list-program_id}}',
            '{{%policy_sport_list}}',
            'program_id'
        );

        // add foreign key for table `{{%policy_sport_program}}`
        $this->addForeignKey(
            '{{%fk-policy_sport_list-program_id}}',
            '{{%policy_sport_list}}',
            'program_id',
            '{{%policy_sport_program}}',
            'id',
            'RESTRICT'
        );

        // creates index for column `ins_id`
        $this->createIndex('{{%idx-policy_sport_list-ins_id}}', '{{%policy_sport_list}}', 'ins_id');

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // drops index for column `ins_id`
        $this->dropIndex('{{%idx-policy_sport_list-ins_id}}', '{{%policy_sport_list}}');

        // drops foreign key for table `{{%policy_sport_program}}`
        $this->dropForeignKey(
            '{{%fk-policy_sport_list-program_id}}',
            '{{%policy_sport_list}}'
        );

        // drops index for column `program_id`
        $this->dropIndex(
            '{{%idx-policy_sport_list-program_id}}',
            '{{%policy_sport_list}}'
        );

        $this->dropTable('{{%policy_sport_list}}');
    }
}
