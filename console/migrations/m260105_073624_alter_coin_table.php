<?php

use yii\db\Migration;

class m260105_073624_alter_coin_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%product_coin_config}}', 'period_id', $this->integer()->null());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%product_coin_config}}', 'period_id');

        return true;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260105_073624_alter_coin_table cannot be reverted.\n";

        return false;
    }
    */
}
