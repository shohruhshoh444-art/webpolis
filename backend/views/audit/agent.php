<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $user common\models\User */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $agentStats array */

$this->title = 'Agent Audit Trail: ' . Html::encode($user->getContestDisplayName());
$this->params['breadcrumbs'][] = ['label' => 'Audit Trail', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

?>

<div class="audit-agent-view">

    <!-- ✅ AGENT HEADER -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">
                        <i class="fa fa-user-circle text-primary"></i>
                        <?= Html::encode($user->getContestDisplayName()) ?>
                        <small class="text-muted">(Agent ID: <?= $user->id ?>)</small>
                    </h3>
                    <div class="box-tools pull-right">
                        <?= Html::a('<i class="fa fa-arrow-left"></i> Orqaga',
                            ['index'],
                            ['class' => 'btn btn-sm btn-default']) ?>
                    </div>
                </div>
                <div class="box-body">
                    <div class="row">
                        <!-- ✅ Agent Info -->
                        <div class="col-md-4">
                            <h5><i class="fa fa-user"></i> Agent Ma'lumotlari</h5>
                            <table class="table table-condensed">
                                <tr>
                                    <td width="120px"><strong>Username:</strong></td>
                                    <td><?= Html::encode($user->username) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Ism:</strong></td>
                                    <td><?= Html::encode($user->first_name ?: 'N/A') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Familya:</strong></td>
                                    <td><?= Html::encode($user->last_name ?: 'N/A') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        <?php if ($user->status == 10): ?>
                                            <span class="label label-success">Faol</span>
                                        <?php else: ?>
                                            <span class="label label-danger">Nofaol</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Ro'yxatga olindi:</strong></td>
                                    <td>
                                        <small><?= date('Y-m-d', $user->created_at) ?></small>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- ✅ Winner Statistics -->
                        <div class="col-md-4">
                            <h5><i class="fa fa-trophy"></i> G'olib Statistikasi</h5>
                            <table class="table table-condensed">
                                <tr>
                                    <td width="150px"><strong>Jami g'oliblik:</strong></td>
                                    <td><span class="badge bg-green"><?= $agentStats['total_wins'] ?: 0 ?></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Birinchi g'oliblik:</strong></td>
                                    <td>
                                        <?php if (!empty($agentStats['first_win'])): ?>
                                            <small><?= date('Y-m-d', $agentStats['first_win']) ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Oxirgi g'oliblik:</strong></td>
                                    <td>
                                        <?php if (!empty($agentStats['last_win'])): ?>
                                            <small><?= date('Y-m-d', $agentStats['last_win']) ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- ✅ Audit Statistics -->
                        <div class="col-md-4">
                            <h5><i class="fa fa-bar-chart"></i> Audit Statistikasi</h5>
                            <table class="table table-condensed">
                                <tr>
                                    <td width="150px"><strong>Jami audit yozuvlari:</strong></td>
                                    <td><span class="badge bg-blue"><?= $agentStats['audit_count'] ?: 0 ?></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Belgilangan:</strong></td>
                                    <td><span class="badge bg-green"><?= $agentStats['wins_count'] ?: 0 ?></span></td>
                                </tr>
                                <tr>
                                    <td><strong>O'chirilgan:</strong></td>
                                    <td><span class="badge bg-red"><?= $agentStats['removes_count'] ?: 0 ?></span></td>
                                </tr>
                                <tr>
                                    <td><strong>O'zgartirilgan:</strong></td>
                                    <td><span class="badge bg-yellow"><?= $agentStats['updates_count'] ?: 0 ?></span></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ✅ AGENT PERFORMANCE CHART -->
    <div class="row">
        <div class="col-md-6">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title">
                        <i class="fa fa-pie-chart"></i>
                        Harakat Taqsimoti
                    </h3>
                </div>
                <div class="box-body">
                    <canvas id="agentActionsChart" height="120"></canvas>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="box box-warning">
                <div class="box-header with-border">
                    <h3 class="box-title">
                        <i class="fa fa-line-chart"></i>
                        Faollik Timeline
                    </h3>
                </div>
                <div class="box-body">
                    <canvas id="agentTimelineChart" height="120"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- ✅ CURRENT WINS -->
    <?php
    $currentWins = \backend\models\post\ContestWinner::find()
        ->with(['post'])
        ->where(['user_id' => $user->id])
        ->orderBy(['created_at' => SORT_DESC])
        ->all();
    ?>

    <?php if (!empty($currentWins)): ?>
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">
                    <i class="fa fa-star"></i>
                    Hozirgi G'olibliklar
                    <span class="badge bg-blue"><?= count($currentWins) ?></span>
                </h3>
            </div>
            <div class="box-body">
                <div class="row">
                    <?php foreach ($currentWins as $win): ?>
                        <div class="col-md-4">
                            <div class="info-box bg-green">
                        <span class="info-box-icon">
                            <i class="fa fa-trophy"></i>
                        </span>
                                <div class="info-box-content">
                            <span class="info-box-text">
                                <?= Html::encode(strlen($win->post->title) > 30 ? substr($win->post->title, 0, 30) . '...' : $win->post->title) ?>
                            </span>
                                    <span class="info-box-number">
                                <?= date('Y-m-d', $win->created_at) ?>
                            </span>
                                    <div class="progress">
                                        <div class="progress-bar" style="width: 100%"></div>
                                    </div>
                                    <span class="progress-description">
                                <?= Html::encode($win->prize_text ?: 'Sovrin tavsifi yo\'q') ?>
                            </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ✅ DETAILED AUDIT TABLE -->
    <div class="box box-warning">
        <div class="box-header with-border">
            <h3 class="box-title">
                <i class="fa fa-history"></i>
                Agent Audit Tarixi
                <span class="badge bg-orange"><?= $dataProvider->totalCount ?></span>
            </h3>
            <div class="box-tools pull-right">
                <button type="button" class="btn btn-sm btn-warning" onclick="location.reload()">
                    <i class="fa fa-refresh"></i> Yangilash
                </button>
            </div>
        </div>
        <div class="box-body table-responsive no-padding">

            <?php Pjax::begin(['id' => 'agent-audit-pjax']); ?>

            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'layout' => '{items}{pager}',
                'tableOptions' => ['class' => 'table table-hover table-striped'],
                'columns' => [
                    [
                        'attribute' => 'id',
                        'headerOptions' => ['width' => '60px'],
                        'contentOptions' => ['class' => 'text-center'],
                    ],

                    [
                        'attribute' => 'action_at',
                        'header' => 'Vaqt',
                        'format' => 'html',
                        'value' => function ($model) {
                            $time = date('Y-m-d H:i:s', $model->action_at);
                            $timeAgo = Yii::$app->formatter->asRelativeTime($model->action_at);
                            return "<div style=\"font-size: 12px;\">" .
                                "<strong>{$time}</strong><br>" .
                                "<small class=\"text-muted\">{$timeAgo}</small>" .
                                "</div>";
                        },
                        'headerOptions' => ['width' => '140px'],
                    ],

                    [
                        'attribute' => 'action',
                        'header' => 'Harakat',
                        'format' => 'html',
                        'value' => function ($model) {
                            $class = $model->getActionColorClass();
                            $icon = $model->getActionIconClass();
                            $name = $model->getActionName();
                            return "<span class=\"label label-{$class}\"><i class=\"fa {$icon}\"></i> {$name}</span>";
                        },
                        'headerOptions' => ['width' => '120px'],
                        'contentOptions' => ['class' => 'text-center'],
                    ],

                    [
                        'attribute' => 'action_by',
                        'header' => 'Admin',
                        'format' => 'html',
                        'value' => function ($model) {
                            if ($model->actionBy) {
                                $name = $model->actionBy->username;
                                $fullName = trim($model->actionBy->first_name . ' ' . $model->actionBy->last_name);
                                return "<span title=\"{$fullName}\">" .
                                    "<i class=\"fa fa-user-shield\"></i> {$name}" .
                                    "</span>";
                            }
                            return '<span class="text-muted">N/A</span>';
                        },
                        'headerOptions' => ['width' => '120px'],
                    ],

                    [
                        'attribute' => 'post_id',
                        'header' => 'Konkurs',
                        'format' => 'html',
                        'value' => function ($model) {
                            if ($model->post) {
                                $title = Html::encode($model->post->title);
                                $url = Url::to(['contest', 'postId' => $model->post->id]);
                                $shortTitle = strlen($title) > 40 ? substr($title, 0, 40) . '...' : $title;
                                return Html::a(
                                    "<i class=\"fa fa-trophy\"></i> {$shortTitle}",
                                    $url,
                                    ['title' => $title, 'target' => '_blank']
                                );
                            }
                            return '<span class="text-muted">N/A</span>';
                        },
                        'headerOptions' => ['width' => '200px'],
                    ],

                    [
                        'header' => 'O\'zgarishlar',
                        'format' => 'html',
                        'value' => function ($model) {
                            $summary = $model->getChangesSummary();

                            if (strlen($summary) > 50) {
                                $short = substr($summary, 0, 50) . '...';
                                return "<span title=\"" . Html::encode($summary) . "\">" .
                                    Html::encode($short) .
                                    "</span>";
                            }

                            return Html::encode($summary);
                        },
                    ],

                    [
                        'attribute' => 'action_reason',
                        'header' => 'Sabab',
                        'format' => 'html',
                        'value' => function ($model) {
                            if (!empty($model->action_reason)) {
                                $reason = Html::encode($model->action_reason);
                                return strlen($reason) > 30 ?
                                    '<span title="' . $reason . '">' . substr($reason, 0, 30) . '...</span>' :
                                    $reason;
                            }
                            return '<span class="text-muted">-</span>';
                        },
                        'headerOptions' => ['width' => '120px'],
                    ],

                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Amallar',
                        'template' => '{view} {contest}',
                        'buttons' => [
                            'view' => function ($url, $model, $key) {
                                return Html::button('<i class="fa fa-eye"></i>', [
                                    'class' => 'btn btn-xs btn-info',
                                    'title' => 'Tafsilotlar',
                                    'onclick' => "showAuditDetails({$model->id})"
                                ]);
                            },
                            'contest' => function ($url, $model, $key) {
                                if ($model->post_id) {
                                    return Html::a('<i class="fa fa-trophy"></i>',
                                        ['contest', 'postId' => $model->post_id], [
                                            'class' => 'btn btn-xs btn-warning',
                                            'title' => 'Konkurs tarixi',
                                            'target' => '_blank'
                                        ]);
                                }
                                return '';
                            },
                        ],
                        'headerOptions' => ['width' => '80px'],
                        'contentOptions' => ['class' => 'text-center'],
                    ],
                ],
            ]); ?>

            <?php Pjax::end(); ?>
        </div>
    </div>
