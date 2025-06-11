<?php

use yii\db\Migration;

//class m250610_075910_add_location_fields_to_user_table extends Migration
//{
//    /**
//     * {@inheritdoc}
//     */
//    public function safeUp()
//    {
//        // Latitude - kenglik (-90 dan +90 gacha)
//        $this->addColumn('{{%user}}', 'latitude', $this->decimal(10, 8)->null()->comment('Kenglik (Latitude)'));
//
//        // Longitude - uzunlik (-180 dan +180 gacha)
//        $this->addColumn('{{%user}}', 'longitude', $this->decimal(11, 8)->null()->comment('Uzunlik (Longitude)'));
//
//        // Index qo'shamiz tezroq qidiruv uchun
//        $this->createIndex(
//            'idx-user-location',
//            '{{%user}}',
//            ['latitude', 'longitude']
//        );
//    }
//
//    /**
//     * {@inheritdoc}
//     */
//    public function safeDown()
//    {
//        // Index o'chiramiz
//        $this->dropIndex('idx-user-location', '{{%user}}');
//
//        // Kolonkalarni o'chiramiz
//        $this->dropColumn('{{%user}}', 'longitude');
//        $this->dropColumn('{{%user}}', 'latitude');
//    }
//
//    /*
//    // Use up()/down() to run migration code without a transaction.
//    public function up()
//    {
//
//    }
//
//    public function down()
//    {
//        echo "m250610_075910_add_location_fields_to_user_table cannot be reverted.\n";
//
//        return false;
//    }
//    */
//}
