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

                [4, NULL, 'Policy', '#', 'fa fa-circle-o', '', '', -91, MenuItems::STATUS_ACTIVE, time(), time()],
                [4, 132, 'Osago', '/policy/policy-osgo/index', 'fa fa-circle-o', '', '', -96, MenuItems::STATUS_ACTIVE, time(), time()],
                [4, 132, 'Osgor', '/policy/policy-osgo/index?product_type=osgor', 'fa fa-circle-o', '', '', -95, MenuItems::STATUS_ACTIVE, time(), time()],
                [4, 132, 'Osgop', '/policy/policy-osgo/index?product_type=osgop', 'fa fa-circle-o', '', '', -94, MenuItems::STATUS_ACTIVE, time(), time()],
                [4, 132, 'Kasko', '/policy/policy-osgo/index?product_type=kasko', 'fa fa-circle-o', '', '', -93, MenuItems::STATUS_INACTIVE, time(), time()],
                [4, 132, 'Travel', '/policy/policy-travel/index', 'fa fa-circle-o', '', '', -92, MenuItems::STATUS_INACTIVE, time(), time()],
            ]);

    }

    /**
     * {@inheritdoc}
     * @throws InvalidConfigException
     */
    public function safeDown()
    {
        $this->delete(MenuItems::tableName(),['url' => '/policy/policy-accident/index?type='. PolicyAccident::TYPE_SPORT]);
        $this->delete(MenuItems::tableName(),['url' => '/policy/policy-travel/index']);
        $this->delete(MenuItems::tableName(),['url' => '/policy/policy-osgo/index?product_type=osgop']);
        $this->delete(MenuItems::tableName(),['url' => '/policy/policy-osgo/index?product_type=osgor']);
        $this->delete(MenuItems::tableName(),['url' => '/policy/report/agent']);
        $this->delete(MenuItems::tableName(),['url' => '/policy/report/index']);

    }
}
