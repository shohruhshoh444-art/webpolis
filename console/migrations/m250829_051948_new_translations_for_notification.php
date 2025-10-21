<?php

use yii\db\Migration;

/**
 * Class m250829_051948_new_translations_for_notification
 */
class m250829_051948_new_translations_for_notification extends Migration
{
    public $messages = [
        'Notifications' => [
            'ru-RU' => 'Уведомления',
            'uz-UZ' => 'Bildirishnomalar'
        ],
        'Mark all as read' => [
            'ru-RU' => 'Отметить все как прочитанное',
            'uz-UZ' => 'Hammasini o\'qilgan deb belgilash',
        ],
        'View all' => [
            'ru-RU' => 'Просмотреть все',
            'uz-UZ' => 'Hammasini ko\'rish',
        ],
        'read' => [
            'ru-RU' => 'прочитано',
            'uz-UZ' => 'O\'qilgan'
        ],
        'unread' => [
            'ru-RU' => 'не прочитано',
            'uz-UZ'=> 'o\'qilmagan'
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
            ->where(['category' => 'frontend', 'message' => $messages_sources])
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
