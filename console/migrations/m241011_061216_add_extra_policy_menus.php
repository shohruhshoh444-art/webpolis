<?php

use backend\models\menu\MenuItems;
use backend\modules\policy\models\PolicyAccident;
use yii\base\InvalidConfigException;
use yii\db\Migration;
use yii\rbac\DbManager;

/**
 * Class m241011_061216_add_extra_policy_menus
 */
class m241011_061216_add_extra_policy_menus extends Migration
{

    /**
     * @throws yii\base\InvalidConfigException
     * @return DbManager
     */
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
        $this->batchInsert(MenuItems::tableName(),
            ['menu_id', 'parent_id', 'label', 'url', 'class', 'icon', 'description', 'weight', 'status', 'created_at', 'updated_at'],
            [
                [1, NULL, 'Report', '/policy/report/index', 'fa fa-calculator', '', '', 151, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, NULL, 'Agentlar kesimida hisobot', '/policy/report/agent', 'fa fa-calculator', '', '', 155, MenuItems::STATUS_INACTIVE, time(), time()],

                [1, 120, 'Osgor', '/policy/policy-osgo/index?product_type=osgor', 'fa fa-circle-o', '', '', -99, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 120, 'Osgop', '/policy/policy-osgo/index?product_type=osgop', 'fa fa-circle-o', '', '', -98, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 120, 'Sayohat', '/policy/policy-travel/index', 'fa fa-circle-o', '', '', -97, MenuItems::STATUS_INACTIVE, time(), time()],
                [1, 120, 'Sport', '/policy/policy-accident/index?type='. PolicyAccident::TYPE_SPORT, 'fa fa-circle-o', '', '', -96, MenuItems::STATUS_INACTIVE, time(), time()],
            ]);

        $authManager = $this->getAuthManager();
        $this->db = $authManager->db;

        $this->batchInsert($authManager->itemTable,
            ['name', 'type', 'description', 'rule_name', 'data', 'created_at', 'updated_at'],
            [
                ['agent', 1, 'Role Agent', NULL, NULL, time(), time()],
                ['subagent', 1, 'Role Subagent', NULL, NULL, time(), time()],
                ['/policy/report/index', 2, NULL, NULL, NULL, time(), time()],
                ['/policy/report/agent', 2, NULL, NULL, NULL, time(), time()],
                ['/payment/payment/*', 2, NULL, NULL, NULL, time(), time()],
                ['/policy/osgo/*', 2, NULL, NULL, NULL, time(), time()],
                ['/policy/check/*', 2, NULL, NULL, NULL, time(), time()],
                ['/policy/policy-osgo/index?product_type=osgor', 2, NULL, NULL, NULL, time(), time()],
                ['/policy/policy-osgo/index?product_type=osgop', 2, NULL, NULL, NULL, time(), time()],
                ['/policy/policy-travel/index', 2, NULL, NULL, NULL, time(), time()],
                ['/policy/policy-accident/index?type='. PolicyAccident::TYPE_SPORT, 2, NULL, NULL, NULL, time(), time()],
            ]
        );

        $this->batchInsert($authManager->itemChildTable,
            ['parent', 'child'],
            [
                ['agent', '/payment/payment/*'],
                ['agent', '/policy/osgo/*'],
                ['agent', '/policy/check/*'],
                ['agent', '/policy/report/index'],
                ['agent', '/policy/report/agent'],
                ['accessAdmin', '/payment/payment/*'],
                ['accessAdmin', '/policy/check/*'],
                ['accessAdmin', '/policy/osgo/*'],
                ['accessAdmin', '/policy/report/agent'],
                ['accessAdmin', '/policy/report/index'],
                ['accessAdmin', '/policy/policy-osgo/index?product_type=osgor'],
                ['accessAdmin', '/policy/policy-osgo/index?product_type=osgop'],
                ['accessAdmin', '/policy/policy-travel/index'],
                ['accessAdmin', '/policy/policy-accident/index?type='. PolicyAccident::TYPE_SPORT],

                ['agent', 'accessDashboard'],
//                ['agent', '/user/user/index'],
//                ['agent', '/user/user/view'],
//                ['agent', '/user/user/create'],
//                ['agent', '/user/user/update'],
            ]
        );
    }

    /**
     * {@inheritdoc}
     * @throws InvalidConfigException
     */
    public function safeDown()
    {
        $authManager = $this->getAuthManager();
        $this->db = $authManager->db;

        $this->delete($authManager->itemChildTable,['parent' => 'accessAdmin','child' => '/policy/policy-accident/index?type='. PolicyAccident::TYPE_SPORT]);
        $this->delete($authManager->itemChildTable,['parent' => 'accessAdmin','child' => '/policy/policy-travel/index']);
        $this->delete($authManager->itemChildTable,['parent' => 'accessAdmin','child' => '/policy/policy-osgo/index?product_type=osgop']);
        $this->delete($authManager->itemChildTable,['parent' => 'accessAdmin','child' => '/policy/policy-osgo/index?product_type=osgor']);
        $this->delete($authManager->itemChildTable,['parent' => 'accessAdmin','child' => '/policy/report/index']);

        $this->delete($authManager->itemChildTable,['parent' => 'agent', 'child' => 'accessDashboard',]);
        $this->delete($authManager->itemChildTable,['parent' => 'agent','child' => '/policy/report/agent']);
        $this->delete($authManager->itemChildTable,['parent' => 'accessAdmin','child' => '/policy/report/agent']);

//        $this->delete($authManager->itemChildTable, ['parent' => 'agent', 'child' => '/user/user/index',]);
//        $this->delete($authManager->itemChildTable, ['parent' => 'agent', 'child' => '/user/user/view',]);
//        $this->delete($authManager->itemChildTable, ['parent' => 'agent', 'child' => '/user/user/create',]);
//        $this->delete($authManager->itemChildTable, ['parent' => 'agent', 'child' => '/user/user/update',]);

        $this->delete($authManager->itemTable,['name' => 'subagent']);
        $this->delete($authManager->itemTable,['name' => 'agent']);
        $this->delete($authManager->itemTable,['name' => '/policy/report/index']);
        $this->delete($authManager->itemTable,['name' => '/policy/report/agent']);
        $this->delete($authManager->itemTable,['name' => '/policy/policy-accident/index?type='. PolicyAccident::TYPE_SPORT]);
        $this->delete($authManager->itemTable,['name' => '/policy/policy-travel/index']);
        $this->delete($authManager->itemTable,['name' => '/policy/policy-osgo/index?product_type=osgop']);
        $this->delete($authManager->itemTable,['name' => '/policy/policy-osgo/index?product_type=osgor']);

        $this->delete(MenuItems::tableName(),['url' => '/policy/policy-accident/index?type='. PolicyAccident::TYPE_SPORT]);
        $this->delete(MenuItems::tableName(),['url' => '/policy/policy-travel/index']);
        $this->delete(MenuItems::tableName(),['url' => '/policy/policy-osgo/index?product_type=osgop']);
        $this->delete(MenuItems::tableName(),['url' => '/policy/policy-osgo/index?product_type=osgor']);
        $this->delete(MenuItems::tableName(),['url' => '/policy/report/agent']);
        $this->delete(MenuItems::tableName(),['url' => '/policy/report/index']);

    }
}
