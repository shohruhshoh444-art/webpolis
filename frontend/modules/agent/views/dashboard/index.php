<?php

use backend\modules\policy\models\PolicyOrder;
use backend\modules\policy\models\search\AgentEarningsSearch;
use kartik\daterange\DateRangePicker;
use kartik\export\ExportMenu;
use kartik\form\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\helpers\Json;
use yii\web\View;

/**
 * @var $this yii\web\View
 * @var $data_chart array
 * @var $data array
 * @var $data_agent array
 * @var $referral_url string
 * @var $searchModel backend\modules\policy\models\search\PolicyOrderSearch
 * @var $dataProvider yii\data\ActiveDataProvider
 */

$this->title = Yii::t('menu_items', 'Report');
$this->params['breadcrumbs'][] = $this->title;

// Get request parameters
$params = Yii::$app->request->get();

// Prepare data for charts
$chartData = [
    'pie' => [
        'labels' => $data['pie_labels'] ?? [],
        'values' => $data['pie_values'] ?? [],
    ],
    'bar' => [
        'labels' => $data['bar']['labels'] ?? [],
        'items' => $data['bar']['items'] ?? [],
    ]
];

// Calculate totals
$totalSold = 0;
$totalAgentEarning = 0;
$processedProducts = [];

foreach ($data_agent as $agent) {
    $totalSold += $agent['total_sold'];
    $totalAgentEarning += $agent['total_agent_earning'];
    $processedProducts[] = $agent['type_group'];
}

// Register modern CSS
$css = <<<CSS
/* Variables */
:root {
    --primary-color: #3b82f6;
    --secondary-color: #8b5cf6;
    --success-color: #10b981;
    --danger-color: #ef4444;
    --warning-color: #f59e0b;
    --info-color: #06b6d4;
    --light-bg: #f8fafc;
    --card-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
    --card-shadow-hover: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
    --border-radius: 0.75rem;
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Dark mode support */
@media (prefers-color-scheme: dark) {
    :root {
        --light-bg: #1e293b;
        --card-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.3);
    }
}

/* Page header */
.report-header {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: white;
    padding: 2rem 0;
    margin: -2rem -15px 2rem;
    box-shadow: var(--card-shadow);
}

.report-header h1 {
    margin: 0;
    font-weight: 700;
    font-size: 2rem;
}

.report-header p {
    margin: 0.5rem 0 0;
    opacity: 0.9;
}

/* Stats cards */
.stats-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--card-shadow);
    transition: var(--transition);
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--card-shadow-hover);
}

.stat-card .stat-icon {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    margin-bottom: 1rem;
}

.stat-card .stat-value {
    font-size: 2rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 0.25rem;
}

.stat-card .stat-label {
    color: #64748b;
    font-size: 0.875rem;
    font-weight: 500;
}

/* Filter section */
.filter-section {
    background: white;
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--card-shadow);
    margin-bottom: 2rem;
}

.date-range-container {
    max-width: 400px;
}

.drp-container .input-group {
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
}

.drp-container .input-group-addon {
    background: var(--primary-color);
    color: white;
    border: none;
    width: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.drp-container .form-control {
    border: 1px solid #e5e7eb;
    font-size: 0.875rem;
    padding: 0.625rem 1rem;
}

.drp-container .form-control:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgb(59 130 246 / 0.1);
}

/* Table section */
.table-container {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    overflow: hidden;
    margin-bottom: 2rem;
}

.modern-table {
    margin-bottom: 0;
}

.modern-table thead {
    background: var(--light-bg);
    border-bottom: 2px solid #e5e7eb;
}

.modern-table th {
    font-weight: 600;
    color: #475569;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.05em;
    padding: 1rem 1.5rem;
    border: none;
}

.modern-table td {
    padding: 1rem 1.5rem;
    border: none;
    border-bottom: 1px solid #f1f5f9;
    font-size: 0.875rem;
}

.modern-table tbody tr {
    transition: var(--transition);
}

.modern-table tbody tr:hover {
    background: #f8fafc;
}

.modern-table tbody tr:last-child td {
    border-bottom: none;
}

.modern-table .text-right {
    text-align: right;
}

