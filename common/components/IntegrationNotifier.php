<?php

namespace common\components;

use Yii;
use common\models\Settings;

class IntegrationNotifier
{
    const FORWARD_MESSAGE_ID_SUCCESS = 512259;
    const FORWARD_MESSAGE_ID_ERROR = 512251;

    public $forward_message_id = self::FORWARD_MESSAGE_ID_ERROR;
    /**
     * Integratsiya response monitoring
     *
     * @param int $errorCode Response code
     * @param string $serviceName Xizmat nomi (telegram xabar uchun)
     */
    public static function checkAndNotify(int $errorCode, string $serviceName = 'Integration')
    {
        $errorCodes = [503,];
        $settingKey = 'napp_' . md5($serviceName); // unique key per service

        // DB dan oldingi holatni o'qib olamiz
        $notified = Settings::getSettingValue($settingKey);
        $notified = $notified ? (bool)$notified : false;

        if (in_array($errorCode, $errorCodes)) {
            if (!$notified) {
                self::sendTelegramMessage(0);
                self::saveState($settingKey, 1); // DB ga saqlaymiz
            }
        } elseif ($errorCode == 0) {
            if ($notified) {
                self::sendTelegramMessage(1);
                self::saveState($settingKey, 0); // DB ga reset qilamiz
            }
        }
    }

    /**
     * DB ga holat saqlash
     *
     * @param string $key
     * @param int $value
     */
    protected static function saveState(string $key, int $value)
    {
        $model = Settings::findOne(['key' => $key]);
        if (!$model) {
            $model = new Settings();
            $model->key = $key;
            $model->label = "NAPP state for $key";
            $model->type = Settings::TYPE_CHECKBOX;
        }
        $model->value = $value;
        $model->save(false);
    }

    /**
     * Telegramga xabar yuborish
     *
     * @param string $message
     */
    protected static function sendTelegramMessage($status = false)
    {
        $bot_token = Yii::$app->params['tg.botTokenAgent'];
        $chat_id = Yii::$app->params['tg.chat_id_notifer_log']; //-1002810684860
        $chat_id_2 = Yii::$app->params['tg.chat_id_notifer_log_2']; //-1001288733951
        if ($status) {
            $forward_message_id = self::FORWARD_MESSAGE_ID_SUCCESS;
        } else {
            $forward_message_id = self::FORWARD_MESSAGE_ID_ERROR;
        }

        $res = sendTelegramData('copyMessage', [
            'chat_id' => $chat_id,
            'from_chat_id' => '127566656',
            'protect_content' => true,
            'message_id' => $forward_message_id,
        ],$bot_token,'napp_status_bot_user');

        $res = sendTelegramData('copyMessage', [
            'chat_id' => $chat_id_2,
            'from_chat_id' => '127566656',
            'protect_content' => true,
            'message_id' => $forward_message_id,
        ],$bot_token,'napp_status_bot_user');
    }
}
