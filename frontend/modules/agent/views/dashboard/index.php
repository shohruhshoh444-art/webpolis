<?php

use backend\modules\policy\models\PolicyOrder;
use backend\modules\policy\models\Company;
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
 * @var $companies array
 * @var $companyData array              // YANGI
 * @var $activeProducts array           // YANGI
 * @var $productTitles array            // YANGI
 * @var $productMapping array           // YANGI
 * @var $chartColors array              // YANGI
 * @var $chartConfig array              // YANGI
 * @var $tableConfig array              // YANGI
 */


$this->title = Yii::t('menu_items', 'Report');
$this->params['customer'] = true;
$this->params['breadcrumbs'][] = $this->title;

// Get request parameters
$params = Yii::$app->request->get();

// Prepare data for charts
$chartData = [
    'pie' => [
        'labels' => $data['pie_labels'] ?? [],
        'values' => $data['pie_values'] ?? [],
        'colors' => $chartColors ?? [], // YANGI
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


// DEBUG: Ma'lumotlarni tekshirish
echo "<!-- DEBUG: Companies count: " . count($companies ?? []) . " -->";
echo "<!-- DEBUG: CompanyAverages: " . json_encode($companyAverages ?? []) . " -->";

// Element mavjudligini tekshirish
//if (YII_DEBUG) {
//    $this->registerJs("
//    console.log('=== DEBUGGING START ===');
//    console.log('Company selector element:', document.getElementById('company-selector'));
//    console.log('Companies data:', " . Json::encode($companies ?? []) . ");
//    console.log('Company data raw:', " . Json::encode($companyData ?? []) . ");
//    console.log('=== DEBUGGING END ===');
//    ", \yii\web\View::POS_READY);
//}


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

/* Page header */
.report-header {
    background: var(--primary-red);
    color: white;
    padding: 2rem 1rem;
    margin: 2rem 0;
    box-shadow: var(--card-shadow);
    border-radius: var(--border-radius);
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
    background: var(--primary-red);
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--card-shadow-hover);
}

.stat-card .stat-icon {
    width: 48px;
    height: 48px;
    background: var(--primary-red);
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
    background: var(--primary-red);
    color: white;
    border: none;
    width: 42px;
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

/* Table responsive wrapper */
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: var(--border-radius);
}

.modern-table {
    margin-bottom: 0;
    min-width: 800px;
    white-space: nowrap;
}

/* Sticky first column */
.sticky-column {
    position: sticky;
    left: 0;
    background: white;
    z-index: 10;
    box-shadow: 2px 0 5px rgba(0,0,0,0.1);
    min-width: 200px;
    max-width: 250px;
}

.table-summary .sticky-column {
    background: var(--primary-red);
    color: white;
}

.modern-table thead {
    background: var(--primary-red);
    border-bottom: 2px solid #e5e7eb;
}

.modern-table th {
    font-weight: 600;
    color: #fff;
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
    background: var(--primary-red);
    font-weight: 600;
}

.table-summary td {
    padding: 1.25rem 1.5rem;
    font-size: 1rem;
    color: #fff;
}

/* Product name styling */
.product-name {
    display: block;
    font-weight: 500;
    line-height: 1.3;
    white-space: normal;
    word-wrap: break-word;
    max-width: 180px;
}

/* Company column headers */
.company-column {
    min-width: 160px; 
    max-width: 140px;
    padding: 0.75rem 0.5rem !important;
}

.company-header {
    text-align: center;
    line-height: 1.2;
}

.company-name {
    display: block;
    font-weight: 600;
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    margin-bottom: 2px;
    white-space: normal;
    word-wrap: break-word;
}

.company-subtitle {
    font-size: 0.65rem;
    opacity: 0.8;
    font-weight: 500;
}

/* Company data cells */
.company-cell {
    padding: 0.75rem 0.5rem !important;
    vertical-align: middle;
    min-width: 160px;
    line-height: 1.1;
}

.company-percent {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
}

.company-percent.success strong {
    color: #059669;
    font-size: 0.9rem;
}

.company-percent.success .policy-count {
    color: #6b7280;
    font-size: 0.7rem;
}

.company-percent.empty span {
    color: #9ca3af;
    font-size: 0.85rem;
}

.company-percent.empty small {
    color: #d1d5db;
    font-size: 0.7rem;
}

/* Company totals in footer */
.company-total .company-percent.success strong {
    color: white;
    font-size: 1rem;
}

.company-total .company-percent.success small {
    color: rgba(255, 255, 255, 0.8);
    font-size: 0.75rem;
}

.company-total .company-percent.empty span,
.company-total .company-percent.empty small {
    color: rgba(255, 255, 255, 0.7);
}

/* Zero product rows */
.zero-product {
    opacity: 0.6;
}

.zero-product:hover {
    opacity: 0.8;
}

/* Table hover effects */
.modern-table tbody tr:hover .company-cell {
    background: #f8fafc;
}

.modern-table tbody tr:hover .sticky-column {
    background: #f1f5f9;
}

/* Number formatting */
.number-format {
    font-variant-numeric: tabular-nums;
    font-feature-settings: "tnum";
}
.agent-earning {
    color: #059669 !important;  /* Yashil rang - agent daromadi uchun */
    font-weight: 500;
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

/* Scroll indicators */
.table-responsive::after {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 20px;
    height: 100%;
    background: linear-gradient(to left, rgba(0,0,0,0.1), transparent);
    pointer-events: none;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.table-responsive.scrollable::after {
    opacity: 1;
}

/* Custom scrollbar */
.table-responsive::-webkit-scrollbar {
    height: 8px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

/* Responsive breakpoints */
@media (max-width: 1200px) {
    .table-container {
        margin-left: -15px;
        margin-right: -15px;
        border-radius: 0;
    }
    
    .company-column {
        min-width: 100px;
        max-width: 120px;
    }
    
    .company-cell {
        min-width: 100px;
    }
    
    .company-name {
        font-size: 0.65rem;
    }
}

@media (max-width: 768px) {
    .report-header {
        padding: 1.5rem 1rem;
        margin: 1.5rem 0;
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
        min-width: 600px;
        font-size: 0.8rem;
    }
    
    .sticky-column {
        min-width: 150px;
        max-width: 180px;
    }
    
    .product-name {
        max-width: 140px;
        font-size: 0.8rem;
    }
    
    .company-column {
        min-width: 90px;
        max-width: 100px;
        padding: 0.5rem 0.25rem !important;
    }
    
    .company-cell {
        min-width: 90px;
        padding: 0.5rem 0.25rem !important;
    }
    
    .company-name {
        font-size: 0.6rem;
    }
    
    .company-percent.success strong {
        font-size: 0.8rem;
    }
    
    .company-percent .policy-count {
        font-size: 0.65rem;
    }
    
    .charts-container {
        grid-template-columns: 1fr;
    }
    
    .table-container {
        margin: 0;
    }
}

@media (max-width: 480px) {
    .modern-table {
        min-width: 500px;
        font-size: 0.75rem;
    }
    
    .sticky-column {
        min-width: 120px;
        max-width: 150px;
    }
    
    .product-name {
        max-width: 110px;
        font-size: 0.75rem;
    }
    
    .company-column {
        min-width: 80px;
        max-width: 90px;
    }
    
    .company-cell {
        min-width: 80px;
    }
    
    .company-name {
        font-size: 0.55rem;
        line-height: 1.1;
    }
    
    .company-percent.success strong {
        font-size: 0.75rem;
    }
}
CSS;

$this->registerCss($css);
?>

    <!-- Page Header -->
    <div class="mt-md-4 mt-2">
        <div class="report-header">
            <h1><?= Html::encode($this->title) ?></h1>
            <p><?= Yii::t('frontend', 'Agent daromadlari va statistika') ?></p>
        </div>
    </div>

    <div class=""><!--container-->
        <!-- Statistics Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bx bx-wallet"></i>
                </div>
                <div class="stat-value number-format"><?= number_format($totalSold, 0, '.', ' ') ?></div>
                <div class="stat-label"><?= Yii::t('policy', 'Umumiy sug\'urta premyasi') ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bx bx-trending-up"></i>
                </div>
                <div class="stat-value number-format"><?= number_format($totalAgentEarning, 0, '.', ' ') ?></div>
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
                    <i class='bx bx-purchase-tag'></i>
                </div>
                <div class="stat-value"><?= $totalSold > 0 ? round(($totalAgentEarning / $totalSold) * 100, 1) : 0 ?>%
                </div>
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
                            'addon' => ['prepend' => ['content' => '<i class="bx bx-calendar bx-sm"></i>']],
                            'options' => ['class' => 'drp-container']
                        ])->widget(DateRangePicker::class, [
                            'convertFormat' => true,
                            'pluginOptions' => [
                                'locale' => [
                                    'format' => 'd.m.Y',
                                    'separator' => ' dan ',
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
                        <!-- Export buttons -->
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
                        <th class="sticky-column"><?= Yii::t('policy', 'Sug\'urta turi') ?></th>
                        <th class="text-right"><?= Yii::t('policy', 'Sug\'urta premyasi') ?></th>
                        <th class="text-right"><?= Yii::t('policy', 'Daromad') ?></th>
                        <th class="text-right" width="100"><?= Yii::t('policy', 'Umumiy o\'rtacha') ?>  %</th>

                        <!-- 🔧 DINAMIK: Har kampaniya uchun alohida ustun -->
                        <?php foreach ($companies as $company): ?>
                            <th class="text-center company-column" width="120">
                                <div class="company-header">
                                    <div class="company-name company"><?= Html::encode($company->name) . Yii::t('policy', ' o\'rtacha') ?>%</div>
                                </div>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $product_list = []; ?>
                    <?php $total_sold = 0; ?>
                    <?php $total_agent_earning = 0; ?>
                    <?php $table_index = 1; ?>

                    <!-- 🔧 DINAMIK: Mavjud ma'lumotlarni ko'rsatish -->
                    <?php if (!empty($data_agent)): ?>
                        <?php foreach ($data_agent as $key_a => $value_a): ?>
                            <?php $total_sold += $value_a['total_sold']; ?>
                            <?php $total_agent_earning += $value_a['total_agent_earning']; ?>
                            <?php $product_list[] = $value_a['type_group']; ?>
                            <tr>
                                <td><?= ($table_index++) ?></td>
                                <td class="sticky-column">
                                    <div class="d-flex align-items-center">
                                        <i class="bx bx-check-circle text-success me-2"></i>
                                        <span class="product-name"><?= Html::encode($value_a['title'] ?? PolicyOrder::getProductsListAsArrayFiltered($value_a['type_group'])) ?></span>
                                    </div>
                                </td>
                                <td class="text-right number-format">
                                    <?= number_format(($value_a['total_sold']), 0, '.', ' ') ?>
                                </td>
                                <td class="text-right number-format">
                                    <?= number_format(($value_a['total_agent_earning']), 0, '.', ' ') ?>
                                </td>
                                <td class="text-right">
                                    <?= $value_a['total_sold'] > 0 ? round(($value_a['total_agent_earning'] / $value_a['total_sold']) * 100, 1) : 0 ?>
                                    %
                                </td>

                                <!-- 🔧 DINAMIK: Har kampaniya uchun ma'lumot -->
                                <?php foreach ($companies as $company): ?>
                                    <?php
                                    $productType = $value_a['type_group'];
                                    if ($productType === 'osgo_all') {
                                        $productKey = 'osgo';
                                    } else {
                                        $productKey = $productType;
                                    }

                                    $companyDataForThisCompany = $companyData[$company->id] ?? [];
                                    $productData = $companyDataForThisCompany[$productKey] ?? null;
                                    ?>
                                    <td class="text-center company-cell" data-company="<?= $company->id ?>"
                                        data-product="<?= $productKey ?>">
                                        <?php if ($productData && $productData['policy_count'] > 0): ?>
                                            <div class="company-percent success">
                                                <strong><?= $productData['avg_percent'] ?>%</strong>
                                                <small class="policy-count"><?= number_format($productData['total_sold'], 0, '.', ' ') ?> so'm</small>
                                                <small class="agent-earning"><?= number_format($productData['total_earning'], 0, '.', ' ') ?> so'm</small>
                                                <small class="policy-count">(<?= $productData['policy_count'] ?>
                                                    ta)</small>
                                            </div>
                                        <?php else: ?>
                                            <div class="company-percent empty">
                                                <span class="text-muted">0%</span>
                                                <small class="text-muted">0 so'm</small>
                                                <small class="text-muted">0 so'm</small>
                                                <small class="text-muted">(0 ta)</small>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- 🔧 DINAMIK: Active products'dan yo'q bo'lganlarni ko'rsatish -->
                    <?php if (!empty($activeProducts) && ($tableConfig['show_zero_products'] ?? true)): ?>
                        <?php
                        $usedProductTypes = [];
                        foreach ($data_agent as $agent) {
                            $type = $agent['type_group'];
                            if ($type === 'osgo_all') {
                                $usedProductTypes[] = 'osgo';
                            } else {
                                $usedProductTypes[] = $type;
                            }
                        }
                        ?>

                        <?php foreach ($activeProducts as $product): ?>
                            <?php
                            $productSlug = $product->slug;

                            if (in_array($productSlug, ['osgo_other', 'osgo_limit_city', 'osgo_limit_other'])) {
                                continue;
                            }

                            if (!in_array($productSlug, $usedProductTypes)):
                                ?>
                                <tr class="zero-product">
                                    <td><?= ($table_index++) ?></td>
                                    <td class="sticky-column">
                                        <div class="d-flex align-items-center">
                                            <i class="bx bx-minus-circle text-muted me-2"></i>
                                            <span class="product-name text-muted"><?= Html::encode($product->title ?: $product->subtitle) ?></span>
                                        </div>
                                    </td>
                                    <td class="text-right number-format text-muted">0</td>
                                    <td class="text-right number-format text-muted">0</td>
                                    <td class="text-right text-muted">0%</td>

                                    <?php foreach ($companies as $company): ?>
                                        <?php
                                        $companyDataForThisCompany = $companyData[$company->id] ?? [];
                                        $productData = $companyDataForThisCompany[$productSlug] ?? null;
                                        ?>
                                        <td class="text-center company-cell" data-company="<?= $company->id ?>"
                                            data-product="<?= $productSlug ?>">
                                            <?php if ($productData && $productData['policy_count'] > 0): ?>
                                                <div class="company-percent success">
                                                    <strong><?= $productData['avg_percent'] ?>%</strong>
                                                    <small class="policy-count"><?= number_format($productData['total_sold'], 0, '.', ' ') ?> so'm</small>
                                                    <small class="agent-earning"><?= number_format($productData['total_earning'], 0, '.', ' ') ?> so'm</small>
                                                    <small class="policy-count">(<?= $productData['policy_count'] ?>
                                                        ta)</small>
                                                </div>
                                            <?php else: ?>
                                                <div class="company-percent empty">
                                                    <span class="text-muted">0%</span>
                                                    <small class="text-muted">0 so'm</small>
                                                    <small class="text-muted">0 so'm</small>
                                                    <small class="text-muted">(0 ta)</small>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    </tbody>
                    <tfoot>
                    <tr class="table-summary">
                        <td colspan="2" class="font-bold sticky-column">
                            <i class="bx bx-calculator me-2"></i>
                            <?= Yii::t('policy', 'Jami') ?>:
                        </td>
                        <td class="text-right font-bold number-format"><?= number_format($totalSold, 0, '.', ' ') ?></td>
                        <td class="text-right font-bold number-format"><?= number_format($totalAgentEarning, 0, '.', ' ') ?></td>
                        <td class="text-right font-bold">
                            <?= $totalSold > 0 ? round(($totalAgentEarning / $totalSold) * 100, 1) : 0 ?>%
                        </td>

                        <!-- 🔧 DINAMIK: Har kampaniya uchun jami -->
                        <?php foreach ($companies as $company): ?>
                            <?php
                            $companyDataForCompany = $companyData[$company->id] ?? [];
                            $totalEarning = 0;
                            $totalSoldForCompany = 0;
                            $totalPolicies = 0;

                            foreach ($companyDataForCompany as $productData) {
                                $totalEarning += $productData['total_earning'] ?? 0;
                                $totalSoldForCompany += $productData['total_sold'] ?? 0;
                                $totalPolicies += $productData['policy_count'] ?? 0;
                            }

                            $avgPercent = $totalSoldForCompany > 0 ? round(($totalEarning / $totalSoldForCompany) * 100, 1) : 0;
                            ?>
                            <td class="text-center font-bold company-total" data-company="<?= $company->id ?>">
                                <?php if ($totalPolicies > 0): ?>
                                    <div class="company-percent success">
                                        <strong><?= $avgPercent ?>%</strong>
                                        <small><?= number_format($totalSoldForCompany, 0, '.', ' ') ?> so'm</small>
                                        <small><?= number_format($totalEarning, 0, '.', ' ') ?> so'm</small>
                                        <small>(<?= $totalPolicies ?> ta)</small>
                                    </div>
                                <?php else: ?>
                                    <div class="company-percent empty">
                                        <span>0%</span>
                                        <span>0</span>
                                        <span>0</span>
                                        <small>(0 ta)</small>
                                    </div>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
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
        <?php else: ?>
            <div class="empty-state">
                <i class="bx bx-chart"></i>
                <p>Chart ma'lumotlari yo'q</p>
            </div>
        <?php endif; ?>
    </div>
<?php
// Faqat Chart.js register qilish
$this->registerJsFile('https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js', [
    'position' => View::POS_HEAD
]);

$chartDataJson = Json::encode($chartData);

// SHU QATORLARNI QO'SHING:
$this->registerCssFile('https://code.jquery.com/ui/1.13.2/themes/ui-lightness/jquery-ui.css');
$this->registerJsFile('https://code.jquery.com/ui/1.13.2/jquery-ui.min.js', [
    'depends' => [\yii\web\JqueryAsset::class]
]);

// 🔧 YANGI TABLE ENHANCEMENT JavaScript
$chartDataJson = Json::encode($chartData);
$companyDataJson = Json::encode($companyData ?? []);
$productMappingJson = Json::encode($productMapping ?? []);
$chartConfigJson = Json::encode($chartConfig ?? []);

// 🔧 YANGI TUZATILGAN JavaScript blok
$this->registerJs("
// Global data
window.chartData = {$chartDataJson};
window.companyData = {$companyDataJson};
window.productMapping = {$productMappingJson};
window.chartConfig = {$chartConfigJson};

console.log('🎯 All data loaded:', {
    chartData: window.chartData,
    companyData: window.companyData,
    productMapping: window.productMapping,
    chartConfig: window.chartConfig
});

// DOM ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('📱 Dynamic table initialization started');
    
    // Initialize charts
    initializeCharts();
    
    // Initialize table enhancements
    initializeTableEnhancements();
    
    console.log('✅ Dynamic table ready');
});

// Chart initialization
function initializeCharts() {
    // Pie Chart with dynamic colors
    const pieCtx = document.getElementById('pieChart');
    if (pieCtx && window.chartData && window.chartData.pie && window.chartData.pie.labels && window.chartData.pie.labels.length > 0) {
        const colors = window.chartData.pie.colors && window.chartData.pie.colors.length > 0 
            ? window.chartData.pie.colors 
            : ['#3b82f6', '#8b5cf6', '#10b981', '#f59e0b', '#ef4444', '#06b6d4'];
            
        new Chart(pieCtx, {
            type: 'doughnut',
            data: {
                labels: window.chartData.pie.labels,
                datasets: [{
                    data: window.chartData.pie.values,
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverBorderWidth: 3,
                    hoverBorderColor: '#ffffff'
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
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                return label + ': ' + value + ' (' + percentage + '%)';
                            }
                        }
                    }
                },
                animation: {
                    animateRotate: (window.chartConfig && window.chartConfig.enable_animations !== false),
                    animateScale: (window.chartConfig && window.chartConfig.enable_animations !== false),
                    duration: 1000
                }
            }
        });
        console.log('✅ Pie chart created with', colors.length, 'colors');
    }
    
    // Bar Chart
    const barCtx = document.getElementById('barChart');
    if (barCtx && window.chartData && window.chartData.bar && window.chartData.bar.labels && window.chartData.bar.labels.length > 0) {
        const gradient = barCtx.getContext('2d').createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(59, 130, 246, 0.8)');
        gradient.addColorStop(1, 'rgba(59, 130, 246, 0.2)');
        
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: window.chartData.bar.labels,
                datasets: [{
                    label: 'Daromad',
                    data: window.chartData.bar.items,
                    backgroundColor: gradient,
                    borderColor: 'rgba(59, 130, 246, 1)',
                    borderWidth: 2,
                    borderRadius: 8,
                    borderSkipped: false,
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
                                const value = context.parsed.y || 0;
                                return 'Daromad: ' + value.toLocaleString() + ' so\\'m';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0, 0, 0, 0.1)' },
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString();
                            }
                        }
                    },
                    x: { grid: { display: false } }
                },
                animation: {
                    duration: (window.chartConfig && window.chartConfig.enable_animations !== false) ? 1000 : 0,
                    easing: 'easeInOutQuart'
                }
            }
        });
        console.log('✅ Bar chart created');
    }
}

