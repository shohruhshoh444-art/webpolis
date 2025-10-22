<?php


use yii\rbac\DbManager;
use yii\base\InvalidConfigException;
use yii\db\Migration;

class m250620_102553_allow_admin_to_rent_update extends Migration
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
            $authManager->itemChildTable,
            ['parent', 'child'],
            [
                ['accessAdmin', '/rent/update'],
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

        $this->delete($authManager->itemChildTable, ['child' => '/rent/update']);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250620_102553_allow_admin_to_rent_update cannot be reverted.\n";

        return false;
    }
    */
}
