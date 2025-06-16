<?php

use yii\base\InvalidConfigException;
use yii\db\Migration;
use yii\rbac\DbManager;

class m250616_102716_new_rbac_rules_for_rent extends Migration
{


    protected function getAuthManager()
    {
        $authManager = Yii::$app->getAuthManager();
        if (!$authManager instanceof DbManager) {
            throw new InvalidConfigException('You should configure "authManager" component to use database before executing this migration.');
        }
        return $authManager;
    }

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $authManager = $this->getAuthManager();
        $this->db = $authManager->db;

        $this->batchInsert(
            $authManager->itemTable,
            ['name', 'type', 'description', 'rule_name', 'data', 'created_at', 'updated_at'],
            [
                ['/rent/index', 2, NULL, NULL, NULL, time(), time()],
                ['/rent/create', 2, NULL, NULL, NULL, time(), time()],
                ['/rent/update', 2, NULL, NULL, NULL, time(), time()],
                ['/rent/delete', 2, NULL, NULL, NULL, time(), time()],
                ['/rent/view', 2, NULL, NULL, NULL, time(), time()],
            ]
        );
        $this->batchInsert(
            $authManager->itemChildTable,
            ['parent', 'child'],
            [
                ['accessAdmin', '/rent/index'],
                ['accessAdmin', '/rent/create'],
                ['accessAdmin', '/rent/view'],
            ]
        );

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $authManager = $this->getAuthManager();
        $this->db = $authManager->db;

        $routes = [
            '/rent/index',
            '/rent/create',
            '/rent/update',
            '/rent/delete',
            '/rent/view',
        ];

        foreach ($routes as $route) {
            $this->delete($authManager->itemChildTable, ['child' => $route]);
            $this->delete($authManager->itemTable, ['name' => $route]);
        }
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250616_102716_new_rbac_rules_for_rent cannot be reverted.\n";

        return false;
    }
    */
}
