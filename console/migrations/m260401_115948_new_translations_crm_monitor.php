<?php

use yii\db\Migration;

class m260401_115948_new_translations_crm_monitor extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $messages = [
            'CRM — All Job Items' => [
                'ru-RU' => 'CRM — Все элементы задач',
                'uz-UZ' => 'CRM — Barcha vazifa elementlari',
            ],
            'All Job Items' => [
                'ru-RU' => 'Все элементы задач',
                'uz-UZ' => 'Barcha vazifa elementlari',
            ],
            'Full flat list of every CRM job item — showing which job and which agent each one belongs to.' => [
                'ru-RU' => 'Полный список всех элементов CRM задач с указанием задачи и агента.',
                'uz-UZ' => 'Barcha CRM vazifa elementlarining ro\'yxati — qaysi vazifaga va agentga tegishli ekanligini ko\'rsatadi.',
            ],
            'Job #' => [
                'ru-RU' => 'Задача #',
                'uz-UZ' => 'Vazifa #',
            ],
            'Policy' => [
                'ru-RU' => 'Полис',
                'uz-UZ' => 'Polis',
            ],
            'End Date' => [
                'ru-RU' => 'Дата окончания',
                'uz-UZ' => 'Tugash sanasi',
            ],
            'Expired {n} days ago' => [
                'ru-RU' => 'Истек {n} дней назад',
                'uz-UZ' => '{n} kun oldin tugagan',
            ],
            '{n} days left' => [
                'ru-RU' => 'Осталось {n} дней',
                'uz-UZ' => '{n} kun qoldi',
            ],
            'Vehicle' => [
                'ru-RU' => 'Транспортное средство',
                'uz-UZ' => 'Transport vositasi',
            ],
            'Renew' => [
                'ru-RU' => 'Продлить',
                'uz-UZ' => 'Yangilash',
            ],
        ];

        foreach ($messages as $source => $translations) {
            // Check if source exists to prevent duplicates if ran twice
            $sourceId = (new \yii\db\Query())
                ->select('id')
                ->from('{{%language_source}}')
                ->where(['category' => 'app', 'message' => $source])
                ->scalar();

            if (!$sourceId) {
                $this->insert('{{%language_source}}', [
                    'category' => 'app',
                    'message' => $source,
                ]);
                $sourceId = $this->db->getLastInsertID();
            }

            foreach ($translations as $lang => $translation) {
                $exists = (new \yii\db\Query())
                    ->from('{{%language_translate}}')
                    ->where(['id' => $sourceId, 'language' => $lang])
                    ->exists();

                if (!$exists) {
                    $this->insert('{{%language_translate}}', [
                        'id' => $sourceId,
                        'language' => $lang,
                        'translation' => $translation,
                    ]);
                } else {
                    $this->update('{{%language_translate}}', ['translation' => $translation], ['id' => $sourceId, 'language' => $lang]);
                }
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m260401_115948_new_translations_crm_monitor cannot be reverted fully as it updates existing records.\n";
        return true;
    }
}
