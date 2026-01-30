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
        $last = 85891;
        $start = 52023;
        $bot_token = Yii::$app->params['tg.botTokenRobotTMP'] ?? null;

        if (empty($bot_token)) {
            echo "Bot token topilmadi!\n";
            return;
        }

        $batchSize = 30;      // Har bir partiyada nechta xabar
        $batchDelay = 2;      // Partiyalar orasida kutish (soniya)
        $requestDelay = 0.05; // Har bir so'rov orasida kutish (50ms)

        $deleted = 0;
        $failed = 0;
        $rateLimited = false;

        for ($i = $start; $i <= $last; $i++) {

            // Rate limit bo'lsa to'xtash
            if ($rateLimited) {
                echo "Rate limit! 60 soniya kutilmoqda...\n";
                sleep(60);
                $rateLimited = false;
            }

            $params = [
                'chat_id' => '127566656',
                'message_id' => $i,
            ];

            $res = sendTelegramData('deleteMessage', $params, $bot_token, 'POST', true);

            // Natijani tekshirish
            if (!empty($res['ok'])) {
                $deleted++;
            } elseif (!empty($res['error_code'])) {
                if ($res['error_code'] == 429) {
                    // Rate limit - kutish
                    $retryAfter = $res['parameters']['retry_after'] ?? 60;
                    echo "429 xatosi! {$retryAfter} soniya kutilmoqda...\n";
                    sleep($retryAfter + 1);
                    $i--; // Shu xabarni qayta urinish
                    continue;
                } elseif ($res['error_code'] == 400) {
                    // Xabar topilmadi - o'tkazib yuborish
                    $failed++;
                }
            }

            // Har bir so'rovdan keyin kichik pauza
            usleep($requestDelay * 1000000); // 50ms

            // Har 30 ta so'rovdan keyin kattaroq pauza
            if (($i - $start + 1) % $batchSize == 0) {
                echo "Progress: " . ($i - $start + 1) . " / " . ($last - $start + 1) . " (Deleted: {$deleted}, Failed: {$failed})\n";
                sleep($batchDelay);
            }
        }

        echo "\n=== YAKUNLANDI ===\n";
        echo "Jami: " . ($last - $start + 1) . "\n";
        echo "O'chirildi: {$deleted}\n";
        echo "Xato: {$failed}\n";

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
