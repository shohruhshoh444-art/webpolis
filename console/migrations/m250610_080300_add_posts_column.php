<?php

use backend\models\menu\MenuItems;
use yii\db\Migration;

class m250610_080300_add_posts_column extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%posts}}', 'end_date', $this->date()->null());
        $this->batchInsert(MenuItems::tableName(),
            ['menu_id', 'parent_id', 'label', 'url', 'class', 'icon', 'description', 'weight', 'status', 'created_at', 'updated_at'],
            [
                [1, NULL, 'Elonlar', '/post/view?id=32', 'fa fa-bullhorn', '', '', 1, MenuItems::STATUS_ACTIVE, time(), time()],
            ]
        );
    }
    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%posts}}', 'end_date');
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250610_080300_add_posts_column cannot be reverted.\n";

        return false;
    }
    */
}
