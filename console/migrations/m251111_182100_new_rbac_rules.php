<?php

use yii\base\InvalidConfigException;
use yii\db\Migration;
use yii\rbac\DbManager;

class m251111_182100_new_rbac_rules extends Migration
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
                ['/policy/policy-osgo/export-large', 2, NULL, NULL, NULL, time(), time()],
            ]
        );
        $this->batchInsert(
            $authManager->itemChildTable,
            ['parent', 'child'],
            [
                ['accessAdmin', '/policy/policy-osgo/export-large'],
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
            '/policy/policy-osgo/export-large',
        ];

        foreach ($routes as $route) {
            $this->delete($authManager->itemChildTable, ['child' => $route]);
            $this->delete($authManager->itemTable, ['name' => $route]);
        }
    }}
