<?php

namespace console\controllers;

use common\components\CsvPolicyImportService;
use common\components\PolicyDriverImportService;
use console\jobs\BirthdaySmsJob;
use console\jobs\SyncOsgoJob;
use Yii;
use yii\console\Controller;
use yii\db\Query;

class CronController extends Controller
{
    public $path = '/uploads/template/25-1-vehicle.xlsx';

    public function actionImportData()
    {
        $import = new CsvPolicyImportService();
        $res = $import->importFromFile($this->path);
        print_r($res);
    }

    public function actionImportDataPerson()
    {
        $import = new PolicyDriverImportService();
        $res = $import->importFromFile('/uploads/template/25-1-passport.xlsx');
        dd($res);
    }

    public function actionSendBirthdaySms()
    {
        Yii::$app->queue->push(new BirthdaySmsJob());
        $this->stdout("BirthdaySmsJob has been added to the queue.\n");
        Yii::info("BirthdaySmsJob has been added to the queue.", 'cron-controller');
    }


    public function actionCleanOldPdf()
    {
        $path = "uploads/policy/osgo";

        $command = "find $path -type f -name '*.pdf' \\( -mtime +5 -o -size +400k \\) -delete";

        exec($command);

        echo "PDF cleanup completed.\n";
    }

    /**
     * Eski, Queue ga yozilmagan policy_osgo yozuvlarini SyncOsgoJob ga joylaydi.
     */
    public function actionSyncMissedPolicies()
    {
        $limitDate = '2026-01-01 00:00:00'; // Job qo'shilgan sanadan oldingi sanani kiriting
        // Yoki policy_osgo tabloda 'is_synced' / 'queue_status' kabi ustun bo'lsa, shundan foydalanish kerak!

        $message_1 = "Queue ga yozilmagan OSGO policylarini tekshirish boshlandi...";
        Yii::info($message_1);
        $i = 0;

        // DIQQAT: Query::each() ishlatilmoqda - bu RAMni to'ldirmaydi!
        (new Query())
            ->select(['id'])
            ->from('policy_osgo')
            // MISOL SHART: Faqat 'created_at' shu sanadan oldin bo'lgan yozuvlar
            ->where(['<', 'created_at', strtotime($limitDate)])
            // Qanday shart bo'lsa ham, shu yerda yoziladi
            //->andWhere(['is_queued' => false]) // Agar tabloda shunday ustun bo'lsa, eng yaxshisi shu
            ->each(1000, function ($row) use (&$i) {

                // Har bir Policy ID uchun alohida Job yaratib Queuega tashlaymiz
                Yii::$app->queue->priority(20000)->push(new SyncOsgoJob([
                    'policyOsgoId' => $row['id'],
                ])); //

                $i++;
                if ($i % 5000 === 0) {
                    echo "Pushed $i jobs so far...\n";
                }
            });

        $message_1 = "Jami $i ta Policy SyncOsgoJob ga joylandi.";
        Yii::info($message_1);
        return static::EXIT_CODE_NORMAL;
    }

}
