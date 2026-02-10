<?php

use yii\db\Migration;

class m260207_065109_insert_tezkor_insurance_product extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->insert('{{%insurance_product}}', [
            'id' => 398, // Specified by user
            'title' => 'TEZKOR SUG‘URTA',
            'subtitle' => 'Baxtsiz hodisalardan kompleks sug‘urta',
            'slug' => 'tezkor',
            'is_online' => 1,
            'summary' => 'Korxona va tashkilotlar xodimlari (Aholi)ni baxtsiz hodisalardan hamda ularga tegishli boʻlgan mol-mulkni kompleks sugʻurtalash “TEZKOR”',
            'icon' => 'bx bx-bolt-circle fs-1',
            'image' => '/themes/v1/assets/image/tezkor.png',
            'meta_title' => 'TEZKOR SUG‘URTA',
            'calc_link' => '/policy/tezkor/calculate',
            'weight' => 70,
            'status' => 1,
            'created_at' => time(),
            'updated_at' => time(),
        ]);

        $this->insert('{{%insurance_product%}}', [
            'id' => 394,
            'title' => 'O‘zbekiston Respublikasi bo‘ylab sayohat qilayotgan shaxslarni ixtiyoriy sug‘urtalash',
            'subtitle' => 'Baxtsiz hodisalardan kompleks sug‘urta',
            'slug' => 'uztravel',
            'summary' => 'O‘zbekiston Respublikasi bo‘ylab sayohat qilayotgan shaxslarni ixtiyoriy sug‘urtalash - baxtsiz hodisalardan kompleks sug‘urta',
            'image' => '/themes/v1/assets/image/uztravel.png',
            'status' => 1,
            'is_online' => 1,
            'weight' => 10,
            'calc_link' => '/policy/uztravel/calculate',
            'created_at' => time(),
            'updated_at' => time(),
        ]);

        $this->insert('{{%insurance_product%}}', [
            'id' => 302,
            'code' => 'personal_accident',
            'title' => 'Baxtsiz xodisalardan sugʻurtalash (jismioniy)',
            'subtitle' => 'Baxtsiz hodisalardan kompleks sug‘urta',
            'slug' => 'personal',
            'summary' => 'Baxtsiz xodisalardan sugʻurtalash (jismioniy) - baxtsiz hodisalardan kompleks sug‘urta',
            'image' => '/themes/v1/assets/image/personal.png',
            'status' => 1,
            'is_online' => 1,
            'weight' => 20,
            'calc_link' => '/policy/personal/calculate',
            'created_at' => time(),
            'updated_at' => time(),
            'group_by' => 'health',
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->delete('{{%insurance_product}}', ['id' => 398]);
        $this->delete('{{%insurance_product%}}', ['id' => 394]);
        $this->delete('{{%insurance_product%}}', ['id' => 302]);
    }
    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260207_065109_insert_tezkor_insurance_product cannot be reverted.\n";

        return false;
    }
    */
}
