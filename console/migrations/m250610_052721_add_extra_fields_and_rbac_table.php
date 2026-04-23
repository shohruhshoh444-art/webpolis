<?php

use yii\base\InvalidConfigException;
use yii\db\Migration;
use yii\rbac\DbManager;

class m250610_052721_add_extra_fields_and_rbac_table extends Migration
{
    /**
     * @return DbManager
     */
    protected function getAuthManager()
    {
        $authManager = Yii::$app->getAuthManager();
        if (!$authManager instanceof DbManager) {
            throw new InvalidConfigException('You should configure "authManager" component to use database before executing this migration.');
        }
        return $authManager;
    }
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // User jadvaliga yangi kolonka qo`shamiz - tug`ilgan sana (birth_date) va joylashuv (latitude, longitude) va passport ma'lumotlari (pass_series, pass_number)  
        $this->addColumn('{{%user}}', 'birth_date', $this->date()->null()->comment('Tug\'ilgan sana'));
        // Latitude - kenglik (-90 dan +90 gacha)
        $this->addColumn('{{%user}}', 'latitude', $this->decimal(10, 8)->null()->comment('Kenglik (Latitude)'));
        // Longitude - uzunlik (-180 dan +180 gacha)
        $this->addColumn('{{%user}}', 'longitude', $this->decimal(11, 8)->null()->comment('Uzunlik (Longitude)'));
        // Passport seriyasi (AA)
        $this->addColumn('{{%user}}', 'pass_series', $this->string(2)->comment('Passport seriyasi (AA)'));
        // Passport raqami (1234567)
        $this->addColumn('{{%user}}', 'pass_number', $this->string(7)->comment('Passport raqami (1234567)'));
        // Indexlar qo'shamiz
        $this->createIndex(
            'idx-user-birth_date',
            '{{%user}}',
            'birth_date'
        );

        $this->createIndex(
            'idx-user-location', 
            '{{%user}}',
            ['latitude', 'longitude']
        );

        // Index qo'shish tezroq qidiruv uchun
        $this->createIndex(
            'idx-user-pass_series_number',
            '{{%user}}',
            ['pass_series', 'pass_number']
        );

        // RBAC permission qo'shamiz (agar kerak bo'lsa)
        $authManager = $this->getAuthManager();
        $this->db = $authManager->db;

        $this->batchInsert($authManager->itemTable,
            ['name', 'type', 'description', 'rule_name', 'data', 'created_at', 'updated_at'],
            [
                ['/user/user/get-handbook-district', 2, NULL, NULL, NULL, time(), time()],
                ['/site/session-sidebar', 2, NULL, NULL, NULL, time(), time()],
            ]
        );

        $this->batchInsert($authManager->itemChildTable,
            ['parent', 'child'],
            [
                ['accessAdmin', '/user/user/get-handbook-district'],
                ['accessAdmin', '/site/session-sidebar'],
            ]
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // RBAC permission o'chiramiz
        $authManager = $this->getAuthManager();
        $this->db = $authManager->db;

        $this->delete($authManager->itemChildTable, [
            'parent' => 'accessAdmin',
            'child' => '/user/user/get-handbook-district'
        ]);
        $this->delete($authManager->itemChildTable, [
            'parent' => 'accessAdmin',
            'child' => '/site/session-sidebar'
        ]);


        $this->delete($authManager->itemTable, [
            'name' => '/user/user/get-handbook-district'
        ]);
        $this->delete($authManager->itemTable, [
            'name' => '/site/session-sidebar'
        ]);


        // Indexlarni o'chiramiz
        $this->dropIndex('idx-user-location', '{{%user}}');
        $this->dropIndex('idx-user-birth_date', '{{%user}}');
        $this->dropIndex('idx-user-pass_series_number', '{{%user}}');
        // Kolonkalarni o'chiramiz
        $this->dropColumn('{{%user}}', 'longitude');
        $this->dropColumn('{{%user}}', 'latitude');
        $this->dropColumn('{{%user}}', 'birth_date');
        $this->dropColumn('{{%user}}', 'pass_series');
        $this->dropColumn('{{%user}}', 'pass_number');

    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250610_052721_add_birth_date_to_user_table cannot be reverted.\n";

        return false;
    }
    */
}
