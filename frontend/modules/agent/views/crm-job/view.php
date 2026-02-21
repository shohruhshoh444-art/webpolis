<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use common\models\crm\CrmStatus;

/* @var $this yii\web\View */
/* @var $model common\models\crm\CrmJob */

$this->title = 'Vazifa #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'CRM Vazifalar', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$statuses = CrmStatus::getList();
?>
<div class="crm-job-view">

    <h1><?= Html::encode($this->title) ?> <span class="badge badge-info"><?= count($model->crmJobItems) ?> ta buyurtma</span></h1>
    
    <p>Yaratilgan: <?= Yii::$app->formatter->asDatetime($model->created_at) ?></p>

    <div class="d-flex justify-content-between mb-3">
        <?= Html::a('< Qaytish', ['index'], ['class' => 'btn btn-secondary']) ?>
        <?php if ($model->isFullyProcessed()): ?>
            <?= Html::a('Vazifani yopish', ['close', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => 'Haqiqatan ham bu vazifani yopmoqchimisiz?',
                    'method' => 'post',
                ],
            ]) ?>
        <?php else: ?>
            <span class="text-muted">Vazifani yopish uchun barcha buyurtmalarga status belgilang.</span>
        <?php endif; ?>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <?php $form = ActiveForm::begin(); ?>
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Buyurtma ID (Polis)</th>
                        <th>Egasi haqida</th>
                        <th>Region</th>
                        <th>Status belgilash</th>
                        <th>Izoh</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($model->crmJobItems as $index => $item): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <strong>ID:</strong> <?= $item->order->id ?><br/>
                                <strong>Summa:</strong> <?= Yii::$app->formatter->asDecimal($item->order->total_amount) ?> UZS<br/>
                                <strong>Yaratilgan:</strong> <?= Yii::$app->formatter->asDatetime($item->order->created_at) ?>
                            </td>
                            <td>
                                <?php if ($item->order->policyOsgo): ?>
                                    <strong>Egasi:</strong> <?= Html::encode($item->order->policyOsgo->owner_orgname) ?><br/>
                                    <strong>Tel:</strong> <?= Html::encode($item->order->policyOsgo->app_phone) ?><br/>
                                    <strong>Avto:</strong> <?= Html::encode($item->order->policyOsgo->vehicle_gov_number) ?>
                                <?php else: ?>
                                    <span class="text-muted">Faqat buyurtma (OSGO emas)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($item->order->policyOsgo): ?>
                                    <?= \backend\modules\handbook\models\HandbookFondRegion::_getByTerritory($item->order->policyOsgo->region_id)->shortName ?? $item->order->policyOsgo->region_id ?>
                                <?php endif; ?>
                            </td>
                            <td style="width: 250px;">
                                <?= Html::dropDownList("CrmJobItem[{$item->id}][crm_status_id]", $item->crm_status_id, $statuses, ['class' => 'form-control', 'prompt' => 'Tanlang...']) ?>
                            </td>
                            <td style="width: 300px;">
                                <?= Html::textarea("CrmJobItem[{$item->id}][comment]", $item->comment, ['class' => 'form-control', 'rows' => 2]) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="form-group text-right">
                <?= Html::submitButton('O\'zgarishlarni saqlash', ['class' => 'btn btn-primary']) ?>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>

</div>
