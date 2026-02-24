<?php

use yii\db\Migration;

class m260222_114027_new_menu_item extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $adminMenuId = $this->db->createCommand("SELECT id FROM menus WHERE key = 'admin_menu' LIMIT 1")->queryScalar();

        // ---- Menu Items ----
        $this->batchInsert('menu_items', [
            'menu_id', 'parent_id', 'label', 'url', 'class', 'icon', 'description', 'weight', 'status', 'created_at', 'updated_at',
        ], [
            // CRM Agentlar ro'yxati (admin uchun)
            [$adminMenuId, null, 'CRM Agentlar', '/user/crm-agent/index', 'fa fa-headset', '', '', 141, 1, time(), time()],
            // CRM Statuslar sozlamalari (admin uchun)
            [$adminMenuId, null, 'CRM Statuslar', '/user/crm-status/index', 'fa fa-tags', '', '', 142, 1, time(), time()],
            // CRM Monitor - admin ko'rinishi
            [$adminMenuId, null, 'CRM Monitor', '/user/crm-monitor/index', 'fa fa-tachometer', '', '', 143, 1, time(), time()],
        ]);

        // ---- RBAC: CRM Agent routes under accessAdmin ----
        $time = time();
        $crmRoutes = [
            '/user/crm-agent/index',
            '/user/crm-agent/create',
            '/user/crm-agent/view',
            '/user/crm-agent/update',
            '/user/crm-agent/get-handbook-district',
            '/user/crm-agent/*',
            '/user/crm-status/index',
            '/user/crm-status/create',
            '/user/crm-status/update',
            '/user/crm-status/delete',
            '/user/crm-status/*',
            '/user/crm-monitor/index',
            '/user/crm-monitor/agent',
            '/user/crm-monitor/*',
        ];

        // Insert routes into auth_item (type=2 means permission/route)
        $routeRows = [];
        foreach ($crmRoutes as $route) {
            $routeRows[] = [$route, 2, null, null, null, $time, $time];
        }
        $this->batchInsert('auth_item', ['name', 'type', 'description', 'rule_name', 'data', 'created_at', 'updated_at'], $routeRows);

        // Assign all routes to accessAdmin
        $childRows = [];
        foreach ($crmRoutes as $route) {
            $childRows[] = ['accessAdmin', $route];
        }
        $this->batchInsert('auth_item_child', ['parent', 'child'], $childRows);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->delete('menu_items', ['url' => '/user/crm-agent/index']);
        $this->delete('menu_items', ['url' => '/user/crm-status/index']);
        $this->delete('menu_items', ['url' => '/user/crm-monitor/index']);

        $routes = [
            '/user/crm-agent/index', '/user/crm-agent/create', '/user/crm-agent/view',
            '/user/crm-agent/update', '/user/crm-agent/get-handbook-district', '/user/crm-agent/*',
            '/user/crm-status/index', '/user/crm-status/create', '/user/crm-status/update',
            '/user/crm-status/delete', '/user/crm-status/*',
            '/user/crm-monitor/index', '/user/crm-monitor/agent', '/user/crm-monitor/*',
        ];
        $this->delete('auth_item_child', ['child' => $routes]);
        $this->delete('auth_item', ['name' => $routes]);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260222_114027_new_menu_item cannot be reverted.\n";

        return false;
    }
    */
}
