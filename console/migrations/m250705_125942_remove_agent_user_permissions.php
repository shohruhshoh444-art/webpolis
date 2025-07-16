<?php

use yii\db\Migration;

class m250705_125942_remove_agent_user_permissions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Agent roliga user moduliga tegishli permissionlarni o'chirish
        $this->delete('auth_item_child', [
            'and',
            ['parent' => 'agent'],
            ['in', 'child', [
                '/user/user/index',
                '/user/user/view',
                '/user/user/create',
                '/user/user/update',
                '/user/user/get-handbook-district',
            ]]
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // O'chirilgan permissionlarni qaytarish
        $this->batchInsert('auth_item_child', ['parent', 'child'], [
            ['agent', '/user/user/index'],
            ['agent', '/user/user/view'],
            ['agent', '/user/user/create'],
            ['agent', '/user/user/update'],
            ['agent', '/user/user/get-handbook-district'],
        ]);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250705_125942_remove_agent_user_permissions cannot be reverted.\n";

        return false;
    }
    */
}
