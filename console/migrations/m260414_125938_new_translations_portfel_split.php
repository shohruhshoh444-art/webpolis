<?php

use yii\db\Migration;

/**
 * Class m260414_125938_new_translations_portfel_split
 */
class m260414_125938_new_translations_portfel_split extends Migration
{
    public $messages = [
        'Data Policy — All Items' => [
            'ru-RU' => 'Полисы данных — Все элементы',
            'uz-UZ' => 'Data Politsi — Barcha elementlar',
        ],
        'Full list of all ingested Data Policy records — with CRM job status attached where applicable.' => [
            'ru-RU' => 'Полный список всех загруженных записей Data Policy — со статусом CRM-задач при наличии.',
            'uz-UZ' => 'Barcha yuklangan Data Policy yozuvlari ro‘yxati — CRM ish holati qo‘shilgan yerda.',
        ],
        'Qidirish' => [
            'ru-RU' => 'Поиск',
            'uz-UZ' => 'Qidirish',
        ],
        'Tozalash' => [
            'ru-RU' => 'Очистить',
            'uz-UZ' => 'Tozalash',
        ],
        'Policy' => [
            'ru-RU' => 'Полис',
            'uz-UZ' => 'Politsiya',
        ],
        'Applicant' => [
            'ru-RU' => 'Заявитель',
            'uz-UZ' => 'Murojat qiluvchi',
        ],
        'End Date' => [
            'ru-RU' => 'Дата окончания',
            'uz-UZ' => 'Tugash sanasi',
        ],
        'Expired {n} days ago' => [
            'ru-RU' => 'Истекло {n} дней назад',
            'uz-UZ' => '{n} kun avval tugagan',
        ],
        '{n} days left' => [
            'ru-RU' => 'Осталось {n} дней',
            'uz-UZ' => '{n} kun qoldi',
        ],
        'Phone' => [
            'ru-RU' => 'Телефон',
            'uz-UZ' => 'Telefon',
        ],
        'Vehicle' => [
            'ru-RU' => 'Транспорт',
            'uz-UZ' => 'Avtomobil',
        ],
        'Region' => [
            'ru-RU' => 'Область',
            'uz-UZ' => 'Viloyat',
        ],
        'Status' => [
            'ru-RU' => 'Статус',
            'uz-UZ' => 'Holat',
        ],
        'Not assigned' => [
            'ru-RU' => 'Не назначено',
            'uz-UZ' => 'Biriktirilmagan',
        ],
        'Renew' => [
            'ru-RU' => 'Продлить',
            'uz-UZ' => 'Qayta yangilash',
        ],
        'CRM status...' => [
            'ru-RU' => 'Статус CRM...',
            'uz-UZ' => 'CRM holati...',
        ],
        'Biriktirilgan' => [
            'ru-RU' => 'Назначено',
            'uz-UZ' => 'Biriktirilgan',
        ],
        'Biriktirilmagan' => [
            'ru-RU' => 'Не назначено',
            'uz-UZ' => 'Biriktirilmagan',
        ],
        'Viloyat...' => [
            'ru-RU' => 'Область...',
            'uz-UZ' => 'Viloyat...',
        ],
        'Davr' => [
            'ru-RU' => 'Период',
            'uz-UZ' => 'Davr',
        ],
        'Seria' => [
            'ru-RU' => 'Серия',
            'uz-UZ' => 'Seria',
        ],
        'Raqam' => [
            'ru-RU' => 'Номер',
            'uz-UZ' => 'Raqam',
        ],
        'Murojat qiluvchi' => [
            'ru-RU' => 'Заявитель',
            'uz-UZ' => 'Murojat qiluvchi',
        ],
        'Telefon' => [
            'ru-RU' => 'Телефон',
            'uz-UZ' => 'Telefon',
        ],
        'Avtomobil raqami' => [
            'ru-RU' => 'Гос. номер',
            'uz-UZ' => 'Avtomobil raqami',
        ],
        'CRM holati...' => [
            'ru-RU' => 'Статус CRM...',
            'uz-UZ' => 'CRM holati...',
        ],
    ];

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        foreach ($this->messages as $source => $translations) {
            // Insert into source_message
            $this->insert('{{%language_source}}', [
                'category' => 'backend',
                'message'  => $source,
            ]);
            $sourceId = $this->db->getLastInsertID();

            // Insert translations
            foreach ($translations as $lang => $translation) {
                $this->insert('{{%language_translate}}', [
                    'id' => $sourceId,
                    'language' => $lang,
                    'translation' => $translation,
                ]);
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $messages_sources = implode(', ', array_map(fn($k) => "'$k'", array_keys($this->messages)));

        $ids = (new \yii\db\Query())
            ->select('id')
            ->from('{{%language_source}}')
            ->where(['category' => 'backend', 'message' => $messages_sources])
            ->column();

        if (!empty($ids)) {
            $this->delete('{{%language_translate}}', ['id' => $ids]);
            $this->delete('{{%language_source}}', ['id' => $ids]);
        }
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m260414_125938_new_translations_portfel_split cannot be reverted.\n";

        return false;
    }
    */
}
