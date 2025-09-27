<?php

use yii\db\Migration;

/**
 * Class m250927_124112_new_translations_for_reset_password
 */
class m250927_124112_new_translations_for_reset_password extends Migration
{
    public $messages = [
        'If you forgot your password you can {resetLink}.' => [
            'ru-RU' => 'Если вы забыли пароль, вы можете {resetLink}.',
            'uz-UZ' => 'Agar parolingizni unutgan bo‘lsangiz, uni {resetLink}.'
        ],
        'reset it' => [
            'ru-RU' => 'сбросить его',
            'uz-UZ' => 'tiklashingiz mumkin'
        ],
        'OTP Code' => [
            'ru-RU' => 'Код подтверждения',
            'uz-UZ' => 'Tasdiqlash kodi',
        ],
        'Password' => [
            'ru-RU' => 'Пароль',
            'uz-UZ' => 'Parol',
        ],
        'Retype Password' => [
            'ru-RU' => 'Повторите пароль',
            'uz-UZ' => 'Parolni qayta kiriting',
        ],
        'Please choose your new password:' => [
            'ru-RU' => 'Пожалуйста, выберите новый пароль:',
            'uz-UZ' => 'Yangi parolingizni tanlang:',
        ],
        'Reset password' => [
            'ru-RU' => 'Сбросить пароль',
            'uz-UZ' => 'Parolni tiklash',
        ],
        'Request password reset' => [
            'ru-RU' => 'Запрос на сброс пароля',
            'uz-UZ' => 'Parolni tiklashni so‘rash',
        ],
        'Please fill out your phone number. A code will be sent to you.' => [
            'ru-RU' => 'Пожалуйста, введите свой номер телефона. Вам будет отправлен код.',
            'uz-UZ' => 'Telefon raqamingizni kiriting. Sizga kod yuboriladi.',
        ],
        'Send' => [
            'ru-RU' => 'Отправить',
            'uz-UZ' => 'Yuborish',
        ],
        'For example 9981234545' => [
            'ru-RU' => 'Например, 9981234545',
            'uz-UZ' => 'Masalan, 9981234545',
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
        echo "m250927_124112_new_translations_for_reset_password cannot be reverted.\n";

        return false;
    }
    */
}
