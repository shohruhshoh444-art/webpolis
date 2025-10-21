<?php

use yii\db\Migration;
use backend\models\menu\MenuItems;

/**
 * Class m250731_111827_new_menu_item_report
 */
class m250731_111827_new_menu_item_report extends Migration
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
            [1, null, 'Hisobotlar', '#', 'fa fa-calculator', '', '', 0, MenuItems::STATUS_ACTIVE, time(), time()],
        ]);
        $lastId = $this->db->getLastInsertID();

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
            [1, $lastId, 'Aktivlik', '/policy/agent-performance/index', '', '', '', 0, MenuItems::STATUS_ACTIVE, time(), time()],

            [1, $lastId, 'Hisobot', '/policy/report/agent', '', '', '', 0, MenuItems::STATUS_ACTIVE, time(), time()],
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m250731_111827_new_menu_item_report cannot be reverted.\n";

        return false;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250731_111827_new_menu_item_report cannot be reverted.\n";

        return false;
    }
    */
}
