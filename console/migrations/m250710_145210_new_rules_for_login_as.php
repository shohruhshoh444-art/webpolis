<?php

use yii\db\Migration;
use yii\rbac\DbManager;
use yii\base\InvalidConfigException;

/**
 * Class m250710_145210_new_rules_for_login_as
 */
class m250710_145210_new_rules_for_login_as extends Migration
{
    public $login_as_url = '/site/login-as';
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
                [$this->login_as_url, 2, NULL, NULL, NULL, time(), time()]
            ]
        );

        $this->batchInsert($authManager->itemChildTable, ['parent', 'child'], [
            ['accessAdmin', $this->login_as_url]
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $authManager = $this->getAuthManager();
        $this->db = $authManager->db;

        $this->delete($authManager->itemChildTable, ['child' => $this->login_as_url]);
        $this->delete($authManager->itemTable, ['name' => $this->login_as_url]);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250710_145210_new_rules_for_login_as cannot be reverted.\n";

        return false;
    }
    */
}
