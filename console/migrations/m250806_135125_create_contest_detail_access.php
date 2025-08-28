<?php

use backend\models\menu\MenuItems;
use yii\base\InvalidConfigException;
use yii\db\Migration;
use yii\rbac\DbManager;

class m250806_135125_create_contest_detail_access extends Migration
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

        // Auth items (permissions) qo'shish
        $this->batchInsert(
            $authManager->itemTable,
            ['name', 'type', 'description', 'rule_name', 'data', 'created_at', 'updated_at'],
            [
                ['/agent/dashboard/contest-detail', 2, 'Konkurs tafsilotlari', NULL, NULL, time(), time()],
            ]
        );

        // Parent-child relationships qo'shish (agent role uchun)
        $this->batchInsert($authManager->itemChildTable, ['parent', 'child'], [
            ['agent', '/agent/dashboard/contest-detail'],
        ]);

        // Agar admin uchun ham kerak bo'lsa
        $this->batchInsert($authManager->itemChildTable, ['parent', 'child'], [
            ['accessAdmin', '/agent/dashboard/contest-detail'],
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $authManager = $this->getAuthManager();
        $this->db = $authManager->db;

        // Parent-child relationships o'chirish
        $this->delete($authManager->itemChildTable, ['parent' => 'agent', 'child' => '/agent/dashboard/contest-detail']);

        $this->delete($authManager->itemChildTable, ['parent' => 'accessAdmin', 'child' => '/agent/dashboard/contest-detail']);

        // Auth items o'chirish
        $this->delete($authManager->itemTable, ['name' => '/agent/dashboard/contest-detail']);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250806_135125_create_contest_detail_access cannot be reverted.\n";

        return false;
    }
    */
}
