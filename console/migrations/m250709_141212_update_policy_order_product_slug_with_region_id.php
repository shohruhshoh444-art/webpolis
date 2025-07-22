<?php

use yii\db\Migration;

/**
 * Class m250709_141212_update_policy_order_product_slug_with_region_id
 */
class m250709_141212_update_policy_order_product_slug_with_region_id extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->update(
            'policy_order',
            [
                'type' => 'osgo'
            ],
            ['type' => ['osgo_other', 'osgo_vts']]
        );

        $this->update(
            'policy_order',
            [
                'type' => 'osgo_limit'
            ],
            ['type' => ['osgo_limit_city', 'osgo_limit_other']]
        );

        $this->execute("
            UPDATE policy_order
            SET region_id = osgo.region_id
            FROM policy_osgo osgo
            WHERE policy_order.revision_id = osgo.id
            AND policy_order.revision_model = 'PolicyOsgo';
        ");
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m250709_141212_update_policy_order_product_slug_with_region_id cannot be reverted.\n";

        return false;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250709_141212_update_policy_order_product_slug_with_region_id cannot be reverted.\n";

        return false;
    }
    */
}
