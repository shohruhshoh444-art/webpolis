<?php

namespace console\jobs;

use backend\modules\policy\models\PolicyOsgo;
use Yii;
use yii\base\BaseObject;
use yii\db\Expression;
use yii\mutex\Mutex;
use yii\queue\JobInterface;
use Throwable;

class DownloadPolicyPdfJob extends BaseObject implements JobInterface
{
    /** @var int */
    public $policyId;
    /** @var int TTR (job maksimal ishlash vaqti sekundlarda) */
    public $ttr = 60;
    /** @var int Retry attempts */
    public $attempts = 3;

    public function execute($queue)
    {
        try {
            if (!empty($this->policyId)) {
                /* @var $model PolicyOsgo */
                $null = new Expression('NULL');
                $model = PolicyOsgo::find()
                    ->where(['id' => $this->policyId])
                    ->andWhere(['is not', 'uuid_fond', $null])
                    ->limit(1)
                    ->one();

                if (!$model) {
                    Yii::warning("Policy ID {$this->policyId} not found", 'queue');
                    return;
                }

                // PDF faylni yaratish / yuklab olish
                $path = $model->getDownloadedPolicyPdf();
                if (is_file($path) && (filesize($path) > 1 && filesize($path) < 290)) {
                    Yii::info("Policy PDF already created: {$path}, Policy ID {$this->policyId}", 'queue');
                    return;
                }

                // PDF faylni yaratish / yuklab olish
                $path = $model->getDownloadPolicyPdf();

                if (is_file($path) && filesize($path) > 1) {
                    Yii::info("Policy PDF successfully created: {$path}", 'queue');
                } else {
                    Yii::warning("Policy PDF not created: {$this->policyId}", 'queue');
                }
            }

        } catch (Throwable $e) {
            Yii::error("PDF generation failed for policy {$this->policyId}: {$e->getMessage()}", 'queue');
        }
    }


    /**
     * Optional: Queue’ga push qilishdan oldin tekshirish
     * shu policy uchun job allaqachon mavjud emasligini tekshiradi
     */
    public static function pushUnique($policyId)
    {
        $exists = (new \yii\db\Query())
            ->from('{{%queue}}')
            ->where(['channel' => 'default'])
            ->andWhere(['like', 'job', 'DownloadPolicyPdfJob'])
            ->andWhere(['like', 'job', 'i:' . $policyId])
            ->exists();

        if (!$exists && !empty($policyId)) {
            Yii::$app->queue->priority(90)
                ->push(new self(['policyId' => $policyId]));
        } else {
            Yii::info("Job for policy ID {$policyId} already exists in queue.", 'queue');
        }
    }
}
