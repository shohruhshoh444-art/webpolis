<?php


namespace common\library\uzumbank;


class ResponseStatus
{
    const ERROR_CODE_ACCESS_DENIED = '10001';
    const ERROR_CODE_JSON_PARAM = '10002';
    const ERROR_CODE_WRONG_REQUEST = '10003';
    const ERROR_CODE_WRONG_PARAMS = '10005';
    const ERROR_CODE_WRONG_SERVICE_ID = '10006';
    const ERROR_CODE_WRONG_ADDITIONAL_ATTR = '10007';
    const ERROR_CODE_ALREADY_PAYED = '10008';
    const ERROR_CODE_CANCELLED = '10009';
    const ERROR_CODE_WRONG_AMOUNT = '10011';
    const ERROR_CODE_TRANSACTION_NOT_FOUND = '10014';
    const ERROR_CODE_OTHER = '99999';

    public static function code()
    {
        return [
            'default' => [
                'uz' => 'EpolisPlus xizmati bilan ulanishda muammo!',
                'oz' => 'EpolisPlus хизмати билан уланишда муаммо!',
                'ru' => 'EpolisPlus Сервис временно недоступен!',
            ],
            '10100' => [
                'uz' => 'Паспортные данные сохранены',
                'oz' => 'Паспортные данные сохранены',
                'ru' => 'Паспортные данные сохранены',
            ],
            '10422' => [
                'uz' => 'Validatsiyada xalotik.',
                'oz' => 'Validatsiyada xalotik.',
                'ru' => 'Проверьте правильность заполнения формы.',
            ],

            '20100' => [
                'uz' => "Passport ma'lumotlari mavjud!",
                'oz' => "Passport ma'lumotlari mavjud!",
                'ru' => "Passport ma'lumotlari mavjud!",
            ],
            '20101' => [
                'uz' => 'Паспортные данные сохранены',
                'oz' => 'Паспортные данные сохранены',
                'ru' => 'Паспортные данные сохранены',
            ],
            '20422' => [
                'uz' => 'Validatsiyada xalotik.',
                'oz' => 'Validatsiyada xalotik.',
                'ru' => 'Проверьте правильность заполнения формы.',
            ],

            '30110' => [
                'uz' => "Ariza ko'rib chiqishga tavfsiya etildi.",
                'oz' => "Ariza ko'rib chiqishga tavfsiya etildi.",
                'ru' => "Заявка отправлена на рассмотрение",
            ],
            '30105' => [
                'uz' => "Kartaga bo'g'langan telefon raqam kiritilgan raqam bilan mos kelmadi.",
                'oz' => "Kartaga bo'g'langan telefon raqam kiritilgan raqam bilan mos kelmadi.",
                'ru' => "Номер телефона, прикрепленный к карте, не соответствует введенному номеру.",
            ],
            '30107' => [
                'uz' => "Karta scoringdan o'tmadi.",
                'oz' => "Karta scoringdan o'tmadi.",
                'ru' => "Ваша карта не удовлетворяет условиям.",
            ],
        ];
    }

    /**
     * Get current timestamp in seconds or milliseconds.
     * @param bool $milliseconds true - get timestamp in milliseconds, false - in seconds.
     * @return int current timestamp value
     */
    public static function timestamp($milliseconds = false)
    {
        if ($milliseconds) {
            return round(microtime(true)) * 1000; // milliseconds
        }

        return time(); // seconds
    }

}