<?php

use yii\db\Migration;

class m250707_071319_add_curator_menus extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Kuratorlar menu item qo'shish (Administrator uchun)
        $this->insert('menu_items', [
            'menu_id' => $this->db->createCommand("SELECT id FROM menus WHERE key = 'admin_menu' LIMIT 1")->queryScalar(),
            'parent_id' => null,
            'label' => 'Kuratorlar',
            'url' => '/user/curator/index',
            'class' => 'fa fa-users',
            'weight' => 140,
            'status' => 1,
            'created_at' => time(),
            'updated_at' => time(),
            'page_name' => null  // ⭐ 'kuratorlar' DAN null GA O'ZGARTIRDIK
        ]);

        // Mening Agentlarim menu item qo'shish (Kurator uchun)
        $this->insert('menu_items', [
            'menu_id' => $this->db->createCommand("SELECT id FROM menus WHERE key = 'admin_menu' LIMIT 1")->queryScalar(),
            'parent_id' => null,
            'label' => 'Mening Agentlarim',
            'url' => '/user/curator/my-agents',
            'class' => 'fa fa-user-tie',
            'weight' => 150,
            'status' => 1,
            'created_at' => time(),
            'updated_at' => time(),
            'page_name' => null  // ⭐ 'mening-agentlarim' DAN null GA O'ZGARTIRDIK
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->delete('menu_items', ['url' => '/user/curator/index']);
        $this->delete('menu_items', ['url' => '/user/curator/my-agents']);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250707_071319_add_curator_menus cannot be reverted.\n";

        return false;
    }
    */
}
