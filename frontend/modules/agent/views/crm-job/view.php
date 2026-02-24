<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use common\models\crm\CrmStatus;
use backend\modules\handbook\models\HandbookFondRegion;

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
                'data'  => [
                    'confirm' => 'Haqiqatan ham bu vazifani yopmoqchimisiz?',
                    'method'  => 'post',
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
                        <th>Buyurtma ID</th>
                        <th>Egasi haqida</th>
                        <th>Region</th>
                        <th>Status belgilash</th>
                        <th>Izoh</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($model->crmJobItems as $index => $item):
                        $order      = $item->order;
                        // policyModel is the attached PolicyOsgo (or other type) instance
                        $policyModel = $order ? $order->policyModel : null;
                    ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <strong>ID:</strong> <?= $order ? $order->id : '—' ?><br/>
                                <strong>Summa:</strong> <?= $order ? Yii::$app->formatter->asDecimal($order->total_amount) . ' UZS' : '—' ?><br/>
                                <strong>Yaratilgan:</strong> <?= $order ? Yii::$app->formatter->asDatetime($order->created_at) : '—' ?>
                            </td>
                            <td>
                                <?php if ($policyModel): ?>
                                    <?php if (!empty($policyModel->owner_orgname)): ?>
                                        <strong>Egasi:</strong> <?= Html::encode($policyModel->owner_orgname) ?><br/>
                                    <?php elseif (!empty($policyModel->owner_last_name)): ?>
                                        <strong>Egasi:</strong> <?= Html::encode(implode(' ', array_filter([
                                            $policyModel->owner_last_name,
                                            $policyModel->owner_first_name,
                                            $policyModel->owner_middle_name ?? null,
                                        ]))) ?><br/>
                                    <?php endif; ?>
                                    <?php if (!empty($policyModel->app_phone)): ?>
                                        <strong>Tel:</strong> <?= Html::encode($policyModel->app_phone) ?><br/>
                                    <?php endif; ?>
                                    <?php if (!empty($policyModel->vehicle_gov_number)): ?>
                                        <strong>Avto:</strong> <?= Html::encode($policyModel->vehicle_gov_number) ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">Ma'lumot yo'q</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                    // region_id is stored directly on policy_order
                                    $regionId = $order ? $order->region_id : null;
                                    if ($regionId) {
                                        $regionModel = HandbookFondRegion::find()->where(['ins_id' => $regionId])->one();
                                        echo Html::encode($regionModel ? $regionModel->name_uz : $regionId);
                                    }
                                ?>
                            </td>
                            <td style="width: 250px;">
                                <?= Html::dropDownList(
                                    "CrmJobItem[{$item->id}][crm_status_id]",
                                    $item->crm_status_id,
                                    $statuses,
                                    ['class' => 'form-control', 'prompt' => 'Tanlang...']
                                ) ?>
                            </td>
                            <td style="width: 300px;">
                                <?= Html::textarea(
                                    "CrmJobItem[{$item->id}][comment]",
                                    $item->comment,
                                    ['class' => 'form-control', 'rows' => 2]
                                ) ?>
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
