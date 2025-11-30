<?php
namespace console\jobs;

use backend\models\post\Posts;
use common\components\PolicyDriverImportService;
use common\components\CsvPolicyImportService;
use Throwable;
use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;

class ImportBatchJob extends BaseObject implements JobInterface
{
    /** @var array */
    public $rows; // 1000 qatorli array
    /** @var string */
    public $type; // 'vehicle' yoki 'person'
    /** @var string */
    public $cacheKey; // sanash uchun cache key
    /** @var string */
    public $cacheKeyItem; // sanash uchun cache key
    /** @var int */
    public $postId; // Controllerdan kelgan ID
    /** @var string */
    public $timeStart; // sanash uchun cache key

    public function execute($queue)
    {

        try {

            $cacheValItem = Yii::$app->cache->get($this->cacheKeyItem);

            // 1. Asosiy Import jarayoni (Bulk Insert)
            $service = ($this->type == 'vehicle') ? new CsvPolicyImportService() : new PolicyDriverImportService();
            $res = $service->processBatch($this->rows);

            // 2. Counterdan 1 ni ayiramiz
            // decrement metodi yangi qiymatni qaytaradi
            if (Yii::$app->cache->exists($this->cacheKey)) {
                DataImportMasterJob::decrementCache($this->cacheKey);
            }

            if (!empty($res['inserted']) && Yii::$app->cache->exists($this->cacheKeyItem)) {
                DataImportMasterJob::incrementCache($this->cacheKeyItem, intval($res['inserted']));
            }

            // 3. Agar qolganlar soni 0 bo'lsa -> DEMAK TUGADI
            $remaining = Yii::$app->cache->get($this->cacheKey);
            if ($remaining === 0 || $remaining === false) {
                self::finalizeImport($this->postId, $this->cacheKey, $this->cacheKeyItem, $this->type, $this->timeStart);
            }
        } catch (Throwable $e) {
            $message = "ImportBatchJob error: " . $e->getMessage()."\n";
            $message .= "File: " . $e->getFile()."\n";
            $message .= "Line: " . $e->getLine() ."\n\n";
            $message .= "@Shohrux_505 \n";

            // Bu funksiyangiz orqali
            sendTelegramData('sendMessage', [
                'chat_id' => CHAT_ID_ME, // Yoki moderator ID si
                'text' => $message,
                'parse_mode' => 'HTML'
            ], BOT_TOKENT_SALE, 'import_error_notification');

            Yii::error("ImportBatchJob error: " . $e->getMessage(), 'queue');
        }


    }

    public static function finalizeImport($postId, $cacheKey, $cacheKeyItem, $type, $timeStart)
    {
        $time_end = date('d.m.Y H:i:s');

        $cacheValItem = Yii::$app->cache->get($cacheKeyItem);

        // 1. Bazada statusni update qilamiz
        $post = Posts::findOne($postId);
        if ($post) {
            $post->updateAttributes(['import_status' => Posts::STATUS_DONE, 'import_count' => $cacheValItem]);
        }

        // 2. Cache ni tozalab tashlaymiz
        Yii::$app->cache->delete($cacheKey);
        Yii::$app->cache->delete($cacheKeyItem);

        // 3. Telegramga xabar yuboramiz (Moderatorga)
        $text = "✅ <b>Import Yakunlandi!</b>\n\n";
        $text .= "Start: {$timeStart}\n";
        $text .= "Fayl: " . ($post ? $post->file : 'Noma\'lum') . "\n";
        $text .= "Turi: " . $type . "\n";
        $text .= "Soni: " . $cacheValItem . "\n";
        $text .= "End: " . $time_end . "\n";
        $text .= "@Shohrux_505 \n";

        // Bu funksiyangiz orqali
        sendTelegramData('sendMessage', [
            'chat_id' => CHAT_ID_ME, // Yoki moderator ID si
            'text' => $text,
            'parse_mode' => 'HTML'
        ], BOT_TOKENT_SALE, 'import_finish_notification');

        Yii::info("Import successfully finished for Post ID: {$postId}");
    }

}