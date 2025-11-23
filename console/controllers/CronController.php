<?php

namespace console\controllers;

use common\components\CsvPolicyImportService;
use common\components\PolicyDriverImportService;
use console\jobs\BirthdaySmsJob;
use Yii;
use yii\console\Controller;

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

}