</div>

<!-- ✅ AUDIT DETAILS MODAL -->
<div class="modal fade" id="audit-details-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
                <h4 class="modal-title">
                    <i class="fa fa-info-circle"></i> Harakat Tafsilotlari
                </h4>
            </div>
            <div class="modal-body" id="audit-details-content">
                <div class="text-center">
                    <i class="fa fa-spinner fa-spin fa-2x"></i>
                    <p>Yuklanmoqda...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Yopish</button>
            </div>
        </div>
    </div>
</div>

<!-- ✅ REGISTER CHART.JS -->
<?php $this->registerJsFile('https://cdn.jsdelivr.net/npm/chart.js'); ?>

<!-- ✅ STYLING -->
<style>
    .info-box {
        border-radius: 6px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        margin-bottom: 15px;
    }

    .info-box .info-box-content {
        padding: 5px 10px;
    }

    .info-box .info-box-text {
        font-size: 12px;
        font-weight: 600;
    }

    .info-box .info-box-number {
        font-size: 14px;
        font-weight: 700;
    }

    .info-box .progress-description {
        font-size: 11px;
        margin: 0;
    }

    .table-hover tbody tr:hover {
        background-color: #f8f9fa;
    }

    .grid-view .table th {
        background-color: #f4f4f4;
        font-weight: 600;
        border-bottom: 2px solid #ddd;
    }
