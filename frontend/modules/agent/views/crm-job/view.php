<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use common\models\crm\CrmStatus;
use common\models\data\DataPolicy;
use backend\modules\handbook\models\HandbookFondRegion;

/* @var $this yii\web\View */
/* @var $model common\models\crm\CrmJob */
/* @var $statuses CrmStatus[] */

$this->title = Yii::t('app', 'Task #') . $model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'CRM Tasks'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$statusList = CrmStatus::getList();
?>
<div class="crm-job-view">

    <h1>
        <?= Html::encode($this->title) ?>
        <span class="badge bg-info"><?= count($model->crmJobItems) ?> <?= Yii::t('app', 'Orders') ?></span>
    </h1>

    <p class="text-muted"><?= Yii::t('app', 'Created') ?>: <?= Yii::$app->formatter->asDatetime($model->created_at) ?></p>

    <div class="d-flex justify-content-between mb-3">
        <?= Html::a('← ' . Yii::t('app', 'Back'), ['index'], ['class' => 'btn btn-secondary']) ?>
        <?php if ($model->isFullyProcessed()): ?>
            <?= Html::a(Yii::t('app', 'Close Job'), ['close', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data'  => [
                    'confirm' => Yii::t('app', 'Are you sure you want to close this job?'),
                    'method'  => 'post',
                ],
            ]) ?>
        <?php else: ?>
            <span class="text-muted"><?= Yii::t('app', 'Assign a status to all items before closing.') ?></span>
        <?php endif; ?>
    </div>

    <div class="card shadow">
        <div class="card-body table-responsive">
            <?php $form = ActiveForm::begin(); ?>
            <table class="table table-bordered table-hover table-sm">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th><?= Yii::t('app', 'Policy') ?></th>
                        <th><?= Yii::t('app', 'End Date') ?></th>
                        <th><?= Yii::t('app', 'Owner / Phone') ?></th>
                        <th><?= Yii::t('app', 'Vehicle') ?></th>
                        <th><?= Yii::t('app', 'Region') ?></th>
                        <th><?= Yii::t('app', 'Status') ?></th>
                        <th><?= Yii::t('app', 'Comment') ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($model->crmJobItems as $index => $item):
                        /** @var \common\models\data\DataPolicy|null $dp */
                        $dp = $item->dataPolicy;
                    ?>
                        <tr>
                            <td><?= $index + 1 ?></td>

                            <!-- Policy series / number -->
                            <td>
                                <?php if ($dp): ?>
                                    <strong><?= Html::encode($dp->getPolicyFullNumber()) ?></strong>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>

                            <!-- End date with expiry colour -->
                            <td>
                                <?php if ($dp && $dp->end_date): ?>
                                    <?php $labelClass = $dp->getExpiryLabelClass(); ?>
                                    <span class="label label-<?= $labelClass ?>">
                                        <?= Yii::$app->formatter->asDate($dp->end_date, 'dd.MM.yyyy') ?>
                                    </span>
                                    <?php $days = $dp->getDaysUntilExpiry(); ?>
                                    <?php if ($days !== null && $days <= 30): ?>
                                        <br><small class="text-<?= $labelClass === 'danger' ? 'danger' : 'warning' ?>">
                                            <?= $days < 0
                                                ? Yii::t('app', 'Expired {n} days ago', ['n' => abs($days)])
                                                : Yii::t('app', '{n} days left', ['n' => $days]) ?>
                                        </small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>

                            <!-- Owner / phone from data_policy -->
                            <td>
                                <?php if ($dp): ?>
                                    <?php if (!empty($dp->applicant_name)): ?>
                                        <?= Html::encode($dp->applicant_name) ?><br>
                                    <?php endif; ?>
                                    <?php if (!empty($dp->app_phone)): ?>
                                        <a href="tel:<?= Html::encode($dp->app_phone) ?>">
                                            <?= Html::encode($dp->app_phone) ?>
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>

                            <!-- Vehicle gov number -->
                            <td>
                                <?= $dp && $dp->vehicle_gov_number
                                    ? Html::encode($dp->vehicle_gov_number)
                                    : '<span class="text-muted">—</span>' ?>
                            </td>

                            <!-- Region from data_policy.region_id -->
                            <td>
                                <?php if ($dp && $dp->region_id): ?>
                                    <?php $rg = HandbookFondRegion::find()->where(['ins_id' => $dp->region_id])->one(); ?>
                                    <?= $rg ? Html::encode($rg->name_uz) : Html::encode($dp->region_id) ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>

                            <!-- Status drop-down -->
                            <td style="min-width: 200px;">
                                <?= Html::dropDownList(
                                    "CrmJobItem[{$item->id}][crm_status_id]",
                                    $item->crm_status_id,
                                    $statusList,
                                    ['class' => 'form-control form-control-sm', 'prompt' => Yii::t('app', 'Select…')]
                                ) ?>
                            </td>

                            <!-- Comment textarea -->
                            <td style="min-width: 220px;">
                                <?= Html::textarea(
                                    "CrmJobItem[{$item->id}][comment]",
                                    $item->comment,
                                    ['class' => 'form-control form-control-sm', 'rows' => 2]
                                ) ?>
                            </td>

                            <!-- Renew button -->
                            <td>
                                <?php if ($dp): ?>
                                    <?= Html::a(
                                        '<i class="bx bx-refresh me-1"></i> ' . Yii::t('app', 'Renew'),
                                        $dp->getRenewUrl(),
                                        [
                                            'class'      => 'btn btn-sm btn-outline-primary',
                                            'data-pjax'  => '0',
                                            'title'      => Yii::t('app', 'Open renewal form pre-filled'),
                                        ]
                                    ) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="form-group text-right mt-2">
                <?= Html::submitButton(Yii::t('app', 'Save changes'), ['class' => 'btn btn-primary']) ?>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>

</div>
