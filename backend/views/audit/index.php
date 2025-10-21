<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use yii\helpers\Url;
use backend\models\post\ContestWinnersAudit;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $searchModel backend\models\post\ContestWinnersAudit */
/* @var $queryParams array */
/* @var $stats array */

$this->title = 'Audit Trail - G\'oliblar Jarayoni';
$this->params['breadcrumbs'][] = $this->title;

// ✅ Register assets
$this->registerCssFile('https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css');
$this->registerJsFile('https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js');
$this->registerJsFile('https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js');

?>

<div class="audit-trail-index">

    <!-- ✅ PAGE HEADER -->
    <div class="row">
        <div class="col-md-12">
            <h1 class="page-header">

<!--                --><?php //= Html::encode($this->title) ?>
                <small class="text-muted"><i class="fa fa-shield text-primary"></i> Har bir harakat nazorat ostida</small>
            </h1>
        </div>
        <div class="col-md-4 text-right" style="margin-top: 20px;">
            <?= Html::a('<i class="fa fa-download"></i> Export CSV',
                ['export'] + $queryParams,
                ['class' => 'btn btn-success d-none', 'target' => '_blank']) ?> <!--TODO export qilish uchun hozircha d-none qoyildi-->

            <?= Html::a('<i class="fa fa-users"></i> Admin Faoliyati',
                ['activity'],
                ['class' => 'btn btn-info d-none']) ?> <!--TODO hozircha d-none qoyilgan -->
        </div>
    </div>

    <!-- ✅ STATISTICS CARDS -->
    <div class="row" style="margin-bottom: 20px;">
        <div class="col-md-3">
            <div class="info-box">
                <span class="info-box-icon bg-blue"><i class="fa fa-list"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Jami Harakatlar</span>
                    <span class="info-box-number"><?= number_format($stats['total_actions']) ?></span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="info-box">
                <span class="info-box-icon bg-green"><i class="fa fa-calendar-o"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Bugun</span>
                    <span class="info-box-number"><?= number_format($stats['today_actions']) ?></span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="info-box">
                <span class="info-box-icon bg-yellow"><i class="fa fa-calendar"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Oxirgi 7 kun</span>
                    <span class="info-box-number"><?= number_format($stats['week_actions']) ?></span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="info-box">
                <span class="info-box-icon bg-red"><i class="fa fa-eye"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Real-time</span>
                    <span class="info-box-number">Live</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ✅ FILTERS SECTION -->
    <div class="box box-primary d-none"> <!--TODO hozircha yopiq turadi keyin ishlanadi ustida-->
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-filter"></i> Filter va Qidiruv</h3>
            <div class="box-tools pull-right">
                <button type="button" class="btn btn-box-tool" data-widget="collapse">
                    <i class="fa fa-minus"></i>
                </button>
            </div>
        </div>
        <div class="box-body">
            <?= Html::beginForm([''], 'GET', ['id' => 'audit-filter-form']) ?>
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Harakat turi</label>
                        <?= Html::dropDownList('action', $queryParams['action'] ?? '', [
                            '' => 'Barchasi',
                            ContestWinnersAudit::ACTION_CREATE => 'G\'olib belgilash',
                            ContestWinnersAudit::ACTION_UPDATE => 'O\'zgartirish',
                            ContestWinnersAudit::ACTION_DELETE => 'O\'chirish',
                            ContestWinnersAudit::ACTION_RESTORE => 'Qayta tiklash',
                        ], ['class' => 'form-control']) ?>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Admin</label>
                        <?= Html::dropDownList('action_by', $queryParams['action_by'] ?? '', [''], [
                            'class' => 'form-control',
                            'id' => 'admin-select',
                            'prompt' => 'Admin tanlang...'
                        ]) ?>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Konkurs</label>
                        <?= Html::dropDownList('post_id', $queryParams['post_id'] ?? '', [''], [
                            'class' => 'form-control',
                            'id' => 'contest-select',
                            'prompt' => 'Konkurs tanlang...'
                        ]) ?>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Sana oralig'i</label>
                        <div class="input-group">
                            <?= Html::textInput('date_range', '', [
                                'class' => 'form-control',
                                'id' => 'date-range-picker',
                                'placeholder' => 'Sana tanlang...',
                                'readonly' => true
                            ]) ?>
                            <span class="input-group-addon align-items-start justify-content-center">
                                <i class="fa fa-calendar"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <?= Html::submitButton('<i class="fa fa-search"></i> Qidirish', [
                        'class' => 'btn btn-primary'
                    ]) ?>
                    <?= Html::a('<i class="fa fa-refresh"></i> Tozalash', [''], [
                        'class' => 'btn btn-default'
                    ]) ?>
                </div>
            </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- ✅ AUDIT TRAIL TABLE -->
    <div class="box box-info">
        <div class="box-header with-border">
            <h3 class="box-title">
                <i class="fa fa-list"></i>
                Audit Trail Yozuvlari
                <span class="badge bg-blue"><?= $dataProvider->totalCount ?></span>
            </h3>
            <div class="box-tools pull-right">
                <button type="button" class="btn btn-sm btn-primary" onclick="location.reload()">
                    <i class="fa fa-refresh"></i> Yangilash
                </button>
            </div>
        </div>
        <div class="box-body table-responsive no-padding">

            <?php Pjax::begin(['id' => 'audit-trail-pjax']); ?>

            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'layout' => '{items}{pager}',
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'attribute' => 'id',
                        'headerOptions' => ['width' => '50px'],
                        'contentOptions' => ['class' => 'text-center'],
                    ],

                    [
                        'attribute' => 'action_at',
                        'header' => 'Vaqt',
                        'format' => 'html',
                        'value' => function ($model) {
                            $time = date('Y-m-d H:i:s', $model->action_at);
                            $timeAgo = Yii::$app->formatter->asRelativeTime($model->action_at);
                            return "<span title='{$time}'>{$timeAgo}</span>";
                        },
                        'headerOptions' => ['width' => '150px'],
                    ],

                    [
                        'attribute' => 'action',
                        'header' => 'Harakat',
                        'format' => 'html',
                        'value' => function ($model) {
                            $class = $model->getActionColorClass();
                            $icon = $model->getActionIconClass();
                            $name = $model->getActionName();
                            return "<span class=\"d-flex align-items-center justify-content-start p-1 gap-1 rounded-3 abel label-{$class}\"><i class=\"fa {$icon}\"></i> {$name}</span>";
                        },
                        'headerOptions' => ['width' => '160px'],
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
                                $title = $fullName ?: $name;
                                return "<span title='{$title}'><i class=\"fa fa-user\"></i> {$name}</span>";
                            }
                            return '<span class="text-muted">N/A</span>';
                        },
                        'headerOptions' => ['width' => '150px'],
                    ],

                    [
                        'attribute' => 'post_id',
                        'header' => 'Konkurs',
                        'format' => 'html',
                        'value' => function ($model) {
                            if ($model->post) {
                                $title = Html::encode($model->post->title);
                                $url = Url::to(['post/view-item', 'id' => $model->post->id]);
                                return Html::a(
                                    "<i class=\"fa fa-trophy\"></i> " . (strlen($title) > 30 ? substr($title, 0, 30) . '...' : $title),
                                    $url,
                                    ['target' => '_blank', 'title' => $title]
                                );
                            }
                            return '<span class="text-muted">N/A</span>';
                        },
                        'headerOptions' => ['width' => '500px'],
                    ],

                    [
                        'attribute' => 'user_id',
                        'header' => 'Agent',
                        'format' => 'html',
                        'value' => function ($model) {
                            if ($model->user) {
                                $name = $model->user->getContestDisplayName();
                                return "<i class=\"fa fa-user\"></i> " . Html::encode($name);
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
                            return strlen($summary) > 50 ?
                                '<span title="' . Html::encode($summary) . '">' . Html::encode(substr($summary, 0, 50)) . '...</span>' :
                                Html::encode($summary);
                        },
                    ],

//                    [
//                        'attribute' => 'action_reason',
//                        'header' => 'Sabab',
//                        'format' => 'html',
//                        'value' => function ($model) {
//                            if (!empty($model->action_reason)) {
//                                $reason = Html::encode($model->action_reason);
//                                return strlen($reason) > 30 ?
//                                    '<span title="' . $reason . '">' . substr($reason, 0, 30) . '...</span>' :
//                                    $reason;
//                            }
//                            return '<span class="text-muted">-</span>';
//                        },
//                        'headerOptions' => ['width' => '150px'],
//                    ],

//                    [
//                        'attribute' => 'ip_address',
//                        'header' => 'IP',
//                        'format' => 'html',
//                        'value' => function ($model) {
//                            return $model->ip_address ?
//                                '<code>' . Html::encode($model->ip_address) . '</code>' :
//                                '<span class="text-muted">N/A</span>';
//                        },
//                        'headerOptions' => ['width' => '100px'],
//                        'contentOptions' => ['class' => 'text-center'],
//                    ],

                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Amallar',
                        'template' => '{view} {contest} {agent}',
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
                                            'class' => 'btn btn-xs btn-warning d-none', /*TODO  hozircha d-none qoyildi*/
                                            'title' => 'Konkurs tarixi'
                                        ]);
                                }
                                return '';
                            },
                            'agent' => function ($url, $model, $key) {
                                if ($model->user_id) {
                                    return Html::a('<i class="fa fa-user"></i>',
                                        ['agent', 'userId' => $model->user_id], [
                                            'class' => 'btn btn-xs btn-success d-none', /*TODO  hozircha d-none qoyildi*/
                                            'title' => 'Agent tarixi'
                                        ]);
                                }
                                return '';
                            },
                        ],
                        'headerOptions' => ['width' => '100px'],
                        'contentOptions' => ['class' => 'text-center'],
                    ],
                ],
            ]); ?>

            <?php Pjax::end(); ?>
        </div>
    </div>
