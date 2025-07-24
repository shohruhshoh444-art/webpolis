<?php

use backend\models\menu\MenuItems;
use yii\db\Migration;

class m250724_104017_add_menu_items extends Migration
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
            [4, null, 'Mening sovrinlarim', '/agent/dashboard/my-prizes', 'bx bx-trophy', '','', 0, MenuItems::STATUS_ACTIVE, time(), time()],
            [4, null, 'Konkurslar', '/agent/dashboard/contests', 'bx bx-award', '','', 0, MenuItems::STATUS_ACTIVE, time(), time()],
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Qo'shilgan menu itemlarni o'chirish
        $this->delete(MenuItems::tableName(), [
            'url' => ['/agent/dashboard/my-prizes', '/agent/dashboard/contests'],
            'menu_id' => 4
        ]);

        return true;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250724_104017_add_menu_items cannot be reverted.\n";

        return false;
    }
    */
}
