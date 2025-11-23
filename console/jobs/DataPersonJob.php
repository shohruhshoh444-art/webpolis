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
    /** @var string */
    public $filePath;
    /** @var int TTR (job maksimal ishlash vaqti sekundlarda) */
    public $ttr = 3600;
    /** @var int Retry attempts */
    public $attempts = 3;

    public function execute($queue)
    {
        try {
            $time_start = date('d.m.Y H:i:s');
            $service = new PolicyDriverImportService();
            $res = $service->importFromFile($this->filePath);
            Yii::warning($res);

            $time_end = date('d.m.Y H:i:s');
            $text = "Start: {$time_start}\n";
            if (is_array($res)) {
                $text .= implode(', ', array_keys($res));
                $text .= implode(', ', $res);
            }
            $text .= "End: {$time_end}\n";
            $res = sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => $text,
                'parse_mode' => 'HTML'
            ], BOT_TOKENT_SALE, 'datapersonjob_send_telegram');

        } catch (Throwable $e) {
            Yii::error("DataPersonJob error: " . $e->getMessage(), 'queue');
        }
    }
}
