<?php

use yii\db\Migration;

/**
 * Class m250731_105524_new_translations_report
 */
class m250731_105524_new_translations_report extends Migration
{
    public $messages = [
        'Agent Performance Report' => [
            'ru-RU' => 'Отчёт о производительности агента',
            'uz-UZ' => 'Agent samaradorligi hisoboti'
        ],
        'Current Policies' => [
            'ru-RU' => 'Текущие полисы',
            'uz-UZ' => 'Bu oygi jami',
        ],
        'Previous Policies' => [
            'ru-RU' => 'Предыдущие полисы',
            'uz-UZ' => 'O\'tgan oy jami',
        ],
        'Policy Difference' => [
            'ru-RU' => 'Разница по полисам',
            'uz-UZ' => 'Polislar soni farqi',
        ],
        'Current Earnings' => [
            'ru-RU' => 'Текущий заработок',
            'uz-UZ' => 'Bu oygi summa',
        ],
        'Previous Earnings' => [
            'ru-RU' => 'Предыдущий заработок',
            'uz-UZ' => 'O\'tgan oygi summa',
        ],
        'Earnings Difference' => [
            'ru-RU' => 'Разница по заработку',
            'uz-UZ' => 'Summa farqi',
        ],
        'Progress' => [
            'ru-RU' => 'Изменять(%)',
            'uz-UZ' => 'O\'zgarish(%)',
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
        echo "m250731_105524_new_translations_report cannot be reverted.\n";

        return false;
    }
    */
}
