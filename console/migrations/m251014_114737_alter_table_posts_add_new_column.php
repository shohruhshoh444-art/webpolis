<?php

use yii\db\Migration;

/**
 * Class m251014_114737_alter_table_posts_add_new_column
 */
class m251014_114737_alter_table_posts_add_new_column extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%posts}}', 'send_telegram', $this->boolean()->defaultValue(false));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {

        $this->dropColumn('{{%posts}}', 'send_telegram');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m251014_114737_alter_table_posts_add_new_column cannot be reverted.\n";

        return false;
    }
    */
}
