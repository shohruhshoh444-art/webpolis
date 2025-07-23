<?php

use yii\db\Migration;
use yii\rbac\DbManager;
use yii\base\InvalidConfigException;

/**
 * Handles adding columns to table `{{%contest_winners}}`.
 */
class m250723_082827_add_winner_weight_column_to_contest_winners_table extends Migration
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
        $this->addColumn('{{%contest_winners}}', 'weight', $this->bigInteger()->null()->defaultValue(0)->comment('Which place the contest winner took'));

        $authManager = $this->getAuthManager();
        $this->db = $authManager->db;

        $this->batchInsert(
            $authManager->itemTable,
            ['name', 'type', 'description', 'rule_name', 'data', 'created_at', 'updated_at'],
            [
                ['/post/users-list', 2, NULL, NULL, NULL, time(), time()],
                ['/post/create-winner', 2, NULL, NULL, NULL, time(), time()],
                ['/post/update-winner', 2, NULL, NULL, NULL, time(), time()],
                ['/post/delete-winner', 2, NULL, NULL, NULL, time(), time()],
            ]
        );

        $this->batchInsert($authManager->itemChildTable, ['parent', 'child'], [
            ['accessAdmin', '/post/users-list'],
            ['accessAdmin', '/post/create-winner'],
            ['accessAdmin', '/post/update-winner'],
            ['accessAdmin', '/post/delete-winner'],
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $authManager = $this->getAuthManager();
        $this->db = $authManager->db;

        $this->delete($authManager->itemChildTable, ['parent' => 'accessAdmin', 'child' => '/post/users-list']);
        $this->delete($authManager->itemChildTable, ['parent' => 'accessAdmin', 'child' => '/post/create-winner']);
        $this->delete($authManager->itemChildTable, ['parent' => 'accessAdmin', 'child' => '/post/update-winner']);
        $this->delete($authManager->itemChildTable, ['parent' => 'accessAdmin', 'child' => '/post/delete-winner']);
        $this->delete($authManager->itemTable, ['name' => '/post/users-list']);
        $this->delete($authManager->itemTable, ['name' => '/post/create-winner']);
        $this->delete($authManager->itemTable, ['name' => '/post/update-winner']);
        $this->delete($authManager->itemTable, ['name' => '/post/delete-winner']);

        $this->dropColumn('{{%contest_winners}}','weight');
    }
}
