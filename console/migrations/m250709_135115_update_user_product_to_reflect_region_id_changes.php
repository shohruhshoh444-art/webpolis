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
            INSERT INTO user_product (user_id, product_id, company_id, region_id, agent_percent)
            SELECT user_id, product_id, company_id, 2, agent_percent from user_product WHERE region_id = 1
        ");


        // 11 = Osgo vip
        // 12 = Osgo limited

        // 1 = ОСГО ВТС (OSAGO)
        // 8 = OSAGO (VIP - Другие регионы)
        $this->update(
            'user_product',
            ['product_id' => 11],
            ['product_id' => [1, 8]]
        );

        // 9 = OSAGO (Ограничено - г.Ташкент и Ташкентская область)
        // 10 = OSAGO (Ограничено - Другие регионы)
        $this->update(
            'user_product',
            ['product_id' => 12],
            ['product_id' => [9, 10]]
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
