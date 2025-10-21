<?php

use yii\db\Migration;
use yii\rbac\DbManager;

class m250708_130920_fix_critical_agent_security extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        /** @var DbManager $auth */
        $auth = Yii::$app->authManager;

        // =============================================
        // 1. AGENT'DAN BARCHA XAVFLI PERMISSION'LARNI O'CHIRISH
        // =============================================

        $dangerousPermissions = [
            '/user/user/create',    // ⭐ Yangi user yaratish - XAVFLI!
            '/user/user/update',    // ⭐ User update qilish - XAVFLI!
            '/user/user/delete',    // ⭐ User o'chirish - XAVFLI!
            '/user/user/view',      // ⭐ User ko'rish - XAVFLI!
            '/user/user/*',         // ⭐ Barcha user action'lar - XAVFLI!
        ];

        // Agent va accessAgent'dan xavfli permission'larni o'chirish
        $str = 'agent';
        foreach ($dangerousPermissions as $permission) {
            // agent role'idan o'chirish
            $this->delete($auth->itemChildTable, [
                'parent' => $str,
                'child' => $permission
            ]);

            // accessAgent permission'idan o'chirish
            $this->delete($auth->itemChildTable, [
                'parent' => 'accessAgent',
                'child' => $permission
            ]);

            // accessAgentsList'dan ham o'chirish
            $this->delete($auth->itemChildTable, [
                'parent' => 'accessAgentsList',
                'child' => $permission
            ]);
        }

        // =============================================
        // 2. AGENT UCHUN FAQAT XAVFSIZ PERMISSION'LAR QOLDIRISH
        // =============================================

        $time = time();

        // Yangi cheklangan agent permission
        $str1 = 'accessAgentSafe';
        $this->insert($auth->itemTable, [
            'name' => $str1,
            'type' => 2,
            'description' => 'Safe Agent Permissions - Only Policy Access',
            'rule_name' => NULL,
            'data' => NULL,
            'created_at' => $time,
            'updated_at' => $time,
        ]);

        // Agent uchun FAQAT xavfsiz permission'lar
        $safePermissions = [
            // Policy permissions - OK
            ['/policy/policy-osgo/index', 2, 'Policy OSGO List', NULL, NULL, $time, $time],
            ['/policy/policy-osgo/view', 2, 'Policy OSGO View', NULL, NULL, $time, $time],
            ['/policy/osgo/*', 2, 'OSGO Actions', NULL, NULL, $time, $time],
            ['/policy/check/*', 2, 'Policy Check', NULL, NULL, $time, $time],
            ['/payment/payment/*', 2, 'Payment Actions', NULL, NULL, $time, $time],

            // Profile permissions - OK
            ['/admin/user/profile', 2, 'User Profile', NULL, NULL, $time, $time],
            ['/admin/user/change-password', 2, 'Change Password', NULL, NULL, $time, $time],

            // Dashboard - OK
            ['/site/index', 2, 'Dashboard', NULL, NULL, $time, $time],
            ['/site/error', 2, 'Error Page', NULL, NULL, $time, $time],
            ['/site/logout', 2, 'Logout', NULL, NULL, $time, $time],
        ];

        // Safe permission'larni yaratish
        foreach ($safePermissions as $perm) {
            // Mavjudligini tekshirish
            $exists = $this->db->createCommand("SELECT COUNT(*) FROM {$auth->itemTable} WHERE name = :name")
                ->bindParam(':name', $perm[0])
                ->queryScalar();

            if (!$exists) {
                $this->insert($auth->itemTable, [
                    'name' => $perm[0],
                    'type' => $perm[1],
                    'description' => $perm[2],
                    'rule_name' => $perm[3],
                    'data' => $perm[4],
                    'created_at' => $perm[5],
                    'updated_at' => $perm[6],
                ]);
            }
        }

        // accessAgentSafe ga permission'lar berish
        $safeRoutes = [
            '/policy/policy-osgo/index',
            '/policy/policy-osgo/view',
            '/policy/osgo/*',
            '/policy/check/*',
            '/payment/payment/*',
            '/admin/user/profile',
            '/admin/user/change-password',
            '/site/index',
            '/site/error',
            '/site/logout',
        ];

        foreach ($safeRoutes as $route) {
            $exists = $this->db->createCommand("SELECT COUNT(*) FROM {$auth->itemChildTable} WHERE parent = :parent AND child = :child")
                ->bindParam(':parent', $str1)
                ->bindParam(':child', $route)
                ->queryScalar();

            if (!$exists) {
                $this->insert($auth->itemChildTable, [
                    'parent' => $str1,
                    'child' => $route,
                ]);
            }
        }

        // Agent'ga yangi safe permission berish
        $exists = $this->db->createCommand("SELECT COUNT(*) FROM {$auth->itemChildTable} WHERE parent = :parent AND child = :child")
            ->bindParam(':parent', $str)
            ->bindParam(':child', $str1)
            ->queryScalar();

        if (!$exists) {
            $this->insert($auth->itemChildTable, [
                'parent' => $str,
                'child' => $str1,
            ]);
        }

        // =============================================
        // 3. ESKI XAVFLI PERMISSION'LARNI BUTUNLAY O'CHIRISH
        // =============================================

        // accessAgentsList'dan ham user route'larni o'chirish
        $this->delete($auth->itemChildTable, [
            'parent' => 'accessAgentsList',
            'child' => '/user/user/index'
        ]);

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        /** @var DbManager $auth */
        $auth = Yii::$app->authManager;

        // Yangi permission'larni o'chirish
        $this->delete($auth->itemChildTable, ['parent' => 'accessAgentSafe']);
        $this->delete($auth->itemChildTable, ['child' => 'accessAgentSafe']);
        $this->delete($auth->itemTable, ['name' => 'accessAgentSafe']);

        // Eski xavfli permission'larni qaytarish (agar rollback kerak bo'lsa)
        $oldPermissions = [
            ['accessAgent', '/user/user/index'],
            ['accessAgent', '/user/user/view'],
            ['accessAgent', '/user/user/create'],
            ['accessAgent', '/user/user/update'],
            ['accessAgent', '/user/user/delete'],
        ];

        foreach ($oldPermissions as $perm) {
            $this->insert($auth->itemChildTable, [
                'parent' => $perm[0],
                'child' => $perm[1],
            ]);
        }

        return true;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250708_130920_fix_critical_agent_security cannot be reverted.\n";

        return false;
    }
    */
}
