<?php

use yii\db\Migration;
use yii\db\Query;

class m251203_170000_create_three_users_with_roles extends Migration
{
    public function safeUp()
    {
        $time = time();

        // 1. Rollar va Permissionlarni tayyorlash
        $rawItems = [
            ['marketing', 1, 'Marketing Role'],
            ['analyst', 1, 'Analyst/Tahlilchi Role'],
            ['assistant_admin', 1, 'Assistant Admin Role'],
            ['accessMarketing', 2, 'Permission Marketing'],
            ['accessAnalyst', 2, 'Permission Analyst'],
            ['accessAssistant', 2, 'Permission Assistant Admin'],
            ['accessDashboard', 2, 'Access Dashboard'],
        ];

        $routes = [
            '/post/view?id=34', '/post/view?id=32', '/post/view?id=36', '/post/view',
            '/post/create-item/*', '/post/update-item/*', '/post/view-item/*', '/post/delete-item/*',
            '/post/video', '/ads/index', '/ads/create', '/ads/view', '/ads/update', '/ads/delete',
            '/policy/agent-performance/index', '/policy/agent-performance', '/policy/report/agent',
            '/policy/report/index', '/rent/index', '/rent/create', '/rent/update', '/rent/view',
            '/user/user/index', '/policy/policy-osgo/index', '/policy/policy-osgo/view',
            '/telegram/bot-user/index', '/user/curator/index', '/user/curator/view',
            '/user/curator/update', '/user/curator/delete', '/user/curator/my-agents', '/user/curator/view-agent'
        ];

        foreach (array_unique($routes) as $route) {
            $rawItems[] = [$route, 2, "Route: $route"];
        }

        // Bazada mavjud bo'lganlarni tekshirish
        $existingItems = (new Query())->select(['name'])->from('{{%auth_item}}')->column();

        foreach ($rawItems as $item) {
            if (!in_array($item[0], $existingItems)) {
                $this->insert('{{%auth_item}}', [
                    'name' => $item[0],
                    'type' => $item[1],
                    'description' => $item[2],
                    'created_at' => $time,
                    'updated_at' => $time,
                ]);
            }
        }

        // 2. Foydalanuvchilarni yaratish va ID larni olish
        $usersData = [
            'marketing' => ['998901111111', 'marketing@webpolis.uz', 'Marketing', 'Xodim'],
            'analyst' => ['998902222222', 'analyst@webpolis.uz', 'Tahlilchi', 'Xodim'],
            'assistant' => ['998903333333', 'assistant@webpolis.uz', 'Yordamchi', 'Admin'],
        ];

        $userIds = [];
        foreach ($usersData as $key => $u) {
            $username = $u[0];
            $userId = (new Query())->select(['id'])->from('{{%user}}')->where(['username' => $username])->scalar();

            if (!$userId) {
                $this->insert('{{%user}}', [
                    'username' => $username,
                    'auth_key' => Yii::$app->security->generateRandomString(),
                    'password_hash' => Yii::$app->security->generatePasswordHash('webpolis12345'),
                    'email' => $u[1],
                    'phone' => $username,
                    'first_name' => $u[2],
                    'last_name' => $u[3],
                    'status' => 10,
                    'created_at' => $time,
                    'updated_at' => $time,
                ]);
                $userId = (new Query())->select(['id'])->from('{{%user}}')->where(['username' => $username])->scalar();
            }
            $userIds[$key] = $userId;
        }

        // 3. Rollarni biriktirish
        $assignments = [
            ['marketing', $userIds['marketing']],
            ['analyst', $userIds['analyst']],
            ['assistant_admin', $userIds['assistant']],
        ];

        foreach ($assignments as $a) {
            $exists = (new Query())->from('{{%auth_assignment}}')->where(['item_name' => $a[0], 'user_id' => (string)$a[1]])->exists();
            if (!$exists) {
                $this->insert('{{%auth_assignment}}', ['item_name' => $a[0], 'user_id' => (string)$a[1], 'created_at' => $time]);
            }
        }

        // 4. Permission iyerarxiyasi
        $perms = array_merge(
            [['marketing', 'accessMarketing'], ['marketing', 'accessDashboard'], ['accessMarketing', '/post/view?id=34'], ['accessMarketing', '/post/view?id=32'], ['accessMarketing', '/post/view?id=36'], ['accessMarketing', '/post/view'], ['accessMarketing', '/post/create-item/*'], ['accessMarketing', '/post/update-item/*'], ['accessMarketing', '/post/view-item/*'], ['accessMarketing', '/post/delete-item/*'], ['accessMarketing', '/post/video']],
            [['analyst', 'accessAnalyst'], ['analyst', 'accessDashboard'], ['accessAnalyst', '/ads/index'], ['accessAnalyst', '/ads/create'], ['accessAnalyst', '/ads/view'], ['accessAnalyst', '/ads/update'], ['accessAnalyst', '/ads/delete'], ['accessAnalyst', '/policy/agent-performance/index'], ['accessAnalyst', '/policy/agent-performance'], ['accessAnalyst', '/policy/report/agent'], ['accessAnalyst', '/policy/report/index'], ['accessAnalyst', '/rent/index'], ['accessAnalyst', '/rent/create'], ['accessAnalyst', '/rent/update'], ['accessAnalyst', '/rent/view'], ['accessAnalyst', '/post/view?id=32'], ['accessAnalyst', '/post/view'], ['accessAnalyst', '/post/create-item/*'], ['accessAnalyst', '/post/update-item/*'], ['accessAnalyst', '/post/view-item/*'], ['accessAnalyst', '/post/delete-item/*'], ['accessAnalyst', '/user/user/index']],
            [['assistant_admin', 'accessAssistant'], ['assistant_admin', 'accessDashboard'], ['accessAssistant', '/policy/policy-osgo/index'], ['accessAssistant', '/policy/policy-osgo/view'], ['accessAssistant', '/policy/agent-performance/index'], ['accessAssistant', '/policy/agent-performance'], ['accessAssistant', '/policy/report/agent'], ['accessAssistant', '/policy/report/index'], ['accessAssistant', '/post/view?id=34'], ['accessAssistant', '/post/view?id=36'], ['accessAssistant', '/post/view'], ['accessAssistant', '/post/create-item/*'], ['accessAssistant', '/post/update-item/*'], ['accessAssistant', '/post/view-item/*'], ['accessAssistant', '/post/delete-item/*'], ['accessAssistant', '/telegram/bot-user/index'], ['accessAssistant', '/user/user/index'], ['accessAssistant', '/user/curator/index'], ['accessAssistant', '/user/curator/view'], ['accessAssistant', '/user/curator/update'], ['accessAssistant', '/user/curator/delete'], ['accessAssistant', '/user/curator/my-agents'], ['accessAssistant', '/user/curator/view-agent']]
        );

        foreach ($perms as $p) {
            $exists = (new Query())->from('{{%auth_item_child}}')->where(['parent' => $p[0], 'child' => $p[1]])->exists();
            if (!$exists) {
                $this->insert('{{%auth_item_child}}', ['parent' => $p[0], 'child' => $p[1]]);
            }
        }
    }

    public function safeDown()
    {
        return true;
    }
}
