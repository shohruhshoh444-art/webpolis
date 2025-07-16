<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $post backend\models\post\Posts */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $contestStats array */

$this->title = 'Konkurs Audit Trail: ' . Html::encode($post->title);
$this->params['breadcrumbs'][] = ['label' => 'Audit Trail', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

?>

<div class="audit-contest-view">

    <!-- ✅ CONTEST HEADER -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title">
                        <i class="fa fa-trophy text-warning"></i>
                        <?= Html::encode($post->title) ?>
                    </h3>
                    <div class="box-tools pull-right">
                        <?= Html::a('<i class="fa fa-eye"></i> Konkursni Ko\'rish',
                            ['post/view-item', 'id' => $post->id],
                            ['class' => 'btn btn-sm btn-primary', 'target' => '_blank']) ?>

                        <?= Html::a('<i class="fa fa-arrow-left"></i> Orqaga',
                            ['index'],
                            ['class' => 'btn btn-sm btn-default']) ?>
                    </div>
                </div>
                <div class="box-body">
                    <div class="row">
                        <!-- ✅ Contest Info -->
                        <div class="col-md-6">
                            <h5><i class="fa fa-info-circle"></i> Konkurs Ma'lumotlari</h5>
                            <table class="table table-condensed">
                                <tr>
                                    <td width="120px"><strong>ID:</strong></td>
                                    <td><?= $post->id ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Sarlavha:</strong></td>
                                    <td><?= Html::encode($post->title) ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        <?php if ($post->status == 1): ?>
                                            <span class="label label-success">Faol</span>
                                        <?php else: ?>
                                            <span class="label label-danger">Nofaol</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Yaratilgan:</strong></td>
                                    <td><?= date('Y-m-d H:i:s', $post->created_at) ?></td>
                                </tr>
                            </table>
                        </div>

                        <!-- ✅ Audit Statistics -->
                        <div class="col-md-6">
                            <h5><i class="fa fa-bar-chart"></i> Audit Statistikasi</h5>
                            <table class="table table-condensed">
                                <tr>
                                    <td width="150px"><strong>Jami harakatlar:</strong></td>
                                    <td><span class="badge bg-blue"><?= $contestStats['total_actions'] ?></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Unique adminlar:</strong></td>
                                    <td><span class="badge bg-green"><?= $contestStats['unique_admins'] ?></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Unique agentlar:</strong></td>
                                    <td><span class="badge bg-yellow"><?= $contestStats['unique_agents'] ?></span></td>
                                </tr>
                                <tr>
                                    <td><strong>Birinchi harakat:</strong></td>
                                    <td>
                                        <?php if ($contestStats['first_action']): ?>
                                            <small><?= date('Y-m-d H:i', $contestStats['first_action']) ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Oxirgi harakat:</strong></td>
                                    <td>
                                        <?php if ($contestStats['last_action']): ?>
                                            <small><?= date('Y-m-d H:i', $contestStats['last_action']) ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ✅ TIMELINE VISUALIZATION -->
    <div class="box box-info">
        <div class="box-header with-border">
            <h3 class="box-title">
                <i class="fa fa-clock-o"></i>
                Konkurs Timeline
                <small class="text-muted">Barcha harakatlar vaqt bo'yicha</small>
            </h3>
            <div class="box-tools pull-right">
                <button type="button" class="btn btn-sm btn-info" onclick="location.reload()">
                    <i class="fa fa-refresh"></i> Yangilash
                </button>
            </div>
        </div>
        <div class="box-body">
            <div id="contest-timeline" class="timeline">
                <!-- Timeline will be populated by JavaScript -->
            </div>
        </div>
    </div>

    <!-- ✅ DETAILED AUDIT TABLE -->
    <div class="box box-warning">
        <div class="box-header with-border">
            <h3 class="box-title">
                <i class="fa fa-table"></i>
                Tafsilotli Audit Jadvali
                <span class="badge bg-orange"><?= $dataProvider->totalCount ?></span>
            </h3>
        </div>
        <div class="box-body table-responsive no-padding">

            <?php Pjax::begin(['id' => 'contest-audit-pjax']); ?>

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
                        'attribute' => 'user_id',
                        'header' => 'Agent',
                        'format' => 'html',
                        'value' => function ($model) {
                            if ($model->user) {
                                $name = $model->user->getContestDisplayName();
                                $url = Url::to(['agent', 'userId' => $model->user_id]);
                                return Html::a(
                                    "<i class=\"fa fa-user-circle\"></i> " . Html::encode($name),
                                    $url,
                                    ['title' => 'Agent audit tarixi', 'target' => '_blank']
                                );
                            }
                            return '<span class="text-muted">N/A</span>';
                        },
                        'headerOptions' => ['width' => '150px'],
                    ],

                    [
                        'header' => 'O\'zgarishlar',
                        'format' => 'html',
                        'value' => function ($model) {
                            $summary = $model->getChangesSummary();

                            if (strlen($summary) > 60) {
                                $short = substr($summary, 0, 60) . '...';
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
                                return strlen($reason) > 40 ?
                                    '<span title="' . $reason . '">' . substr($reason, 0, 40) . '...</span>' :
                                    $reason;
                            }
                            return '<span class="text-muted">-</span>';
                        },
                        'headerOptions' => ['width' => '120px'],
                    ],

                    [
                        'attribute' => 'ip_address',
                        'header' => 'IP',
                        'format' => 'html',
                        'value' => function ($model) {
                            return $model->ip_address ?
                                '<code style="font-size: 11px;">' . Html::encode($model->ip_address) . '</code>' :
                                '<span class="text-muted">N/A</span>';
                        },
                        'headerOptions' => ['width' => '100px'],
                        'contentOptions' => ['class' => 'text-center'],
                    ],

                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Amallar',
                        'template' => '{view} {agent}',
                        'buttons' => [
                            'view' => function ($url, $model, $key) {
                                return Html::button('<i class="fa fa-eye"></i>', [
                                    'class' => 'btn btn-xs btn-info',
                                    'title' => 'Tafsilotlar',
                                    'onclick' => "showAuditDetails({$model->id})"
                                ]);
                            },
                            'agent' => function ($url, $model, $key) {
                                if ($model->user_id) {
                                    return Html::a('<i class="fa fa-user"></i>',
                                        ['agent', 'userId' => $model->user_id], [
                                            'class' => 'btn btn-xs btn-success',
                                            'title' => 'Agent tarixi',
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

<!-- ✅ TIMELINE STYLING -->
<style>
    .timeline {
        position: relative;
        padding: 20px 0;
    }

    .timeline::before {
        content: '';
        position: absolute;
        top: 0;
        left: 25px;
        height: 100%;
        width: 2px;
        background: #ddd;
    }

    .timeline-item {
        position: relative;
        margin-bottom: 20px;
        padding-left: 60px;
    }

    .timeline-marker {
        position: absolute;
        left: 15px;
        top: 0;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: 2px solid #fff;
        box-shadow: 0 0 0 3px #ddd;
    }

    .timeline-marker.success {
        background-color: #5cb85c;
        box-shadow: 0 0 0 3px #5cb85c;
    }

    .timeline-marker.warning {
        background-color: #f0ad4e;
        box-shadow: 0 0 0 3px #f0ad4e;
    }

    .timeline-marker.danger {
        background-color: #d9534f;
        box-shadow: 0 0 0 3px #d9534f;
    }

    .timeline-content {
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 15px;
        position: relative;
    }

    .timeline-content::before {
        content: '';
        position: absolute;
        left: -8px;
        top: 15px;
        width: 0;
        height: 0;
        border-top: 8px solid transparent;
        border-bottom: 8px solid transparent;
        border-right: 8px solid #ddd;
    }

    .timeline-header {
        margin-bottom: 10px;
        padding-bottom: 8px;
        border-bottom: 1px solid #eee;
    }

    .timeline-time {
        font-size: 12px;
        color: #666;
        margin-bottom: 5px;
    }

    .timeline-title {
        font-weight: 600;
        margin: 0;
    }

    .timeline-meta {
        font-size: 12px;
        color: #999;
        margin-top: 8px;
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
        loadContestTimeline();
    });

    // ✅ Load contest timeline
    function loadContestTimeline() {
        $.ajax({
            url: '<?= Url::to(['contest-timeline', 'postId' => $post->id]) ?>',
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success && response.timeline) {
                    renderTimeline(response.timeline);
                } else {
                    $('#contest-timeline').html('<div class="alert alert-info">Timeline ma\'lumotlari yo\'q</div>');
                }
            },
            error: function() {
                $('#contest-timeline').html('<div class="alert alert-danger">Timeline yuklanmadi</div>');
            }
        });
    }

    // ✅ Render timeline
    function renderTimeline(timeline) {
        var html = '';

        timeline.forEach(function(item, index) {
            html += '<div class="timeline-item">';
            html += '<div class="timeline-marker ' + item.color_class + '"></div>';
            html += '<div class="timeline-content">';

            // Header
            html += '<div class="timeline-header">';
            html += '<div class="timeline-time">' + item.action_at + '</div>';
            html += '<h5 class="timeline-title">';
            html += '<i class="fa ' + item.icon_class + '"></i> ' + item.action;
            html += '</h5>';
            html += '</div>';

            // Content
            html += '<div class="timeline-body">';
            html += '<strong>Admin:</strong> ' + item.action_by + '<br>';
            html += '<strong>Agent:</strong> ' + item.user_name + '<br>';
            if (item.reason) {
                html += '<strong>Sabab:</strong> ' + item.reason + '<br>';
            }
            if (item.changes) {
                html += '<strong>O\'zgarishlar:</strong> ' + item.changes;
            }
            html += '</div>';

            // Meta
            if (item.ip_address) {
                html += '<div class="timeline-meta">';
                html += '<i class="fa fa-map-marker"></i> IP: ' + item.ip_address;
                html += '</div>';
            }

            html += '</div></div>';
        });

        if (html === '') {
            html = '<div class="alert alert-info"><i class="fa fa-info-circle"></i> Hozircha hech qanday harakat yo\'q</div>';
        }

        $('#contest-timeline').html(html);
    }

    // ✅ Show audit details modal (reuse from index page)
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
                    html += '<tr><td><strong>Agent:</strong></td><td>' + data.user_name + '</td></tr>';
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