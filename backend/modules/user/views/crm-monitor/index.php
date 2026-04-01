<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use common\models\crm\CrmJob;
use common\models\crm\CrmStatus;
use common\models\User;

/* @var $this yii\web\View */
/* @var $activeJobs common\models\crm\CrmJob[] */
/* @var $closedJobsProvider yii\data\ActiveDataProvider */
/* @var $agentStats array */

$this->title = 'CRM Monitor';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-monitor-index">

    <div class="d-flex justify-content-between align-items-center mb-3" style="margin-bottom:15px;">
        <small><?= Yii::t('app', 'CRM agents workflow') ?></small>
        <?= Html::a(
            '<i class="fa fa-list"></i> ' . Yii::t('app', 'All Job Items'),
            ['crm-monitor/items'],
            ['class' => 'btn btn-sm btn-default']
        ) ?>
    </div>

    <!-- ─── Per-Agent Summary Cards ─────────────────────── -->
    <div class="row">
        <?php foreach ($agentStats as $stat): ?>
            <div class="col-md-3 col-sm-6">
                <div class="box box-widget" style="border: 1px solid #d2d6de; margin-bottom: 20px;">

                    <!-- Header -->
                    <div class="box-header with-border" style="background: #f7f7f7; padding: 15px;">
                        <div class="user-block" style="display: flex; align-items: center;">
                            <i class="fa fa-user-circle text-muted" style="font-size: 40px; margin-right: 12px;"></i>
                            <div>
                                <div style="font-weight: 600; font-size: 15px;">
                                    <?= Html::a(
                                        Html::encode($stat['agent']->getFullName() ?: $stat['agent']->username),
                                        ['crm-monitor/agent', 'id' => $stat['agent']->id],
                                        ['style' => 'color: #333;']
                                    ) ?>
                                </div>
                                <small class="text-muted">CRM Agent</small>
                            </div>
                        </div>
                    </div>

                    <!-- Body -->
                    <div class="box-body" style="padding: 0;">
                        <table class="table" style="margin: 0;">
                            <tbody>
                                <!-- Active - Clickable -->
                                <tr>
                                    <td style="padding: 12px 15px; border-top: none;">
                                        <a href="<?= \yii\helpers\Url::to(['crm-monitor/agent', 'id' => $stat['agent']->id]) ?>"
                                            style="display: flex; justify-content: space-between; align-items: center; color: inherit; text-decoration: none;">
                                            <span><?= Yii::t('app', 'Aktiv vazifalar') ?></span>
                                            <span class="badge bg-<?= $stat['activeCount'] > 0 ? 'yellow' : 'green' ?>" style="min-width: 30px;">
                                                <?= $stat['activeCount'] ?>
                                            </span>
                                        </a>
                                    </td>
                                </tr>

                                <!-- Closed - Static -->
                                <tr style="background: #fafafa;">
                                    <td style="padding: 12px 15px;">
                                        <div style="display: flex; justify-content: space-between; align-items: center;">
                                            <span class="text-muted"><?= Yii::t('app', 'Yopilgan vazifalar') ?></span>
                                            <span class="badge bg-green" style="min-width: 30px;"><?= $stat['closedCount'] ?></span>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Orders - Static -->
                                <tr>
                                    <td style="padding: 12px 15px;">
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                                            <span class="text-muted"><?= Yii::t('app', 'Ishlangan buyurtmalar') ?></span>
                                            <span><?= $stat['finishedItems'] ?> / <?= $stat['totalItems'] ?></span>
                                        </div>
                                        <?php if ($stat['totalItems'] > 0): ?>
                                            <?php $pct = round(($stat['finishedItems'] / $stat['totalItems']) * 100); ?>
                                            <div class="progress" style="height: 4px; margin: 0; background: #e5e5e5;">
                                                <div class="progress-bar progress-bar-success" style="width: <?= $pct ?>%"></div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <style>
        .widget-user-2:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12) !important;
        }

        .widget-user-2 .hover-underline:hover {
            border-bottom-color: rgba(255, 255, 255, 0.5) !important;
        }

        .widget-user-2 a:hover {
            background: #f8f9fa !important;
        }
    </style>
    <?php if (empty($agentStats)): ?>
        <div class="col-md-12">
            <div class="callout callout-info">
                <p><?= Yii::t('app', 'No CRM agents yet.') ?> <a href="<?= \yii\helpers\Url::to(['crm-agent/create']) ?>"><?= Yii::t('app', 'Create agent') ?></a>.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-clock-o"></i> <?= Yii::t('app', 'Currently active tasks') ?> (<?= count($activeJobs) ?>)</h3>
    </div>
    <div class="box-body table-responsive">
        <?php if (empty($activeJobs)): ?>
            <p class="text-muted"><?= Yii::t('app', 'No active tasks yet.') ?></p>
        <?php else: ?>
            <table class="table table-bordered table-striped table-hover">
                <thead>
                    <tr>
                        <th><?= Yii::t('app', 'Task #') ?></th>
                        <th><?= Yii::t('app', 'Agent') ?></th>
                        <th><?= Yii::t('app', 'Created') ?></th>
                        <th><?= Yii::t('app', 'Total') ?></th>
                        <th><?= Yii::t('app', 'Processed') ?></th>
                        <th><?= Yii::t('app', 'Unfinished') ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activeJobs as $job):
                        $total      = count($job->crmJobItems);
                        $processed  = 0;
                        $passiveCount = 0;
                        foreach ($job->crmJobItems as $item) {
                            if ($item->crm_status_id !== null) $processed++;
                            if ($item->crmStatus && $item->crmStatus->type == CrmStatus::TYPE_PASSIVE) $passiveCount++;
                        }
                        $pct = $total > 0 ? round($processed / $total * 100) : 0;
                    ?>
                        <tr>
                            <td><strong>#<?= $job->id ?></strong></td>
                            <td><?= Html::encode($job->agent ? $job->agent->getFullName() : '—') ?></td>
                            <td><?= Yii::$app->formatter->asDate($job->created_at) ?></td>
                            <td><?= $total ?></td>
                            <td>
                                <div class="progress progress-xs" style="margin-bottom:0;">
                                    <div class="progress-bar progress-bar-success" style="width:<?= $pct ?>%"></div>
                                </div>
                                <?= $processed ?> / <?= $total ?> (<?= $pct ?>%)
                            </td>
                            <td><?= $total - $processed ?></td>
                            <td>
                                <?= Html::a('<i class="fa fa-eye"></i>', ['crm-monitor/agent', 'id' => $job->agent_id], [
                                    'class' => 'btn btn-xs btn-info',
                                    'title' => Yii::t('app', 'View agent'),
                                ]) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<div class="box box-default">
    <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-check-circle"></i> <?= Yii::t('app', 'Closed tasks (recent)') ?></h3>
    </div>
    <div class="box-body">
        <?php Pjax::begin(); ?>
        <?= GridView::widget([
            'dataProvider' => $closedJobsProvider,
            'tableOptions' => ['class' => 'table table-bordered table-striped'],
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                [
                    'label' => Yii::t('app', 'Task #'),
                    'value' => fn(CrmJob $m) => '#' . $m->id,
                ],
                [
                    'label' => Yii::t('app', 'Agent'),
                    'value' => fn(CrmJob $m) => $m->agent ? $m->agent->getFullName() : '—',
                ],
                'created_at:datetime:' . Yii::t('app', 'Created'),
                'closed_at:datetime:' . Yii::t('app', 'Closed'),
            ],
        ]); ?>
        <?php Pjax::end(); ?>
    </div>
</div>

</div>
