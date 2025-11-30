<?php

use yii\db\Migration;

class m251120_193627_create_data_vehicle extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%data_vehicle}}', [
            'id' => $this->primaryKey()->comment('Primary key'),
            'territory_id' => $this->bigInteger()->null()->comment('Territory Region id'),
            'region_id' => $this->bigInteger()->null()->comment('Region id'),
            'district_id' => $this->bigInteger()->null()->comment('District id'),

            // owner fallback fields (kept as denormalized info for quick reference)
            'owner_orgname' => $this->string(255)->comment('Owner org name'),
            'owner_pinfl_inn' => $this->string(64)->comment('Owner pinfl/inn'),

            'owner_fy' => $this->smallInteger()->comment('Owner legal type:0=person,1=legal'),

            'vehicle_gov_number' => $this->string(64)->comment('Government registration number'),
            'tech_pass_series' => $this->string(16)->comment('Tech passport series'),
            'tech_pass_number' => $this->string(16)->comment('Tech passport number'),
            'tech_pass_issue_date' => $this->date()->comment('Tech passport issue date'),

            'vehicle_model_name' => $this->string(255)->comment('Model name'),
            'vehicle_marka_id' => $this->integer()->comment('Marka id'),
            'vehicle_model_id' => $this->integer()->comment('Model id'),
            'vehicle_type_id' => $this->integer()->comment('Type id'),
            'vehicle_type_uuid' => $this->string(255)->comment('Type uuid'),

            'vehicle_issue_year' => $this->integer()->comment('Year'),
            'vehicle_body_number' => $this->string(255)->comment('Body/vin number'),
            'vehicle_engine_number' => $this->string(255)->comment('Engine number'),
            'vehicle_seats_count' => $this->integer()->defaultValue(0)->comment('Seats count'),

            'vehicle_owner_type' => $this->integer()->comment('0=person,1=legal'),
            'country' => $this->string(200)->comment('Country'),

            'created_by' => $this->bigInteger()->null(),
            'updated_by' => $this->bigInteger()->null(),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);

        // Indexes
        $this->createIndex('idx-data_vehicle-owner_pinfl_inn', '{{%data_vehicle}}', 'owner_pinfl_inn');
        $this->createIndex('idx-data_vehicle-gov', '{{%data_vehicle}}', 'vehicle_gov_number', true);
        $this->createIndex('idx-data_vehicle-tech_pass_series', '{{%data_vehicle}}', 'tech_pass_series');
        $this->createIndex('idx-data_vehicle-tech_pass_number', '{{%data_vehicle}}', 'tech_pass_number');

        // Unique partial index on gov number when present
        $this->execute("CREATE UNIQUE INDEX uq_data_vehicle_gov ON {{%data_vehicle}}(vehicle_gov_number) WHERE vehicle_gov_number IS NOT NULL;");

        if ($this->db->schema->getTableSchema('{{%user}}', true)) {
            $this->addForeignKey('fk_data_vehicle_created_by', '{{%data_vehicle}}', 'created_by', '{{%user}}', 'id', 'SET NULL', 'NO ACTION');
            $this->addForeignKey('fk_data_vehicle_updated_by', '{{%data_vehicle}}', 'updated_by', '{{%user}}', 'id', 'SET NULL', 'NO ACTION');
        }
    }

    public function safeDown()
    {
        if ($this->db->schema->getTableSchema('{{%user}}', true)) {
            $this->dropForeignKey('fk_data_vehicle_created_by', '{{%data_vehicle}}');
            $this->dropForeignKey('fk_data_vehicle_updated_by', '{{%data_vehicle}}');
        }

        $this->execute('DROP INDEX IF EXISTS uq_data_vehicle_gov');

        $this->dropIndex('idx-data_vehicle-owner_pinfl_inn', '{{%data_vehicle}}');
        $this->dropIndex('idx-data_vehicle-gov', '{{%data_vehicle}}');
        $this->dropIndex('idx-data_vehicle-tech_pass_series', '{{%data_vehicle}}');
        $this->dropIndex('idx-data_vehicle-tech_pass_number', '{{%data_vehicle}}');

        $this->dropTable('{{%data_vehicle}}');
    }
}
