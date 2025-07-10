<?php

use yii\base\InvalidConfigException;
use yii\db\Migration;
use yii\rbac\DbManager;

/**
 * Class m250707_090539_new_permission_rules_for_update_products
 */
class m250707_090539_new_permission_rules_for_update_products extends Migration
{
    public $update_products_route = '/user/user/update-products';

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
                [$this->update_products_route, 2, null, null, null, time(), time()]
            ]
        );

        $this->batchInsert(
            $authManager->itemChildTable,
            ['parent', 'child'],
            [
                ['accessCurator', $this->update_products_route]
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

        $this->delete($authManager->itemChildTable, ['child' => $this->update_products_route]);
        $this->delete($authManager->itemTable, ['name' => $this->update_products_route]);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250707_090539_new_permission_rules_for_update_products cannot be reverted.\n";

        return false;
    }
    */
}
