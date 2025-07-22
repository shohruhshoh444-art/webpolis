<?php

use yii\db\Migration;

/**
 * Class m250722_183000_add_backend_messages_with_translations
 */
class m250722_133449_new_translations extends Migration
{
    public function safeUp()
    {
        $messages = [
            'Companies updated successfully' => [
                'ru-RU' => 'Компании успешно обновлены',
                'uz-UZ' => 'Kompaniyalar muvaffaqiyatli yangilandi',
            ],
            'Error updating companies: {error}' => [
                'ru-RU' => 'Ошибка при обновлении компаний: {error}',
                'uz-UZ' => 'Kompaniyalarni yangilashda xatolik: {error}',
            ],
            'Manage Companies for Agent: {username}' => [
                'ru-RU' => 'Управление компаниями для агента: {username}',
                'uz-UZ' => 'Agent uchun kompaniyalarni boshqarish: {username}',
            ],
            'Agents' => [
                'ru-RU' => 'Агенты',
                'uz-UZ' => 'Agentlar',
            ],
            'Manage Companies' => [
                'ru-RU' => 'Управление компаниями',
                'uz-UZ' => 'Kompaniyalarni boshqarish',
            ],
            'Company' => [
                'ru-RU' => 'Компания',
                'uz-UZ' => 'Kompaniya',
            ],
            'Status' => [
                'ru-RU' => 'Статус',
                'uz-UZ' => 'Holat',
            ],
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

    public function safeDown()
    {
        $messages = [
            'Companies updated successfully',
            'Error updating companies: {error}',
            'Manage Companies for Agent: {username}',
            'Agents',
            'Manage Companies',
            'Company',
            'Status',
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
}

