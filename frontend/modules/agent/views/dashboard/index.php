<?php

use backend\modules\policy\models\PolicyOrder;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\search\AgentEarningsSearch;
use common\models\User;use kartik\daterange\DateRangePicker;
use kartik\export\ExportMenu;
use kartik\form\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\helpers\Json;
use yii\web\View;

/**
 * @var $this yii\web\View
 * @var $data_agent array
 * @var $referral_url string
 * @var $searchModel backend\modules\policy\models\search\PolicyOrderSearch
 * @var $dataProvider yii\data\ActiveDataProvider
 * @var $companies array
 * @var $companyData array
 * @var $activeProducts array
 * @var $productTitles array
 * @var $productMapping array
 * @var $tableConfig array
 * @var $charts array
 * @var $range string
 * @var $granularity string
 */

$this->title = !empty($role_name) ? Yii::t('menu_items', 'Report') : Yii::t('menu_items', 'Dashboard');
$this->params['customer'] = true;
$this->params['breadcrumbs'][] = $this->title;


// Get request parameters
$params = Yii::$app->request->get();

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

/* Chart cards - Site/index uchun mos */
.card.rounded-4 {
    border-radius: var(--border-radius) !important;
}

/* Chart titles removed - Site/index da yo'q */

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
    color: #165AB7;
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
    color: #165AB7 !important;
    font-weight: 500;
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


/* @var $this yii\web\View */
/* @var $chartData array */
/* @var $range string */
$this->registerJsFile('@web/js/chart.min.js', ['position' => \yii\web\View::POS_HEAD, 'type' => 'module']);
$this->registerJsFile('@web/js/chart-utils.js', ['position' => \yii\web\View::POS_HEAD]);

$user = Yii::$app->user->identity;
$notifications = $user->getNotifications(false, 8);
$unreadCount = count($user->getNotifications(true));
?>

<!-- Page Header -->
<?php if (!empty($role_name)):?>

