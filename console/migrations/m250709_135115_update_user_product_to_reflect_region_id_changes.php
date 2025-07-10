<?php

use yii\db\Migration;

/**
 * Class m250709_135115_update_user_product_to_reflect_region_id_changes
 */
class m250709_135115_update_user_product_to_reflect_region_id_changes extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        /*
 * product_id = 1 >>> region_id = 1
    product_id = 8 >>> region_id = null
    product_id = 9 >>> region_id = 1
    product_id = 10 >>> region_id = null
*/
        $MAPPING = [
            'osgo_limited' => [
                'new' => 8,
                'old' => 9,
            ],
            ['osgo'] => [
                'new' => 1,
                'old' => 1
            ],
            ['osgo_other_limited'] => [
                'new' => null,
                'old' => 10
            ],
            ['osgo_other'] => [
                'new' => null,
                'old' => 8
            ]
        ];

        $this->update(
            'user_product',
            [
                'region_id' => 1
            ],
            ['product_id' => 1]
        );

        $this->update(
            'user_product',
            [
                'region_id' => null
            ],
            ['product_id' => 8]
        );

        $this->update(
            'user_product',
            [
                'region_id' => 1
            ],
            ['product_id' => 9]
        );

        $this->update(
            'user_product',
            [
                'region_id' => null
            ],
            ['product_id' => 10]
        );

        $this->execute("
            INSERT INTO user_product (user_id, product_id, company_id, region_id)
            SELECT user_id, product_id, company_id, 2 from user_product WHERE region_id = 1
        ");

        $this->update(
            'user_product',
            [
                'product_id' => $MAPPING['osgo_limited']['new'],
            ],
            ['product_id' => $MAPPING['osgo_other_limited']['old']]
        );

        $this->update(
            'user_product',
            [
                'product_id' => $MAPPING['osgo']['new']
            ],
            ['product_id' => $MAPPING['osgo_other']['old']]
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m250709_135115_update_user_product_to_reflect_region_id_changes cannot be reverted.\n";

        return false;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250709_135115_update_user_product_to_reflect_region_id_changes cannot be reverted.\n";

        return false;
    }
    */
}
