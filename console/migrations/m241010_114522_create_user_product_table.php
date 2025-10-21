<?php

use backend\models\menu\MenuItems;
use yii\base\InvalidConfigException;
use yii\db\Migration;
use yii\rbac\DbManager;

/**
 * Handles the creation of table `{{%user_product}}`.
 * Has foreign keys to the tables:
 *
 * - `{{%user}}`
 * - `{{%insurance_product}}`
 */
class m241010_114522_create_user_product_table extends Migration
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
        $this->createTable('{{%user_product}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->bigInteger(),
            'product_id' => $this->bigInteger(),
            'company_id' => $this->bigInteger(),
            'agent_percent' => $this->double()->defaultValue(15),
            'created_at' => $this->dateTime()->null(),
        ]);

        // creates index for column `user_id`
        $this->createIndex(
            '{{%idx-user_product-user_id}}',
            '{{%user_product}}',
            'user_id'
        );

        // add foreign key for table `{{%user}}`
        $this->addForeignKey(
            '{{%fk-user_product-user_id}}',
            '{{%user_product}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );

        // creates index for column `product_id`
        $this->createIndex(
            '{{%idx-user_product-product_id}}',
            '{{%user_product}}',
            'product_id'
        );

        // add foreign key for table `{{%insurance_product}}`
        $this->addForeignKey(
            '{{%fk-user_product-product_id}}',
            '{{%user_product}}',
            'product_id',
            '{{%insurance_product}}',
            'id',
            'CASCADE'
        );

        // creates index for column `company_id`
        $this->createIndex(
            '{{%idx-user_product-company_id}}',
            '{{%user_product}}',
            'company_id'
        );

        // add foreign key for table `{{%company}}`
        $this->addForeignKey(
            '{{%fk-user_product-company_id}}',
            '{{%user_product}}',
            'company_id',
            '{{%company}}',
            'id',
            'CASCADE'
        );

        $this->insert(MenuItems::tableName(), [
            'menu_id' => 1,
            'parent_id' => null,
            'label' => 'Agentlar',
            'url' => '/user/user/index',
            'class' => 'fa fa-users',
            'icon' => '',
            'description' => '',
            'weight' => 150,
            'status' => MenuItems::STATUS_ACTIVE,
            'created_at' => time(),
            'updated_at' => time()
        ]);

        $authManager = $this->getAuthManager();
        $this->db = $authManager->db;

        $this->batchInsert($authManager->itemTable,
            ['name', 'type', 'description', 'rule_name', 'data', 'created_at', 'updated_at'],
            [
                ['/user/user/index', 2, NULL, NULL, NULL, time(), time()],
                ['/user/user/view', 2, NULL, NULL, NULL, time(), time()],
                ['/user/user/create', 2, NULL, NULL, NULL, time(), time()],
                ['/user/user/update', 2, NULL, NULL, NULL, time(), time()],

            ]
        );

        $this->batchInsert($authManager->itemChildTable,
            ['parent', 'child'],
            [
                ['accessAdmin', '/user/user/index'],
                ['accessAdmin', '/user/user/view'],
                ['accessAdmin', '/user/user/create'],
                ['accessAdmin', '/user/user/update'],

            ]
        );

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {

        $this->delete(MenuItems::tableName(), ['url' => '/user/user/index']);

        $authManager = $this->getAuthManager(); // TODO after first migrate/redo enable this rows
        $this->db = $authManager->db;

        $this->delete($authManager->itemChildTable, ['parent' => 'accessAdmin', 'child' => '/user/user/index',]);
        $this->delete($authManager->itemChildTable, ['parent' => 'accessAdmin', 'child' => '/user/user/view',]);
        $this->delete($authManager->itemChildTable, ['parent' => 'accessAdmin', 'child' => '/user/user/create',]);

        $this->delete($authManager->itemTable, ['name' => '/user/user/index',]);
        $this->delete($authManager->itemTable, ['name' => '/user/user/view',]);
        $this->delete($authManager->itemTable, ['name' => '/user/user/create',]);
//
        // drops foreign key for table `{{%company}}`
        $this->dropForeignKey(
            '{{%fk-user_product-company_id}}',
            '{{%user_product}}'
        );

        // drops index for column `company_id`
        $this->dropIndex(
            '{{%idx-user_product-company_id}}',
            '{{%user_product}}'
        );

        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey(
            '{{%fk-user_product-user_id}}',
            '{{%user_product}}'
        );

        // drops index for column `user_id`
        $this->dropIndex(
            '{{%idx-user_product-user_id}}',
            '{{%user_product}}'
        );

        // drops foreign key for table `{{%insurance_product}}`
        $this->dropForeignKey(
            '{{%fk-user_product-product_id}}',
            '{{%user_product}}'
        );

        // drops index for column `product_id`
        $this->dropIndex(
            '{{%idx-user_product-product_id}}',
            '{{%user_product}}'
        );

        $this->dropTable('{{%user_product}}');
    }
}