<?php endif; ?>
<div class="mt-md-4 mt-2">
    <div class="report-header d-flex justify-content-between">
        <div>
            <h1><?= Html::encode($this->title) ?></h1>
            <p><?= Yii::t('frontend', 'Agent daromadlari va statistika') ?></p>
        </div>


        <div class="dropdown">
            <a href="#" data-bs-toggle="dropdown" class="btn btn-light btn-lg" id="notification-bell">
                <i class="bx bx-bell"></i>
                <?php if ($unreadCount > 0): ?>
                    <span class="badge bg-danger rounded-pill notification-count"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
            <div class="dropdown-menu dropdown-menu-end p-0" style="min-width: 450px">
                <div class="d-flex justify-content-between align-items-center p-3" style="border-bottom: 1px solid #dee2e6;">
                    <h6 class="mb-0"><?= Yii::t('frontend', 'Notifications') ?></h6>
                    <div>
                        <a href="<?= Url::to(['/notification/mark-all-as-read']) ?>" class="text-muted me-3"><?= Yii::t('frontend', 'Mark all as read') ?></a>
                        <a href="<?= Url::to(['/notification/index']) ?>" class="text-muted"><?= Yii::t('frontend', 'View all') ?></a>
                    </div>
                </div>
                <div class="accordion accordion-flush" id="notification-accordion">
                    <?php if (empty($notifications)): ?>
                        <div class="p-3 text-center text-muted">
                            <?= Yii::t('frontend', 'No new notifications') ?>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $i => $notification): ?>
                            <div class="accordion-item <?= !$notification->is_read ? 'notification-unread' : '' ?>" id="notification-item-<?= $notification->id ?>">
                                <h2 class="accordion-header" id="heading-<?= $i ?>">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-<?= $i ?>" aria-expanded="false" aria-controls="collapse-<?= $i ?>" data-notification-id="<?= $notification->id ?>" data-is-read="<?= $notification->is_read ? 1 : 0 ?>" onclick="event.stopPropagation()">
                                        <div class="d-flex w-100 justify-content-between">
                                            <span class="<?= !$notification->is_read ? 'fw-bold' : '' ?>"><?= Html::encode($notification->title) ?></span>
                                            <small class="text-muted ms-3"><?= Yii::$app->formatter->asRelativeTime($notification->created_at) ?></small>
                                        </div>
                                    </button>
                                </h2>
                                <div id="collapse-<?= $i ?>" class="accordion-collapse collapse" aria-labelledby="heading-<?= $i ?>" data-bs-parent="#notification-accordion">
                                    <div class="accordion-body">
                                        <?= Html::encode($notification->payload) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class=""><!--container-->
    <!-- Statistics Cards -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bx bx-trending-up"></i>
            </div>
            <div class="stat-value number-format"><?= number_format($totalSold, 0, '.', ' ') ?></div>
            <div class="stat-label"><?= Yii::t('policy', 'Umumiy sug\'urta premyasi') ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="bx bx-wallet"></i>
            </div>
            <div class="stat-value number-format"><?= number_format($totalAgentEarning, 0, '.', ' ') ?></div>
            <div class="stat-label"><?= Yii::t('policy', 'Umumiy daromad') ?></div>
        </div>
        <?php
        $user = Yii::$app->user->identity;
        $allowedPhones = User::allowedPhones();
        // Agar foydalanuvchining telefon raqami ruxsat berilgan ro'yxatda topilmasa
        if (in_array($user->phone, $allowedPhones))  :
            ?>
            <div class="stat-card">
                <div class="stat-icon" style="background: #10b981;">
                    <i class="bx bx-credit-card"></i>
                </div>
                <div class="stat-value number-format"><?= number_format($availableBalance ?? 0, 0, '.', ' ') ?></div>
                <div class="stat-label"><?= Yii::t('policy', 'Mavjud balans') ?></div>
                <small class="text-muted" style="font-size: 0.75rem;">
                    <?= Yii::t('policy', 'Sarflangan') ?>: <?= number_format($totalSpending ?? 0, 0, '.', ' ') ?>
                </small>
            </div>
        <?php endif; ?>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="bx bx-file"></i>
            </div>
            <div class="stat-value"><?= count($data_agent) ?></div>
            <div class="stat-label"><?= Yii::t('policy', 'Sug\'urta turlari') ?></div>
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
                <!-- Export section -->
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

                        <!-- 🔧 DINAMIK: Har kampaniya uchun alohida ustun -->
                        <?php foreach ($companies as $company): ?>
                            <th class="text-center company-column" width="120">
                                <div class="company-header">
                                    <div class="company-name company"><?= Html::encode($company->name) ?></div>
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

                    <!-- ===== YANGI: 4 ta FIXED OSGO QATORLARI ===== -->
                    <?php
                    $fixedOsgoTypes = [
                        'osgo' => 'osgo',
                        'osgo_limit' => 'osgo_limit',
                    ];

                    // Agent sotgan type'larni mapping qilish
                    $soldTypes = [];
                    foreach ($data_agent as $agent) {
                        $soldTypes[$agent['type_group']] = $agent;
                        $total_sold += $agent['total_sold'];
                        $total_agent_earning += $agent['total_agent_earning'];
                    }
                    ?>

                    <?php foreach ($fixedOsgoTypes as $type => $slug): ?>
                        <?php $agentData = $soldTypes[$type] ?? null; ?>
                        <tr <?= $agentData ? '' : 'class="zero-product"' ?>>
                            <td><?= ($table_index++) ?></td>
                            <td class="sticky-column">
                                <div class="d-flex align-items-center">
                                    <i class="bx <?= $agentData ? 'bx-check-circle text-success' : 'bx-minus-circle text-muted' ?> me-2"></i>
                                    <span class="product-name <?= $agentData ? '' : 'text-muted' ?>"><?= $productTitles[$slug] ?? ucfirst($type) ?></span>
                                </div>
                            </td>
                            <td class="text-right <?= $agentData ? '' : 'text-muted' ?>">
                                <?= number_format($agentData['total_sold'] ?? 0, 0, '.', ' ') ?>
                            </td>
                            <td class="text-right <?= $agentData ? '' : 'text-muted' ?>">
                                <?= number_format($agentData['total_agent_earning'] ?? 0, 0, '.', ' ') ?>
                            </td>

                            <?php foreach ($companies as $company): ?>
                                <?php
                                $companyDataForThisCompany = $companyData[$company->id] ?? [];
                                $productData = $companyDataForThisCompany[$type] ?? null;
                                ?>
                                <td class="text-center company-cell">
                                    <?php if ($productData && $productData['policy_count'] > 0): ?>
                                        <div class="company-percent success">
                                            <small class="policy-count"><?= number_format($productData['total_sold'], 0, '.', ' ') ?>
                                                <?= Yii::t('frontend', 'so\'m') ?></small>
                                            <small class="agent-earning"><?= number_format($productData['total_earning'], 0, '.', ' ') ?>
                                                <?= Yii::t('frontend', 'so\'m') ?></small>
                                            <small class="policy-count">(<?= $productData['policy_count'] ?> ta)</small>
                                        </div>
                                    <?php else: ?>
                                        <div class="company-percent empty">
                                            <small class="text-muted">0 <?= Yii::t('frontend', 'so\'m') ?></small>
                                            <small class="text-muted">0 <?= Yii::t('frontend', 'so\'m') ?></small>
                                            <small class="text-muted">(0 <?= Yii::t('frontend', 'ta') ?>)</small>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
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

                            if (in_array($productSlug, ['osgo', 'osgo_limit'])) {
                                continue;
                            }

                            if (!in_array($productSlug, $usedProductTypes)):
                            ?>
                                <tr class="zero-product">
                                    <td><?= ($table_index++) ?></td>
                                    <td class="sticky-column">
                                        <div class="d-flex align-items-center">
                                            <i class="bx bx-minus-circle text-muted me-2"></i>
                                            <span class="product-name text-muted"><?= Html::encode($product->subtitle ?: $product->title) ?></span>
                                        </div>
                                    </td>
                                    <td class="text-right number-format text-muted">0</td>
                                    <td class="text-right number-format text-muted">0</td>

                                    <?php foreach ($companies as $company): ?>
                                        <?php
                                        $companyDataForThisCompany = $companyData[$company->id] ?? [];
                                        $productData = $companyDataForThisCompany[$productSlug] ?? null;
                                        ?>
                                        <td class="text-center company-cell" data-company="<?= $company->id ?>"
                                            data-product="<?= $productSlug ?>">
                                            <?php if ($productData && $productData['policy_count'] > 0): ?>
                                                <div class="company-percent success">
                                                    <small class="policy-count"><?= number_format($productData['total_sold'], 0, '.', ' ') ?>
                                                        <?= Yii::t('frontend', 'so\'m') ?></small>
                                                    <small class="agent-earning"><?= number_format($productData['total_earning'], 0, '.', ' ') ?>
                                                        <?= Yii::t('frontend', 'so\'m') ?></small>
                                                    <small class="policy-count">(<?= $productData['policy_count'] ?>
                                                        <?= Yii::t('frontend', 'ta') ?>)</small>
                                                </div>
                                            <?php else: ?>
                                                <div class="company-percent empty">
                                                    <small class="text-muted">0 <?= Yii::t('frontend', 'so\'m') ?></small>
                                                    <small class="text-muted">0 <?= Yii::t('frontend', 'so\'m') ?></small>
                                                    <small class="text-muted">(0 <?= Yii::t('frontend', 'ta') ?>)</small>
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
                                        <small><?= number_format($totalSoldForCompany, 0, '.', ' ') ?> <?= Yii::t('frontend', 'so\'m') ?></small>
                                        <small><?= number_format($totalEarning, 0, '.', ' ') ?> s<?= Yii::t('frontend', 'so\'m') ?></small>
                                        <small>(<?= $totalPolicies ?> ta)</small>
                                    </div>
                                <?php else: ?>
                                    <div class="company-percent empty">
                                        <span>0</span>
                                        <span>0</span>
                                        <small>(0 <?= Yii::t('frontend', 'ta') ?>)</small>
                                    </div>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Granularity selector - Site/index dan nusxa -->
    <?php echo Html::beginForm(['index'], 'get', ['class' => 'd-inline-block mb-2']);
    echo Html::hiddenInput('range', $range);
    echo Html::dropDownList(
        'granularity',
        $granularity,
        ['day' => Yii::t('backend', 'Day'), 'week' => Yii::t('backend', 'Week'), 'month' => Yii::t('backend', 'Month')],
        ['class' => 'form-select form-select-sm', 'onchange' => 'this.form.submit()']
    );
    echo Html::endForm();
    ?>

    <!-- Charts Section - Site/index dan aynan nusxa -->
    <?php if ($totalSold > 0): ?>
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
    <?php else: ?>
    <div class="row">
        <div class="col-12">
            <div class="card rounded-4 p-4 text-center">
                <div class="empty-state">
                    <i class="bx bx-line-chart"></i>
                    <h5 class="mt-3"><?= Yii::t('policy', 'Hali statistika mavjud emas') ?></h5>
                    <p class="text-muted"><?= Yii::t('policy', 'Birinchi sug\'urta polisini sotganingizdan keyin bu yerda statistikalar ko\'rinadi') ?></p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php

