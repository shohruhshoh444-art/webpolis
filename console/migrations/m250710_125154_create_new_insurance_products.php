<?php

use yii\db\Migration;

/**
 * Class m250710_125154_create_new_insurance_products
 */
class m250710_125154_create_new_insurance_products extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $row_data = [
            ['OSAGO (VIP)', 'OSAGO (VIP)', 'osgo', 0, null, '', 'bx bxs-car-crash fs-1', null, 'OSAGO', null,  -190, 1, time(), time()],

            ['OSAGO (Ограничено)', 'OSAGO (Ограничено)', 'osgo_limit', 0, null, '', 'bx bxs-car-crash fs-1', null, 'OSAGO', null,  -180, 1, time(), time()],
        ];

        $this->batchInsert(
            'insurance_product',
            ['title', 'subtitle', 'slug', 'is_online', 'summary', 'description', 'icon', 'image', 'meta_title', 'calc_link', 'weight', 'status', 'created_at', 'updated_at'],
            $row_data
        );


    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->delete('insurance_product', ['slug'=> ['osgo', 'osgo_limit']]);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250710_125154_create_new_insurance_products cannot be reverted.\n";

        return false;
    }
    */
}
