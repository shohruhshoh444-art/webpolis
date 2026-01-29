<?php

namespace console\controllers;

use console\jobs\BirthdaySmsJob;
use console\jobs\SyncOsgoJob;
use Yii;
use yii\console\Controller;
use yii\db\Query;

class CronController extends Controller
{
    public function actionSendBirthdaySms()
    {
        Yii::$app->queue->push(new BirthdaySmsJob());
        $this->stdout("BirthdaySmsJob has been added to the queue.\n");
        Yii::info("BirthdaySmsJob has been added to the queue.", 'cron-controller');
    }

    public function actionTmpDelete()
    {
        $last=85891;
        $bot_token = !empty(Yii::$app->params['tg.botTokenRobotTMP']) ? Yii::$app->params['tg.botTokenRobotTMP'] : null;
        if (!empty($bot_token)) {
            for ($i=52023; $i <= $last; $i++) {
                $params = [
                    'chat_id' => '127566656',
                    'message_id' => $i,
                ];
                $res = sendTelegramData('deleteMessage', $params, $bot_token);
            }
        }
    }

    /**
     * Eski, Queue ga yozilmagan policy_osgo yozuvlarini SyncOsgoJob ga joylaydi.
     */
    public function actionSyncMissedPolicies()
    {
        $limitDateStart = '2025-12-25 00:00:00'; // Job qo'shilgan sanadan oldingi sanani kiriting
        $limitStartTimestamp = strtotime($limitDateStart);
        $limitDate = '2026-12-31 00:00:00'; // Job qo'shilgan sanadan oldingi sanani kiriting
        $limitTimestamp = strtotime($limitDate);
        // Yoki policy_osgo tabloda 'is_synced' / 'queue_status' kabi ustun bo'lsa, shundan foydalanish kerak!

        $message_1 = "Queue ga yozilmagan OSGO policylarini tekshirish boshlandi...\n";
        Yii::info($message_1);
        echo $message_1;
        $i = 0;

        //---------------------------------------------------------
        // !!! each() o'rniga all() ni sinab ko'rish
        //---------------------------------------------------------

        $query = (new \yii\db\Query())
            ->select(['id'])
            ->from('policy_osgo')
            // Real shartni qayta tiklaymiz:
            ->where(['>', 'created_at', $limitStartTimestamp])
            ->andWhere(['<', 'created_at', $limitTimestamp])
            // DIQQAT: Katta jadvallarda samaradorlik uchun ORDER BY sharti zarur.
            // Agar ID avto-increment bo'lsa, shu orqali saralash eng yaxshisidir.
            ->orderBy(['id' => SORT_ASC]);
            //->limit(5); // Faqat 10 ta yozuvni sinov uchun olamiz

        // batch(1000) har safar 1000 tadan yozuvni yuklaydi
        foreach ($query->batch(1000, Yii::$app->db) as $rows) {
            foreach ($rows as $row) {

                // Har bir Policy ID uchun alohida Job yaratib Queuega tashlaymiz
                Yii::$app->queue->priority(20000)->push(new SyncOsgoJob([
                    'policyOsgoId' => $row['id'],
                ]));

                $i++;
            }

            // Jarayon uzoq davom etsa, har 5000 tadan keyin holatni ekranga chop etish
            if ($i % 5000 === 0) {
                echo "Pushed $i jobs so far...\n";
            }
        }

        $message_1 = "Jami $i ta Policy SyncOsgoJob ga joylandi.\n";
        Yii::info($message_1);
        echo $message_1;
        return 0;
    }

}
