<?php

use yii\db\Migration;

/**
 * Class m250707_091742_add_column_region_id_user_products_policy_order
 */
class m250707_091742_add_column_region_id_user_products_policy_order extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%user_product}}', 'region_id', $this->integer()->null());
        $this->addColumn('{{%policy_order}}', 'region_id', $this->integer()->null());

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%user_product}}','region_id');
        $this->dropColumn('{{%policy_order}}','region_id');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250707_091742_add_column_region_id_user_products_policy_order cannot be reverted.\n";

        return false;
    }
    */
}