// Table enhancements
function initializeTableEnhancements() {
    const tableResponsive = document.querySelector('.table-responsive');
    const table = document.querySelector('.modern-table');
    
    if (!tableResponsive || !table) {
        console.log('❌ Table elements not found');
        return;
    }
    
    // Scroll indicator
    function updateScrollIndicator() {
        const isScrollable = tableResponsive.scrollWidth > tableResponsive.clientWidth;
        const isScrolledToEnd = tableResponsive.scrollLeft >= (tableResponsive.scrollWidth - tableResponsive.clientWidth - 5);
        
        if (isScrollable && !isScrolledToEnd) {
            tableResponsive.classList.add('scrollable');
        } else {
            tableResponsive.classList.remove('scrollable');
        }
    }
    
    // Initial check
    updateScrollIndicator();
    
    // Listen for scroll events
    tableResponsive.addEventListener('scroll', updateScrollIndicator);
    
    // Listen for window resize
    window.addEventListener('resize', function() {
        setTimeout(updateScrollIndicator, 100);
    });
    
    // Company column hover effects
    const companyCells = document.querySelectorAll('.company-cell');
    const companyHeaders = document.querySelectorAll('.company-column');
    
    // Add hover effects for company columns
    companyHeaders.forEach(function(header, index) {
        header.addEventListener('mouseenter', function() {
            highlightCompanyColumn(index, true);
        });
        
        header.addEventListener('mouseleave', function() {
            highlightCompanyColumn(index, false);
        });
    });
    
    // Tooltip for company data
    companyCells.forEach(function(cell) {
        const companyId = cell.getAttribute('data-company');
        const productType = cell.getAttribute('data-product');
        
        if (companyId && productType) {
            cell.addEventListener('mouseenter', function() {
                showCompanyTooltip(cell, companyId, productType);
            });
            
            cell.addEventListener('mouseleave', function() {
                hideCompanyTooltip();
            });
        }
    });
    
    // Mobile swipe hint
    if (window.innerWidth <= 768) {
        showMobileSwipeHint();
    }
    
    console.log('✅ Table enhancements initialized');
}

