<?php

namespace console\jobs;

use common\components\CsvPolicyImportService;
use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;
use yii\httpclient\Client;
use Throwable;

class DataVehicleJob extends BaseObject implements JobInterface
{
    public $filePath;

    public function execute($queue)
    {
        try {
            $service = new CsvPolicyImportService();
            $res = $service->importFromFile($this->filePath);
            Yii::warning($res);

        } catch (Throwable $e) {
            Yii::error("DataVehicleJob error: " . $e->getMessage(), 'queue');
        }
    }
}
