<?php

use yii\db\Migration;

class m250709_132434_update_insurance_product_titles extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Update titles to shorter versions
        $this->update('{{%insurance_product}}', [
            'title' => 'Sport Insurance'
        ], ['id' => 3]);

        $this->update('{{%insurance_product}}', [
            'title' => 'Accident Insurance'
        ], ['id' => 4]);

        $this->update('{{%insurance_product}}', [
            'title' => 'KASKO'
        ], ['id' => 7]);

        $this->update('{{%insurance_product}}', [
            'title' => 'OSAGO (VIP)'
        ], ['id' => 8]);

        $this->update('{{%insurance_product}}', [
            'title' => 'OSAGO (Tashkent)'
        ], ['id' => 9]);

        $this->update('{{%insurance_product}}', [
            'title' => 'OSAGO (Regions)'
        ], ['id' => 10]);

        $this->update('{{%insurance_product}}', [
            'title' => 'OSGOP'
        ], ['id' => 6]);

        $this->update('{{%insurance_product}}', [
            'title' => 'OSGOR'
        ], ['id' => 5]);

        $this->update('{{%insurance_product}}', [
            'title' => 'OSAGO'
        ], ['id' => 1]);

        $this->update('{{%insurance_product}}', [
            'title' => 'Travel'
        ], ['id' => 2]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Rollback to original titles
        $this->update('{{%insurance_product}}', [
            'title' => 'Страхование спортсменов'
        ], ['id' => 3]);

        $this->update('{{%insurance_product}}', [
            'title' => 'Страхование от несчастных случаев'
        ], ['id' => 4]);

        $this->update('{{%insurance_product}}', [
            'title' => 'КАСКО (Добровольное страхование наземных транспортных средств)'
        ], ['id' => 7]);

        $this->update('{{%insurance_product}}', [
            'title' => 'OSAGO (VIP - Другие регионы)'
        ], ['id' => 8]);

        $this->update('{{%insurance_product}}', [
            'title' => 'OSAGO (Ограничено - г.Ташкент и Ташкентская область)'
        ], ['id' => 9]);

        $this->update('{{%insurance_product}}', [
            'title' => 'OSAGO (Ограничено - Другие регионы)'
        ], ['id' => 10]);

        $this->update('{{%insurance_product}}', [
            'title' => 'ОСГОП (Обязательное страхование гражданской ответственности перевозчика)'
        ], ['id' => 6]);

        $this->update('{{%insurance_product}}', [
            'title' => 'ОСГОР (Страхование гражданской ответственности работодателя)'
        ], ['id' => 5]);

        $this->update('{{%insurance_product}}', [
            'title' => 'ОСГО ВТС (OSAGO)'
        ], ['id' => 1]);

        $this->update('{{%insurance_product}}', [
            'title' => 'Страхование  выезжающих за рубеж (ВЗР)'
        ], ['id' => 2]);
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m250709_132434_update_insurance_product_titles cannot be reverted.\n";

        return false;
    }
    */
}
