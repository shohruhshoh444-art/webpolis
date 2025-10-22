<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $queryParams array */

$this->title = 'Admin Faoliyati - Performance Dashboard';
$this->params['breadcrumbs'][] = ['label' => 'Audit Trail', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

// ✅ Register Chart.js
$this->registerJsFile('https://cdn.jsdelivr.net/npm/chart.js');
$this->registerCssFile('https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css');
$this->registerJsFile('https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js');
$this->registerJsFile('https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js');

?>

<div class="audit-activity-index">

    <!-- ✅ PAGE HEADER -->
    <div class="row">
        <div class="col-md-8">
            <h1 class="page-header">
                <i class="fa fa-users text-warning"></i>
                <?= Html::encode($this->title) ?>
                <small class="text-muted">Admin performance va faoliyat hisoboti</small>
            </h1>
        </div>
        <div class="col-md-4 text-right" style="margin-top: 20px;">
            <?= Html::a('<i class="fa fa-arrow-left"></i> Audit Trail',
                ['index'],
                ['class' => 'btn btn-default']) ?>

            <?= Html::a('<i class="fa fa-download"></i> Export',
                ['export'] + $queryParams,
                ['class' => 'btn btn-success', 'target' => '_blank']) ?>
        </div>
    </div>

    <!-- ✅ FILTER SECTION -->
    <div class="box box-warning">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-filter"></i> Sana Filter</h3>
        </div>
        <div class="box-body">
            <?= Html::beginForm(['activity'], 'GET', ['id' => 'activity-filter-form']) ?>
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Sana oralig'i</label>
                        <div class="input-group">
                            <?= Html::textInput('date_range', '', [
                                'class' => 'form-control',
                                'id' => 'date-range-picker',
                                'placeholder' => 'Sana tanlang...',
                                'readonly' => true
                            ]) ?>
                            <span class="input-group-addon">
                                <i class="fa fa-calendar"></i>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <label>&nbsp;</label><br>
                    <?= Html::submitButton('<i class="fa fa-search"></i> Filter', [
                        'class' => 'btn btn-primary'
                    ]) ?>
                    <?= Html::a('<i class="fa fa-refresh"></i> Reset', ['activity'], [
                        'class' => 'btn btn-default'
                    ]) ?>
                </div>
            </div>
            <?= Html::endForm() ?>
        </div>
    </div>

    <!-- ✅ ADMIN ACTIVITY CHART -->
    <div class="box box-success">
        <div class="box-header with-border">
            <h3 class="box-title">
                <i class="fa fa-bar-chart"></i>
                Admin Faoliyat Grafigi
            </h3>
            <div class="box-tools pull-right">
                <button type="button" class="btn btn-box-tool" data-widget="collapse">
                    <i class="fa fa-minus"></i>
                </button>
            </div>
        </div>
        <div class="box-body">
            <div class="row">
                <div class="col-md-8">
                    <canvas id="activityChart" height="100"></canvas>
                </div>
                <div class="col-md-4">
                    <div id="chart-legend" class="chart-legend">
                        <!-- Legend will be populated by JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ✅ ADMIN PERFORMANCE TABLE -->
    <div class="box box-info">
        <div class="box-header with-border">
            <h3 class="box-title">
                <i class="fa fa-table"></i>
                Admin Performance Jadvali
                <span class="badge bg-blue"><?= $dataProvider->totalCount ?></span>
            </h3>
        </div>
        <div class="box-body table-responsive no-padding">

            <?php Pjax::begin(['id' => 'admin-activity-pjax']); ?>

            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'layout' => '{items}{pager}',
                'tableOptions' => ['class' => 'table table-hover'],
                'columns' => [
                    [
                        'attribute' => 'action_by',
                        'header' => 'Admin',
                        'format' => 'html',
                        'value' => function ($data) {
                            // ✅ Array access uchun direct check
                            $adminId = $data['action_by'] ?? null;
                            if ($adminId) {
                                // ✅ User'ni alohida query qilamiz
                                $admin = \common\models\User::findOne($adminId);
                                if ($admin) {
                                    $name = $admin->username;
                                    $fullName = trim($admin->first_name . ' ' . $admin->last_name);
                                    $title = $fullName ?: $name;

                                    $activity = $data['total_actions'];
                                    $class = $activity > 50 ? 'success' : ($activity > 20 ? 'warning' : 'info');

                                    return "<span class=\"label label-{$class}\" title=\"{$title}\">" .
                                        "<i class=\"fa fa-user\"></i> {$name}</span>";
                                }
                            }
                            return '<span class="text-muted">N/A</span>';
                        },
                        'headerOptions' => ['width' => '150px'],
                    ],

                    [
                        'attribute' => 'total_actions',
                        'header' => 'Jami Harakatlar',
                        'format' => 'html',
                        'value' => function ($data) {
                            $total = $data['total_actions'];
                            $class = $total > 50 ? 'text-success' : ($total > 20 ? 'text-warning' : 'text-info');
                            return "<span class=\"{$class}\"><strong>{$total}</strong></span>";
                        },
                        'contentOptions' => ['class' => 'text-center'],
                        'headerOptions' => ['width' => '120px'],
                    ],

                    [
                        'attribute' => 'creates',
                        'header' => 'G\'olib Belgilash',
                        'format' => 'html',
                        'value' => function ($data) {
                            $creates = $data['creates'];
                            return $creates > 0 ?
                                "<span class=\"badge bg-green\">{$creates}</span>" :
                                '<span class="text-muted">0</span>';
                        },
                        'contentOptions' => ['class' => 'text-center'],
                        'headerOptions' => ['width' => '100px'],
                    ],

                    [
                        'attribute' => 'updates',
                        'header' => 'O\'zgartirish',
                        'format' => 'html',
                        'value' => function ($data) {
                            $updates = $data['updates'];
                            return $updates > 0 ?
                                "<span class=\"badge bg-yellow\">{$updates}</span>" :
                                '<span class="text-muted">0</span>';
                        },
                        'contentOptions' => ['class' => 'text-center'],
                        'headerOptions' => ['width' => '100px'],
                    ],

                    [
                        'attribute' => 'deletes',
                        'header' => 'O\'chirish',
                        'format' => 'html',
                        'value' => function ($data) {
                            $deletes = $data['deletes'];
                            return $deletes > 0 ?
                                "<span class=\"badge bg-red\">{$deletes}</span>" :
                                '<span class="text-muted">0</span>';
                        },
                        'contentOptions' => ['class' => 'text-center'],
                        'headerOptions' => ['width' => '100px'],
                    ],

                    [
                        'attribute' => 'first_action',
                        'header' => 'Birinchi Harakat',
                        'format' => 'html',
                        'value' => function ($data) {
                            if (!empty($data['first_action'])) {
                                $time = date('Y-m-d H:i', $data['first_action']);
                                $ago = Yii::$app->formatter->asRelativeTime($data['first_action']);
                                return "<span title=\"{$time}\">{$ago}</span>";
                            }
                            return '<span class="text-muted">N/A</span>';
                        },
                        'headerOptions' => ['width' => '120px'],
                    ],

                    [
                        'attribute' => 'last_action',
                        'header' => 'Oxirgi Harakat',
                        'format' => 'html',
                        'value' => function ($data) {
                            if (!empty($data['last_action'])) {
                                $time = date('Y-m-d H:i', $data['last_action']);
                                $ago = Yii::$app->formatter->asRelativeTime($data['last_action']);
                                return "<span title=\"{$time}\">{$ago}</span>";
                            }
                            return '<span class="text-muted">N/A</span>';
                        },
                        'headerOptions' => ['width' => '120px'],
                    ],

                    [
                        'header' => 'Performance',
                        'format' => 'html',
                        'value' => function ($data) {
                            $total = $data['total_actions'];
                            $creates = $data['creates'];
                            $deletes = $data['deletes'];

                            // ✅ Performance indicators
                            $ratio = $total > 0 ? round(($creates / $total) * 100) : 0;
                            $deleteRatio = $total > 0 ? round(($deletes / $total) * 100) : 0;

                            $html = "<div class=\"progress progress-sm\" style=\"margin-bottom: 5px;\">";
                            $html .= "<div class=\"progress-bar progress-bar-success\" style=\"width: {$ratio}%\" title=\"G'olib belgilash: {$ratio}%\"></div>";
                            $html .= "</div>";

                            if ($deleteRatio > 30) {
                                $html .= "<small class=\"text-danger\"><i class=\"fa fa-warning\"></i> Ko'p o'chirish</small>";
                            } elseif ($ratio > 70) {
                                $html .= "<small class=\"text-success\"><i class=\"fa fa-thumbs-up\"></i> Faol</small>";
                            } else {
                                $html .= "<small class=\"text-muted\">Normal</small>";
                            }

                            return $html;
                        },
                        'headerOptions' => ['width' => '150px'],
                    ],

                    [
                        'class' => 'yii\grid\ActionColumn',
                        'header' => 'Amallar',
                        'template' => '{view} {audit}',
                        'buttons' => [
                            'view' => function ($url, $data, $key) {
                                $adminId = $data['action_by'];
                                return Html::button('<i class="fa fa-eye"></i>', [
                                    'class' => 'btn btn-xs btn-info',
                                    'title' => 'Admin tafsilotlari',
                                    'onclick' => "showAdminDetails({$adminId})"
                                ]);
                            },
                            'audit' => function ($url, $data, $key) {
                                $adminId = $data['action_by'];
                                return Html::a('<i class="fa fa-history"></i>',
                                    ['index', 'action_by' => $adminId], [
                                        'class' => 'btn btn-xs btn-warning',
                                        'title' => 'Admin audit tarixi'
                                    ]);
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

<!-- ✅ ADMIN DETAILS MODAL -->
<div class="modal fade" id="admin-details-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
                <h4 class="modal-title">
                    <i class="fa fa-user"></i> Admin Tafsilotlari
                </h4>
            </div>
            <div class="modal-body" id="admin-details-content">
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
        border-bottom: 2px solid #f39c12;
    }

    .progress {
        height: 8px;
        margin-bottom: 3px;
    }

    .chart-legend {
        margin-top: 20px;
    }

    .chart-legend ul {
        list-style: none;
        padding: 0;
    }

    .chart-legend li {
        margin-bottom: 8px;
        display: flex;
        align-items: center;
    }

    .chart-legend .legend-color {
        width: 16px;
        height: 16px;
        margin-right: 8px;
        border-radius: 2px;
    }

    .performance-indicator {
        font-size: 11px;
        margin-top: 3px;
    }

    .badge {
        font-size: 11px;
        padding: 3px 6px;
    }

    .table-hover tbody tr:hover {
        background-color: #f8f9fa;
    }

    #activityChart {
        max-height: 300px;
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
            $('input[name="date_from"]').remove();
            $('input[name="date_to"]').remove();
            $('#activity-filter-form').append('<input type="hidden" name="date_from" value="' + picker.startDate.format('YYYY-MM-DD') + '">');
            $('#activity-filter-form').append('<input type="hidden" name="date_to" value="' + picker.endDate.format('YYYY-MM-DD') + '">');
        });

        $('#date-range-picker').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
            $('input[name="date_from"]').remove();
            $('input[name="date_to"]').remove();
        });

        // ✅ Initialize Chart
        initActivityChart();
    });

    // ✅ Activity Chart
    function initActivityChart() {
        var ctx = document.getElementById('activityChart').getContext('2d');

        // ✅ Get data from PHP (you'll need to pass this from controller)
        var chartData = <?= json_encode([
            'labels' => ['Create', 'Update', 'Delete'],
            'datasets' => [
                [
                    'label' => 'Admin Harakatlari',
                    'data' => [45, 23, 12], // This should come from controller
                    'backgroundColor' => [
                        'rgba(40, 167, 69, 0.8)',
                        'rgba(255, 193, 7, 0.8)',
                        'rgba(220, 53, 69, 0.8)'
                    ],
                    'borderColor' => [
                        'rgba(40, 167, 69, 1)',
                        'rgba(255, 193, 7, 1)',
                        'rgba(220, 53, 69, 1)'
                    ],
                    'borderWidth' => 2
                ]
            ]
        ]) ?>;

        var chart = new Chart(ctx, {
            type: 'doughnut',
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });

        // ✅ Custom legend
        generateLegend(chart);
    }

    // ✅ Generate custom legend
    function generateLegend(chart) {
        var legendHtml = '<ul>';
        var data = chart.data;

        for (var i = 0; i < data.datasets[0].data.length; i++) {
            legendHtml += '<li>';
            legendHtml += '<span class="legend-color" style="background-color: ' + data.datasets[0].backgroundColor[i] + '"></span>';
            legendHtml += '<span>' + data.labels[i] + ': <strong>' + data.datasets[0].data[i] + '</strong></span>';
            legendHtml += '</li>';
        }

        legendHtml += '</ul>';
        document.getElementById('chart-legend').innerHTML = legendHtml;
    }

    // ✅ Show admin details modal
    function showAdminDetails(adminId) {
        $('#admin-details-modal').modal('show');
        $('#admin-details-content').html('<div class="text-center"><i class="fa fa-spinner fa-spin fa-2x"></i><p>Yuklanmoqda...</p></div>');

        // ✅ Load admin stats via AJAX
        $.ajax({
            url: '<?= Url::to(['admin-stats']) ?>',
            type: 'GET',
            data: {admin_id: adminId},
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    var data = response.data;
                    var html = '<div class="row">';

                    // ✅ Admin info
                    html += '<div class="col-md-6">';
                    html += '<h5><i class="fa fa-user"></i> Admin Ma\'lumotlari</h5>';
                    html += '<table class="table table-condensed">';
                    html += '<tr><td><strong>Username:</strong></td><td>' + data.username + '</td></tr>';
                    html += '<tr><td><strong>To\'liq ismi:</strong></td><td>' + (data.full_name || 'N/A') + '</td></tr>';
                    html += '<tr><td><strong>Rol:</strong></td><td>' + (data.role || 'N/A') + '</td></tr>';
                    html += '</table></div>';

                    // ✅ Activity stats
                    html += '<div class="col-md-6">';
                    html += '<h5><i class="fa fa-bar-chart"></i> Faoliyat Statistikasi</h5>';
                    html += '<table class="table table-condensed">';
                    html += '<tr><td><strong>Jami harakatlar:</strong></td><td>' + data.total_actions + '</td></tr>';
                    html += '<tr><td><strong>G\'olib belgilash:</strong></td><td>' + data.creates + '</td></tr>';
                    html += '<tr><td><strong>O\'zgartirish:</strong></td><td>' + data.updates + '</td></tr>';
                    html += '<tr><td><strong>O\'chirish:</strong></td><td>' + data.deletes + '</td></tr>';
                    html += '</table></div>';

                    html += '</div>';

                    $('#admin-details-content').html(html);
                } else {
                    $('#admin-details-content').html('<div class="alert alert-danger">Ma\'lumot yuklanmadi</div>');
                }
            },
            error: function() {
                $('#admin-details-content').html('<div class="alert alert-danger">Server xatoligi!</div>');
            }
        });
    }
</script>