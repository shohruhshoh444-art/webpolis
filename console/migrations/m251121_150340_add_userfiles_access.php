<?php

use yii\db\Migration;

class m251121_150340_add_userfiles_access extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $time = time();

        // INSERT INTO auth_item (permissions)
        $this->insert('{{%auth_item}}', [
            'name' => '/user/user/all-files',
            'type' => 2,
            'description' => 'All files management',
            'created_at' => $time,
            'updated_at' => $time,
        ]);

        $this->insert('{{%auth_item}}', [
            'name' => '/user/user/bulk-delete',
            'type' => 2,
            'description' => 'Bulk delete user files',
            'created_at' => $time,
            'updated_at' => $time,
        ]);

        // Attach to role
        $this->insert('{{%auth_item_child}}', [
            'parent' => 'accessAdmin',
            'child'  => '/user/user/all-files',
        ]);

        $this->insert('{{%auth_item_child}}', [
            'parent' => 'accessAdmin',
            'child'  => '/user/user/bulk-delete',
        ]);
    }

    public function safeDown()
    {
        $this->delete('{{%auth_item_child}}', ['child' => '/user/user/all-files']);
        $this->delete('{{%auth_item_child}}', ['child' => '/user/user/bulk-delete']);

        $this->delete('{{%auth_item}}', ['name' => '/user/user/all-files']);
        $this->delete('{{%auth_item}}', ['name' => '/user/user/bulk-delete']);
    }
}
