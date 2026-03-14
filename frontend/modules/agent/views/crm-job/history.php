<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use backend\modules\handbook\models\HandbookFondRegion;
use common\models\crm\CrmJobItem;
use common\models\crm\CrmStatus;
use common\models\data\DataPolicy;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('app', 'My Portfolio (CRM History)');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'CRM Tasks'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-job-history">

    <h1><?= Html::encode($this->title) ?></h1>
    <p class="text-muted"><?= Yii::t('app', 'List of all orders you processed.') ?></p>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'tableOptions' => ['class' => 'table table-bordered table-hover table-sm'],
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            [
                'label'  => Yii::t('app', 'Task #'),
                'format' => 'raw',
                'value'  => function (CrmJobItem $m) {
                    return Html::a('#' . $m->job_id, ['/agent/crm-job/view', 'id' => $m->job_id]);
                },
            ],
            [
                'label'  => Yii::t('app', 'Policy'),
                'value'  => function (CrmJobItem $m) {
                    return $m->dataPolicy ? $m->dataPolicy->getPolicyFullNumber() : '—';
                },
            ],
            [
                'label'  => Yii::t('app', 'End Date'),
                'format' => 'raw',
                'value'  => function (CrmJobItem $m) {
                    $dp = $m->dataPolicy;
                    if (!$dp || !$dp->end_date) return '<span class="text-muted">—</span>';
                    $cls  = $dp->getExpiryLabelClass();
                    $days = $dp->getDaysUntilExpiry();
                    $sub  = '';
                    if ($days !== null && $days <= 30) {
                        $txt = $days < 0
                            ? Yii::t('app', 'Expired {n} days ago', ['n' => abs($days)])
                            : Yii::t('app', '{n} days left', ['n' => $days]);
                        $sub = '<br><small class="text-' . ($cls === 'danger' ? 'danger' : 'warning') . '">' . $txt . '</small>';
                    }
                    return '<span class="label label-' . $cls . '">'
                        . Yii::$app->formatter->asDate($dp->end_date, 'dd.MM.yyyy')
                        . '</span>' . $sub;
                },
            ],
            [
                'label'  => Yii::t('app', 'Phone'),
                'format' => 'raw',
                'value'  => fn(CrmJobItem $m) => $m->dataPolicy && $m->dataPolicy->app_phone
                    ? Html::encode($m->dataPolicy->app_phone)
                    : '<span class="text-muted">—</span>',
            ],
            [
                'label' => Yii::t('app', 'Vehicle'),
                'value' => fn(CrmJobItem $m) => $m->dataPolicy ? Html::encode($m->dataPolicy->vehicle_gov_number ?? '—') : '—',
            ],
            [
                'label'  => Yii::t('app', 'Region'),
                'value'  => function (CrmJobItem $m) {
                    $dp = $m->dataPolicy;
                    if (!$dp || !$dp->region_id) return '—';
                    $rg = HandbookFondRegion::find()->where(['ins_id' => $dp->region_id])->one();
                    return $rg ? $rg->name_uz : $dp->region_id;
                },
            ],
            [
                'label'  => Yii::t('app', 'Status'),
                'format' => 'raw',
                'value'  => function (CrmJobItem $m) {
                    if ($m->crmStatus) {
                        $color = $m->crmStatus->type == CrmStatus::TYPE_ACTIVE ? 'warning' : 'success';
                        return '<span class="label label-' . $color . '">' . Html::encode($m->crmStatus->name) . '</span>';
                    }
                    return '<span class="label label-default">' . Yii::t('app', 'Not assigned') . '</span>';
                },
            ],
            [
                'label' => Yii::t('app', 'Comment'),
                'value' => 'comment',
            ],
            [
                'label'  => Yii::t('app', 'Updated'),
                'format' => 'datetime',
                'value'  => 'updated_at',
            ],
            [
                'label'  => '',
                'format' => 'raw',
                'value'  => function (CrmJobItem $m) {
                    $dp = $m->dataPolicy;
                    if (!$dp) return '';
                    return Html::a(
                        '<i class="bx bx-refresh"></i> ' . Yii::t('app', 'Renew'),
                        $dp->getRenewUrl(),
                        ['class' => 'btn btn-xs btn-outline-primary', 'data-pjax' => '0']
                    );
                },
            ],
        ],
    ]); ?>

</div>
