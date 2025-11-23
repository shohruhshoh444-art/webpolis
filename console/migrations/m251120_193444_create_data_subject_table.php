<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%data_subject}}`.
 */
class m251120_193444_create_data_subject_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%data_subject}}', [
            'id' => $this->primaryKey()->comment('Primary key'),
            'subject_type' => $this->smallInteger()->notNull()->defaultValue(0)->comment('0=person,1=legal'),

            // Legal entity
            'org_name' => $this->string(255)->comment('Organization name'),
            // Person fields
            'first_name' => $this->string(255)->comment('First name'),
            'last_name' => $this->string(255)->comment('Last name'),
            'middle_name' => $this->string(255)->comment('Middle name'),

            'pinfl_inn' => $this->string(50)->comment('PINFL/INN'),
            'pass_sery' => $this->string(50)->comment('Passport series'),
            'pass_num' => $this->string(50)->comment('Passport number'),
            'birthday' => $this->date()->comment('Birthday'),
            'pass_issued_by' => $this->string(255)->comment('Passport issued by'),
            'pass_issue_date' => $this->date()->comment('Passport issue date'),

            'license_series' => $this->string(50)->comment('License series'),
            'license_number' => $this->string(50)->comment('License number'),
            'license_issue_date' => $this->date()->comment('License issue date'),

            // Address & contact
            'region_id' => $this->string(255)->comment('Region'),
            'district_id' => $this->string(255)->comment('District'),
            'region_uuid' => $this->string(255)->comment('Region UUID'),
            'district_uuid' => $this->string(255)->comment('District UUID'),
            'address' => $this->string(255)->comment('Address'),
            'phone' => $this->string(100)->comment('Primary phone'),

            // meta
            'resident_id' => $this->integer()->comment('Resident status'),
            'gender' => $this->string(10)->defaultValue('m')->comment('Gender'),

            'created_by' => $this->bigInteger()->null()->comment('Created by user'),
            'updated_by' => $this->bigInteger()->null()->comment('Updated by user'),
            'created_at' => $this->integer()->comment('Created at'),
            'updated_at' => $this->integer()->comment('Updated at'),
        ], '');

        // Indexes for fast lookup
        $this->createIndex('idx-data_subject-pinfl_inn-unique', '{{%data_subject}}', 'pinfl_inn', true);
        $this->createIndex('idx-data_subject-birthday', '{{%data_subject}}', 'birthday');
        $this->createIndex('idx-data_subject-pass-series-number', '{{%data_subject}}', ['pass_sery', 'pass_num']);
        $this->createIndex('idx-data_subject-phone', '{{%data_subject}}', 'phone');
        $this->createIndex('idx-data_subject-org_name', '{{%data_subject}}', 'org_name');

        // Unique constraints (only enforce when value is present) - PostgreSQL: partial unique index
        $this->execute("CREATE UNIQUE INDEX uq_data_subject_pinfl_inn ON {{%data_subject}}(pinfl_inn) WHERE pinfl_inn IS NOT NULL;");

        // Foreign keys for created_by/updated_by if user table exists
        if ($this->db->schema->getTableSchema('{{%user}}', true)) {
            $this->addForeignKey('fk_data_subject_created_by', '{{%data_subject}}', 'created_by', '{{%user}}', 'id', 'SET NULL', 'NO ACTION');
            $this->addForeignKey('fk_data_subject_updated_by', '{{%data_subject}}', 'updated_by', '{{%user}}', 'id', 'SET NULL', 'NO ACTION');
        }

    }

    public function safeDown()
    {
        if ($this->db->schema->getTableSchema('{{%user}}', true)) {
            $this->dropForeignKey('fk_data_subject_created_by', '{{%data_subject}}');
            $this->dropForeignKey('fk_data_subject_updated_by', '{{%data_subject}}');
        }

        $this->execute('DROP INDEX IF EXISTS uq_data_subject_pinfl_inn');

        $this->dropIndex('idx-data_subject-pinfl_inn-unique', '{{%data_subject}}');
        $this->dropIndex('idx-data_subject-pass-series-number', '{{%data_subject}}');
        $this->dropIndex('idx-data_subject-phone', '{{%data_subject}}');
        $this->dropIndex('idx-data_subject-org_name', '{{%data_subject}}');

        $this->dropTable('{{%data_subject}}');
    }

}