// Highlight company column
function highlightCompanyColumn(columnIndex, highlight) {
    const rows = document.querySelectorAll('.modern-table tbody tr, .modern-table tfoot tr');
    
    rows.forEach(function(row) {
        const cells = row.querySelectorAll('td');
        const targetCell = cells[5 + columnIndex]; // 5 = fixed columns before company columns
        
        if (targetCell && targetCell.classList.contains('company-cell') || targetCell && targetCell.classList.contains('company-total')) {
            if (highlight) {
                targetCell.style.backgroundColor = '#e0f2fe';
                targetCell.style.transform = 'scale(1.02)';
                targetCell.style.transition = 'all 0.2s ease';
            } else {
                targetCell.style.backgroundColor = '';
                targetCell.style.transform = '';
            }
        }
    });
}

// Company tooltip
let tooltipTimeout;
function showCompanyTooltip(cell, companyId, productType) {
    clearTimeout(tooltipTimeout);
    
    // Get company data from global variable
    const companyData = window.companyData && window.companyData[companyId] && window.companyData[companyId][productType];
    
    if (!companyData || !companyData.policy_count || companyData.policy_count === 0) {
        return; // Don't show tooltip for empty data
    }
    
    // Create tooltip
    const tooltip = document.createElement('div');
    tooltip.className = 'company-tooltip';
    tooltip.innerHTML = 
        '<div class=\"tooltip-content\">' +
        '<strong>' + companyData.avg_percent + '%</strong><br>' +
        '<small>Polislar: ' + companyData.policy_count + ' ta</small><br>' +
        '<small>Summa: ' + companyData.total_sold.toLocaleString() + ' so\\'m</small><br>' +
        '<small>Daromad: ' + companyData.total_earning.toLocaleString() + ' so\\'m</small>' +
        '</div>';
    
    // Style tooltip
    tooltip.style.cssText = 
        'position: absolute;' +
        'background: #1f2937;' +
        'color: white;' +
        'padding: 8px 12px;' +
        'border-radius: 6px;' +
        'font-size: 12px;' +
        'z-index: 1000;' +
        'box-shadow: 0 4px 6px rgba(0,0,0,0.1);' +
        'pointer-events: none;' +
        'opacity: 0;' +
        'transition: opacity 0.2s ease;';
    
    document.body.appendChild(tooltip);
    
    // Position tooltip
    const rect = cell.getBoundingClientRect();
    tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
    tooltip.style.top = rect.top - tooltip.offsetHeight - 8 + 'px';
    
    // Show tooltip
    setTimeout(function() { tooltip.style.opacity = '1'; }, 10);
    
    // Store reference
    window.currentTooltip = tooltip;
}

