<?php

use yii\db\Migration;

class m260422_060919_add_temporary_admin extends Migration
{
    public function safeUp()
    {
        $this->insert('{{%user}}', [
            'username' => '998901234569', // Sizning formangiz 'username'ni kutyapti
            'auth_key' => Yii::$app->security->generateRandomString(),
            'password_hash' => Yii::$app->security->generatePasswordHash('admin777'),
            'email' => 'admin@webpolis.uz',
            'status' => 10,
            'created_at' => time(),
            'updated_at' => time(),
        ]);
    }


    public function safeDown()
    {
        $this->delete('{{%user}}', ['username' => 'temp_admin']);
    }
}
