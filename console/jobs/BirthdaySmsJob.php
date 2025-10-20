<?php

namespace console\jobs;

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
            ->andWhere("DATE_FORMAT(birth_date, '%m-%d') = DATE_FORMAT(NOW(), '%m-%d')")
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

            if (YII_ENV_PROD) {
                $api_client = new SMSApiPlayMobile();
                $response = $api_client->sendSmsRaw($user->phone, $message);
                Yii::info("SMS sent to user #{$user->id} ({$user->phone}). Status: {$response}", 'job-birthday-sms');
            } else {
                Yii::info("DEV MODE: Would send SMS to user #{$user->id} ({$user->phone}): '{$message}'", 'job-birthday-sms');
            }
        }
    }
}
