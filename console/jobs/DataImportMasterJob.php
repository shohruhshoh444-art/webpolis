<?php

namespace console\jobs;

use common\components\CsvPolicyImportService;
use common\components\PolicyDriverImportService;
use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;
use yii\httpclient\Client;
use Throwable;

class DataImportMasterJob extends BaseObject implements JobInterface
{
    /** @var string */
    public $filePath;
    /** @var string */
    public $type;

    public function execute($queue)
    {
        try {

            $time_start = date('d.m.Y H:i:s');

            Yii::info("DataImportMasterJobOut Started: {$time_start}");

            // CSV uchun RAM ko'p kerak emas, lekin vaqt kerak bo'lishi mumkin

            @set_time_limit(0);
            ini_set('max_execution_time', '0');

            // Memory oshirish
            ini_set('memory_limit', '2048M');

            $absolutePath = Yii::getAlias('@rootDir') . $this->filePath;

            if (!file_exists($absolutePath)) {
                Yii::error("CSV file not found: $absolutePath");
                return;
            }

            $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
            if (!in_array($ext, ['csv'])) {
                Yii::error("Unsupported extension: $ext");
                return;
            }

            $handle = fopen($absolutePath, 'r');
            if ($handle === false) {
                Yii::error("Cannot open CSV: $absolutePath");
                return;
            }

            if ($this->type == 'vehicle') {
                $service = new CsvPolicyImportService();
            } else {
                $service = new PolicyDriverImportService();
            }
            // Header o'qib olish
            $header = fgetcsv($handle, 0, ';'); // CSV delimiterni tekshiring (, yoki ;)
            $map = $service->mapHeader($header); // Bu metodni public qilish kerak

            $batch = [];
            $batchSize = 1000; // Har bir workerga 1000 tadan
            $rowCount = 0;

            // Qator-ma-qator o'qish (RAM to'lmaydi)
            while (($row = fgetcsv($handle, 0, ';')) !== false) {
                // Ba'zan Excel bo'sh qatorlar qo'shib yuboradi, tekshiramiz
                if (array_filter($row) === []) continue;

                // Parsing
                $parsed = $service->parseRow($row, $map); // Bu metodni ham public qilish kerak
                if ($parsed) {
                    $batch[] = $parsed;
                }

                // Batch to'lsa, Queuega otamiz
                if (count($batch) >= $batchSize) {
                    $priority = ($this->type == 'vehicle') ? 4000 : 16000;
                    Yii::$app->queue->priority($priority)->push(new ImportBatchJob([
                        'rows' => $batch,
                        'type' => $this->type
                    ]));

                    $batch = []; // RAMni bo'shatamiz

                    // Har 10 mingta qatorda garbage collector chaqirish (RAMni tozalab turish uchun)
                    if (++$rowCount % 10000 === 0) {
                        if (function_exists('gc_collect_cycles')) gc_collect_cycles();
                    }
                }
            }

            // Qolgan-qutganlarni yuborish
            if (!empty($batch)) {
                Yii::$app->queue->priority(5000)->push(new ImportBatchJob([
                    'rows' => $batch,
                    'type' => $this->type,
                    'isLast' => ($this->type === 'person') ?? false,
                ]));
            }

            fclose($handle);
            Yii::info("CSV Import Master Job finished. Total chunks created.");

            $time_end = date('d.m.Y H:i:s');
            $text = "{$this->type}\n";
            $text .= "Start: {$time_start}\n";
            $text .= "Rows: {$rowCount}\n";
            $text .= "End: {$time_end}\n";
            $res = sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => $text,
                'parse_mode' => 'HTML'
            ], BOT_TOKENT_SALE, "{$this->type}_send_telegram");
            Yii::info("DataImportMasterJobOut Finished: {$time_end}");

        } catch (Throwable $e) {
            Yii::error("DataImportMasterJob error: " . $e->getMessage(), 'queue');
        }
    }
}
