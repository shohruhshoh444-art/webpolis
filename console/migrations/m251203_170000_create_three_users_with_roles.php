<?php

use yii\db\Migration;

/**
 * Class m251203_170000_create_three_users_with_roles
 * 
 * Migration to create 3 users and assign them roles
 */
class m251203_170000_create_three_users_with_roles extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $time = time();

        $this->batchInsert('{{%auth_item}}',
            ['name', 'type', 'description', 'created_at', 'updated_at'],
            [
                ['marketing', 1, 'Marketing Role', $time, $time],
                ['analyst', 1, 'Analyst/Tahlilchi Role', $time, $time],
                ['assistant_admin', 1, 'Assistant Admin Role', $time, $time],
                
                ['accessMarketing', 2, 'Permission Marketing', $time, $time],
                ['accessAnalyst', 2, 'Permission Analyst', $time, $time],
                ['accessAssistant', 2, 'Permission Assistant Admin', $time, $time],
            ]
        );

        $this->insert('{{%user}}', [
            'username' => '998901111111',
            'auth_key' => Yii::$app->security->generateRandomString(),
            'password_hash' => Yii::$app->security->generatePasswordHash('webpolis12345'),
            'email' => 'marketing@webpolis.uz',
            'phone' => '998901111111',
            'first_name' => 'Marketing',
            'last_name' => 'Xodim',
            'middle_name' => 'Marketingovich',
            'status' => 10,
            'created_at' => $time,
            'updated_at' => $time,
        ]);
        
        $userId1 = $this->db->getLastInsertID();

        $this->insert('{{%user}}', [
            'username' => '998902222222',
            'auth_key' => Yii::$app->security->generateRandomString(),
            'password_hash' => Yii::$app->security->generatePasswordHash('webpolis12345'),
            'email' => 'analyst@webpolis.uz',
            'phone' => '998902222222',
            'first_name' => 'Tahlilchi',
            'last_name' => 'Xodim',
            'middle_name' => 'Tahlilchiovich',
            'status' => 10,
            'created_at' => $time,
            'updated_at' => $time,
        ]);
        
        $userId2 = $this->db->getLastInsertID();

        $this->insert('{{%user}}', [
            'username' => '998903333333',
            'auth_key' => Yii::$app->security->generateRandomString(),
            'password_hash' => Yii::$app->security->generatePasswordHash('webpolis12345'),
            'email' => 'assistant@webpolis.uz',
            'phone' => '998903333333',
            'first_name' => 'Yordamchi',
            'last_name' => 'Admin',
            'middle_name' => 'Adminovich',
            'status' => 10,
            'created_at' => $time,
            'updated_at' => $time,
        ]);
        
        $userId3 = $this->db->getLastInsertID();

        $this->batchInsert('{{%auth_assignment}}',
            ['item_name', 'user_id', 'created_at'],
            [
                ['marketing', $userId1, $time],
                ['analyst', $userId2, $time],
                ['assistant_admin', $userId3, $time],
            ]
        );

        $marketingPermissions = [
            ['marketing', 'accessMarketing'],
            ['marketing', 'accessDashboard'],
            ['accessMarketing', '/post/view?id=34'],
            ['accessMarketing', '/post/view?id=32'],
            ['accessMarketing', '/post/view?id=36'],
            ['accessMarketing', '/post/view'],
            ['accessMarketing', '/post/create-item/*'],
            ['accessMarketing', '/post/update-item/*'],
            ['accessMarketing', '/post/view-item/*'],
            ['accessMarketing', '/post/delete-item/*'],
            ['accessMarketing', '/post/video'],
        ];

        $analystPermissions = [
            ['analyst', 'accessAnalyst'],
            ['analyst', 'accessDashboard'],
            ['accessAnalyst', '/ads/index'],
            ['accessAnalyst', '/ads/create'],
            ['accessAnalyst', '/ads/view'],
            ['accessAnalyst', '/ads/update'],
            ['accessAnalyst', '/ads/delete'],
            ['accessAnalyst', '/policy/agent-performance/index'],
            ['accessAnalyst', '/policy/agent-performance'],
            ['accessAnalyst', '/policy/report/agent'],
            ['accessAnalyst', '/policy/report/index'],
            ['accessAnalyst', '/rent/index'],
            ['accessAnalyst', '/rent/create'],
            ['accessAnalyst', '/rent/update'],
            ['accessAnalyst', '/rent/view'],
            ['accessAnalyst', '/post/view?id=32'],
            ['accessAnalyst', '/post/view'],
            ['accessAnalyst', '/post/create-item/*'],
            ['accessAnalyst', '/post/update-item/*'],
            ['accessAnalyst', '/post/view-item/*'],
            ['accessAnalyst', '/post/delete-item/*'],
            ['accessAnalyst', '/user/user/index'],
        ];

        $assistantPermissions = [
            ['assistant_admin', 'accessAssistant'],
            ['assistant_admin', 'accessDashboard'],
            ['accessAssistant', '/policy/policy-osgo/index'],
            ['accessAssistant', '/policy/policy-osgo/view'],
            ['accessAssistant', '/policy/agent-performance/index'],
            ['accessAssistant', '/policy/agent-performance'],
            ['accessAssistant', '/policy/report/agent'],
            ['accessAssistant', '/policy/report/index'],
            ['accessAssistant', '/post/view?id=34'],
            ['accessAssistant', '/post/view?id=36'],
            ['accessAssistant', '/post/view'],
            ['accessAssistant', '/post/create-item/*'],
            ['accessAssistant', '/post/update-item/*'],
            ['accessAssistant', '/post/view-item/*'],
            ['accessAssistant', '/post/delete-item/*'],
            ['accessAssistant', '/telegram/bot-user/index'],
            ['accessAssistant', '/user/user/index'],
            ['accessAssistant', '/user/curator/index'],
            ['accessAssistant', '/user/curator/view'],
            ['accessAssistant', '/user/curator/update'],
            ['accessAssistant', '/user/curator/delete'],
            ['accessAssistant', '/user/curator/my-agents'],
            ['accessAssistant', '/user/curator/view-agent'],


        ];

        $allPermissions = array_merge($marketingPermissions, $analystPermissions, $assistantPermissions);
        $this->batchInsert('{{%auth_item_child}}', ['parent', 'child'], $allPermissions);

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $userIds = $this->db->createCommand(
            "SELECT id FROM {{%user}} WHERE username IN ('998901111111', '998902222222', '998903333333')"
        )->queryColumn();

        $this->delete('{{%auth_item_child}}', ['parent' => ['marketing', 'analyst', 'assistant_admin']]);
        $this->delete('{{%auth_item_child}}', ['parent' => ['accessMarketing', 'accessAnalyst', 'accessAssistant']]);
        
        $this->delete('{{%auth_assignment}}', ['user_id' => $userIds]);
        
        $this->delete('{{%user}}', ['username' => ['998901111111', '998902222222', '998903333333']]);
        
        $this->delete('{{%auth_item}}', ['name' => ['marketing', 'analyst', 'assistant_admin']]);
        $this->delete('{{%auth_item}}', ['name' => ['accessMarketing', 'accessAnalyst', 'accessAssistant']]);
        
    }
}
