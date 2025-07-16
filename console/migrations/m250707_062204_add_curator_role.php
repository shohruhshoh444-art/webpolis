<?php

use yii\db\Migration;
use yii\rbac\DbManager; // Import qo'shing
class m250707_062204_add_curator_role extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        /** @var DbManager $auth */
        $auth = Yii::$app->authManager;
        $time = time();

        // 1. Permissions yaratish
        $this->batchInsert($auth->itemTable,
            ['name', 'type', 'description', 'rule_name', 'data', 'created_at', 'updated_at'],
            [
                ['accessCurator', 2, 'Permission Curator', NULL, NULL, $time, $time],
                ['curator', 1, 'Role Curator', NULL, NULL, $time, $time],
            ]
        );

        // 2. KURATOR UCHUN route'lar
        $curatorRoutes = [
            ['/user/curator/my-agents', 2, NULL, NULL, NULL, $time, $time],
            ['/user/curator/create-agent', 2, NULL, NULL, NULL, $time, $time],
            ['/user/curator/view-agent', 2, NULL, NULL, NULL, $time, $time],
            ['/user/curator/update-agent', 2, NULL, NULL, NULL, $time, $time],
            ['/user/curator/delete-agent', 2, NULL, NULL, NULL, $time, $time],
            ['/user/curator/get-handbook-district', 2, NULL, NULL, NULL, $time, $time], // ⭐ BU QATOR QO'SHILDI
            ['/user/curator/*', 2, NULL, NULL, NULL, $time, $time],
        ];

        // 3. ADMIN UCHUN kurator route'lari (QOLDI!)
        $adminCuratorRoutes = [
            ['/user/curator/index', 2, NULL, NULL, NULL, $time, $time],
            ['/user/curator/create', 2, NULL, NULL, NULL, $time, $time],
            ['/user/curator/update', 2, NULL, NULL, NULL, $time, $time],
            ['/user/curator/view', 2, NULL, NULL, NULL, $time, $time],
            ['/user/curator/delete', 2, NULL, NULL, NULL, $time, $time],
        ];

        // Route'larni qo'shish
        $this->batchInsert($auth->itemTable,
            ['name', 'type', 'description', 'rule_name', 'data', 'created_at', 'updated_at'],
            array_merge($curatorRoutes, $adminCuratorRoutes)
        );


        // 4. Kurator permissions
        $this->batchInsert($auth->itemChildTable,
            ['parent', 'child'],
            [
                // Kurator route'lari
                ['accessCurator', '/user/curator/my-agents'],
                ['accessCurator', '/user/curator/create-agent'],
                ['accessCurator', '/user/curator/view-agent'],
                ['accessCurator', '/user/curator/update-agent'],
                ['accessCurator', '/user/curator/delete-agent'],
                ['accessCurator', '/user/curator/*'],

                ['accessCurator', '/user/curator/get-handbook-district'],

                // Mavjud permissions
                ['accessCurator', '/policy/policy-osgo/index'],
                ['accessCurator', '/policy/policy-osgo/view'],
                ['accessCurator', '/policy/report/index'],
                ['accessCurator', '/policy/report/agent'],
                ['accessCurator', '/payment/payment/*'],
                ['accessCurator', '/policy/check/*'],
                ['accessCurator', '/policy/osgo/*'],

                // Role assignment
                ['curator', 'accessCurator'],
                ['curator', 'accessDashboard'],
            ]
        );

        // 5. Admin permissions (ENDI ISHLAYDI!)
        $this->batchInsert($auth->itemChildTable,
            ['parent', 'child'],
            [
                ['accessAdmin', '/user/curator/index'],
                ['accessAdmin', '/user/curator/create'],
                ['accessAdmin', '/user/curator/update'],
                ['accessAdmin', '/user/curator/view'],
                ['accessAdmin', '/user/curator/delete'],
            ]
        );
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        /** @var DbManager $auth */
        $auth = Yii::$app->authManager;

        $this->delete($auth->itemChildTable, ['parent' => 'curator']);
        $this->delete($auth->itemChildTable, ['parent' => 'accessCurator']);
        $this->delete($auth->itemChildTable, ['child' => ['like', '/user/curator/%']]);
        $this->delete($auth->itemTable, ['name' => 'curator']);
        $this->delete($auth->itemTable, ['name' => 'accessCurator']);
        $this->delete($auth->itemTable, ['name' => ['like', '/user/curator/%']]);

        return true;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250707_062204_add_curator_role cannot be reverted.\n";

        return false;
    }
    */
}
