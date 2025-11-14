<?php

namespace console\jobs;

use backend\modules\policy\models\PolicyOsgo;
use Yii;
use yii\base\BaseObject;
use yii\db\Expression;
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
