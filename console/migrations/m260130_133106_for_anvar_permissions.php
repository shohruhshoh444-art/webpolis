<?php

use backend\models\menu\MenuItems;
use common\models\User;
use yii\db\Migration;

class m260130_133106_for_anvar_permissions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $tableOptions = null;
        if ($this->db->driverName === 'mysql') {
            // http://stackoverflow.com/questions/766809/whats-the-difference-between-utf8-general-ci-and-utf8-unicode-ci
            $tableOptions = 'CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE=InnoDB';
        }

        $this->insert('{{%user}}', [
            'username' => 'anvar',
            'auth_key' => Yii::$app->security->generateRandomString(),
            'password_hash' => Yii::$app->security->generatePasswordHash('anvar1234'),
            'password_reset_token' => null,
            'email' => 'anvar@gmail.com',
            'first_name' => 'Anvar',
            'last_name' => 'Anvar',
            'image' => '/uploads/users/default.png',
            'info' => null,
            'status' => User::STATUS_ACTIVE,
            'created_at' => time(),
            'updated_at' => time(),
        ]);

        $time = time();

        $this->batchInsert('{{%auth_item}}',
            ['name', 'type', 'description', 'created_at', 'updated_at'],
            [
                ['anvar', 1, 'Marketing Role', $time, $time],

                ['accessAnvar', 2, 'Permission Marketing', $time, $time],
            ]
        );
        $userId1 = $this->db->getLastInsertID();

        $this->batchInsert('{{%auth_assignment}}',
            ['item_name', 'user_id', 'created_at'],
            [
                ['anvar', $userId1, $time],
            ]
        );
        $anvarPermissions = [
            ['anvar', 'accessAnvar'],
            ['accessAnvar', 'accessDashboard'],
            ['accessAnvar', 'accessAgent'],
//            ['accessAnvar', '/user/agent-coin-transaction/index'],
        ];
        $this->batchInsert('{{%auth_item_child}}', ['parent', 'child'], $anvarPermissions);

        $this->batchInsert(MenuItems::tableName(),
            ['menu_id', 'parent_id', 'label', 'url', 'class', 'icon', 'description', 'weight', 'status', 'created_at', 'updated_at'],
            [
                [1, NULL, 'Coin', '/user/agent-coin-transaction/index', 'fa fa-tasks', '', '', 1, MenuItems::STATUS_ACTIVE, time(), time()],
            ]
        );
    }


}
