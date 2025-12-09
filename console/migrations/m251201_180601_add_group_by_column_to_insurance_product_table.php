<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%insurance_product}}`.
 */
class m251201_180601_add_group_by_column_to_insurance_product_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%insurance_product}}', 'group_by', $this->string(50)->after('weight'));

        // AUTO
        $this->update('{{%insurance_product}}', ['group_by' => 'auto'], ['slug' => 'osgo']);
        $this->update('{{%insurance_product}}', ['group_by' => 'auto'], ['slug' => 'kasko']);
        $this->update('{{%insurance_product}}', ['group_by' => 'auto'], ['slug' => 'osgop']);
        $this->update('{{%insurance_product}}', ['group_by' => 'auto'], ['slug' => 'osgor']);
        $this->update('{{%insurance_product}}', ['group_by' => 'auto'], ['slug' => 'gas']);

        // Sayohat
        $this->update('{{%insurance_product}}', ['group_by' => 'travel'], ['slug' => 'travel']);

        // Sog'liq
        $this->update('{{%insurance_product}}', ['group_by' => 'health'], ['slug' => 'accident']);
        $this->update('{{%insurance_product}}', ['group_by' => 'health'], ['slug' => 'sport']);

        $row_data = [
            ['Document', 'document', 1, 'Document', 'Document', 'bx bxs-car-crash fs-1', '/themes/v1/assets/image/kasko-logo.svg', null, '/policy/document/form',  300, 1, time(), time()],
        ];

        $this->batchInsert(
            'insurance_product',
            ['title', 'slug', 'is_online', 'subtitle', 'summary',  'icon', 'image', 'meta_title', 'calc_link', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );
        // Index
        $this->createIndex('idx-insurance_product-group_by', '{{%insurance_product}}', 'group_by');
    }

    public function safeDown()
    {
        $this->dropIndex('idx-insurance_product-group_by', '{{%insurance_product}}');
        $this->dropColumn('{{%insurance_product}}', 'group_by');
    }
}
