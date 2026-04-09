<?php

use yii\db\Migration;

class m260409_130944_insert_insurance_cards_data extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $categoryKey = 'insurance_cards';
        $category = (new \yii\db\Query())
            ->from('{{%post_categories}}')
            ->where(['key' => $categoryKey])
            ->one();

        if (!$category) {
            $this->insert('{{%post_categories}}', [
                'key' => $categoryKey,
                'name' => 'Sug\'urta kartalari',
                'slug' => 'sugurta-kartalari',
                'status' => 1, // STATUS_ACTIVE
                'created_at' => time(),
                'updated_at' => time(),
            ]);
            $categoryId = $this->db->getLastInsertID();
        } else {
            $categoryId = $category['id'];
        }

        $posts = [
            [
                'title' => 'Avtomobil sug‘urtasi',
                'summary' => "OSAGO - Transport egalarining fuqarolik javobgarligini majburiy sug'urtasi Quyidagi zararlar qoplanadi —Sug'urta hodisasi sodir bo'lganda jaburlanuvchilarga ularning hayoti,sog'lig'i va (yoki) mol-mulkiga ushbu sug'urta hodisasi oqibatida yetkazilgan zararning o'rnini sug'urta summasi doirasida qoplash majburiyatini oladi —Sug'urta summasining 65% miqdorini jabrlanuvchilarga ularning hayoti,sog'lig'i uchun —Sug'urta summasining 35% miqdori jabirlanuvchilarga ularning mol-mulkiga yetkazilgan zarar qoplab beriladi.",
                'slug' => 'osgo',
                'image' => '/themes/v1/assets/image/avto-all-image.png',
                'url' => '/policy/osgo/calculate',
            ],
            [
                'title' => 'Sayohat sug\'urtasi',
                'summary' => "Sayohat sug'urtasi -- safar davomida  moliyaviy va tibbiy himoya —Favqulotda tibbiy yordam va davolanish xarajatlari —Tibbiy evakuatsiya hamda repatratsiya (zarur bo'lganda vatanga qaytarish —Baxtsiz hodisa (avariya,jarohat) natijasidagi harajatlar —Yo'qolgan bagaj yoki hujjatlar uchun kompentatsiya.",
                'slug' => 'travel',
                'image' => '/themes/v1/assets/image/travel-all-image.png',
                'url' => '/policy/travel/calculate',
            ],
            [
                'title' => "Shaxsiy hujjat sug'urtasi",
                'summary' => "Shaxsiy hujjat sug'urtasi - bu sug'urta mahsuloti bo'lib, sizning pasport, ID-kartangiz, haydovchilik guvohnomangiz, xorijga chiqish pasporti kabi muhim shaxsiy hujjatlaringizni yo'qolishi, o'g'irlanishi yoki yaroqsiz holga kelishi hollarida zararni qoplashga mo'ljallangan sug'urta tovari hisoblanadi.Bu hujjatlar yo'qolganida yoki zararlanganda sug'urta kompaniyasi polis shartlariga muvofiq xarajatlarni to'laydi yoki muayyan kompentatsiya beradi.",
                'slug' => 'shaxsiy-hujjatlarni-sugurtalash',
                'image' => '/themes/v1/assets/image/document2.png',
                'url' => '/policy/document/calculate',
            ],
            [
                'title' => 'Mini kasko',
                'summary' => "Oylik KASKO - bu avtomobil egasining manfaatlarini himoya qiluvchi ixtiyoriy sug'urta turi bo'lib,avtohalokat sodir bolganda, kim aybdor bo'lishingizdan qat'i nazar, avtomobilingizni ta'mirlash ishlari to'lab beriladi (avtohalokatni yol patrul xizmatida rasmiylashtirish lozim).  tanlagan limit doirasida avtomobilingizni ta'mirlash (korpus, fara, bamper, old oynani almashtirish va h.k.) ishlarini to'lab beradi.",
                'slug' => 'sugurta-tejash-kalkulyator',
                'image' => '/themes/v1/assets/image/safe-all-image.png',
                'url' => '/policy/minikasko/calculate',
            ],
        ];

        foreach ($posts as $index => $postData) {
            $exists = (new \yii\db\Query())
                ->from('{{%posts}}')
                ->where(['slug' => $postData['slug']])
                ->exists();

            if (!$exists) {
                $this->insert('{{%posts}}', [
                    'category_id' => $categoryId,
                    'title' => $postData['title'],
                    'summary' => $postData['summary'],
                    'slug' => $postData['slug'],
                    'status' => 1, // STATUS_ACTIVE
                    'weight' => $index,
                    'image' => $postData['image'],
                    'url' => $postData['url'],
                    'created_at' => time(),
                    'updated_at' => time(),
                ]);
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $categoryKey = 'insurance_cards';
        $category = (new \yii\db\Query())
            ->from('{{%post_categories}}')
            ->where(['key' => $categoryKey])
            ->one();

        if ($category) {
            $this->delete('{{%posts}}', ['category_id' => $category['id']]);
            $this->delete('{{%post_categories}}', ['id' => $category['id']]);
        }
    }
}
