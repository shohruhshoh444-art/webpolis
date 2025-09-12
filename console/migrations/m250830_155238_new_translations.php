<?php

use yii\db\Migration;

/**
 * Class m250830_155238_new_translations
 */
class m250830_155238_new_translations extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $messages = [
            'Rents Amount' => [
                'ru-RU' => 'Сумма аренды',
                'uz-UZ' => 'Ijara summasi',
            ],
            'Leftover Money' => [
                'ru-RU' => 'Остаток средств',
                'uz-UZ' => 'Qolgan pul',
            ],
            'Pure Profit' => [
                'ru-RU' => 'Выгода',
                'uz-UZ' => 'Foyda'
            ]
        ];

        foreach ($messages as $source => $translations) {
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
        $messages = [
            'Rents Amount',
            'Leftover Money',
        ];

        $ids = (new \yii\db\Query())
            ->select('id')
            ->from('{{%language_source}}')
            ->where(['category' => 'backend', 'message' => $messages])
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
        echo "m250830_155238_new_translations cannot be reverted.\n";

        return false;
    }
    */
}
