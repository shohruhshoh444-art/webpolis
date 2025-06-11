<?php

use yii\db\Migration;

//class m250610_052721_add_birth_date_to_user_table extends Migration
//{
//    /**
//     * {@inheritdoc}
//     */
//    public function safeUp()
//    {
//        $this->addColumn('{{%user}}', 'birth_date', $this->date()->null()->comment('Tug\'ilgan sana'));
//
//        // Index qo'shamiz
//        $this->createIndex(
//            'idx-user-birth_date',
//            '{{%user}}',
//            'birth_date'
//        );
//    }
//
//    /**
//     * {@inheritdoc}
//     */
//    public function safeDown()
//    {
//        // Index o'chiramiz
//        $this->dropIndex('idx-user-birth_date', '{{%user}}');
//
//        // Kolonkani o'chiramiz
//        $this->dropColumn('{{%user}}', 'birth_date');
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
//        echo "m250610_052721_add_birth_date_to_user_table cannot be reverted.\n";
//
//        return false;
//    }
//    */
//}