</style>

<!-- ✅ JAVASCRIPT -->
<script>
    $(document).ready(function() {
        initAgentCharts();
    });

    // ✅ Initialize agent charts
    function initAgentCharts() {
        // ✅ Actions Distribution Chart
        var actionsCtx = document.getElementById('agentActionsChart').getContext('2d');
        var actionsData = {
            labels: ['G\'olib Belgilandi', 'O\'zgartirildi', 'O\'chirildi'],
            datasets: [{
                data: [
                    <?= $agentStats['wins_count'] ?: 0 ?>,
                    <?= $agentStats['updates_count'] ?: 0 ?>,
                    <?= $agentStats['removes_count'] ?: 0 ?>
                ],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(255, 193, 7, 0.8)',
                    'rgba(220, 53, 69, 0.8)'
                ],
                borderColor: [
                    'rgba(40, 167, 69, 1)',
                    'rgba(255, 193, 7, 1)',
                    'rgba(220, 53, 69, 1)'
                ],
                borderWidth: 2
            }]
        };

        new Chart(actionsCtx, {
            type: 'doughnut',
            data: actionsData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            usePointStyle: true
                        }
                    }
                }
            }
        });

        // ✅ Timeline Chart (placeholder - you can enhance this)
        var timelineCtx = document.getElementById('agentTimelineChart').getContext('2d');
        var timelineData = {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Faollik',
                data: [2, 5, 3, 8, 4, 6], // This should come from real data
                borderColor: 'rgba(54, 162, 235, 1)',
                backgroundColor: 'rgba(54, 162, 235, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        };

        new Chart(timelineCtx, {
            type: 'line',
            data: timelineData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    }

    // ✅ Show audit details modal (reuse from other pages)
    function showAuditDetails(auditId) {
        $('#audit-details-modal').modal('show');
        $('#audit-details-content').html('<div class="text-center"><i class="fa fa-spinner fa-spin fa-2x"></i><p>Yuklanmoqda...</p></div>');

        $.ajax({
            url: '<?= Url::to(['details']) ?>',
            type: 'GET',
            data: {id: auditId},
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    var html = '<div class="row">';

                    // Basic info
                    html += '<div class="col-md-6">';
                    html += '<h5><i class="fa fa-info-circle"></i> Asosiy ma\'lumotlar</h5>';
                    html += '<table class="table table-condensed">';
                    html += '<tr><td><strong>ID:</strong></td><td>' + data.id + '</td></tr>';
                    html += '<tr><td><strong>Harakat:</strong></td><td>' + data.action + '</td></tr>';
                    html += '<tr><td><strong>Vaqt:</strong></td><td>' + data.action_at + '</td></tr>';
                    html += '<tr><td><strong>Admin:</strong></td><td>' + data.action_by + '</td></tr>';
                    html += '<tr><td><strong>Konkurs:</strong></td><td>' + data.post_title + '</td></tr>';
                    html += '<tr><td><strong>Sabab:</strong></td><td>' + (data.action_reason || 'N/A') + '</td></tr>';
                    html += '</table></div>';

                    // Technical info
                    html += '<div class="col-md-6">';
                    html += '<h5><i class="fa fa-cog"></i> Texnik ma\'lumotlar</h5>';
                    html += '<table class="table table-condensed">';
                    html += '<tr><td><strong>IP Address:</strong></td><td><code>' + (data.ip_address || 'N/A') + '</code></td></tr>';
                    html += '<tr><td><strong>Session:</strong></td><td><code style="font-size: 10px;">' + (data.session_id || 'N/A') + '</code></td></tr>';
                    html += '</table></div>';

                    html += '</div>';

                    // Data changes
                    if (data.old_data || data.new_data) {
                        html += '<hr><div class="row">';
                        if (data.old_data) {
                            html += '<div class="col-md-6">';
                            html += '<h5><i class="fa fa-history"></i> Avvalgi holat</h5>';
                            html += '<pre class="bg-warning" style="padding: 10px; border-radius: 4px; font-size: 12px;">' + JSON.stringify(data.old_data, null, 2) + '</pre>';
                            html += '</div>';
                        }
                        if (data.new_data) {
                            html += '<div class="col-md-6">';
                            html += '<h5><i class="fa fa-refresh"></i> Yangi holat</h5>';
                            html += '<pre class="bg-success" style="padding: 10px; border-radius: 4px; font-size: 12px;">' + JSON.stringify(data.new_data, null, 2) + '</pre>';
                            html += '</div>';
                        }
                        html += '</div>';
                    }

                    $('#audit-details-content').html(html);
                } else {
                    $('#audit-details-content').html('<div class="alert alert-danger">Xatolik: ' + response.message + '</div>');
                }
            },
            error: function() {
                $('#audit-details-content').html('<div class="alert alert-danger">Server xatoligi yuz berdi!</div>');
            }
        });
    }
</script>