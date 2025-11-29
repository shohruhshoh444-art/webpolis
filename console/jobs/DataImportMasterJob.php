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
    /** @var int */
    public $postId; // Controllerdan kelgan ID

    public function execute($queue)
    {
        try {

            $time_start = date('d.m.Y H:i:s');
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

            $cacheKey = "import_job_counter_" . $this->postId;
            $cacheKeyItem = "import_item_counter_" . $this->postId;

            // Cacheni o'rnatamiz: Masalan 50 ta batch bor
            Yii::$app->cache->set($cacheKey, 1, 3600);
            Yii::$app->cache->set($cacheKeyItem, 0, 3600);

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

                    // 1. Counter ni oshiramiz (+1)
                    self::incrementCache($cacheKey);

                    $priority = ($this->type == 'vehicle') ? 4000 : 16000;
                    Yii::$app->queue->priority($priority)->push(new ImportBatchJob([
                        'rows' => $batch,
                        'type' => $this->type,
                        'postId' => $this->postId, // Childga ham ID beramiz
                        'cacheKey' => $cacheKey,    // Kalitni ham beramiz
                        'cacheKeyItem' => $cacheKeyItem,    // Kalitni ham beramiz
                        'timeStart' => $time_start,    // $time_start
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

                // 1. Counter ni oshiramiz (+1)
                self::incrementCache($cacheKey);

                Yii::$app->queue->priority(5000)->push(new ImportBatchJob([
                    'rows' => $batch,
                    'type' => $this->type,
                    'postId' => $this->postId, // Childga ham ID beramiz
                    'cacheKey' => $cacheKey,    // Kalitni ham beramiz
                    'cacheKeyItem' => $cacheKeyItem,    // Kalitni ham beramiz
                    'timeStart' => $time_start,    // $time_start
                ]));
            }

            fclose($handle);

            // DIQQAT: Master o'z ishini tugatdi, endi "Master Lock" (1) ni olib tashlaymiz.
            // Agar workerlar allaqachon tugagan bo'lsa, bu  yerda 0 ga tushadi.
            // Agar workerlar hali ishlayotgan bo'lsa, 1 ga kamayadi va workerlar davom etadi.
            $remaining = self::decrementCache($cacheKey);

            // Agar Master eng oxirgi bo'lib tugatsa (juda kamdan-kam holat, lekin bo'lishi mumkin)
            // Finalize qilish kerak bo'ladi. Lekin odatda workerlar sekinroq ishlaydi.
            // Ehtiyot shart: Agar $remaining == 0 bo'lsa, demak workerlar tugab bo'lgan, Master oxirgi edi.
            if ($remaining === 0) {
                $cacheValItem = Yii::$app->cache->get($cacheKeyItem);
                // Bu yerda ImportBatchJob dagi finalizeImport logikasini chaqirish kerak
                ImportBatchJob::finalizeImport($this->postId, $this->cacheKey, $this->cacheKeyItem, $this->type, $this->timeStart);
            }

            Yii::info("CSV Import Master Job finished. Total chunks created.");

            $time_end = date('d.m.Y H:i:s');
            $text = "{$this->type}\n";
            $text .= "Start: {$time_start}\n";
            $text .= "Rows: {$rowCount}\n";
            $text .= "End: {$time_end}\n";
            $text .= "@Shohrux_505 \n";
            $res = sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => $text,
                'parse_mode' => 'HTML'
            ], BOT_TOKENT_SALE, "{$this->type}_send_telegram");

        } catch (Throwable $e) {
            Yii::error("DataImportMasterJob error: " . $e->getMessage(), 'queue');
        }
    }

    // Helper funksiyalar (ImportBatchJob da ham shunday ishlatish kerak)
    public static function incrementCache($key, $count = 1) {
        $val = Yii::$app->cache->get($key);
        $val = ($val === false) ? 0 : $val;
        $val += $count;
        Yii::$app->cache->set($key, $val, 3600);
        return $val;
    }

    public static function decrementCache($key) {
        $val = Yii::$app->cache->get($key);
        if ($val !== false) {
            $val--;
            Yii::$app->cache->set($key, $val, 3600);
            return $val;
        }
        return 0;
    }
}
