<?php

use yii\db\Migration;

/**
 * Create policy_minikasko_tariff table for Neo Minikasko tariff DB caching.
 */
class m260403_060842_create_policy_minikasko_tariff extends Migration
{
    public function safeUp()
    {
        if ($this->db->getTableSchema('policy_minikasko_tariff') === null) {
            $this->createTable('policy_minikasko_tariff', [
                'id'             => $this->primaryKey(),
                'api_id'         => $this->integer()->null()->comment('id from Neo API tariff list'),
                'name'           => $this->string(255)->null()->comment('Tariff name, e.g. Basic'),
                'color'          => $this->string(255)->null()->comment('CSS color string from API'),
                'price'          => $this->bigInteger()->null()->comment('Premium price in UZS'),
                'liability'      => $this->bigInteger()->null()->comment('Max liability/insurance sum in UZS'),
                'description_uz' => $this->text()->null(),
                'description_ru' => $this->text()->null(),
                'description_en' => $this->text()->null(),
                'weight'         => $this->integer()->defaultValue(0),
                'status'         => $this->smallInteger()->defaultValue(1)->comment('1=active, 0=inactive'),
                'created_at'     => $this->integer()->null(),
                'updated_at'     => $this->integer()->null(),
            ]);

            $this->createIndex('idx_minikasko_tariff_api_id', 'policy_minikasko_tariff', 'api_id');
            $this->createIndex('idx_minikasko_tariff_status', 'policy_minikasko_tariff', 'status');
        }
    }

    public function safeDown()
    {
        $this->dropTable('policy_minikasko_tariff');
    }
}
