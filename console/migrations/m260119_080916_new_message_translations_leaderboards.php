<?php

use yii\db\Migration;

class m260119_080916_new_message_translations_leaderboards extends Migration
{
    public $messages = [
        'Leaderboards' => [
            'ru-RU' => 'Таблица лидеров',
            'uz-UZ' => 'Yetakchilar jadvali'
        ],
        'Top Agents' => [
            'ru-RU' => 'Топ агенты',
            'uz-UZ' => 'Top agentlar'
        ],
        'Rank' => [
            'ru-RU' => 'Рейтинг',
            'uz-UZ' => 'Reyting'
        ],
        'Agent' => [
            'ru-RU' => 'Агент',
            'uz-UZ' => 'Agent'
        ],
        'Total Earned' => [
            'ru-RU' => 'Всего заработано',
            'uz-UZ' => 'Jami ishlangan'
        ],
        'Top 3' => [
            'ru-RU' => 'Топ 3',
            'uz-UZ' => 'Top 3'
        ],
        'Leaders' => [
            'ru-RU' => 'Лидеры',
            'uz-UZ' => 'Yetakchilar'
        ],
        'View Full Leaderboard' => [
            'ru-RU' => 'Посмотреть полную таблицу',
            'uz-UZ' => 'To\'liq jadvalni ko\'rish'
        ],
        'Your Rank' => [
            'ru-RU' => 'Ваш рейтинг',
            'uz-UZ' => 'Sizning reytingingiz'
        ],
        'Keep earning coins to climb up!' => [
            'ru-RU' => 'Продолжайте зарабатывать монеты, чтобы подняться выше!',
            'uz-UZ' => 'Yuqoriga ko\'tarilish uchun tanga ishlashda davom eting!'
        ],
        'You are not ranked yet. Start earning coins!' => [
            'ru-RU' => 'Вы еще не в рейтинге. Начните зарабатывать монеты!',
            'uz-UZ' => 'Siz hali reytingda emassiz. Tanga ishlashni boshlang!'
        ],
        'You' => [
            'ru-RU' => 'Вы',
            'uz-UZ' => 'Siz'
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
                'category' => 'frontend',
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
        $messages_sources = implode(', ', array_map(fn($k) => "'$k'", array_keys($this->messages)));;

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
        echo "m260119_080916_new_message_translations_leaderboards cannot be reverted.\n";

        return false;
    }
    */
}
