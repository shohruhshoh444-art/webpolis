<?php

use yii\db\Migration;

/**
 * Class m250927_122645_new_translations_for_ads
 */
class m250927_122645_new_translations_for_ads extends Migration
{
    /**
     * {@inheritdoc}
     */

    public $messages = [
        'Create Ads' => [
            'ru-RU' => 'Создать рекламу',
            'uz-UZ' => 'Reklama yaratish',
        ],
        'Title' => [
            'ru-RU' => 'Заголовок',
            'uz-UZ' => 'Sarlavha'
        ],
        'Is Active' => [
            'ru-RU' => 'Активность',
            'uz-UZ' => 'Faollik'
        ],
        'Given Date' => [
            'ru-RU' => 'Дата начала',
            'uz-UZ' => 'Boshlanish sanasi'
        ],
        'Finish Date' => [
            'ru-RU' => 'Дата окончания',
            'uz-UZ' => 'Tugash sanasi'
        ],
        'Update Ads: {name}' => [
            'ru-RU' => 'Обновить рекламу: {name}',
            'uz-UZ' => 'Reklamani yangilash: {name}'
        ],
        'Has Active Ads' => [
            'ru-RU' => 'Реклама',
            'uz-UZ' => 'Reklama'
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
        echo "m250927_122645_new_translations_for_ads cannot be reverted.\n";

        return false;
    }
    */
}
