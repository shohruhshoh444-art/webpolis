<?php

use backend\models\menu\MenuItems;
use yii\db\Migration;

/**
 * Class m250927_120913_new_menu_item
 */
class m250927_120913_new_menu_item extends Migration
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
            [1, null, 'Reklama', '/ads/index', 'fa fa-sticky-note', '', '', 0, MenuItems::STATUS_ACTIVE, time(), time()],
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m250927_120913_new_menu_item cannot be reverted.\n";

        return false;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250927_120913_new_menu_item cannot be reverted.\n";

        return false;
    }
    */
}
