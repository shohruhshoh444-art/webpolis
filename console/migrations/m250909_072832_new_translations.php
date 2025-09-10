<?php

use yii\db\Migration;

/**
 * Class m250909_072832_new_translations
 */
class m250909_072832_new_translations extends Migration
{
    public $messages = [
        'Curator' => [
            'ru-RU' => 'Куратор',
            'uz-UZ' => 'Kurator',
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
        echo "m250909_072832_new_translations cannot be reverted.\n";

        return false;
    }
    */
}
