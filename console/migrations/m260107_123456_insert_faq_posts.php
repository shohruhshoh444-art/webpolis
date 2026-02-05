<?php

use yii\db\Migration;

/**
 * Class m260107_123456_insert_faq_posts
 */
class m260107_123456_insert_faq_posts extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $faqs = [
            [
                'title' => ' OSAGO (transport vositalari egalarining fuqarolik javobgarligini majburiy sug\'urta qilish) nima?',
                'summary' => 'OSAGO (transport vositalari egalarining fuqarolik javobgarligini majburiy sugʻurta qilish) — koʻpchilik mamlakatlarda fuqarolarning manfaatlarini va mol-mulkini yoʻl-transport hodisalari oqibatida yuzaga kelishi mumkin boʻlgan yoʻqotishlardan himoya qilish uchun qonun bilan belgilangan majburiy sugʻurta turi. Avtotransport vositasining fuqarolik javobgarligini majburiy sug‘urta qilishning asosiy maqsadi transport vositasining egasi aybdor bo‘lgan yo‘l-transport hodisasi natijasida uchinchi shaxslarning sog‘lig‘i yoki hayotiga yetkazilgan moddiy zararning o‘rnini qoplash va zararni qoplashdan iborat. Odatda, avtotransport vositalarining javobgarligi majburiy sug\'urtasi davolanish, transport vositalarini ta\'mirlash va jabrlanuvchiga etkazilgan zararni qoplash xarajatlarini qoplaydi.',
            ],
            [
                'title' => 'KASKO qanday ishlaydi ?',
                'summary' => 'KASKO — bu transport vositasi egasining manfaatlarini himoya qiluvchi ixtiyoriy sug\'urta turi. Hatto transport egasi yo\'l-transport hodisasida (DTP) aybdor bo\'lsa va sug\'urtalangan avtomobil avariyada zarar ko\'rsa ham, KASKO bu zararni qoplaydi. Avtomobil egasi naqd pul oladi yoki mashinasi sug\'urta kompaniyasi hisobidan ta’mirlanadi.

KASKO sug\'urtasi avtomobilning o\'g\'irlanishi, buzilishi, yong\'in, avariya yoki bo\'ron kabi xavfli holatlar natijasida yetkazilgan zararlarni qoplaydi. Masalan, agar daraxt avtomobilga qulab, uni shikastlasa, sug\'urta kompaniyasi zararni qoplaydi va avtomobil egasi ta’mirlash uchun o\'z cho\'ntagidan pul to\'lashga majbur bo\'lmaydi.',
            ],
            [
                'title' => 'Mijoz uchun sug‘urta shartnomasini tuzishdan qanday foyda bor?',
                'summary' => 'Sug‘urta shartnomasini tuzish mijozni kutilmagan hodisalardan kelib chiqadigan moliyaviy yo‘qotishlardan himoya qiladi. U sug‘urta badali evaziga katta xavflarni sug‘urta kompaniyasi vaqtinchalik o‘z zimmasiga oladi, moliyaviy barqarorlik va ruhiy xotirjamlikka ega bo‘ladi. Shuningdek, sug‘urta shartnomasi huquqiy kafolat bo‘lib xizmat hadi, kelajakdagi xarajatlarni rejalashtirishga va kredit yoki biznes imkoniyatlaridan foydalanishga yordam beradi.',
            ],
            [
                'title' => '“Sug‘urta summasi” va “sug‘urta qiymati” nima ?',
                'summary' => 'Sug‘urta qiymati — sug‘urtalanayotgan mulkning yoki manfaatning haqiqiy bozor qiymati bo‘lib, sug‘urta hodisasi yuz bergan paytdagi real qiymatni ifodalaydi.

Sug‘urta summasi — sug‘urta shartnomasida belgilangan, sug‘urta hodisasi sodir bo‘lganda sug‘urta kompaniyasi tomonidan to‘lanishi mumkin bo‘lgan eng yuqori pul miqdoridir. U sug‘urta qiymatidan oshmasligi kerak.',
            ],
            [
                'title' => 'Menga polis kelmadi. Nima qilishim kerak?',
                'summary' => 'Agar sug‘urta polisi sizga yetib kelmagan bo‘lsa, quyidagi choralarni ko‘rishingiz kerak:

Sug‘urta badali to‘langanini tasdiqlovchi hujjatni tekshiring.

Sug‘urta kompaniyasi yoki agentiga murojaat qilib, ariza holatini aniqlashtiring.

Polis qaysi shaklda (qog‘oz yoki elektron) berilishi kerakligini tekshiring.

Agar elektron polis bo‘lsa, e-pochta yoki shaxsiy kabinetingizni tekshiring.

Zarur bo‘lsa, polisning dublikatini (qayta nusxasini) so‘rab yozma yoki og‘zaki murojaat qiling.

Sug‘urta kompaniyasi polisni belgilangan tartibda taqdim etishi shart.',
            ],
        ];

        $i = 1;
        foreach ($faqs as $faq) {
            $this->insert('{{%posts}}', [
                'category_id' => 23,
                'slug' => 'faqq-' . $i,
                'title' => $faq['title'],
                'summary' => $faq['summary'],
                'status' => 1,
                'created_at' => time(),
                'updated_at' => time(),
            ]);
            $i++;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->delete('{{%posts}}', ['category_id' => 23]);
    }
}