// CSS va JavaScript fayllarni yuklash
$this->registerCssFile('https://code.jquery.com/ui/1.13.2/themes/ui-lightness/jquery-ui.css');
$this->registerJsFile('https://code.jquery.com/ui/1.13.2/jquery-ui.min.js', [
    'depends' => [\yii\web\JqueryAsset::class]
]);
$this->registerJsFile('https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js', [
    'depends' => [\yii\web\JqueryAsset::class]
]);

// JavaScript blok - CDN Chart.js uchun
$this->registerJs("
// Chart utils - local file o'rniga
const lineChartPlugins = {
    legend: {
        display: true,
        position: 'top'
    },
    tooltip: {
        mode: 'index',
        intersect: false,
    }
};

const lineChartScales = {
    x: {
        display: true,
        grid: {
            display: false
        }
    },
    y: {
        display: true,
        beginAtZero: true,
        grid: {
            color: '#f1f5f9'
        }
    }
};

if (document.readyState == 'complete' || document.readyState == 'interactive' ) {
    loadCharts();
}
else {
    document.addEventListener('DOMContentLoaded', loadCharts);
}

function loadCharts() {
    // Only initialize charts if canvas elements exist
    const chart1Element = document.getElementById('chart1');
    const chartBarElement = document.getElementById('chartBar');
    const chartPieElement = document.getElementById('chartPie');
    
    if (!chart1Element || !chartBarElement || !chartPieElement) {
        console.log('Charts not displayed - no sales data');
        initializeTableEnhancements();
        return;
    }
    
    /* linechart */
    const ctxLine = chart1Element.getContext('2d');
    const lineData = " . Json::encode($charts['line']) . ";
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
    const ctxBar = chartBarElement.getContext('2d');
    const barData = " . Json::encode($charts['bar']) . ";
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
                    callbacks: {
                        label: ctx => `\${ctx.formattedValue}%`
                    }
                }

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
    const ctxPie = chartPieElement.getContext('2d');
    const pieData = " . Json::encode($charts['pie']) . ";
    new Chart(ctxPie, {
        type: 'pie',
        data: pieData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: ctx => `\${ctx.label}: \${ctx.formattedValue}%`
                    }
                }
            }
        }
    });

    // Initialize table enhancements
    initializeTableEnhancements();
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
        const targetCell = cells[4 + columnIndex]; // 4 = fixed columns before company columns
        
        if (targetCell && (targetCell.classList.contains('company-cell') || targetCell.classList.contains('company-total'))) {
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

// notification
const accordion = document.getElementById('notification-accordion');
if (accordion) {
    accordion.addEventListener('show.bs.collapse', function (e) {
        const btn  = e.target.previousElementSibling?.querySelector('button');
        if (!btn) return;

        const id     = btn.dataset.notificationId;
        const isRead = btn.dataset.isRead;

        if (isRead === '0') {
            fetch('" . \yii\helpers\Url::to(['/notification/mark-as-read']) . "?id=' + id, {
                method: 'POST',
                headers: { 'X-CSRF-Token': '" . \Yii::$app->request->csrfToken . "' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    btn.dataset.isRead = '1';
                    const item = document.getElementById('notification-item-' + id);
                    if (item) {
                        item.classList.remove('notification-unread');
                        const title = item.querySelector('.fw-bold');
                        if (title) title.classList.remove('fw-bold');
                    }

                    const countEl = document.querySelector('#notification-bell .notification-count');
                    if (countEl) {
                        let cnt = parseInt(countEl.textContent, 10) - 1;
                        if (cnt <= 0) {
                            countEl.style.display = 'none';
                        } else {
                            countEl.textContent = cnt;
                        }
                    }
                }
            });
        }
    });
}
", \yii\web\View::POS_READY);
?>
