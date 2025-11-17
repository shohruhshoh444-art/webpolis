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
    public $ttr = 60;
    public $attempts = 3;

    public function execute($queue)
    {
        /** @var Mutex $mutex */
        $mutex = Yii::$app->mutex;
        $lockName = 'download_pdf_' . $this->policyId;

        // Agar allaqachon boshqa job ishlayotgan bo'lsa, exit
        if (!$mutex->acquire($lockName, 60)) { // 60 sekund lock
            Yii::info("Policy {$this->policyId} is already being processed", 'queue');
            return;
        }

        try {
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
            if (is_file($path) && filesize($path) > 1) {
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

        } catch (Throwable $e) {
            Yii::error("PDF generation failed for policy {$this->policyId}: {$e->getMessage()}", 'queue');
        }
    }
}
