<?php

use yii\db\Migration;

/**
 * Class m250828_143653_alter_table_post
 */
class m250828_143653_alter_table_post extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        $this->addColumn('{{%posts}}', 'send_sms', $this->boolean()->defaultValue(false));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%posts}}', 'send_sms');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250828_143653_alter_table_post cannot be reverted.\n";

        return false;
    }
    */
}
