<?php

use yii\db\Migration;

/**
 * Class m250929_151224_add_new_seed_to_auth_table
 */
class m250929_151224_add_new_seed_to_auth_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->batchInsert('{{%auth_item}}', ['name', 'type', 'description', 'created_at', 'updated_at'], [
            ['/telegram/bot-user/index', 2, 'Telegram bot user', time(), time()],
            ['/telegram/bot-user/view', 2, 'Telegram bot user', time(), time()],
            ['/telegram/bot-user/message', 2, 'Telegram bot user', time(), time()],
        ]);

        $this->batchInsert('{{%auth_item_child}}', ['parent', 'child'], [
            ['accessAdmin', '/telegram/bot-user/index'],
        ]);

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->delete('{{%auth_item_child}}', ['parent' => 'accessAdmin', 'child' => '/telegram/bot-user/index']);

        $this->delete('{{%auth_item}}', ['name' => '/telegram/bot-user/index']);
        $this->delete('{{%auth_item}}', ['name' => '/telegram/bot-user/view']);
        $this->delete('{{%auth_item}}', ['name' => '/telegram/bot-user/message']);
    }

}
