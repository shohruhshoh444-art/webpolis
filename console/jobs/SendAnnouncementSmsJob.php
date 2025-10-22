<?php

namespace console\jobs;

use backend\models\post\PostRegions;
use backend\models\post\Posts;
use backend\modules\handbook\models\HandbookFondRegion;
use common\models\User;
use frontend\modules\sms\models\Sms;
use frontend\modules\sms\SMSApiPlayMobile;
use Yii;
use backend\modules\telegram\models\BotUser;
use yii\base\BaseObject;
use yii\queue\JobInterface;

class SendAnnouncementSmsJob extends BaseObject implements JobInterface
{
    public $postId;
    public $sendSms;
    /* ------------------------------------------------------------------
     * 1. Load the post
     * ------------------------------------------------------------------ */

    public function execute($queue)
    {
        $post = Posts::findOne($this->postId);
        if (!$post) {
            Yii::info("Post {$this->postId} not found – job terminating.", 'queue-sms-dry-run');
            return;
        }

        if ($this->sendSms) {


            Yii::info("Processing post #{$this->postId} «{$post->title}»", 'queue-sms-dry-run');

            $regionIds = PostRegions::find()
                ->select('regions')
                ->where(['post_id' => $this->postId])
                ->column();

            if (empty($regionIds)) {
                Yii::info("No regions linked to post #{$this->postId} – nothing to do.", 'queue-sms-dry-run');
                return;
            }

            Yii::info("Post #{$this->postId} is linked to regions: " . implode(', ', $regionIds), 'queue-sms-dry-run');

            $districtIds = HandbookFondRegion::find()
                ->select('ins_id')
                ->where(['in', 'parent_id', $regionIds])
                ->column();

            if (empty($districtIds)) {
                Yii::info("No districts found under regions " . implode(', ', $regionIds) . ' – job done.', 'queue-sms-dry-run');
                return;
            }

            Yii::info('Districts to be targeted: ' . implode(', ', $districtIds), 'queue-sms-dry-run');

            $users = User::find()
                ->where(['in', 'district_id', $districtIds])
                ->all();

            if (empty($users)) {
                Yii::info('No users found in the selected districts.', 'queue-sms-dry-run');
                return;
            }

            $recipients = [];
            foreach ($users as $user) {
                if (!empty($user->phone)) {
                    $recipients[] = [
                        'id'    => $user->id,
                        'phone' => $user->phone,
                        'title' => $post->title,
                    ];
                }
            }

            if (empty($recipients)) {
                Yii::info('No users with a phone number – nothing to send.', 'queue-sms-dry-run');
                return;
            }

            if (YII_ENV_PROD) {
                // Production: log only
                Yii::info("DRY-RUN: would send SMS for post #{$this->postId} to " . count($recipients) . ' user(s).', 'queue-sms-dry-run');
                foreach ($recipients as $r) {
                    Yii::info("DRY-RUN SMS -> user #{$r['id']} ({$r['phone']}): «{$r['title']}»", 'queue-sms-dry-run');
                }
            } else {
                // Dev / staging: really send (or keep the dry-run if you prefer)
                foreach ($recipients as $r) {
                    $api_client = new SMSApiPlayMobile();
                    $response = $api_client->sendSmsRaw($r['phone'], $r['title']);
                    Yii::info("SMS sent to user #{$r['id']} ({$r['phone']})", 'queue-sms-dry-run');
                    Yii::info("Status {$response}", 'queue-sms-dry-run');
                }
            }
        }
    }
}
