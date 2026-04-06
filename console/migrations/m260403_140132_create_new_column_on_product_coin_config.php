<?php

use yii\db\Migration;

class m260403_140132_create_new_column_on_product_coin_config extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%product_coin_config}}', 'tariff_id', $this->integer()->null());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m260403_140132_create_new_column_on_product_coin_config cannot be reverted.\n";
        $this->dropColumn('{{%product_coin_config}}', 'tariff_id');

        return false;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260403_140132_create_new_column_on_product_coin_config cannot be reverted.\n";

        return false;
    }
    */
}
