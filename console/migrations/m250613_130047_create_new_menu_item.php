<?php

use yii\db\Migration;
use backend\models\menu\MenuItems;

class m250613_130047_create_new_menu_item extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->batchInsert(MenuItems::tableName(), [
            'menu_id',
            'parent_id',
            'label',
            'url',
            'class',
            'icon',
            'description',
            'weight',
            'status',
            'created_at',
            'updated_at',
        ], [
            [1, null, 'Ijara', '/rent', 'fa fa-file-contract', '','', 0, MenuItems::STATUS_ACTIVE, time(), time()],
            // add more rows here if you want
        ]);

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m250613_130047_create_new_menu_item cannot be reverted.\n";

        return false;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250613_130047_create_new_menu_item cannot be reverted.\n";

        return false;
    }
    */
}
