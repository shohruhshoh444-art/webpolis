<?php

use yii\db\Migration;

class m250731_133630_add_user_file_permissions extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->insert('{{%auth_item}}', [
            'name' => '/user/user/file-view',
            'type' => 2,
            'created_at' => time(),
            'updated_at' => time(),
        ]);

        $this->insert('{{%auth_item}}', [
            'name' => '/user/user/delete-file',
            'type' => 2,
            'created_at' => time(),
            'updated_at' => time(),
        ]);

        $this->insert('{{%auth_item_child}}', [
            'parent' => 'accessAdmin',
            'child' => '/user/user/file-view',
        ]);

        $this->insert('{{%auth_item_child}}', [
            'parent' => 'accessAdmin',
            'child' => '/user/user/delete-file',
        ]);
    }

    public function safeDown()
    {
        $this->delete('{{%auth_item_child}}', [
            'parent' => 'accessAdmin',
            'child' => '/user/user/file-view',
        ]);

        $this->delete('{{%auth_item_child}}', [
            'parent' => 'accessAdmin',
            'child' => '/user/user/delete-file',
        ]);

        $this->delete('{{%auth_item}}', ['name' => '/user/user/file-view']);
        $this->delete('{{%auth_item}}', ['name' => '/user/user/delete-file']);
    }
}
