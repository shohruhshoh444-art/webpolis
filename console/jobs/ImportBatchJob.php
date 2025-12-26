<?php
namespace console\jobs;

use backend\models\post\Posts;
use common\services\PolicyDriverImportService;
use common\services\CsvPolicyImportService;
use Throwable;
use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;

class ImportBatchJob extends BaseObject implements JobInterface
{
    /** @var array */
    public $rows;
    /** @var string */
    public $type;
    /** @var string */
    public $cacheKey;
    /** @var string */
    public $cacheKeyItem;
    /** @var string */
    public $cacheLockKey; // Finalize uchun lock
    /** @var int */
    public $postId;
    /** @var string */
    public $timeStart;

    /** @var int */
    public $batchIndex = 0; // Batch raqami (Master job tomonidan beriladi)

    public function execute($queue)
    {
        // DEBUG: Faqat birinchi 3 ta batch uchun xabar (global batch index bo'yicha)
        if ($this->batchIndex <= 3 && $this->batchIndex > 0) {
            sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => "🔄 Batch #{$this->batchIndex} boshlandi\nPostID: {$this->postId}\nRows: " . count($this->rows),
                'parse_mode' => 'HTML'
            ], BOT_TOKENT_SALE, 'batch_debug_' . $this->postId . '_' . $this->batchIndex);
        }

        try {
            // 1. Import jarayoni
            $service = ($this->type == 'vehicle')
                ? new CsvPolicyImportService()
                : new PolicyDriverImportService();

            $res = $service->processBatch($this->rows);

            // 2. Insert sonini ATOMIC oshiramiz
            $insertedCount = !empty($res['inserted']) ? (int)$res['inserted'] : 0;
            if ($insertedCount > 0) {
                DataImportMasterJob::atomicIncrement($this->cacheKeyItem, $insertedCount);
            }

            // 3. Counter ni ATOMIC kamaytiramiz
            $remaining = DataImportMasterJob::atomicDecrement($this->cacheKey);

            // DEBUG: Counter qiymatini log qilamiz
            Yii::info("Batch completed. PostID: {$this->postId}, Remaining: {$remaining}");

            // 4. Agar 0 yoki undan kam bo'lsa - finalize
            // MUHIM: Lock bilan, faqat bitta worker finalize qiladi
            if ($remaining <= 0) {
                Yii::info("Counter reached 0, calling finalize for PostID: {$this->postId}");
                self::finalizeImport(
                    $this->postId,
                    $this->cacheKey,
                    $this->cacheKeyItem,
                    $this->cacheLockKey,
                    $this->type,
                    $this->timeStart
                );
            }

        } catch (Throwable $e) {
            $message = "❌ <b>ImportBatchJob Error</b>\n\n";
            $message .= "PostID: {$this->postId}\n";
            $message .= "Type: {$this->type}\n";
            $message .= "Error: " . htmlspecialchars($e->getMessage()) . "\n";
            $message .= "File: " . $e->getFile() . "\n";
            $message .= "Line: " . $e->getLine() . "\n";
            $message .= "@Shohrux_505";

            sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => $message,
                'parse_mode' => 'HTML'
            ], BOT_TOKENT_SALE, 'import_error_notification');

            Yii::error("ImportBatchJob error: " . $e->getMessage(), 'queue');

            // Error bo'lsa ham counterni kamaytiramiz, aks holda abadiy "Jarayonda" qoladi
            try {
                $remaining = DataImportMasterJob::atomicDecrement($this->cacheKey);
                if ($remaining <= 0) {
                    self::finalizeImport(
                        $this->postId,
                        $this->cacheKey,
                        $this->cacheKeyItem,
                        $this->cacheLockKey,
                        $this->type,
                        $this->timeStart
                    );
                }
            } catch (Throwable $e2) {
                Yii::error("Failed to decrement after error: " . $e2->getMessage());
            }
        }
    }

    /**
     * Import yakunlash - FAQAT BIR MARTA chaqirilishi kafolatlanadi
     */
    public static function finalizeImport($postId, $cacheKey, $cacheKeyItem, $cacheLockKey, $type, $timeStart)
    {
        $cache = Yii::$app->cache;

        // DEBUG: Lock holatini tekshiramiz
        $lockExists = $cache->get($cacheLockKey);
        Yii::info("Finalize attempt for PostID: {$postId}, Lock exists: " . ($lockExists ? 'YES' : 'NO'));

        // Finalize lock olishga harakat qilamiz
        // add() faqat key mavjud bo'lmasa true qaytaradi (atomic operatsiya)
        if (!$cache->add($cacheLockKey, 1, 300)) {
            // Boshqa worker allaqachon finalize qilmoqda
            Yii::info("Finalize already in progress for Post ID: {$postId}");

            // DEBUG: Telegram orqali xabar beramiz
            sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => "⚠️ Finalize lock mavjud (PostID: {$postId})\nBoshqa worker finalize qilmoqda yoki oldingi lock tozalanmagan",
                'parse_mode' => 'HTML'
            ], BOT_TOKENT_SALE, 'finalize_lock_exists_' . $postId);
            return;
        }

        Yii::info("Finalize lock acquired for PostID: {$postId}");

        try {
            $time_end = date('d.m.Y H:i:s');

            // Insert qilingan elementlar soni (database'dan)
            $insertedCount = self::getItemCount($postId);

            // 1. Bazada statusni update qilamiz
            $post = Posts::findOne($postId);
            if ($post) {
                $post->updateAttributes([
                    'import_status' => Posts::STATUS_DONE,
                    'import_count' => $insertedCount,
                ]);
            }

            // 2. Telegram xabar
            $text = "✅ <b>Import Yakunlandi!</b>\n\n";
            $text .= "📁 Fayl: " . ($post ? $post->file : 'Noma\'lum') . "\n";
            $text .= "📋 Turi: " . $type . "\n";
            $text .= "📊 Soni: " . number_format($insertedCount) . "\n";
            $text .= "🕐 Start: " . $timeStart . "\n";
            $text .= "🕑 End: " . $time_end . "\n";
            $text .= "@Shohrux_505";

            sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME,
                'text' => $text,
                'parse_mode' => 'HTML'
            ], BOT_TOKENT_SALE, 'import_finish_notification');

            // 3. Cache'larni tozalaymiz
            $cache->delete($cacheKey);
            $cache->delete($cacheKeyItem);
            // cacheLockKey ni 5 daqiqa qoldiramiz (qayta import qilishdan himoya)

            Yii::info("Import successfully finished for Post ID: {$postId}, Count: {$insertedCount}");

        } catch (Throwable $e) {
            Yii::error("Finalize error for Post ID {$postId}: " . $e->getMessage());

            // Xato bo'lsa ham lock ni olib tashlaymiz
            $cache->delete($cacheLockKey);

            throw $e;
        }
    }

    /**
     * Database'dan item counter qiymatini olish
     */
    public static function getItemCount($postId)
    {
        $db = Yii::$app->db;

        try {
            $sql = "SELECT value FROM import_counter WHERE post_id = :post_id AND counter_type = 'item'";
            $result = $db->createCommand($sql, [':post_id' => $postId])->queryScalar();
            return $result !== false ? (int)$result : 0;
        } catch (Throwable $e) {
            Yii::error("getItemCount error: " . $e->getMessage());
            return 0;
        }
    }
}