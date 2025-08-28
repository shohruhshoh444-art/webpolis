<?php

use common\models\User;
use kartik\daterange\DateRangePicker;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\jui\DatePicker;

function statCard(string $title, $total, array $breakdown, string $icon, string $color)
{
    $palette = ['primary', 'success', 'danger', 'warning', 'info', 'secondary'];
    $colors = [];
    foreach ($breakdown as $_) {
        $colors[] = 'text-bg-' . $palette[count($colors) % count($palette)];
    }
?>
    <div class="col-md-6 col-lg-3 mb-4 col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="flex-shrink-0 bg-<?= $color ?> bg-opacity-10 rounded-3 p-3 me-3">
                        <i class="bx <?= $icon ?> fs-4 text-<?= $color ?>"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-0"><?= Yii::t('backend', $title) ?></h6>
                        <h3 class="fw-bold mb-0"><?= is_numeric($total) ? number_format($total) : '' ?></h3>
                    </div>
                </div>

                <!-- mini-breakdown -->
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <?php foreach ($breakdown as $label => $count): ?>
                        <span class="badge rounded-pill text-bg-<?= $color ?>">
                            <?= Html::encode($label) . ': ' . number_format($count) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
<?php
}
/* @var $this yii\web\View */
/* @var $chartData array */
/* @var $range string */

$this->title = Yii::t('backend', 'Statistics');
$this->registerJsFile('@web/js/chart.min.js', ['position' => \yii\web\View::POS_HEAD, 'type' => 'module']);
<<<<<<< Updated upstream
||||||| Stash base
$this->registerJsFile('@web/js/chartjs-plugin-datalabels.js', ['position' => \yii\web\View::POS_HEAD, 'type' => 'module']);
=======
$this->registerJsFile('@web/js/chartjs-plugin-pie-outlabels.js', ['position' => \yii\web\View::POS_HEAD, 'type' => 'module']);
$this->registerJsFile('@web/js/chartjs-plugin-datalabels.js', ['position' => \yii\web\View::POS_HEAD, 'type' => 'module']);
>>>>>>> Stashed changes
$this->registerJsFile('@web/js/chart-utils.js', ['position' => \yii\web\View::POS_HEAD]);
?>
<div class="container-fluid">
    <div>
        <div class="position-absolute" style="top: 15px; right: 15px">
            <?= DateRangePicker::widget([
                'name' => 'range',
                'value' => $range,
                'convertFormat' => true,
                'options' => ['placeholder' => 'Range', 'class' => 'form-control'],
                'pluginOptions' => [
                    'locale' => [
                        'format' => 'd.m.Y',
                        'separator' => ' dan ',
                        'applyLabel' => "Qo'llash",
                        'cancelLabel' => 'Bekor qilish',
                    ],
                    'opens' => 'left',
                    'drops' => 'down',
                ],
                'pluginEvents' => [
                    'apply.daterangepicker' => "function(ev, picker){
                let range = picker.startDate.format('DD.MM.YYYY') +
                            ' dan ' +
                            picker.endDate.format('DD.MM.YYYY');
                window.location.href = window.location.pathname + '?range=' + range;
            }",
                ]
            ]) ?>
        </div>

        <div class="row g-4 mb-2 mt-2">
            <!-- Card 1 : Products Sold -->
            <?= statCard('Total Products', array_sum($stats['products_by_type']), [], 'bxs-shopping-bag-alt', 'primary') ?>
            <?= statCard('Total Premium', $stats['total_premium'], [], 'bx bx-money-withdraw', 'primary') ?>
            <?= statCard('Total Revenue', $stats['total_revenue'], [], 'bx-dollar-circle', 'primary') ?>

            <?php if (!User::checkIsAgent()): ?>
                <?= statCard('Total Agents', $stats['agents_count'], [], 'bx bxs-user', 'primary') ?>
            <?php endif; ?>
        </div>

        <?php echo Html::beginForm(['site/index'], 'get', ['class' => 'd-inline-block mb-2']);
        echo Html::hiddenInput('range', $range);
        echo Html::dropDownList(
            'granularity',
            $granularity,
            ['day' => Yii::t('backend', 'Day'), 'week' => Yii::t('backend', 'Week'), 'month' => Yii::t('backend', 'Month')],
            ['class' => 'form-select form-select-sm', 'onchange' => 'this.form.submit()']
        );
        echo Html::endForm();
        ?>
        <div class="row">
            <div class="col-lg-8 col-12">
                <div class="card rounded-4 p-3" style="max-height: 400px">
                    <canvas id="chart1" width="800" height="400"></canvas>
                </div>
            </div>
            <div class="col-lg-4 col-12">
                <div class="card rounded-4 p-3" style="height: 400px">
                    <canvas id="chartPie" width="800" height="400"></canvas>
                </div>
            </div>
        </div>
        <div class="row mt-4">
            <div class="col-12">
                <div class="card rounded-4 p-3" style="max-height: 400px;">
                    <canvas id="chartBar" width="800" height="400"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        /* linechart */
        const ctxLine = document.getElementById('chart1').getContext('2d');
        const lineData = <?= Json::encode($charts['line']) ?>;
        const palette = [
            '#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6',
            '#06B6D4', '#F97316', '#84CC16', '#EC4899', '#6366F1'
        ];

        lineData.datasets.forEach((ds, i) => {
            ds.borderColor = palette[i % palette.length];
            ds.backgroundColor = palette[i % palette.length] + '20';
            ds.pointBackgroundColor = palette[i % palette.length];
            ds.pointBorderColor = '#fff';
            ds.pointBorderWidth = 2;
            ds.pointRadius = 4;
            ds.pointHoverRadius = 6;
        });

        console.log(lineData);
        new Chart(ctxLine, {
            type: 'line',
            data: lineData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: lineChartPlugins,
                scales: lineChartScales,
                elements: {
                    line: {
                        tension: 0.35,
                        borderWidth: 2.5,
                        fill: true
                    }
                }
            }
        });

        /* barchart */
        const ctxBar = document.getElementById('chartBar').getContext('2d');
        const barData = <?= Json::encode($charts['bar']) ?>;
        new Chart(ctxBar, {
            type: 'bar',
            data: barData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
<<<<<<< Updated upstream
                        callbacks: {
                            label: ctx => `${ctx.formattedValue}%`
                        }
                    }

||||||| Stash base
                        enabled: false,
                    },
                    datalabels: {
                        anchor: 'end',
                        align: 'top',
                        formatter: v => v ,
                    },
=======
                        enabled: false,
                    },
                    datalabels: {
                        anchor: 'end',
                        align: 'top',
                        formatter: v => v,
                    },
>>>>>>> Stashed changes
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: v => v + '%'
                        }
                    }
                }
            }
        });

        /* piechart */
        const ctxPie = document.getElementById('chartPie').getContext('2d');
        const pieData = <?= Json::encode($charts['pie']) ?>;
        new Chart(ctxPie, {
<<<<<<< Updated upstream
            type: 'pie',
||||||| Stash base
            plugins: [ChartDataLabels],
            type: 'pie',
=======
            type: 'outlabeledPie',
>>>>>>> Stashed changes
            data: pieData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    outlabels: {
                        stretch: 45
                    },
                    tooltip: {
                        enabled: false,
                        },
                        datalabels: {
                            formatter: v => v + ' %',
                        }
                }
            }
        });
    });
</script>
             datalabels: {
                            formatter: v => v + ' %',
>>>>>>> Stashed changes
                        }
                    }
                }
            }
        });
    });
</script>
