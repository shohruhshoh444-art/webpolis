<?php

use yii\db\Migration;

class m251120_193726_create_data_policy extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%data_policy}}', [
            'id' => $this->primaryKey(),

            'policy_series' => $this->string(10)->notNull()->comment('Policy series'),
            'policy_number' => $this->string(10)->notNull()->comment('Policy number'),

            'start_date' => $this->date()->comment('Policy start date'),
            'end_date' => $this->date()->comment('Policy end date'),

            'applicant_name' => $this->string(255)->comment('Applicant name'),
            'app_phone' => $this->string(100)->comment('Active phone number'),

            'vehicle_gov_number' => $this->string(32)->null()->comment('Government registration number'),
            'owner_pinfl_inn' => $this->string(32)->null()->comment('Owner pinfl/inn'),

            'drivers_count' => $this->integer()->defaultValue(1)->comment('Drivers count'),
            'driver_limit_id' => $this->boolean()->defaultValue(false)->comment('Drivers limited flag'),

            'region_id' => $this->bigInteger()->null()->comment('Region id'),

            'created_by' => $this->bigInteger()->null(),
            'updated_by' => $this->bigInteger()->null(),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // Indexes
        $this->createIndex('idx-data_policy-series-number', '{{%data_policy}}', ['policy_series', 'policy_number']);
        $this->createIndex('idx-data_policy-vehicle', '{{%data_policy}}', 'vehicle_gov_number');
        $this->createIndex('idx-data_policy-owner', '{{%data_policy}}', 'owner_pinfl_inn');
        $this->createIndex('idx-data_policy-app_phone', '{{%data_policy}}', 'app_phone');

        // Unique constraint on policy series+number
        $this->execute("CREATE UNIQUE INDEX uq_data_policy_series_number ON {{%data_policy}}(policy_series, policy_number);");

        if ($this->db->schema->getTableSchema('{{%user}}', true)) {
            $this->addForeignKey('fk_policy_created_by', '{{%data_policy}}', 'created_by', '{{%user}}', 'id', 'SET NULL', 'NO ACTION');
            $this->addForeignKey('fk_policy_updated_by', '{{%data_policy}}', 'updated_by', '{{%user}}', 'id', 'SET NULL', 'NO ACTION');
        }
    }

    public function safeDown()
    {
        if ($this->db->schema->getTableSchema('{{%user}}', true)) {
            $this->dropForeignKey('fk_policy_created_by', '{{%data_policy}}');
            $this->dropForeignKey('fk_policy_updated_by', '{{%data_policy}}');
        }

        $this->execute('DROP INDEX IF EXISTS uq_data_policy_series_number');

        $this->dropIndex('idx-data_policy-series-number', '{{%data_policy}}');
        $this->dropIndex('idx-data_policy-vehicle', '{{%data_policy}}');
        $this->dropIndex('idx-data_policy-owner', '{{%data_policy}}');
        $this->dropIndex('idx-data_policy-app_phone', '{{%data_policy}}');

        $this->dropTable('{{%data_policy}}');
    }
}
