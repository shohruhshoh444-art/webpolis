<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%product_coin_config}}`.
 * Global configuration for coin rewards per product/company/region.
 */
class m251231_173500_create_product_coin_config_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%product_coin_config}}', [
            'id' => $this->primaryKey(),
            'product_id' => $this->integer()->notNull()->comment('Insurance product ID'),
            'company_id' => $this->integer()->null()->comment('Company ID (null = global for all companies)'),
            'region_id' => $this->integer()->null()->comment('Region ID (null = global for all regions)'),
            'vehicle_type_id' => $this->integer()->notNull(),
            'coin_amount' => $this->integer()->notNull()->defaultValue(0)->comment('Coins awarded for this product sale'),
            'is_active' => $this->boolean()->notNull()->defaultValue(true)->comment('Whether this config is active'),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);

        // Add indexes
        $this->createIndex(
            'idx-product_coin_config-product_id',
            '{{%product_coin_config}}',
            'product_id'
        );

        $this->createIndex(
            'idx-product_coin_config-company_id',
            '{{%product_coin_config}}',
            'company_id'
        );

        $this->createIndex(
            'idx-product_coin_config-region_id',
            '{{%product_coin_config}}',
            'region_id'
        );

        $this->createIndex(
            'idx-product_coin_config-is_active',
            '{{%product_coin_config}}',
            'is_active'
        );

        // Unique constraint for product+company+region combination
        $this->createIndex(
            'uk-product_coin_config-product_company_region',
            '{{%product_coin_config}}',
            ['product_id', 'company_id', 'region_id'],
            true // unique
        );

        // Add foreign keys
        $this->addForeignKey(
            'fk-product_coin_config-product_id',
            '{{%product_coin_config}}',
            'product_id',
            '{{%insurance_product}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-product_coin_config-company_id',
            '{{%product_coin_config}}',
            'company_id',
            '{{%company}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-product_coin_config-region_id',
            '{{%product_coin_config}}',
            'region_id',
            '{{%handbook_fond_region}}',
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
        $this->dropForeignKey('fk-product_coin_config-region_id', '{{%product_coin_config}}');
        $this->dropForeignKey('fk-product_coin_config-company_id', '{{%product_coin_config}}');
        $this->dropForeignKey('fk-product_coin_config-product_id', '{{%product_coin_config}}');
        $this->dropIndex('uk-product_coin_config-product_company_region', '{{%product_coin_config}}');
        $this->dropIndex('idx-product_coin_config-is_active', '{{%product_coin_config}}');
        $this->dropIndex('idx-product_coin_config-region_id', '{{%product_coin_config}}');
        $this->dropIndex('idx-product_coin_config-company_id', '{{%product_coin_config}}');
        $this->dropIndex('idx-product_coin_config-product_id', '{{%product_coin_config}}');
        $this->dropTable('{{%product_coin_config}}');
    }
}