.modern-table .font-bold {
    font-weight: 700;
}

.table-summary {
    background: var(--light-bg);
    font-weight: 600;
}

.table-summary td {
    padding: 1.25rem 1.5rem;
    font-size: 1rem;
}

/* Number formatting */
.number-format {
    font-variant-numeric: tabular-nums;
    font-feature-settings: "tnum";
}

/* Charts section */
.charts-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 1.5rem;
    margin-top: 2rem;
}

.chart-card {
    background: white;
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--card-shadow);
}

.chart-card h3 {
    margin: 0 0 1.5rem;
    font-size: 1.25rem;
    font-weight: 600;
    color: #1e293b;
}

.chart-wrapper {
    position: relative;
    height: 300px;
}

/* Empty state */
.empty-state {
    text-align: center;
    padding: 3rem;
    color: #64748b;
}

.empty-state i {
    font-size: 4rem;
    color: #e5e7eb;
    margin-bottom: 1rem;
}

/* Responsive */
@media (max-width: 768px) {
    .report-header {
        padding: 1.5rem 1rem;
        margin: -1rem -15px 1.5rem;
    }
    
    .report-header h1 {
        font-size: 1.5rem;
    }
    
    .stats-container {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .stat-card {
        padding: 1.25rem;
    }
    
    .stat-card .stat-value {
        font-size: 1.5rem;
    }
    
    .modern-table {
        font-size: 0.813rem;
    }
    
    .modern-table th,
    .modern-table td {
        padding: 0.75rem;
    }
    
    .charts-container {
        grid-template-columns: 1fr;
    }
    
    .table-container {
        margin: 0 -15px;
        border-radius: 0;
    }
}

/* Loading state */
.loading-skeleton {
    background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
    background-size: 200% 100%;
    animation: loading 1.5s infinite;
}

@keyframes loading {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

/* Print styles */
@media print {
    .filter-section,
    .charts-container {
        display: none;
    }
    
    .report-header {
        background: none;
        color: black;
        margin: 0;
        padding: 0 0 1rem;
        border-bottom: 2px solid #000;
    }
    
    .stats-container {
        page-break-inside: avoid;
    }
    
    .table-container {
        box-shadow: none;
    }
}



/* Faqat keraksiz elementlarni yashirish */
.export-menu-wrapper .btn-group > .btn:first-child:not(.dropdown-toggle) {
    display: none !important;
}

/* Agar birinchi button dropdown emas bo'lsa va keraksiz bo'lsa */
.export-menu-wrapper .btn-group .btn:not(.dropdown-toggle):not(.btn-success):first-child {
    display: none !important;
    visibility: hidden !important;
}

.export-section {
    position: relative;
}

.export-menu-wrapper .dropdown-menu {
    border: none;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    border-radius: 8px;
    padding: 8px 0;
    min-width: 200px;
}

.export-menu-wrapper .dropdown-item {
    padding: 10px 16px;
    font-size: 14px;
    transition: all 0.2s ease;
    border-radius: 4px;
    margin: 2px 8px;
}

.export-menu-wrapper .dropdown-item:hover {
    background-color: #f8f9fa;
    transform: translateX(4px);
}

.btn-success.btn-sm {
    padding: 8px 16px;
    font-weight: 500;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.btn-success.btn-sm:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
}

.btn-outline-primary.btn-sm {
    padding: 8px 16px;
    font-weight: 500;
    border-radius: 6px;
    transition: all 0.3s ease;
    border-width: 1.5px;
}

.btn-outline-primary.btn-sm:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0, 123, 255, 0.2);
}

/* Loading animatsiyasi */
.export-menu-wrapper .btn.loading {
    position: relative;
    pointer-events: none;
}

