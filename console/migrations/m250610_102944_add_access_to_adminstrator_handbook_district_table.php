<?php

use yii\base\InvalidConfigException;
use yii\db\Migration;
use yii\rbac\DbManager;

//class m250610_102944_add_access_to_adminstrator_handbook_district_table extends Migration
//{
//    /**
//     * @return DbManager
//     */
//    protected function getAuthManager()
//    {
//        $authManager = Yii::$app->getAuthManager();
//        if (!$authManager instanceof DbManager) {
//            throw new InvalidConfigException('You should configure "authManager" component to use database before executing this migration.');
//        }
//        return $authManager;
//    }
//    /**
//     * {@inheritdoc}
//     */
//    public function safeUp()
//    {
//        $authManager = $this->getAuthManager();
//        $this->db = $authManager->db;
//
//        $this->batchInsert($authManager->itemTable,
//            ['name', 'type', 'description', 'rule_name', 'data', 'created_at', 'updated_at'],
//            [
//                ['/user/user/get-handbook-district', 2, NULL, NULL, NULL, time(), time()],
//
//
//            ]
//        );
//
//        $this->batchInsert($authManager->itemChildTable,
//            ['parent', 'child'],
//            [
//                ['accessAdmin', '/user/user/get-handbook-district'],
//            ]
//        );
//    }
//
//    /**
//     * {@inheritdoc}
//     */
//    public function safeDown()
//    {
//        $authManager = $this->getAuthManager(); // TODO after first migrate/redo enable this rows
//        $this->db = $authManager->db;
//
//        $this->delete($authManager->itemChildTable, ['parent' => 'accessAdmin', 'child' => '/user/user/index',]);
//        $this->delete($authManager->itemChildTable, ['parent' => 'accessAdmin', 'child' => '/user/user/view',]);
//        $this->delete($authManager->itemChildTable, ['parent' => 'accessAdmin', 'child' => '/user/user/create',]);
//
//        $this->delete($authManager->itemTable, ['name' => '/user/user/index',]);
//        $this->delete($authManager->itemTable, ['name' => '/user/user/view',]);
//        $this->delete($authManager->itemTable, ['name' => '/user/user/create',]);
//    }
//
//    /*
//    // Use up()/down() to run migration code without a transaction.
//    public function up()
//    {
//
//    }
//
//    public function down()
//    {
//        echo "m250610_102944_add_access_to_adminstrator_handbook_district_table cannot be reverted.\n";
//
//        return false;
//    }
//    */
//}
