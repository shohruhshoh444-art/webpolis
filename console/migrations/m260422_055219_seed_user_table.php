<?php

use yii\db\Migration;

class m260422_055219_seed_user_table extends Migration
{
    /**
     * {@inheritdoc}
     */
public function safeUp()
{
    $this->insert('{{%user}}', [
        'username' => '998901234567', // Username o'rniga telefon yozamiz
        'phone' => '998901234567',
        'auth_key' => Yii::$app->security->generateRandomString(),
        'password_hash' => Yii::$app->security->generatePasswordHash('admin123'),
        'email' => 'test@mail.com',
        'status' => 10,
        'created_at' => time(),
        'updated_at' => time(),
    ]);
}


    public function safeDown()
    {
        $this->delete('{{%user}}', ['username' => 'admin']);
    }


    /**
     * {@inheritdoc}
     */


    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260422_055219_seed_user_table cannot be reverted.\n";

        return false;
    }
    */
}
