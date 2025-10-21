<?php

namespace backend\modules\policy\migrations;

use yii\db\Migration;

/**
 * Handles the creation of table `{{%handbook_oked}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%user}}`
 * - `{{%user}}`
 */
class m231103_115511_create_handbook_oked_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%handbook_oked}}', [
            'id' => $this->primaryKey(),
            'ins_id' => $this->bigInteger()->null(),
            'name_uz' => $this->string()->null(),
            'name_ru' => $this->string()->null(),
            'name_en' => $this->string()->null(),
            'weight' => $this->integer()->defaultValue(0),
            'status' => $this->integer()->defaultValue(1),
            'created_by' => $this->bigInteger()->null(),
            'updated_by' => $this->bigInteger()->null(),
            'created_at' => $this->dateTime()->null(),
            'updated_at' => $this->dateTime()->null(),
        ]);

        // creates index for column `created_by`
        $this->createIndex(
            '{{%idx-handbook_oked-created_by}}',
            '{{%handbook_oked}}',
            'created_by'
        );

        // add foreign key for table `{{%user}}`
        $this->addForeignKey(
            '{{%fk-handbook_oked-created_by}}',
            '{{%handbook_oked}}',
            'created_by',
            '{{%user}}',
            'id',
            'CASCADE'
        );

        // creates index for column `updated_by`
        $this->createIndex(
            '{{%idx-handbook_oked-updated_by}}',
            '{{%handbook_oked}}',
            'updated_by'
        );

        // add foreign key for table `{{%user}}`
        $this->addForeignKey(
            '{{%fk-handbook_oked-updated_by}}',
            '{{%handbook_oked}}',
            'updated_by',
            '{{%user}}',
            'id',
            'CASCADE'
        );

        $this->addColumn('{{%policy_osgo}}', 'org_okonx', $this->string()->null());
        $this->addColumn('{{%policy_osgo}}', 'org_okonx_coef', $this->decimal(10,3)->null());
        $this->addColumn('{{%policy_osgo}}', 'org_annual_salary', $this->decimal(20,3)->null());

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%policy_osgo}}', 'org_okonx');
        $this->dropColumn('{{%policy_osgo}}', 'org_okonx_coef');
        $this->dropColumn('{{%policy_osgo}}', 'org_annual_salary');

        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey(
            '{{%fk-handbook_oked-created_by}}',
            '{{%handbook_oked}}'
        );

        // drops index for column `created_by`
        $this->dropIndex(
            '{{%idx-handbook_oked-created_by}}',
            '{{%handbook_oked}}'
        );

        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey(
            '{{%fk-handbook_oked-updated_by}}',
            '{{%handbook_oked}}'
        );

        // drops index for column `updated_by`
        $this->dropIndex(
            '{{%idx-handbook_oked-updated_by}}',
            '{{%handbook_oked}}'
        );

        $this->dropTable('{{%handbook_oked}}');
    }
}
