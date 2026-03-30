<?php

namespace console\jobs;

use backend\modules\telegram\models\BotUser;
use common\models\MessageTemplate;
use common\models\User;
use frontend\modules\sms\SMSApiPlayMobile;
use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;

class BirthdaySmsJob extends BaseObject implements JobInterface
{
    const BIRTHDAY_WISH_SMS_TEMPLATE = 'birthday_wish_sms_template';

    public function execute($queue)
    {
        $template = MessageTemplate::findOne(['key' => self::BIRTHDAY_WISH_SMS_TEMPLATE]);

        if (!$template) {
            Yii::warning("Message template with key '" . self::BIRTHDAY_WISH_SMS_TEMPLATE . "' not found.", 'job-birthday-sms');
            return;
        }

        $users = User::find()
            ->where(['status' => User::STATUS_ACTIVE])
            ->andWhere("TO_CHAR(birth_date, 'MM-DD') = TO_CHAR(NOW(), 'MM-DD')")
            ->all();

        if (empty($users)) {
            Yii::info("No users with a birthday today.", 'job-birthday-sms');
            return;
        }

        Yii::info("Found " . count($users) . " user(s) with a birthday today.", 'job-birthday-sms');

        foreach ($users as $user) {
            /** @var User $user */
            if (empty($user->phone)) {
                Yii::warning("User #{$user->id} has no phone number, skipping.", 'job-birthday-sms');
                continue;
            }

            $payload = MessageTemplate::createPayloadInstance();
            $payload->load([
                'MessageTemplatePayload' => [
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'middle_name' => $user->middle_name,
                    'full_name' => $user->getFullName(),
                ]
            ]);

            $message = MessageTemplate::render($template->body, $payload->toArray());

            $api_client = new SMSApiPlayMobile();
            $api_client->type = \frontend\modules\sms\models\Sms::TYPE_BIRTHDAY;

            $telegram_user = BotUser::find(['phone' => $user->phone])->one();

            if ($telegram_user) {
                $telegram_user->sendMessageToUserCustom($message);
            }

            $data = [
                [
                    'recipient' => $user->phone,
                    'text' => $message,
                ]
            ];
            $api_client->prepareSMS($data);
            $result = $api_client->sendRequest();
            Yii::info("Birthday SMS processed for user #{$user->id} ({$user->phone}). Result code: " . (is_array($result) ? json_encode($result) : $result), 'job-birthday-sms');
        }
    }
}
