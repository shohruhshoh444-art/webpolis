<?php

namespace console\jobs;

use common\components\CsvPolicyImportService;
use common\components\PolicyDriverImportService;
use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;
use yii\httpclient\Client;
use Throwable;

class DataPersonJob extends BaseObject implements JobInterface
{
    public $filePath;

    public function execute($queue)
    {
        try {
            $service = new PolicyDriverImportService();
            $res = $service->importFromFile($this->filePath);
            Yii::warning($res);

        } catch (Throwable $e) {
            Yii::error("DataPersonJob error: " . $e->getMessage(), 'queue');
        }
    }
}
