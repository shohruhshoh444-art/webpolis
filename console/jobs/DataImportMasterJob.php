<?php

namespace console\jobs;

use common\services\CsvPolicyImportService;
use common\services\PolicyDriverImportService;
use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;
use Throwable;

class DataImportMasterJob extends BaseObject implements JobInterface
{
    /** @var string */
    public $filePath;
    /** @var string */
    public $type;
    /** @var int */
    public $postId;

    public function execute($queue)
    {
        try {
            $time_start = date('d.m.Y H:i:s');

            @set_time_limit(0);
            ini_set('max_execution_time', '0');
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
            $cacheLockKey = "import_finalize_lock_" . $this->postId;

            // Database counterlarni tozalab, yangi boshlaymiz
            self::resetCounters($this->postId);

            // Finalize lock'ni ham tozalaymiz (cache'da)
            Yii::$app->cache->delete($cacheLockKey);

            // Master uchun 1 qo'yamiz (Master o'zi ham hisoblanadi)
            self::atomicIncrement($cacheKey, 1);

            if ($this->type == 'vehicle') {
                $service = new CsvPolicyImportService();
            } else {
                $service = new PolicyDriverImportService();
            }

            // ===== DEBUG: Delimiter aniqlash =====
            $firstLine = fgets($handle);
            rewind($handle); // Qaytadan boshiga

            // Avtomatik delimiter aniqlash
            $delimiter = ';';
            if ($firstLine) {
                $semicolonCount = substr_count($firstLine, ';');
                $commaCount = substr_count($firstLine, ',');
                $tabCount = substr_count($firstLine, "\t");

                if ($commaCount > $semicolonCount && $commaCount > $tabCount) {
                    $delimiter = ',';
                } elseif ($tabCount > $semicolonCount && $tabCount > $commaCount) {
                    $delimiter = "\t";
                }

                Yii::info("CSV Delimiter detected: '{$delimiter}' (;={$semicolonCount}, ,={$commaCount}, tab={$tabCount})");
            }
            // ===== END DEBUG =====

            $header = fgetcsv($handle, 0, $delimiter);

            // ===== DEBUG: Header tekshirish =====
            Yii::info("CSV Header columns: " . count($header) . " - " . json_encode(array_slice($header, 0, 5)));
            // ===== END DEBUG =====

            $map = $service->mapHeader($header);

            // ===== DEBUG: Map tekshirish =====
            Yii::info("CSV Header map: " . json_encode($map));
            // ===== END DEBUG =====

            $batch = [];
            $batchSize = 1000;
            $rowCount = 0;
            $batchCount = 0;
            $skippedRows = 0; // DEBUG
            $emptyRows = 0;   // DEBUG

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                if (array_filter($row) === []) {
                    $emptyRows++;
                    continue;
                }

                $parsed = $service->parseRow($row, $map);
                if ($parsed) {
                    $batch[] = $parsed;
                } else {
                    $skippedRows++;
                    // DEBUG: Birinchi 3 ta skip bo'lgan qatorni log qilamiz
                    if ($skippedRows <= 3) {
                        Yii::warning("CSV Row skipped (parseRow returned empty): " . json_encode(array_slice($row, 0, 5)));
                    }
                }

                if (count($batch) >= $batchSize) {
                    $batchCount++;

                    // ATOMIC increment - avval oshiramiz, keyin job qo'shamiz
                    self::atomicIncrement($cacheKey);

                    $priority = ($this->type == 'vehicle') ? 4000 : 16000;
                    Yii::$app->queue->priority($priority)->push(new ImportBatchJob([
                        'rows' => $batch,
                        'type' => $this->type,
                        'postId' => $this->postId,
                        'cacheKey' => $cacheKey,
                        'cacheKeyItem' => $cacheKeyItem,
                        'cacheLockKey' => $cacheLockKey,
                        'timeStart' => $time_start,
                        'batchIndex' => $batchCount, // Batch raqami
                    ]));

                    $batch = [];
                    $rowCount += $batchSize;

                    if ($batchCount % 10 === 0) {
                        if (function_exists('gc_collect_cycles')) gc_collect_cycles();
                    }
                }
            }

            // Qolgan qatorlar
            if (!empty($batch)) {
                $batchCount++;
                self::atomicIncrement($cacheKey);

                Yii::$app->queue->priority(5000)->push(new ImportBatchJob([
                    'rows' => $batch,
                    'type' => $this->type,
                    'postId' => $this->postId,
                    'cacheKey' => $cacheKey,
                    'cacheKeyItem' => $cacheKeyItem,
                    'cacheLockKey' => $cacheLockKey,
                    'timeStart' => $time_start,
                    'batchIndex' => $batchCount, // Batch raqami
                ]));

                $rowCount += count($batch);
            }

            fclose($handle);

            Yii::info("CSV Master Job: Created {$batchCount} batches, ~{$rowCount} rows");

            // Agar hech qanday batch yaratilmagan bo'lsa - darhol finalize
            if ($batchCount === 0) {
                Yii::info("No batches created, finalizing immediately");
                ImportBatchJob::finalizeImport(
                    $this->postId,
                    $cacheKey,
                    $cacheKeyItem,
                    $cacheLockKey,
                    $this->type,
                    $time_start
                );
            } else {
                // Master o'z ishini tugatdi, counterni kamaytiramiz
                // MUHIM: Finalize faqat batchlar tomonidan chaqiriladi
                $remaining = self::atomicDecrement($cacheKey);
                Yii::info("Master finished. Batches: {$batchCount}, Counter remaining: {$remaining}");
            }

            // Telegram xabar (Master tugadi)
            $time_end = date('d.m.Y H:i:s');
            $text = "📤 <b>Master Job Tugadi</b>\n";
            $text .= "Type: {$this->type}\n";
            $text .= "Delimiter: '{$delimiter}'\n";
            $text .= "Batches: {$batchCount}\n";
            $text .= "Rows: ~{$rowCount}\n";
            $text .= "Empty rows: {$emptyRows}\n";
            $text .= "Skipped rows: {$skippedRows}\n";
            $text .= "Start: {$time_start}\n";
            $text .= "End: {$time_end}\n";

            sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => $text,
                'parse_mode' => 'HTML'
            ], BOT_TOKENT_SALE, "{$this->type}_master_done");

        } catch (Throwable $e) {
            Yii::error("DataImportMasterJob error: " . $e->getMessage(), 'queue');

            sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => "❌ Master Job Error:\n" . $e->getMessage() . "\n@Shohrux_505",
                'parse_mode' => 'HTML'
            ], BOT_TOKENT_SALE, "master_error");
        }
    }

    /**
     * Database-based atomic increment
     * import_counter table: post_id, counter_type, value
     */
    public static function atomicIncrement($key, $count = 1)
    {
        $db = Yii::$app->db;

        // Key format: "import_job_counter_123" yoki "import_item_counter_123"
        preg_match('/import_(\w+)_counter_(\d+)/', $key, $matches);
        if (count($matches) < 3) {
            Yii::error("Invalid counter key: $key");
            return 0;
        }

        $counterType = $matches[1]; // 'job' yoki 'item'
        $postId = (int)$matches[2];

        // PostgreSQL uchun UPSERT
        $sql = "INSERT INTO import_counter (post_id, counter_type, value)
                VALUES (:post_id, :counter_type, :count)
                ON CONFLICT (post_id, counter_type)
                DO UPDATE SET value = import_counter.value + :count
                RETURNING value";

        try {
            $result = $db->createCommand($sql, [
                ':post_id' => $postId,
                ':counter_type' => $counterType,
                ':count' => $count,
            ])->queryScalar();

            return (int)$result;
        } catch (Throwable $e) {
            Yii::error("atomicIncrement error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Database-based atomic decrement
     */
    public static function atomicDecrement($key)
    {
        $db = Yii::$app->db;

        preg_match('/import_(\w+)_counter_(\d+)/', $key, $matches);
        if (count($matches) < 3) {
            Yii::error("Invalid counter key: $key");
            return 0;
        }

        $counterType = $matches[1];
        $postId = (int)$matches[2];

        $sql = "UPDATE import_counter
                SET value = value - 1
                WHERE post_id = :post_id AND counter_type = :counter_type
                RETURNING value";

        try {
            $result = $db->createCommand($sql, [
                ':post_id' => $postId,
                ':counter_type' => $counterType,
            ])->queryScalar();

            return $result !== false ? (int)$result : 0;
        } catch (Throwable $e) {
            Yii::error("atomicDecrement error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Counter ni nolga tushirish (yangi import boshlanishida)
     */
    public static function resetCounters($postId)
    {
        $db = Yii::$app->db;

        try {
            $db->createCommand("DELETE FROM import_counter WHERE post_id = :post_id", [
                ':post_id' => $postId,
            ])->execute();
        } catch (Throwable $e) {
            Yii::error("resetCounters error: " . $e->getMessage());
        }
    }
}