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
        $chat_idies = Yii::$app->params['tg.tg.chat_idies_notifer_log']; // []
        if ($status) {
            $forward_message_id = self::FORWARD_MESSAGE_ID_SUCCESS;
        } else {
            $forward_message_id = self::FORWARD_MESSAGE_ID_ERROR;
        }

        if (!empty($chat_idies)) {
            foreach ($chat_idies as $chat_id) {
                $res = sendTelegramData('copyMessage', [
                    'chat_id' => $chat_id,
                    'from_chat_id' => '127566656',
                    'protect_content' => true,
                    'message_id' => $forward_message_id,
                ],$bot_token,'napp_status_bot_user');

            }
        }
    }
}
