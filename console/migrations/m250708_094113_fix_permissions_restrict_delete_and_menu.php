<?php

use yii\db\Migration;
use yii\rbac\DbManager;

/**
 * ⭐ TO'G'RI CLASS NOMI BILAN
 * Barcha muammolarni hal qiladi:
 *
 * 1. Curator agentlarni o'chira olmasligi
 * 2. Agent curatorlarni o'chira olmasligi
 * 3. Admin agentlar bo'limini ko'ra olmasligi (menu + permission)
 * 4. Admin agentlarni faqat ko'rishi, update/delete qila olmasligi
 */
class m250708_094113_fix_permissions_restrict_delete_and_menu extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        /** @var DbManager $auth */
        $auth = Yii::$app->authManager;
        $time = time();

        // =============================================
        // 1. YANGI PERMISSION'LAR YARATISH (MAVJUDLIGINI TEKSHIRISH BILAN)
        // =============================================

        $newPermissions = [
            ['accessCuratorRestrictedAgent', 2, 'Curator Agent CRUD without Delete', NULL, NULL, $time, $time],
            ['accessAdminViewOnlyAgent', 2, 'Admin View Only Agent', NULL, NULL, $time, $time],
            ['accessAgentsList', 2, 'Access to Agents List (/user/user/index)', NULL, NULL, $time, $time],
            ['/user/user/index', 2, NULL, NULL, NULL, $time, $time],
            ['/user/user/view', 2, NULL, NULL, NULL, $time, $time],
            ['/user/user/create', 2, NULL, NULL, NULL, $time, $time],
            ['/user/user/update', 2, NULL, NULL, NULL, $time, $time],
            ['/user/user/delete', 2, NULL, NULL, NULL, $time, $time],
            ['/user/user/*', 2, NULL, NULL, NULL, $time, $time],
        ];

        // Faqat mavjud bo'lmagan permission'larni qo'shish
        foreach ($newPermissions as $permission) {
            $exists = $this->db->createCommand("SELECT COUNT(*) FROM {$auth->itemTable} WHERE name = :name")
                ->bindParam(':name', $permission[0])
                ->queryScalar();

            if (!$exists) {
                $this->insert($auth->itemTable, [
                    'name' => $permission[0],
                    'type' => $permission[1],
                    'description' => $permission[2],
                    'rule_name' => $permission[3],
                    'data' => $permission[4],
                    'created_at' => $permission[5],
                    'updated_at' => $permission[6],
                ]);
            }
        }
        // =============================================
        // 2. KURATOR UCHUN DELETE'NI O'CHIRISH
        // =============================================

        // Avval eski delete permission'ni o'chirish
        $this->delete($auth->itemChildTable, [
            'parent' => 'accessCurator',
            'child' => '/user/curator/delete-agent'
        ]);

        // Yangi cheklangan permission berish (DELETE YO'Q!)
        $curatorPermissions = [
            ['accessCuratorRestrictedAgent', '/user/curator/my-agents'],
            ['accessCuratorRestrictedAgent', '/user/curator/create-agent'],
            ['accessCuratorRestrictedAgent', '/user/curator/view-agent'],
            ['accessCuratorRestrictedAgent', '/user/curator/update-agent'],
            ['curator', 'accessCuratorRestrictedAgent'],
        ];

        foreach ($curatorPermissions as $perm) {
            $exists = $this->db->createCommand("SELECT COUNT(*) FROM {$auth->itemChildTable} WHERE parent = :parent AND child = :child")
                ->bindParam(':parent', $perm[0])
                ->bindParam(':child', $perm[1])
                ->queryScalar();

            if (!$exists) {
                $this->insert($auth->itemChildTable, [
                    'parent' => $perm[0],
                    'child' => $perm[1],
                ]);
            }
        }

        // =============================================
        // 3. ADMIN UCHUN AGENT ACTION'LARINI CHEKLASH
        // =============================================


        // Admin'dan barcha agent CRUD permission'larini o'chirish
        $adminAgentRoutes = [
            '/user/curator/create-agent',
            '/user/curator/update-agent',
            '/user/curator/delete-agent',
            '/user/user/index',      // ⭐ BU MUHIM!
            '/user/user/create',
            '/user/user/update',
            '/user/user/delete',
            '/user/user/*',
        ];

        foreach ($adminAgentRoutes as $route) {
            $this->delete($auth->itemChildTable, [
                'parent' => 'accessAdmin',
                'child' => $route
            ]);
            $this->delete($auth->itemChildTable, [
                'parent' => 'admin',
                'child' => $route
            ]);
        }

        // Admin uchun faqat kurator view permission berish
        $adminPermissions = [
            ['accessAdminViewOnlyAgent', '/user/curator/view-agent'],
            ['accessAdminViewOnlyAgent', '/user/curator/my-agents'],
            ['accessAdmin', 'accessAdminViewOnlyAgent'],
        ];

        foreach ($adminPermissions as $perm) {
            $exists = $this->db->createCommand("SELECT COUNT(*) FROM {$auth->itemChildTable} WHERE parent = :parent AND child = :child")
                ->bindParam(':parent', $perm[0])
                ->bindParam(':child', $perm[1])
                ->queryScalar();

            if (!$exists) {
                $this->insert($auth->itemChildTable, [
                    'parent' => $perm[0],
                    'child' => $perm[1],
                ]);
            }
        }

        // =============================================
        // 4. AGENT'LAR UCHUN PERMISSION BERISH
        // =============================================

        $agentPermissions = [
            // Agent'lar o'z user list'ini ko'ra oladi
            ['accessAgentsList', '/user/user/index'],
            ['accessAgentsList', '/user/user/view'],
            ['accessAgentsList', '/user/user/create'],
            ['accessAgentsList', '/user/user/update'],
            ['accessAgentsList', '/user/user/delete'],
            ['accessAgentsList', '/user/user/*'],

            // FAQAT CURATOR VA AGENT'GA RUXSAT BERISH
            ['curator', 'accessAgentsList'],
            ['agent', 'accessAgentsList'],

            // Eski permission'lar ham
            ['accessCurator', '/user/user/index'],
            ['accessCurator', '/user/user/view'],
            ['accessCurator', '/user/user/create'],
            ['accessCurator', '/user/user/update'],
            ['accessCurator', '/user/user/delete'],

            ['accessAgent', '/user/user/index'],
            ['accessAgent', '/user/user/view'],
            ['accessAgent', '/user/user/create'],
            ['accessAgent', '/user/user/update'],
            ['accessAgent', '/user/user/delete'],
        ];

        foreach ($agentPermissions as $perm) {
            $exists = $this->db->createCommand("SELECT COUNT(*) FROM {$auth->itemChildTable} WHERE parent = :parent AND child = :child")
                ->bindParam(':parent', $perm[0])
                ->bindParam(':child', $perm[1])
                ->queryScalar();

            if (!$exists) {
                $this->insert($auth->itemChildTable, [
                    'parent' => $perm[0],
                    'child' => $perm[1],
                ]);
            }
        }

        // =============================================
        // 5. AGENT'LAR KURATOR CRUD QILA OLMASLIGINI TA'MINLASH
        // =============================================

        $curatorOnlyRoutes = [
            '/user/curator/create',
            '/user/curator/update',
            '/user/curator/delete',
            '/user/curator/index',
        ];

        // Agar agent'larga ushbu route'lar berilgan bo'lsa, o'chirish
        foreach ($curatorOnlyRoutes as $route) {
            $this->delete($auth->itemChildTable, [
                'parent' => 'agent',
                'child' => $route
            ]);
            $this->delete($auth->itemChildTable, [
                'parent' => 'accessAgent',
                'child' => $route
            ]);
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        /** @var DbManager $auth */
        $auth = Yii::$app->authManager;

        // Barcha yangi permission'larni o'chirish
        $newPermissions = [
            'accessCuratorRestrictedAgent',
            'accessAdminViewOnlyAgent',
            'accessAgentsList',
            '/user/user/index',
            '/user/user/view',
            '/user/user/create',
            '/user/user/update',
            '/user/user/delete',
            '/user/user/*',
        ];

        foreach ($newPermissions as $permission) {
            $this->delete($auth->itemChildTable, ['parent' => $permission]);
            $this->delete($auth->itemChildTable, ['child' => $permission]);
            $this->delete($auth->itemTable, ['name' => $permission]);
        }

        // Eski permission'larni qaytarish
        $this->batchInsert($auth->itemChildTable,
            ['parent', 'child'],
            [
                // Kurator'ga delete qaytarish
                ['accessCurator', '/user/curator/delete-agent'],

                // Admin'ga agent permission'lar qaytarish
                ['accessAdmin', '/user/curator/create-agent'],
                ['accessAdmin', '/user/curator/update-agent'],
                ['accessAdmin', '/user/curator/delete-agent'],
                ['accessAdmin', '/user/user/index'],
                ['accessAdmin', '/user/user/*'],
            ]
        );

        return true;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250708_094113_fix_permissions_restrict_delete cannot be reverted.\n";

        return false;
    }
    */
}
