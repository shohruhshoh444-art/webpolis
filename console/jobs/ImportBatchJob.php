<?php
namespace console\jobs;

use common\components\PolicyDriverImportService;
use common\components\CsvPolicyImportService;
use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;

class ImportBatchJob extends BaseObject implements JobInterface
{
    /** @var array */
    public $rows; // 1000 qatorli array
    /** @var string */
    public $type; // 'vehicle' yoki 'person'
    /** @var boolean */
    public $isLast = false; // 'vehicle' yoki 'person'

    public function execute($queue)
    {
        if ($this->type === 'person') {
            $service = new PolicyDriverImportService();
            // Service ichida processBatch funksiyasini public qilish kerak
            $service->processBatch($this->rows);
        } elseif ($this->type === 'vehicle') {
            $service = new CsvPolicyImportService();
            // CsvPolicyImportService da bu metod "protected", uni "public" ga o'zgartiring
            $service->processBatch($this->rows);
        }
        if ($this->isLast) {
            $time_end = date('d.m.Y H:i:s');
            Yii::info("DataImportMasterJobOut ImportBatchJob Finished: {$time_end}");
        }
    }
}