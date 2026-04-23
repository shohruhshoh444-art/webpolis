<?php

use backend\models\menu\MenuItems;
use yii\db\Migration;

class m260421_085300_add_minikasko_menu_item extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->insert(MenuItems::tableName(), [
            'menu_id' => 1,
            'parent_id' => 120,
            'label' => 'Minikasko',
            'url' => '/policy/minikasko/index',
            'class' => 'fa fa-circle-o',
            'icon' => '',
            'description' => 'Minikasko polislari ro\'yxati',
            'weight' => -90,
            'status' => MenuItems::STATUS_ACTIVE,
            'created_at' => time(),
            'updated_at' => time(),
        ]);

        /** @var \yii\rbac\DbManager $auth */
        $auth = Yii::$app->authManager;
        $time = time();

        $routes = [
            ['/policy/minikasko/index', 'Minikasko List'],
            ['/policy/minikasko/view', 'Minikasko View'],
            ['/policy/minikasko/create', 'Minikasko Create'],
            ['/policy/minikasko/export-large', 'Minikasko Export'],
        ];

        foreach ($routes as $routeData) {
            $routeName = $routeData[0];
            $routeDescription = $routeData[1];

            // Check if permission already exists
            $exists = (new \yii\db\Query())
                ->from($auth->itemTable)
                ->where(['name' => $routeName])
                ->exists();

            if (!$exists) {
                $this->insert($auth->itemTable, [
                    'name' => $routeName,
                    'type' => 2, // Permission
                    'description' => $routeDescription,
                    'created_at' => $time,
                    'updated_at' => $time,
                ]);
            }

            // Assign to accessAdmin
            $childExists = (new \yii\db\Query())
                ->from($auth->itemChildTable)
                ->where(['parent' => 'accessAdmin', 'child' => $routeName])
                ->exists();

            if (!$childExists) {
                $this->insert($auth->itemChildTable, [
                    'parent' => 'accessAdmin',
                    'child' => $routeName,
                ]);
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        /** @var \yii\rbac\DbManager $auth */
        $auth = Yii::$app->authManager;

        $routes = [
            '/policy/minikasko/index',
            '/policy/minikasko/view',
            '/policy/minikasko/create',
            '/policy/minikasko/update',
            '/policy/minikasko/delete',
            '/policy/minikasko/export-large',
            '/policy/minikasko/*',
        ];

        foreach ($routes as $route) {
            $this->delete($auth->itemChildTable, ['child' => $route]);
            $this->delete($auth->itemTable, ['name' => $route]);
        }

        $this->delete(MenuItems::tableName(), ['url' => '/policy/minikasko/index']);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260421_085300_add_minikasko_menu_item cannot be reverted.\n";

        return false;
    }
    */
}
