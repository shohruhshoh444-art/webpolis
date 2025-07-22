<?php

use yii\db\Migration;
use yii\rbac\DbManager;
use yii\base\InvalidConfigException;

/**
 * Class m250722_124033_new_rules_for_rbac
 */
class m250722_124033_new_rules_for_rbac extends Migration
{
    public $update_agent_url = '/user/curator/agent-companies';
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
                [$this->update_agent_url, 2, NULL, NULL, NULL, time(), time()]
            ]
        );

        $this->batchInsert($authManager->itemChildTable, ['parent', 'child'], [
            ['accessAdmin', $this->update_agent_url],
            ['accessCurator', $this->update_agent_url],
            // also give all the accesses of curator to admin
            ['accessAdmin', 'curator']
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $authManager = $this->getAuthManager();
        $this->db = $authManager->db;

        $this->delete($authManager->itemChildTable, ['child' => $this->update_agent_url]);
        $this->delete($authManager->itemChildTable, ['parent' => 'accessAdmin', 'child' => 'curator']);
        $this->delete($authManager->itemTable, ['name' => $this->update_agent_url]);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250722_124033_new_rules_for_rbac cannot be reverted.\n";

        return false;
    }
    */
}
