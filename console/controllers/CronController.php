<?php

namespace console\controllers;

use console\jobs\BirthdaySmsJob;
use Yii;
use yii\console\Controller;

class CronController extends Controller
{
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
