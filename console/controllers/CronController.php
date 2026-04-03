<?php

namespace console\controllers;

use backend\modules\policy\models\Company;
use backend\modules\policy\models\HandBookIns;
use backend\modules\policy\models\PolicyAccidentTariff;
use backend\modules\policy\models\PolicyMinikaskoTariff;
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

    /**
     * Har kecha 00:00 da My Insurance API dan baxtsiz hodisa tarifflarini
     * olib policy_accident_tariff jadvaliga saqlaydi.
     *
     * Cron: 0 0 * * * /path/to/yii cron/sync-accident-tariffs >> /path/to/runtime/logs/cron.log 2>&1
     */
    public function actionSyncAccidentTariffs()
    {
        $startMsg = "[" . date('Y-m-d H:i:s') . "] Accident tariffs sync boshlandi...\n";
        echo $startMsg;
        Yii::info($startMsg, 'cron-accident-tariffs');

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_MYINSURANCE);
        $handBookService->setLogin(Yii::$app->params['myInsuranceLogin']);
        $handBookService->setPassword(Yii::$app->params['myInsurancePassword']);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);
        $handBookService->setMethod(HandBookIns::METHOD_ACCIDENT_GET_PRODUCTS);

        $data = $handBookService->sendRequestIns();

        $items = $data['items'] ?? $data;

        if (empty($items) || !is_array($items)) {
            $errMsg = "API dan ma'lumot kelmadi yoki noto'g'ri format.\n";
            echo $errMsg;
            Yii::error($errMsg, 'cron-accident-tariffs');
            return 1;
        }

        // Schema refresh to avoid stale column cache
        try {
            Yii::$app->db->getSchema()->refresh();
            Yii::$app->db->getSchema()->refreshTableSchema('policy_accident_tariff');
        } catch (\Exception $e) {}

        $currentApiIds = [];
        $synced = 0;
        $weight = 0;

        foreach ($items as $item) {
            $productCode = $item['product_code'] ?? ($item['productCode'] ?? '');
            $api_id = (int)($item['product_id'] ?? ($item['id'] ?? 0));
            if ($api_id <= 0) continue;

            $currentApiIds[] = $api_id;

            $model = PolicyAccidentTariff::findOne(['ins_id' => $api_id]);
            if (!$model) {
                $model = new PolicyAccidentTariff();
                $model->ins_id = $api_id;
            }
            $model->name             = $productCode; // legacy field kept for backward compat
            $model->product_code     = $productCode;
            $model->product_name_uzb = $item['product_name_uzb'] ?? null;
            $model->product_name_rus = $item['product_name_rus'] ?? null;
            $model->value            = (float)($item['liability_min'] ?? 0); // liability_min
            $model->premium          = (float)($item['liability_max'] ?? 0); // liability_max
            $model->status           = 1;
            $model->weight           = ++$weight;

            if ($model->save(false)) {
                $synced++;
            } else {
                Yii::error("Tariff saqlashda xatolik (ins_id={$api_id}): " . json_encode($model->errors), 'cron-accident-tariffs');
            }
        }

        // Deactivate tariffs no longer returned by the API
        if (!empty($currentApiIds)) {
            PolicyAccidentTariff::updateAll(
                ['status' => 0],
                ['and', ['not in', 'ins_id', $currentApiIds], ['not', ['product_code' => null]]]
            );
        }

        $doneMsg = "[" . date('Y-m-d H:i:s') . "] Yakunlandi. Jami {$synced} ta tariff sinxronlashtirildi.\n";
        echo $doneMsg;
        Yii::info($doneMsg, 'cron-accident-tariffs');

        return 0;
    }

    /**
     * Har kecha 00:00 da Neo API dan MiniKasko tarifflarini
     * olib policy_minikasko_tariff jadvaliga saqlaydi.
     *
     * Cron: 0 0 * * * /path/to/yii cron/sync-minikasko-tariffs >> /path/to/runtime/logs/cron.log 2>&1
     */
    public function actionSyncMinikaskoTariffs()
    {
        $startMsg = "[" . date('Y-m-d H:i:s') . "] MiniKasko tariffs sync boshlandi...\n";
        echo $startMsg;
        Yii::info($startMsg, 'cron-minikasko-tariffs');

        $company = \backend\modules\policy\models\Company::findOne(Company::COMPANY_NEO);
        if (!$company || empty($company->base_url_api)) {
            $errMsg = "Neo company topilmadi yoki base_url_api bo'sh.\n";
            echo $errMsg;
            Yii::error($errMsg, 'cron-minikasko-tariffs');
            return 1;
        }

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl($company->base_url_api);
        $handBookService->setMethod(HandBookIns::METHOD_MINIKASKO_GET_TARIFFS);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);

        if (!empty($company->login)) {
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
        }

        $data = $handBookService->sendRequestIns();
        $tariffs = [];
        if (!empty($data) && is_array($data)) {
            $tariffs = $data['tariffs'] ?? ($data['items'] ?? $data);
        }

        if (empty($tariffs) || !is_array($tariffs)) {
            $errMsg = "API dan tarifflar kelmadi yoki noto'g'ri format.\n";
            echo $errMsg;
            Yii::error($errMsg, 'cron-minikasko-tariffs');
            return 1;
        }

        $weight = 0;
        $synced = 0;
        $apiIds = [];

        foreach ($tariffs as $t) {
            $apiId = (int)($t['id'] ?? 0);
            $apiIds[] = $apiId;

            $model = PolicyMinikaskoTariff::findOne(['api_id' => $apiId]);
            if (!$model) {
                $model = new PolicyMinikaskoTariff();
                $model->api_id = $apiId;
            }
            $model->name           = $t['name'] ?? null;
            $model->color          = $t['color'] ?? null;
            $model->price          = (int)($t['price'] ?? 0);
            $model->liability      = (int)($t['liability'] ?? 0);
            $model->description_uz = $t['description_uz'] ?? null;
            $model->description_ru = $t['description_ru'] ?? null;
            $model->description_en = $t['description_en'] ?? null;
            $model->weight         = ++$weight;
            $model->status         = 1;

            if ($model->save(false)) {
                $synced++;
            } else {
                Yii::error("MiniKasko tariff saqlashda xatolik (api_id={$apiId}): " . json_encode($model->errors), 'cron-minikasko-tariffs');
            }
        }

        // Deactivate tariffs no longer in the API
        if (!empty($apiIds)) {
            PolicyMinikaskoTariff::updateAll(['status' => 0], ['not in', 'api_id', $apiIds]);
        }

        $doneMsg = "[" . date('Y-m-d H:i:s') . "] Yakunlandi. Jami {$synced} ta MiniKasko tariff sinxronlashtirildi.\n";
        echo $doneMsg;
        Yii::info($doneMsg, 'cron-minikasko-tariffs');

        return 0;
    }

}
