<?php

use yii\helpers\Html;
use yii\grid\GridView;
use common\models\crm\CrmJob;

/* @var $this yii\web\View */
/* @var $activeJobs common\models\crm\CrmJob[] */

$this->title = 'CRM Vazifalar (Jobs)';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-job-index">

    <div class="d-flex justify-content-between">
        <p><?= Html::a('Yangi vazifa olish (Request Job)', ['request-job'], [
                'class' => 'btn btn-success',
                'data' => [
                    'method' => 'post',
                ],
            ]) ?>
        </p>
        <p><?= Html::a('Tarix', ['history'], []) ?></p>
    </div>

    <div class="row">
        <?php foreach ($activeJobs as $job): ?>
            <div class="col-md-4">
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        Vazifa #<?= $job->id ?>
                    </div>
                    <div class="card-body">
                        <p class="card-text">
                            <strong>Yaratilgan sana:</strong> <?= Yii::$app->formatter->asDatetime($job->created_at) ?>
                        </p>
                        <p class="card-text">
                            <strong>Holat:</strong> Aktiv
                        </p>
                        <p class="card-text">
                            <strong>Buyurtmalar soni:</strong> <?= count($job->crmJobItems) ?>
                        </p>
                        <?= Html::a('Ko\'rish va qayta ishlash', ['view', 'id' => $job->id], ['class' => 'btn btn-outline-primary']) ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($activeJobs)): ?>
            <div class="col-12">
                <div class="alert alert-info">Joriy vaqtda sizda faol vazifalar yo'q.</div>
            </div>
        <?php endif; ?>
    </div>
</div>
