<?php

use common\models\User;
use yii\db\Migration;

class m130524_201442_init extends Migration
{
    public function up()
    {
        $tableOptions = null;
        if ($this->db->driverName === 'mysql') {
            // http://stackoverflow.com/questions/766809/whats-the-difference-between-utf8-general-ci-and-utf8-unicode-ci
            $tableOptions = 'CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE=InnoDB';
        }

        $this->createTable('{{%user}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->bigInteger()->null(),
            'username' => $this->string()->notNull()->unique(),
            'auth_key' => $this->string(32)->notNull(),
            'password_hash' => $this->string()->notNull(),
            'password_reset_token' => $this->string()->unique(),
            'verification_token' => $this->string(),
            'access_token' => $this->string(),
            'expire_at' => $this->integer()->null(),
            'email' => $this->string()->null(),
            'phone' => $this->string()->null(),
            'first_name' => $this->string(32)->null(),
            'last_name' => $this->string(32)->null(),
            'middle_name' => $this->string(32)->null(),
            'image' => $this->string()->null(),
            'info' => $this->text()->null(),
            'address' => $this->text()->null(),
            'referral_code' => $this->string()->null(),
            'referral_count' => $this->bigInteger()->null()->defaultValue(0),
            'district_id' => $this->bigInteger()->null(),
            'status' => $this->smallInteger()->notNull()->defaultValue(User::STATUS_ACTIVE),
            'status_profile' => $this->smallInteger()->notNull()->defaultValue(User::STATUS_PROFILE_NEW),
            'created_at' => $this->integer()->null(),
            'updated_at' => $this->integer()->null(),
        ], $tableOptions);

        // creates index for column `user_id`
        $this->createIndex(
            '{{%idx-user-user_id}}',
            '{{%user}}',
            'user_id'
        );

        // add foreign key for table `{{%user}}`
        $this->addForeignKey(
            '{{%fk-user-user_id}}',
            '{{%user}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );

        $this->createTable('auth', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'source' => $this->string()->notNull(),
            'source_id' => $this->string()->notNull(),
        ]);

        $this->addForeignKey('fk-auth-user_id-user-id', 'auth', 'user_id', 'user', 'id', 'CASCADE', 'CASCADE');

        $this->insert('{{%user}}', [
            'username' => 'admin',
            'auth_key' => 'DgXQG8ZhOJSVEwFHe0U8UEgf7lwAJLXO',
            'password_hash' => '$2y$13$LfNX/Xps/5QQ3jBeBcG9AOWnz3UxGGfAjNtd5ScGkYSY5UG6MW9hW',
            'password_reset_token' => null,
            'email' => 'shohdevuz@gmail.com',
            'first_name' => 'Shohrux',
            'last_name' => 'Haqberdiyev',
            'image' => '/uploads/users/default.png',
            'info' => null,
            'status' => User::STATUS_ACTIVE,
            'created_at' => time(),
            'updated_at' => time(),
        ]);

        $this->insert('{{%user}}', [
            'username' => 'administrator',
            'auth_key' => '9GM-RtTo7n9-9pJIExVRKcBi3W9IweY',
            'password_hash' => '$2y$13$i9XN266Q1IERxxF.2dxkqOsxIa.BVitvsJd.Q.mevAKsI1cvPElz.',
            'password_reset_token' => null,
            'email' => 'administrator@gmail.com',
            'first_name' => 'Administrator',
            'last_name' => 'Administratorov',
            'image' => '/uploads/users/default.png',
            'info' => null,
            'status' => User::STATUS_ACTIVE,
            'created_at' => time(),
            'updated_at' => time(),
        ]);

        $this->insert('{{%user}}', [
            'username' => 'moderator',
            'auth_key' => '9GM-RtTo7n9-9pJIExVRKi3W9kIweYY',
            'password_hash' => '$2y$13$tUtFt0FlOJ6tBDg5YRfiG.fJ/ym/S.ag5Ywqj1phqt9ziHvkYWhP6',
            'password_reset_token' => null,
            'email' => 'moderator@gmail.com',
            'first_name' => 'Moderator',
            'last_name' => 'Moderator',
            'image' => '/uploads/users/default.png',
            'info' => null,
            'status' => User::STATUS_ACTIVE,
            'created_at' => time(),
            'updated_at' => time(),
        ]);

        $this->insert('{{%user}}', [
            'username' => 'translator',
            'auth_key' => '9GM-RtTo7n9-9pJIExVRKi3W9kTweTT',
            'password_hash' => '$2y$13$raB7YoAWfM.kNrSMvwI4leOe2uARG/t0lKaxG6pg2m4Ml8jsth8g6',
            'password_reset_token' => null,
            'email' => 'translator@gmail.com',
            'first_name' => 'Translator',
            'last_name' => 'Translatorov',
            'image' => '/uploads/users/default.png',
            'info' => null,
            'status' => User::STATUS_ACTIVE,
            'created_at' => time(),
            'updated_at' => time(),
        ]);
    }

    public function down()
    {
        // drops foreign key for table `{{%user}}`
        $this->dropForeignKey(
            '{{%fk-user-user_id}}',
            '{{%user}}'
        );

        // drops index for column `user_id`
        $this->dropIndex(
            '{{%idx-user-user_id}}',
            '{{%user}}'
        );

        $this->dropTable('{{%user}}');
    }
}
