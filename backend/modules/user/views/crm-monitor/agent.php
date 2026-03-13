<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use common\models\crm\CrmJob;
use common\models\crm\CrmStatus;
use backend\modules\handbook\models\HandbookFondRegion;

/* @var $this yii\web\View */
/* @var $agent common\models\User */
/* @var $jobsProvider yii\data\ActiveDataProvider */

$this->title = 'CRM Agent: ' . Html::encode($agent->getFullName() ?: $agent->username);
$this->params['breadcrumbs'][] = ['label' => 'CRM Monitor', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-monitor-agent">

    <h1 class="page-header">
        <i class="fa fa-user"></i> <?= Html::encode($agent->getFullName() ?: $agent->username) ?>
        <small>CRM Agent ishlari</small>
    </h1>

    <?php Pjax::begin(); ?>
    <?= GridView::widget([
        'dataProvider' => $jobsProvider,
        'tableOptions' => ['class' => 'table table-bordered table-hover'],
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],
            [
                'label'  => 'Vazifa #',
                'value'  => fn(CrmJob $m) => '#' . $m->id,
            ],
            [
                'label'  => Yii::t('app', 'Status'),
                'format' => 'raw',
                'value'  => fn(CrmJob $m) => $m->status == CrmJob::STATUS_ACTIVE
                    ? '<span class="label label-warning">' . Yii::t('app', 'Active') . '</span>'
                    : '<span class="label label-success">' . Yii::t('app', 'Closed') . '</span>',
            ],
            'created_at:datetime:' . Yii::t('app', 'Created'),
            'closed_at:datetime:' . Yii::t('app', 'Closed'),
            [
                'label'  => Yii::t('app', 'Orders'),
                'format' => 'raw',
                'value'  => function (CrmJob $job) {
                    $total     = count($job->crmJobItems);
                    $processed = 0;
                    foreach ($job->crmJobItems as $item) {
                        if ($item->crm_status_id !== null) $processed++;
                    }
                    $pct = $total > 0 ? round($processed / $total * 100) : 0;
                    return "<div class='progress progress-xs' style='margin-bottom:2px;'>
                        <div class='progress-bar progress-bar-success' style='width:{$pct}%'></div></div>
                        <small>{$processed}/{$total} ({$pct}%)</small>";
                },
            ],
            [
                'label'  => Yii::t('app', 'Order details'),
                'format' => 'raw',
                'value'  => function (CrmJob $job) {
                    $rows = '';
                    foreach ($job->crmJobItems as $item) {
                        $dp = $item->dataPolicy;
                        if (!$dp) continue;

                        $phone  = $dp->app_phone ? \yii\helpers\Html::encode($dp->app_phone) : '—';
                        $owner  = $dp->applicant_name ? \yii\helpers\Html::encode($dp->applicant_name) : '—';
                        $govNum = $dp->vehicle_gov_number ? \yii\helpers\Html::encode($dp->vehicle_gov_number) : '—';

                        $regionId    = $dp->region_id;
                        $regionModel = $regionId ? HandbookFondRegion::find()->where(['ins_id' => $regionId])->one() : null;
                        $region      = $regionId ? ($regionModel ? $regionModel->name_uz : $regionId) : '—';

                        $policyNum = \yii\helpers\Html::encode($dp->getPolicyFullNumber());

                        $endDate = $dp->end_date
                            ? '<span class="label label-' . $dp->getExpiryLabelClass() . '">'
                              . Yii::$app->formatter->asDate($dp->end_date, 'dd.MM.yyyy')
                              . '</span>'
                            : '—';

                        $statusLabel = '<span class="label label-default">—</span>';
                        if ($item->crmStatus) {
                            $color = $item->crmStatus->type == CrmStatus::TYPE_ACTIVE ? 'warning' : 'success';
                            $statusLabel = '<span class="label label-' . $color . '">'
                                . \yii\helpers\Html::encode($item->crmStatus->name) . '</span>';
                        }

                        $comment = $item->comment ? '<em>' . \yii\helpers\Html::encode($item->comment) . '</em>' : '';

                        $rows .= "<tr>
                            <td>{$policyNum}</td>
                            <td>{$owner}</td>
                            <td>{$phone}</td>
                            <td>{$govNum}</td>
                            <td>{$endDate}</td>
                            <td>{$region}</td>
                            <td>{$statusLabel}</td>
                            <td>{$comment}</td>
                        </tr>";
                    }
                    if (!$rows) return '<span class="text-muted">' . Yii::t('app', 'Empty') . '</span>';

                    $thOrder   = Yii::t('app', 'Policy');
                    $thOwner   = Yii::t('app', 'Owner');
                    $thPhone   = Yii::t('app', 'Phone');
                    $thVehicle = Yii::t('app', 'Vehicle');
                    $thEnd     = Yii::t('app', 'End Date');
                    $thRegion  = Yii::t('app', 'Region');
                    $thStatus  = Yii::t('app', 'Status');
                    $thComment = Yii::t('app', 'Comment');

                    return "<table class='table table-condensed table-bordered' style='margin:0;font-size:12px;'>
                        <tr>
                            <th>{$thOrder}</th><th>{$thOwner}</th><th>{$thPhone}</th>
                            <th>{$thVehicle}</th><th>{$thEnd}</th><th>{$thRegion}</th>
                            <th>{$thStatus}</th><th>{$thComment}</th>
                        </tr>
                        {$rows}</table>";
                },
            ],
        ],
    ]); ?>
    <?php Pjax::end(); ?>

</div>