function hideCompanyTooltip() {
    tooltipTimeout = setTimeout(function() {
        if (window.currentTooltip) {
            window.currentTooltip.style.opacity = '0';
            setTimeout(function() {
                if (window.currentTooltip && window.currentTooltip.parentNode) {
                    window.currentTooltip.parentNode.removeChild(window.currentTooltip);
                }
                window.currentTooltip = null;
            }, 200);
        }
    }, 100);
}

// Mobile swipe hint
function showMobileSwipeHint() {
    const tableContainer = document.querySelector('.table-container');
    if (!tableContainer) return;
    
    const hint = document.createElement('div');
    hint.className = 'mobile-swipe-hint';
    hint.innerHTML = '<i class=\"bx bx-chevrons-right\"></i> Chapga suring';
    hint.style.cssText = 
        'position: absolute;' +
        'top: 10px;' +
        'right: 10px;' +
        'background: rgba(59, 130, 246, 0.9);' +
        'color: white;' +
        'padding: 4px 8px;' +
        'border-radius: 4px;' +
        'font-size: 12px;' +
        'z-index: 100;' +
        'animation: fadeInOut 3s ease-in-out;';
    
    // Add animation
    const style = document.createElement('style');
    style.textContent = 
        '@keyframes fadeInOut {' +
        '0%, 100% { opacity: 0; transform: translateX(10px); }' +
        '20%, 80% { opacity: 1; transform: translateX(0); }' +
        '}';
    document.head.appendChild(style);
    
    tableContainer.style.position = 'relative';
    tableContainer.appendChild(hint);
    
    // Remove after animation
    setTimeout(function() {
        if (hint.parentNode) {
            hint.parentNode.removeChild(hint);
        }
    }, 3000);
}
", \yii\web\View::POS_READY);
?>