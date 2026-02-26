<?php

use yii\db\Migration;

class m260226_104940_add_optional_insurance_role extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $auth = Yii::$app->authManager;
        $time = time();

        if (!$auth->getPermission('/policy/gas/index')) {
            $this->insert($auth->itemTable, [
                'name' => '/policy/gas/index',
                'type' => 2,
                'description' => 'Gas index page',
                'created_at' => $time,
                'updated_at' => $time,
            ]);
        }

        if (!$auth->getRole('optional-insurance')) {
            $this->insert($auth->itemTable, [
                'name' => 'optional-insurance',
                'type' => 1,
                'description' => 'Optional Insurance Role',
                'created_at' => $time,
                'updated_at' => $time,
            ]);
        }

        $permissions = [
            '/policy/gas/index',
            '/policy/policy-osgo/index?product_type=osgop',
            '/policy/policy-travel/index',
            '/policy/policy-accident/index',
        ];

        foreach ($permissions as $permissionName) {
            $permission = $auth->getPermission($permissionName);
            $role = $auth->getRole('optional-insurance');
            
            if ($permission && $role && !$auth->hasChild($role, $permission)) {
                $this->insert($auth->itemChildTable, [
                    'parent' => 'optional-insurance',
                    'child' => $permissionName,
                ]);
            }
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $auth = Yii::$app->authManager;

        $role = $auth->getRole('optional-insurance');
        if ($role) {
            $this->delete($auth->itemChildTable, ['parent' => 'optional-insurance']);
            $this->delete($auth->itemTable, ['name' => 'optional-insurance']);
        }

        return true;
    }

}
