<?php

use yii\db\Migration;

class m250802_133026_new_translations_analytics extends Migration
{
    public $messages = [
        'Statistics' => [
            'ru-RU' => 'Статистика',
            'uz-UZ' => 'Statistika',
        ],
        'Total Products' => [
            'ru-RU' => 'Всего полиси',
            'uz-UZ' => 'Jami polislar',
        ],
        'Total Revenue' => [
            'ru-RU' => 'Общий доход',
            'uz-UZ' => 'Jami daromad',
        ],
        'Total Agents' => [
            'ru-RU' => 'Всего агентов',
            'uz-UZ' => 'Jami agentlar',
        ],
        'Day' => [
            'ru-RU' => 'День',
            'uz-UZ' => 'Kun',
        ],
        'Week' => [
            'ru-RU' => 'Неделя',
            'uz-UZ' => 'Hafta',
        ],
        'Month' => [
            'ru-RU' => 'Месяц',
            'uz-UZ' => 'Oy',
        ],
        'Range' => [
            'ru-RU' => 'Диапазон',
            'uz-UZ' => 'Davr',
        ],
        'Apply' => [
            'ru-RU' => 'Применить',
            'uz-UZ' => 'Qo\'llash',
        ],
        'Share' => [
            'ru-RU' => 'Доля',
            'uz-UZ' => 'Ulush',
        ],
        'Total Premium' => [
            'ru-RU' => 'Общая премия',
            'uz-UZ'=> 'Jami Premium'
        ]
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
                'message' => $source,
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
        ;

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
        echo "m250802_133026_new_translations_analytics cannot be reverted.\n";

        return false;
    }
    */
}
