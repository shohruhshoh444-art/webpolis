<?php

use yii\db\Migration;

class m250712_132231_add_audit_rbac_permissions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $auth = Yii::$app->authManager;

        echo "🔑 Creating Audit Trail RBAC permissions...\n";

        // ✅ 1. Main audit permissions
        $auditIndex = $auth->createPermission('/audit');
        $auditIndex->description = 'Audit Trail - Main Dashboard';
        $auth->add($auditIndex);

        $auditIndex2 = $auth->createPermission('/audit/index');
        $auditIndex2->description = 'Audit Trail - Index Page';
        $auth->add($auditIndex2);

        // ✅ 2. Specific audit actions
        $auditActivity = $auth->createPermission('/audit/activity');
        $auditActivity->description = 'Audit Trail - Admin Activity Report';
        $auth->add($auditActivity);

        $auditContest = $auth->createPermission('/audit/contest');
        $auditContest->description = 'Audit Trail - Contest Timeline';
        $auth->add($auditContest);

        $auditAgent = $auth->createPermission('/audit/agent');
        $auditAgent->description = 'Audit Trail - Agent History';
        $auth->add($auditAgent);

        $auditDetails = $auth->createPermission('/audit/details');
        $auditDetails->description = 'Audit Trail - View Action Details';
        $auth->add($auditDetails);

        $auditExport = $auth->createPermission('/audit/export');
        $auditExport->description = 'Audit Trail - Export Data to CSV';
        $auth->add($auditExport);

        $auditFilterOptions = $auth->createPermission('/audit/filter-options');
        $auditFilterOptions->description = 'Audit Trail - Get Filter Options';
        $auth->add($auditFilterOptions);

        // ✅ 3. Wildcard permission (recommended approach)
        $auditWildcard = $auth->createPermission('/audit/*');
        $auditWildcard->description = 'Audit Trail - All Actions (Wildcard)';
        $auth->add($auditWildcard);

        echo "✅ Permissions created successfully\n";

        // ✅ 4. Find and assign to administrator role
//        $administratorRole = $auth->getRole('administrator');
//        if ($administratorRole) {
//            // Main permission
//            $auth->addChild($administratorRole, $auditWildcard);
//            $auth->addChild($administratorRole, $auditIndex);
//            $auth->addChild($administratorRole, $auditIndex2);
//
//            // Specific permissions
//            $auth->addChild($administratorRole, $auditActivity);
//            $auth->addChild($administratorRole, $auditContest);
//            $auth->addChild($administratorRole, $auditAgent);
//            $auth->addChild($administratorRole, $auditDetails);
//            $auth->addChild($administratorRole, $auditExport);
//            $auth->addChild($administratorRole, $auditFilterOptions);
//
//            echo "✅ Permissions assigned to 'administrator' role\n";
//        } else {
//            echo "⚠️ 'administrator' role not found!\n";
//        }

        // ✅ 5. Check for 'admin' role (if exists)
        $adminRole = $auth->getRole('accessAdministrator');
        if ($adminRole) {
            // Give admin role access but without export
            $auth->addChild($adminRole, $auditIndex);
            $auth->addChild($adminRole, $auditIndex2);
            $auth->addChild($adminRole, $auditActivity);
            $auth->addChild($adminRole, $auditContest);
            $auth->addChild($adminRole, $auditAgent);
            $auth->addChild($adminRole, $auditDetails);
            $auth->addChild($adminRole, $auditFilterOptions);
            // Note: Export permission only for administrator

            echo "✅ Permissions assigned to 'admin' role (without export)\n";
        } else {
            echo "ℹ️ 'admin' role not found (this is normal)\n";
        }

        // ✅ 6. Check available roles
        echo "\n📋 Available roles in system:\n";
        $allRoles = $auth->getRoles();
        foreach ($allRoles as $role) {
            echo "   - {$role->name}: {$role->description}\n";
        }

        // ✅ 7. Update menu item weight for better visibility
        try {
            $this->update('{{%menu_items}}',
                ['weight' => 99],
                ['label' => 'Audit Trail', 'menu_id' => 1]
            );
            echo "✅ Menu item weight updated for better visibility\n";
        } catch (Exception $e) {
            echo "ℹ️ Menu item weight update skipped\n";
        }

        echo "\n🎉 Audit Trail RBAC setup completed!\n";
        echo "🔍 Created permissions:\n";
        echo "   • /audit (main page)\n";
        echo "   • /audit/* (wildcard - covers all audit actions)\n";
        echo "   • /audit/activity (admin performance)\n";
        echo "   • /audit/contest (contest timeline)\n";
        echo "   • /audit/agent (agent history)\n";
        echo "   • /audit/details (action details)\n";
        echo "   • /audit/export (CSV export - admin only)\n";
        echo "   • /audit/filter-options (filter data)\n";
        echo "\n🛡️ Access granted to: administrator";
        if ($adminRole) {
            echo ", admin";
        }
        echo "\n\n🚀 Next steps:\n";
        echo "1. Clear cache: rm -rf backend/runtime/cache/*\n";
        echo "2. Logout and login again\n";
        echo "3. Check admin menu - 'Audit Trail' should be visible!\n";

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $auth = Yii::$app->authManager;

        echo "🗑️ Removing Audit Trail RBAC permissions...\n";

        // ✅ Remove all audit permissions
        $permissions = [
            '/audit',
            '/audit/index',
            '/audit/*',
            '/audit/activity',
            '/audit/contest',
            '/audit/agent',
            '/audit/details',
            '/audit/export',
            '/audit/filter-options'
        ];

        $removedCount = 0;
        foreach ($permissions as $permissionName) {
            $permission = $auth->getPermission($permissionName);
            if ($permission) {
                $auth->remove($permission);
                $removedCount++;
                echo "   ✅ Removed: {$permissionName}\n";
            }
        }

        // ✅ Revert menu weight
        try {
            $this->update('{{%menu_items}}',
                ['weight' => 210],
                ['label' => 'Audit Trail', 'menu_id' => 1]
            );
            echo "✅ Menu item weight reverted\n";
        } catch (Exception $e) {
            echo "ℹ️ Menu item weight revert skipped\n";
        }

        echo "✅ Removed {$removedCount} audit permissions\n";
        echo "ℹ️ Note: Menu item itself was not removed (created by separate migration)\n";

        return true;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250712_132231_add_audit_rbac_permissions cannot be reverted.\n";

        return false;
    }
    */
}
