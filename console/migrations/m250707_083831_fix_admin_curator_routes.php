<?php

use yii\db\Migration;
use yii\rbac\DbManager;

class m250707_083831_fix_admin_curator_routes extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        /** @var DbManager $auth */
        $auth = Yii::$app->authManager;

        // Route allaqachon mavjud, faqat admin ga ruxsat beramiz
        $this->batchInsert($auth->itemChildTable,
            ['parent', 'child'],
            [
                ['accessAdmin', '/user/curator/get-handbook-district'],
                // Qo'shimcha admin uchun kerakli route'lar
                ['accessAdmin', '/user/curator/*'], // Barcha curator route'lariga ruxsat
            ]
        );

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        /** @var DbManager $auth */
        $auth = Yii::$app->authManager;

        // Faqat parent-child bog'lanishlarni o'chirish
        $this->delete($auth->itemChildTable, [
            'parent' => 'accessAdmin',
            'child' => '/user/curator/get-handbook-district'
        ]);

        $this->delete($auth->itemChildTable, [
            'parent' => 'accessAdmin',
            'child' => '/user/curator/*'
        ]);

        return true;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250707_083831_fix_admin_curator_routes cannot be reverted.\n";

        return false;
    }
    */
}