.export-menu-wrapper .btn.loading::after {
    content: '';
    position: absolute;
    width: 16px;
    height: 16px;
    top: 50%;
    left: 50%;
    margin-left: -8px;
    margin-top: -8px;
    border: 2px solid transparent;
    border-top: 2px solid currentColor;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive dizayn */
@media (max-width: 768px) {
    .col-md-6.text-end {
        text-align: center !important;
        margin-bottom: 15px;
    }
    
    .export-menu-wrapper .btn {
        width: 100%;
        margin-bottom: 10px;
    }
    
    .export-menu-wrapper .dropdown-menu {
        width: 100%;
    }
}


CSS;

$this->registerCss($css);

// Register Chart.js and custom JS
$this->registerJsFile('https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js', [
    'position' => View::POS_HEAD
]);

$chartDataJson = Json::encode($chartData);
$js = <<<JS
document.addEventListener('DOMContentLoaded', function() {
    // Parse chart data
    const chartData = {$chartDataJson};
    
    // Initialize Pie Chart
    const pieCtx = document.getElementById('pieChart');
    if (pieCtx && chartData.pie.labels.length > 0) {
        new Chart(pieCtx, {
            type: 'doughnut',
            data: {
                labels: chartData.pie.labels,
                datasets: [{
                    data: chartData.pie.values,
                    backgroundColor: [
                        '#3b82f6', '#8b5cf6', '#10b981', '#f59e0b', 
                        '#ef4444', '#06b6d4', '#ec4899', '#14b8a6'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            font: { size: 12 }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const value = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return context.label + ': ' + value.toLocaleString() + ' (' + percentage + '%)';
                            }
                        }
                    }
                }
            }
        });
    }
    
    // Initialize Bar Chart
    const barCtx = document.getElementById('barChart');
    if (barCtx && chartData.bar.labels.length > 0) {
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: chartData.bar.labels,
                datasets: [{
                    label: 'Daromad',
                    data: chartData.bar.items,
                    backgroundColor: 'rgba(59, 130, 246, 0.8)',
                    borderColor: 'rgba(59, 130, 246, 1)',
                    borderWidth: 1,
                    borderRadius: 6,
                    barThickness: 40
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.parsed.y.toLocaleString() + ' so\'m';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }
    
    // Format numbers
    document.querySelectorAll('.number-format').forEach(el => {
        const value = parseInt(el.textContent.replace(/\s/g, ''));
        if (!isNaN(value)) {
            el.textContent = value.toLocaleString('uz-UZ');
        }
    });
});


$(document).ready(function() {
    // Faqat keraksiz button'larni yashirish (Export dropdown'ini qoldirish)
    $('.export-menu-wrapper .btn-group .btn').each(function(index) {
        // Agar bu birinchi button bo'lsa va dropdown toggle emas bo'lsa
        if (index === 0 && !$(this).hasClass('dropdown-toggle') && !$(this).hasClass('btn-success')) {
            $(this).hide();
        }
    });
    
    // Tooltip'larni faollashtirish
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Export tugmasi bosilganda loading holatini ko'rsatish
    $('.export-section .btn').on('click', function() {
        if (!$(this).hasClass('dropdown-toggle')) {
            $(this).addClass('loading');
            $(this).find('i').hide();
            
            // 3 soniyadan keyin loading holatini olib tashlash
            setTimeout(() => {
                $(this).removeClass('loading');
                $(this).find('i').show();
            }, 3000);
        }
    });
    
    // Dropdown ochilganda animatsiya qo'shish
    $('.export-menu-wrapper .dropdown').on('show.bs.dropdown', function() {
        $(this).find('.dropdown-menu').addClass('animate__animated animate__fadeInUp animate__faster');
    });
});
JS;

$this->registerJs($js);
?>

<!-- Page Header -->
<div class="report-header">
    <div class="container">
        <h1><?= Html::encode($this->title) ?></h1>
        <p><?= Yii::t('frontend', 'Agent daromadlari va statistika') ?></p>
    </div>
</div>

<div class="container">
    <!-- Statistics Cards -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bx bx-wallet"></i>
            </div>
            <div class="stat-value number-format"><?= $totalSold ?></div>
            <div class="stat-label"><?= Yii::t('policy', 'Umumiy sug\'urta premyasi') ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="bx bx-trending-up"></i>
            </div>
            <div class="stat-value number-format"><?= $totalAgentEarning ?></div>
            <div class="stat-label"><?= Yii::t('policy', 'Umumiy daromad') ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="bx bx-file"></i>
            </div>
            <div class="stat-value"><?= count($data_agent) ?></div>
            <div class="stat-label"><?= Yii::t('policy', 'Sug\'urta turlari') ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
<!--                <i class="bx bx-percentage"></i>-->
                <i class='bx bx-purchase-tag'></i>
            </div>
            <div class="stat-value"><?= $totalSold > 0 ? round(($totalAgentEarning / $totalSold) * 100, 1) : 0 ?>%</div>
            <div class="stat-label"><?= Yii::t('policy', 'O\'rtacha komissiya') ?></div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <div class="row align-items-end">
            <div class="col-lg-4 col-md-6">
                <?php $form = ActiveForm::begin([
                    'id' => 'date-range-form',
                    'action' => Url::to(['index']),
                    'method' => 'GET',
                ]); ?>

                <div class="date-range-container">
                    <?php foreach ($params as $key => $value) {
                        if (is_array($value)) {
                            foreach ($value as $paramKey => $paramValue) {
                                echo Html::hiddenInput($key . '[' . $paramKey . ']', $paramValue);
                            }
                        }
                    } ?>

                    <?= $form->field($searchModel, 'dateRange', [
                        'addon' => ['prepend' => ['content' => '<i class="bx bx-calendar  bx-sm"></i>']],
                        'options' => ['class' => 'drp-container']
                    ])->widget(DateRangePicker::class, [
                        'convertFormat' => true,
                        'pluginOptions' => [
                            'locale' => [
                                'format' => 'd.m.Y',
                                'separator' => ' - ',
                                'applyLabel' => 'Qo\'llash',
                                'cancelLabel' => 'Bekor qilish',
                            ],
                            'opens' => 'left',
                            'drops' => 'down',
                        ],
                        'pluginEvents' => [
                            "apply.daterangepicker" => "function() { $('#date-range-form').submit(); }",
                            "cancel.daterangepicker" => "function() { 
                                $('#policyordersearch-daterange').val('');
                                $('#date-range-form').submit();
                            }",
                        ],
                    ])->label(Yii::t('app', 'Davr tanlash')) ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>

            <div class="col-lg-8 col-md-6 text-end">
                <div class="export-section mb-3">
                    <?= ExportMenu::widget([
                        'dataProvider' => $dataProvider,
                        'columns' => [
                            [
                                'class' => 'yii\grid\SerialColumn',
                                'header' => '№'
                            ],
                            [
                                'attribute' => 'type',
                                'header' => Yii::t('policy', 'Mahsulot turi'),
                                'value' => function($model) {
                                    $productsList = PolicyOrder::getProductsListAsArray();
                                    return $productsList[$model->type] ?? Yii::t('policy', 'Noma\'lum');
                                }
                            ],
                            [
                                'attribute' => 'total_amount',
                                'header' => Yii::t('policy', 'Umumiy summa'),
                                'format' => 'decimal'
                            ],
                            [
                                'attribute' => 'agent_percent',
                                'header' => Yii::t('policy', 'Agent foizi') . ' (%)'
                            ],
                            [
                                'label' => Yii::t('policy', 'Daromad'),
                                'value' => function($model) {
                                    return round($model->total_amount * $model->agent_percent / 100, 2);
                                },
                                'format' => 'decimal'
                            ],
                            [
                                'attribute' => 'created_at',
                                'header' => Yii::t('policy', 'Yaratilgan sana'),
                                'format' => 'datetime'
                            ],
                        ],
                        'target' => ExportMenu::TARGET_BLANK,
                        'filename' => 'agent_hisobot_' . date('Y-m-d_H-i-s'),
                        'exportConfig' => [
                            ExportMenu::FORMAT_HTML => false,
                            ExportMenu::FORMAT_TEXT => false,
                            ExportMenu::FORMAT_PDF => false,
                            ExportMenu::FORMAT_CSV => false,
                            ExportMenu::FORMAT_EXCEL => false,
                            ExportMenu::FORMAT_EXCEL_X => [
                                'label' => '<i class="fas fa-file-excel text-success me-2"></i>' .
                                    Yii::t('policy', 'Excel formatida yuklash'),
                                'linkOptions' => [
                                    'class' => 'btn btn-success btn-sm shadow-sm',
                                    'data-bs-toggle' => 'tooltip',
                                    'data-bs-placement' => 'top',
                                    'title' => Yii::t('policy', 'Hisobotni Excel formatida yuklab olish')
                                ],
                            ]
                        ],
                        'dropdownOptions' => [
                            'label' => '<i class="fas fa-download me-2"></i>' . Yii::t('policy', 'Eksport'),
                            'class' => 'btn btn-outline-primary btn-sm shadow-sm dropdown-toggle',
                            'data-bs-toggle' => 'tooltip',
                            'data-bs-placement' => 'top',
                            'title' => Yii::t('policy', 'Ma\'lumotlarni eksport qilish')
                        ],
                        'options' => [
                            'class' => 'export-menu-wrapper',
                            'style' => 'position: relative;'
                        ]
                    ]); ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Table Section -->
    <div class="table-container">
        <div class="table-responsive">
            <table class="table modern-table">
                <thead>
                <tr>
                    <th width="60">№</th>
                    <th><?= Yii::t('policy', 'Sug\'urta turi') ?></th>
                    <th class="text-right"><?= Yii::t('policy', 'Sug\'urta premyasi') ?></th>
                    <th class="text-right"><?= Yii::t('policy', 'Daromad') ?></th>
                    <th class="text-right" width="100">%</th>
                </tr>
                </thead>
                <tbody>
                <?php
                $tableIndex = 1;
                $allProducts = PolicyOrder::getProductsListAsArrayFiltered();
                ?>

                <?php foreach ($data_agent as $agent): ?>
                    <tr>
                        <td><?= $tableIndex++ ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <i class="bx bx-check-circle text-success me-2"></i>
                                <?= Html::encode(PolicyOrder::getProductsListAsArrayFiltered($agent['type_group'])) ?>
                            </div>
                        </td>
                        <td class="text-right number-format"><?= $agent['total_sold'] ?></td>
                        <td class="text-right number-format"><?= $agent['total_agent_earning'] ?></td>
                        <td class="text-right">
                            <?= $agent['total_sold'] > 0 ? round(($agent['total_agent_earning'] / $agent['total_sold']) * 100, 1) : 0 ?>%
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php foreach ($allProducts as $key => $product): ?>
                    <?php if (!in_array($key, $processedProducts)): ?>
                        <tr class="text-muted">
                            <td><?= $tableIndex++ ?></td>
                            <td>
                                <div class="d-flex align-items-center">

                                    <?= Html::encode($product) ?>
                                </div>
                            </td>
                            <td class="text-right">0</td>
                            <td class="text-right">0</td>
                            <td class="text-right">0%</td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                <tr class="table-summary">
                    <td colspan="2" class="font-bold">
                        <i class="bx bx-calculator me-2"></i>
                        <?= Yii::t('policy', 'Jami') ?>:
                    </td>
                    <td class="text-right font-bold number-format"><?= $totalSold ?></td>
                    <td class="text-right font-bold number-format"><?= $totalAgentEarning ?></td>
                    <td class="text-right font-bold">
                        <?= $totalSold > 0 ? round(($totalAgentEarning / $totalSold) * 100, 1) : 0 ?>%
                    </td>
                </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Charts Section -->
    <?php if (!empty($chartData['pie']['labels']) || !empty($chartData['bar']['labels'])): ?>
        <div class="charts-container">
            <?php if (!empty($chartData['pie']['labels'])): ?>
                <div class="chart-card">
                    <h3>
                        <i class="bx bx-pie-chart-alt-2 me-2"></i>
                        <?= Yii::t('frontend', 'Sug\'urta turlari bo\'yicha taqsimot') ?>
                    </h3>
                    <div class="chart-wrapper">
                        <canvas id="pieChart"></canvas>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($chartData['bar']['labels'])): ?>
                <div class="chart-card">
                    <h3>
                        <i class="bx bx-bar-chart-alt-2 me-2"></i>
                        <?= Yii::t('frontend', '6 oylik dinamika') ?>
                    </h3>
                    <div class="chart-wrapper">
                        <canvas id="barChart"></canvas>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>