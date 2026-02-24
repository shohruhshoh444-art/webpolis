<?php

use yii\db\Migration;

class m260223_100410_new_translations extends Migration
{
    public function safeUp()
    {
        $messages = [
            'CRM Monitor' => [
                'ru-RU' => 'Монитор CRM',
                'uz-UZ' => 'CRM Monitor',
            ],
            'CRM agents workflow' => [
                'ru-RU' => 'Рабочий процесс агентов CRM',
                'uz-UZ' => 'CRM agentlarning ish jarayoni',
            ],
            'CRM Agent' => [
                'ru-RU' => 'Агент CRM',
                'uz-UZ' => 'CRM Agent',
            ],
            'Active tasks' => [
                'ru-RU' => 'Активные задачи',
                'uz-UZ' => 'Aktiv vazifalar',
            ],
            'Closed tasks' => [
                'ru-RU' => 'Закрытые задачи',
                'uz-UZ' => 'Yopilgan vazifalar',
            ],
            'Processed orders' => [
                'ru-RU' => 'Обработанные заказы',
                'uz-UZ' => 'Ishlangan buyurtmalar',
            ],
            'No CRM agents yet.' => [
                'ru-RU' => 'Пока нет CRM агентов.',
                'uz-UZ' => 'Hozircha CRM agentlar yo\'q.',
            ],
            'Create agent' => [
                'ru-RU' => 'Создать агента',
                'uz-UZ' => 'Agent yarating',
            ],
            'Currently active tasks' => [
                'ru-RU' => 'Текущие активные задачи',
                'uz-UZ' => 'Hozirda aktiv vazifalar',
            ],
            'No active tasks yet.' => [
                'ru-RU' => 'Пока нет активных задач.',
                'uz-UZ' => 'Hozircha aktiv vazifa yo\'q.',
            ],
            'Task #' => [
                'ru-RU' => 'Задача #',
                'uz-UZ' => 'Vazifa #',
            ],
            'Agent' => [
                'ru-RU' => 'Агент',
                'uz-UZ' => 'Agent',
            ],
            'Created' => [
                'ru-RU' => 'Создано',
                'uz-UZ' => 'Yaratilgan',
            ],
            'Closed' => [
                'ru-RU' => 'Закрыто',
                'uz-UZ' => 'Yopilgan',
            ],
            'Total' => [
                'ru-RU' => 'Всего',
                'uz-UZ' => 'Jami',
            ],
            'Processed' => [
                'ru-RU' => 'Обработано',
                'uz-UZ' => 'Ishlangan',
            ],
            'Unfinished' => [
                'ru-RU' => 'Не завершено',
                'uz-UZ' => 'Tugallanmagan',
            ],
            'View agent' => [
                'ru-RU' => 'Просмотр агента',
                'uz-UZ' => 'Agent ko\'rish',
            ],
            'Closed tasks (recent)' => [
                'ru-RU' => 'Закрытые задачи (последние)',
                'uz-UZ' => 'Yopilgan vazifalar (oxirgi)',
            ],
            'CRM Agent works' => [
                'ru-RU' => 'Работы агента CRM',
                'uz-UZ' => 'CRM Agent ishlari',
            ],
            'Orders' => [
                'ru-RU' => 'Заказы',
                'uz-UZ' => 'Buyurtmalar',
            ],
            'Order details' => [
                'ru-RU' => 'Детали заказа',
                'uz-UZ' => 'Buyurtmalar tafsiloti',
            ],
            'Owner' => [
                'ru-RU' => 'Владелец',
                'uz-UZ' => 'Egasi',
            ],
            'Phone' => [
                'ru-RU' => 'Телефон',
                'uz-UZ' => 'Tel',
            ],
            'Region' => [
                'ru-RU' => 'Регион',
                'uz-UZ' => 'Viloyat',
            ],
            'Status' => [
                'ru-RU' => 'Статус',
                'uz-UZ' => 'Holat',
            ],
            'Comment' => [
                'ru-RU' => 'Комментарий',
                'uz-UZ' => 'Izoh',
            ],
            'In progress' => [
                'ru-RU' => 'В процессе',
                'uz-UZ' => 'Jarayonda',
            ],
            'Not assigned' => [
                'ru-RU' => 'Не назначено',
                'uz-UZ' => 'Biriktirilmagan',
            ],
            'Empty' => [
                'ru-RU' => 'Пусто',
                'uz-UZ' => 'Bo\'sh',
            ],
            'Active' => [
                'ru-RU' => 'Активный',
                'uz-UZ' => 'Aktiv',
            ],
            // Agent history
            'My Portfolio (CRM History)' => [
                'ru-RU' => 'Мое портфолио (История CRM)',
                'uz-UZ' => 'Mening Portfelim (CRM Tarix)',
            ],
            'List of all orders you processed.' => [
                'ru-RU' => 'Список всех обработанных вами заказов.',
                'uz-UZ' => 'Siz ishlab chiqqan barcha buyurtmalar ro\'yxati.',
            ],
            'Order ID' => [
                'ru-RU' => 'ID Заказа',
                'uz-UZ' => 'Buyurtma ID',
            ],
            'Product' => [
                'ru-RU' => 'Продукт',
                'uz-UZ' => 'Mahsulot',
            ],
            'Updated' => [
                'ru-RU' => 'Обновлено',
                'uz-UZ' => 'Yangilangan',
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

    public function safeDown()
    {
        echo "m260223_100410_new_translations cannot be reverted fully as it updates existing records.\n";
        return true;
    }
}
