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
    <div class="col-md-4 mb-4">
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
$this->registerJsFile('@web/js/chart-utils.js', ['position' => \yii\web\View::POS_HEAD]);
?>
<div class="container-fluid">
    <div>
        <div class="position-absolute" style="top: 15px; right: 15px">
            <?= DateRangePicker::widget([
                'name' => 'range',
                'value' => $range,           // the pre-formatted default
                'convertFormat' => true,
                'options' => ['placeholder' => 'Range', 'class' => 'form-control'],
                'pluginOptions' => [
                    'locale' => [
                        'format' => 'd.m.Y',  // <-- user sees d.m.Y
                        'separator' => ' - ',
                        'applyLabel' => "Qo'llash",
                        'cancelLabel' => 'Bekor qilish',
                    ],
                    'opens' => 'left',
                    'drops' => 'down',
                ],
                'pluginEvents' => [
                    'apply.daterangepicker' => "function(ev, picker){
                let range = picker.startDate.format('DD.MM.YYYY') +
                            ' - ' +
                            picker.endDate.format('DD.MM.YYYY');
                window.location.href = window.location.pathname + '?range=' + range;
            }",
                ]
            ]) ?>
        </div>
        <div class="row g-4 mb-5 mt-2">
            <!-- Card 1 : Products Sold -->
            <?= statCard('Total Products', array_sum($stats['products_by_type']), $stats['products_by_type'], 'bxs-shopping-bag-alt', 'primary') ?>
            <?= statCard('Total Revenue', $stats['total_revenue'], [], 'bx-dollar-circle', 'primary') ?>

            <?php if (!User::checkIsAgent()): ?>
                <?= statCard('Total Agents', $stats['agents_count'], [], 'bx-dollar-circle', 'primary') ?>
            <?php endif; ?>
        </div>


        <div class="row">
            <div class="col-lg-6 col-12">
                <div class="card rounded-4 p-3">
                    <canvas id="chart1" width="800" height="400"></canvas>
                </div>
            </div>
            <div class="col-lg-6 col-12">
                <div class="card rounded-4 p-3">
                    <canvas id="chart2" width="800" height="400"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        (function () {
            const ctx = document.getElementById('chart1').getContext('2d');
            const chartData = <?= Json::encode($charts['chart_1']) ?>;

            const palette = [
                '#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6',
                '#06B6D4', '#F97316', '#84CC16', '#EC4899', '#6366F1'
            ];


            chartData.datasets.forEach((ds, i) => {
                ds.borderColor = palette[i % palette.length];
                ds.backgroundColor = palette[i % palette.length] + '20'; // 12 % opacity fill
                ds.pointBackgroundColor = palette[i % palette.length];
                ds.pointBorderColor = '#ffffff';
                ds.pointBorderWidth = 2;
                ds.pointRadius = 4;
                ds.pointHoverRadius = 6;
            });

            new Chart(ctx, {
                type: 'line',
                data: chartData,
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
        })();

        (function () {
            const ctx = document.getElementById('chart2').getContext('2d');
            const chartData = <?= Json::encode($charts['chart_2']) ?>;
            new Chart(ctx, {
                type: 'bar',
                data: chartData,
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
                            grid: {
                                color: '#e5e7eb'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        })()
    });
</script>