<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use common\models\crm\CrmJob;
use common\models\crm\CrmJobItem;
use common\models\crm\CrmStatus;
use backend\modules\handbook\models\HandbookFondRegion;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('app', 'CRM — All Job Items');
$this->params['breadcrumbs'][] = ['label' => 'CRM Monitor', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-items-index">

    <p class="text-muted"><?= Yii::t('app', 'Full flat list of every CRM job item — showing which job and which agent each one belongs to.')?></p>

    <?php Pjax::begin(); ?>
    <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'tableOptions' => ['class' => 'table table-bordered table-hover table-condensed'],
    'columns' => [
        ['class' => 'yii\grid\SerialColumn'],

        // Agent
        [
            'label' => Yii::t('app', 'Agent'),
            'format' => 'raw',
            'value' => function (CrmJobItem $m) {
                $agent = $m->job ? $m->job->agent : null;
                if (!$agent)
                    return '<span class="text-muted">—</span>';
                $name = $agent->getFullName() ?: $agent->username;
                return Html::a(
                            Html::encode($name),
                            ['/user/crm-monitor/agent', 'id' => $agent->id],
                            ['class' => 'text-primary']
                        );
            },
        ],

        // Job
        [
            'label' => Yii::t('app', 'Job #'),
            'attribute' => 'job_id',
            'format' => 'raw',
            'value' => function (CrmJobItem $m) {
                if (!$m->job)
                    return '#' . $m->job_id;
                $badge = $m->job->status == CrmJob::STATUS_ACTIVE
                            ? '<span class="label label-success">' . Yii::t('app', 'Active') . '</span>'
                            : '<span class="label label-default">' . Yii::t('app', 'Closed') . '</span>';
                return '#' . $m->job_id . ' ' . $badge;
            },
        ],

        // Policy series/number
        [
            'label' => Yii::t('app', 'Policy'),
            'value' => function (CrmJobItem $m) {
                return $m->dataPolicy ? $m->dataPolicy->getPolicyFullNumber() : '—';
            },
        ],

        // End date with colour
        [
            'label' => Yii::t('app', 'End Date'),
            'attribute' => 'end_date',
            'format' => 'raw',
            'value' => function (CrmJobItem $m) {
                $dp = $m->dataPolicy;
                if (!$dp || !$dp->end_date)
                    return '<span class="text-muted">—</span>';
                $cls = $dp->getExpiryLabelClass();
                $days = $dp->getDaysUntilExpiry();
                $date = Yii::$app->formatter->asDate($dp->end_date, 'dd.MM.yyyy');
                $sub = '';
                if ($days !== null && $days <= 30) {
                    $txt = $days < 0
                                ?Yii::t('app', 'Expired {n} days ago', ['n' => abs($days)])
                                : Yii::t('app', '{n} days left', ['n' => $days]);
                    $sub = '<br><small class="text-' . ($cls === 'danger' ? 'danger' : 'warning') . '">' . $txt . '</small>';
                }
                return '<span class="label label-' . $cls . '">' . $date . '</span>' . $sub;
            },
        ],

        // Phone
        [
            'label' => Yii::t('app', 'Phone'),
            'value' => function (CrmJobItem $m) {
                return $m->dataPolicy ? ($m->dataPolicy->app_phone ?: '—') : '—';
            },
        ],

        // Vehicle gov number
        [
            'label' => Yii::t('app', 'Vehicle'),
            'value' => function (CrmJobItem $m) {
                return $m->dataPolicy ? ($m->dataPolicy->vehicle_gov_number ?: '—') : '—';
            },
        ],

        // Region
        [
            'label' => Yii::t('app', 'Region'),
            'value' => function (CrmJobItem $m) {
                $dp = $m->dataPolicy;
                if (!$dp || !$dp->region_id)
                    return '—';
                $rg = HandbookFondRegion::find()->where(['ins_id' => $dp->region_id])->one();
                return $rg ? $rg->name_uz : $dp->region_id;
            },
        ],

        // CRM Status
        [
            'label' => Yii::t('app', 'Status'),
            'format' => 'raw',
            'value' => function (CrmJobItem $m) {
                if (!$m->crmStatus) {
                    return '<span class="label label-default">' . Yii::t('app', 'Not assigned') . '</span>';
                }
                $color = $m->crmStatus->type == CrmStatus::TYPE_ACTIVE ? 'warning' : 'success';
                return '<span class="label label-' . $color . '">' . Html::encode($m->crmStatus->name) . '</span>';
            },
        ],

        // Comment
        [
            'label' => Yii::t('app', 'Comment'),
            'value' => 'comment',
        ],

        // Updated
        [
            'label' => Yii::t('app', 'Updated'),
            'format' => 'datetime',
            'value' => 'updated_at',
        ],

        // Renew
        [
            'label' => '',
            'format' => 'raw',
            'value' => function (CrmJobItem $m) {
                $dp = $m->dataPolicy;
                if (!$dp)
                    return '';
                return Html::a(
                            '<i class="fa fa-refresh"></i> ' . Yii::t('app', 'Renew'),
                            $dp->getRenewUrl(),
                            ['class' => 'btn btn-xs btn-primary', 'data-pjax' => '0']
                        );
            },
        ],
    ],
]); ?>
    <?php Pjax::end(); ?>

</div>
