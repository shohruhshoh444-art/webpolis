<?php

use yii\db\Migration;

/**
 * Class m260420_110000_create_dummy_users_for_roles
 */
class m260420_110000_create_dummy_users_for_roles extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $auth = Yii::$app->authManager;
        $time = time();

        $usersData = [
            ['username' => 'administrator-1', 'role' => 'administrator', 'permissions' => ['accessAdmin', 'accessDashboard']],
            ['username' => 'administrator-2', 'role' => 'administrator', 'permissions' => ['accessAdmin', 'accessDashboard']],
            ['username' => 'curator-1', 'role' => 'curator', 'permissions' => ['accessCurator', 'accessDashboard']],
            ['username' => 'curator-2', 'role' => 'curator', 'permissions' => ['accessCurator', 'accessDashboard']],
            ['username' => 'callsenter-1', 'role' => 'callsenter', 'permissions' => ['crm_agent',]],
            ['username' => 'callsenter-2', 'role' => 'callsenter', 'permissions' => ['crm_agent',]],
            ['username' => 'marketing-1', 'role' => 'marketing', 'permissions' => ['accessMarketing', 'accessDashboard']],
            ['username' => 'marketing-2', 'role' => 'marketing', 'permissions' => ['accessMarketing', 'accessDashboard']],
            ['username' => 'agent-1', 'role' => 'agent', 'permissions' => ['accessAgent']],
            ['username' => 'agent-2', 'role' => 'agent', 'permissions' => ['accessAgent']],
        ];

        // Ensure roles and permissions exist and are linked
        foreach ($usersData as $ud) {
            $roleName = $ud['role'];
            $permissions = $ud['permissions'];

            // 1. Create role if NOT exists
            $role = $auth->getRole($roleName);
            if (!$role) {
                $role = $auth->createRole($roleName);
                $role->description = 'Role ' . ucfirst($roleName);
                $auth->add($role);
            }

            foreach ($permissions as $itemName) {
                // 2. Fetch permission or role if exists
                $item = $auth->getPermission($itemName) ?: $auth->getRole($itemName);
                
                if (!$item) {
                    $item = $auth->createPermission($itemName);
                    $item->description = 'Permission ' . $itemName;
                    $auth->add($item);
                }

                // 3. Link permission/role to role if NOT linked
                if (!$auth->hasChild($role, $item)) {
                    $auth->addChild($role, $item);
                }
            }
        }

        // Insert users and assign them roles
        $index = 10;
        foreach ($usersData as $ud) {
            $username = $ud['username'];
            $roleName = $ud['role'];
            $phone = '9980000000' . $index++; // dummy unique phone
            
            $this->insert('{{%user}}', [
                'username' => $username,
                'auth_key' => Yii::$app->security->generateRandomString(),
                'password_hash' => Yii::$app->security->generatePasswordHash($username . '4321'),
                'email' => $username . '@webpolis.uz',
                'phone' => $phone,
                'first_name' => ucfirst($roleName),
                'last_name' => 'User',
                'status' => 10,
                'created_at' => $time,
                'updated_at' => $time,
            ]);

            $userId = $this->db->getLastInsertID();

            // Assign role to user
            $role = $auth->getRole($roleName);
            if ($role) {
                try {
                    $auth->assign($role, $userId);
                } catch (\Exception $e) {
                    $this->insert('{{%auth_assignment}}', [
                        'item_name' => $roleName,
                        'user_id' => (string) $userId,
                        'created_at' => $time,
                    ]);
                }
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $usernames = [
            'administrator-1', 'administrator-2',
            'curator-1', 'curator-2',
            'callsenter-1', 'callsenter-2',
            'marketing-1', 'marketing-2',
            'agent-1', 'agent-2',
        ];

        // Find users
        $userIds = $this->db->createCommand(
            "SELECT id FROM {{%user}} WHERE username IN ('" . implode("', '", $usernames) . "')"
        )->queryColumn();

        if (!empty($userIds)) {
            $this->delete('{{%auth_assignment}}', ['user_id' => $userIds]);
            $this->delete('{{%user}}', ['id' => $userIds]);
        }
        
        // Roles and permissions themselves are NOT deleted in down() because 
        // existing production logic might be relying on newly created ones.
    }
}
