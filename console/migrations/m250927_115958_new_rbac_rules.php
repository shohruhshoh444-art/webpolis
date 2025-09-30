<?php

use yii\base\InvalidConfigException;
use yii\db\Migration;
use yii\rbac\DbManager;

/**
 * Class m250927_115958_new_rbac_rules
 */
class m250927_115958_new_rbac_rules extends Migration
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
                ['/ads/index', 2, NULL, NULL, NULL, time(), time()],
                ['/ads/create', 2, NULL, NULL, NULL, time(), time()],
                ['/ads/update', 2, NULL, NULL, NULL, time(), time()],
                ['/ads/delete', 2, NULL, NULL, NULL, time(), time()],
                ['/ads/view', 2, NULL, NULL, NULL, time(), time()],
            ]
        );
        $this->batchInsert(
            $authManager->itemChildTable,
            ['parent', 'child'],
            [
                ['accessAdmin', '/ads/index'],
                ['accessAdmin', '/ads/create'],
                ['accessAdmin', '/ads/view'],
                ['accessAdmin', '/ads/update'],
                ['accessAdmin', '/ads/delete'],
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
            '/ads/index',
            '/ads/create',
            '/ads/update',
            '/ads/delete',
            '/ads/view',
        ];

        foreach ($routes as $route) {
            $this->delete($authManager->itemChildTable, ['child' => $route]);
            $this->delete($authManager->itemTable, ['name' => $route]);
        }
    }
}