</div>

<!-- ✅ DETAILS MODAL -->
<div class="modal fade" id="audit-details-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
                <h4 class="modal-title">
                    <i class="fa fa-info-circle"></i> Audit Tafsilotlari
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

<!-- ✅ PROFESSIONAL STYLING -->
<style>
    .page-header {
        margin-top: 0;
        padding-bottom: 15px;
        border-bottom: 2px solid #3c8dbc;
    }

    .info-box {
        border-radius: 6px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        transition: transform 0.2s ease;
    }

    .info-box:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    }

    .table-hover tbody tr:hover {
        background-color: #f8f9fa;
    }

    .grid-view .table th {
        background-color: #f4f4f4;
        font-weight: 600;
        border-bottom: 2px solid #ddd;
    }

    code {
        font-size: 11px;
        padding: 2px 4px;
    }

    .btn-xs {
        margin: 1px;
    }

    .modal-lg {
        width: 900px;
    }

    .loading-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255,255,255,0.8);
        z-index: 1000;
        display: none;
    }
</style>

<!-- ✅ JAVASCRIPT -->
<script>
    $(document).ready(function() {
        // ✅ Date range picker
        $('#date-range-picker').daterangepicker({
            autoUpdateInput: false,
            locale: {
                cancelLabel: 'Tozalash',
                applyLabel: 'Qo\'llash',
                format: 'YYYY-MM-DD'
            }
        });

        $('#date-range-picker').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format('YYYY-MM-DD'));
            // Add hidden inputs for form
            $('input[name="date_from"]').remove();
            $('input[name="date_to"]').remove();
            $('#audit-filter-form').append('<input type="hidden" name="date_from" value="' + picker.startDate.format('YYYY-MM-DD') + '">');
            $('#audit-filter-form').append('<input type="hidden" name="date_to" value="' + picker.endDate.format('YYYY-MM-DD') + '">');
        });

        $('#date-range-picker').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
            $('input[name="date_from"]').remove();
            $('input[name="date_to"]').remove();
        });

        // ✅ Load filter options
        loadFilterOptions();

        // ✅ Auto-refresh every 30 seconds
        setInterval(function() {
            $.pjax.reload({container: '#audit-trail-pjax', timeout: 5000});
        }, 30000);
    });

    // ✅ Load admins and contests for filters
    function loadFilterOptions() {
        $.ajax({
            url: '<?= Url::to(['filter-options']) ?>',
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Populate admin select
                    var adminSelect = $('#admin-select');
                    adminSelect.empty().append('<option value="">Admin tanlang...</option>');
                    $.each(response.admins, function(i, admin) {
                        var name = admin.username + (admin.first_name ? ' (' + admin.first_name + ')' : '');
                        adminSelect.append('<option value="' + admin.id + '">' + name + '</option>');
                    });

                    // Populate contest select
                    var contestSelect = $('#contest-select');
                    contestSelect.empty().append('<option value="">Konkurs tanlang...</option>');
                    $.each(response.contests, function(i, contest) {
                        var title = contest.title.length > 50 ? contest.title.substring(0, 50) + '...' : contest.title;
                        contestSelect.append('<option value="' + contest.id + '">' + title + '</option>');
                    });

                    // Set current values if any
                    <?php if (!empty($queryParams['action_by'])): ?>
                    adminSelect.val('<?= $queryParams['action_by'] ?>');
                    <?php endif; ?>

                    <?php if (!empty($queryParams['post_id'])): ?>
                    contestSelect.val('<?= $queryParams['post_id'] ?>');
                    <?php endif; ?>
                }
            },
            error: function() {
                console.log('Filter options yuklanmadi');
            }
        });
    }

    // ✅ Show audit details modal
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
                    html += '<tr><td><strong>Sabab:</strong></td><td>' + (data.action_reason || 'N/A') + '</td></tr>';
                    html += '</table></div>';

                    // Technical info
                    html += '<div class="col-md-6">';
                    html += '<h5><i class="fa fa-cog"></i> Texnik ma\'lumotlar</h5>';
                    html += '<table class="table table-condensed">';
                    html += '<tr><td><strong>IP Address:</strong></td><td><code>' + (data.ip_address || 'N/A') + '</code></td></tr>';
                    html += '<tr><td><strong>Session ID:</strong></td><td><code>' + (data.session_id || 'N/A') + '</code></td></tr>';
                    html += '<tr><td><strong>User Agent:</strong></td><td style="word-break: break-all; font-size: 11px;">' + (data.user_agent || 'N/A') + '</td></tr>';
                    html += '</table></div>';

                    html += '</div>';

                    // Data changes
                    if (data.old_data || data.new_data) {
                        html += '<hr><div class="row">';
                        if (data.old_data) {
                            html += '<div class="col-md-6">';
                            html += '<h5><i class="fa fa-history"></i> Avvalgi holat</h5>';
                            html += '<pre class="bg-warning" style="padding: 10px; border-radius: 4px;">' + JSON.stringify(data.old_data, null, 2) + '</pre>';
                            html += '</div>';
                        }
                        if (data.new_data) {
                            html += '<div class="col-md-6">';
                            html += '<h5><i class="fa fa-refresh"></i> Yangi holat</h5>';
                            html += '<pre class="bg-success" style="padding: 10px; border-radius: 4px;">' + JSON.stringify(data.new_data, null, 2) + '</pre>';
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