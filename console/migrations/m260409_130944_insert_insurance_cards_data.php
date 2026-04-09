<?php

use yii\db\Migration;

class m260409_130944_insert_insurance_cards_data extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $category = \backend\models\post\PostCategories::findOne(['key' => \backend\models\post\PostCategories::KEY_INSURANCE_CARDS]);
        if (!$category) {
            $category = new \backend\models\post\PostCategories();
            $category->key = \backend\models\post\PostCategories::KEY_INSURANCE_CARDS;
            $category->name = 'insurance-cards';
            $category->slug = 'insurance-cards';
            $category->status = \backend\models\post\PostCategories::STATUS_ACTIVE;
            $category->save();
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
            $post = \backend\models\post\Posts::findOne(['slug' => $postData['slug']]);
            if (!$post) {
                $post = new \backend\models\post\Posts();
                $post->category_id = $category->id;
                $post->title = $postData['title'];
                $post->summary = $postData['summary'];
                $post->slug = $postData['slug'];
                $post->status = \backend\models\post\Posts::STATUS_ACTIVE;
                $post->weight = $index;
                $post->image = $postData['image']; 
                $post->url = $postData['url'];
                $post->save();
            }
        }
    }

    public function safeDown()
    {
        $category = \backend\models\post\PostCategories::findOne(['key' => \backend\models\post\PostCategories::KEY_INSURANCE_CARDS]);
        if ($category) {
            \backend\models\post\Posts::deleteAll(['category_id' => $category->id]);
            $category->delete();
        }
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260409_130944_insert_insurance_cards_data cannot be reverted.\n";

        return false;
    }
    */
}
