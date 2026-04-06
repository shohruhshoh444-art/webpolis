<?php

use yii\db\Migration;

/**
 * Add product_code, product_name_uzb, product_name_rus columns to policy_accident_tariff
 * Create policy_minikasko_tariff table for Neo Minikasko tariff caching
 */
class m260403_053000_add_product_columns_to_policy_accident_tariff extends Migration
{
    public function safeUp()
    {
        // --- Part 1: Add columns to policy_accident_tariff ---
        $tableSchema = $this->db->getTableSchema('policy_accident_tariff');

        if ($tableSchema !== null && !isset($tableSchema->columns['product_code'])) {
            $this->addColumn('policy_accident_tariff', 'product_code', $this->string(100)->null()->after('name'));
        }
        if ($tableSchema !== null && !isset($tableSchema->columns['product_name_uzb'])) {
            $this->addColumn('policy_accident_tariff', 'product_name_uzb', $this->string(255)->null()->after('product_code'));
        }
        if ($tableSchema !== null && !isset($tableSchema->columns['product_name_rus'])) {
            $this->addColumn('policy_accident_tariff', 'product_name_rus', $this->string(255)->null()->after('product_name_uzb'));
        }

        // Copy existing `name` values (which contained product_code) into product_code
        $this->execute("UPDATE policy_accident_tariff SET product_code = name WHERE product_code IS NULL AND name IS NOT NULL");

        // --- Part 2: Create policy_minikasko_tariff table ---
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
        // Drop minikasko tariff table
        $this->dropTable('policy_minikasko_tariff');

        // Remove accident tariff columns
        $tableSchema = $this->db->getTableSchema('policy_accident_tariff');
        if ($tableSchema !== null && isset($tableSchema->columns['product_name_rus'])) {
            $this->dropColumn('policy_accident_tariff', 'product_name_rus');
        }
        if ($tableSchema !== null && isset($tableSchema->columns['product_name_uzb'])) {
            $this->dropColumn('policy_accident_tariff', 'product_name_uzb');
        }
        if ($tableSchema !== null && isset($tableSchema->columns['product_code'])) {
            $this->dropColumn('policy_accident_tariff', 'product_code');
        }
    }
}
