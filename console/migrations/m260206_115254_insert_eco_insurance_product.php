<?php

use yii\db\Migration;

/**
 * Class m260206_115254_insert_eco_insurance_product
 */
class m260206_115254_insert_eco_insurance_product extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->insert('{{%insurance_product}}', [
            'title' => 'ECO SUG‘URTA',
            'subtitle' => 'Jismoniy shaxslarning mol-mulki va sogʻligʻiga tabiiy va texnogen ofatlar natijasida etkazilgan zararlardan sugʻurtalash',
            'slug' => 'eco',
            'is_online' => 1,
            'summary' => 'Jismoniy shaxslarning mol-mulki va sogʻligʻiga tabiiy va texnogen ofatlar natijasida etkazilgan zararlardan sugʻurtalash',
            'icon' => 'bx bx-leaf fs-1',
            'image' => '/themes/v1/assets/image/eco.png',
            'meta_title' => 'ECO SUG‘URTA',
            'calc_link' => '/policy/eco/calculate',
            'weight' => 60,
            'status' => 1,
            'created_at' => time(),
            'updated_at' => time(),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->delete('{{%insurance_product}}', ['slug' => 'eco']);
    }

}
