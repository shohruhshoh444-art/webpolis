<?php

use backend\models\insurance\InsuranceProduct;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOsgo;
use yii\helpers\ArrayHelper;

/* @var $model PolicyOsgo */
/* @var $companies Company */
/* @var $result array */
/* @var $product_list_online InsuranceProduct[] */

$allOnlineProducts = [];
$osgoProduct = null;

if ($product_list_online) {
    foreach ($product_list_online as $item) {
        if ($item->is_online == InsuranceProduct::IS_ONLINE) {
            $allOnlineProducts[$item->slug] = $item;

            if ($item->slug === 'osgo') {
                $osgoProduct = $item;
            }
        }
    }
}

$groupList = InsuranceProduct::find()
    ->select(['group_by'])
    ->where(['is_online' => InsuranceProduct::IS_ONLINE])
    ->andWhere(['<>', 'slug', 'osgo'])
    ->andWhere(['IS NOT', 'group_by', null])
    ->groupBy('group_by')
    ->orderBy('group_by')
    ->asArray()
    ->all();

$titles = [
    'auto' => Yii::t('frontend', 'Avto'),
    'health' => Yii::t('frontend', 'Salomatlik'),
    'travel' => Yii::t('frontend', 'Sayohat'),
    'property' => Yii::t('frontend', 'Mulk'),
];

$groups = [];

foreach ($groupList as $g) {
    $group_by = $g['group_by'];
    $title = $titles[$group_by] ?? ucfirst($group_by);

    $products = InsuranceProduct::find()
        ->where([
            'group_by' => $group_by,
            'is_online' => InsuranceProduct::IS_ONLINE
        ])
        ->orderBy(['weight' => SORT_ASC])
        ->all();

    $groups[$group_by] = [
        'title' => $title,
        'products' => $products,
    ];
}

$forcedGroups = ['health', 'property', 'travel'];
foreach ($forcedGroups as $groupKey) {
    if (!isset($groups[$groupKey])) {
        $groups[$groupKey] = [
            'title' => $titles[$groupKey] ?? ucfirst($groupKey),
            'products' => [],
        ];
    }
}

$allActiveOnlineProducts = InsuranceProduct::find()
    ->where([
        'is_online' => InsuranceProduct::IS_ONLINE,
        'status' => InsuranceProduct::STATUS_ACTIVE
    ])
    ->orderBy(['weight' => SORT_ASC])
    ->all();

?>


<?php if (!empty($allOnlineProducts)): ?>
    <!--==================== ONLINE INSURANCE PRODUCTS | Nav Tabs ====================-->
    <div class="calculate-bg">
        <div class="container-lg container-fluid ps-0 pe-0 d-flex justify-content-center position-relative">
            <!--            <div class="bottom-image">-->
            <!--                <img src="--><?php //= Yii::getAlias('@web') ?><!--/themes/v1/assets/image/rectangle.svg" class="z-1 position-absolute"-->
            <!--                    alt="">-->
            <!--            </div>-->

            <div class="kalkulator-polis d-flex align-items-center flex-column position-relative z-3">
                <!--                <div class="group-image position-absolute">-->
                <!--                    <img src="--><?php //= Yii::getAlias('@web') ?><!--/themes/v1/assets/image/Group 4.svg" alt="">-->
                <!--                </div>-->

                <div class="kalkulator-title pt-5 mb-4">
                    <h1 class="fw-bold"><?= Yii::t('frontend', 'Kalkulyator') ?></h1>
                </div>

                <!-- Nav Tabs -->
                <div class="kalkulator-button mb-3 d-flex flex-wrap justify-content-center gap-2">
                    <!-- All Products Button (First Position) -->
                    <button class="bg-transparent btn-option fw-medium"
                            data-target="all-products-content"
                            type="button">
                        <i class="fas fa-layer-group me-2"></i>
                        <span><?= Yii::t('frontend', 'Barchasi') ?></span>
                        <span class="badge-count ms-2"><?= count($allActiveOnlineProducts) ?></span>
                    </button>

                    <!-- OSGO Button (Default Active) -->
                    <button id="btn-osago"
                            class="bg-transparent btn-option fw-medium active"
                            data-target="osgo-content"
                            type="button">
                        <i class="fas fa-car me-2"></i>
                        <span><?= Yii::t('frontend', 'OSGO') ?></span>
                        <span class="badge-count ms-2">1</span>
                    </button>

                    <!-- Dynamic Group Buttons -->
                    <?php
                    $groupIcons = [
                        'auto' => 'fas fa-car',
                        'health' => 'fas fa-heartbeat',
                        'travel' => 'fas fa-plane',
                        'property' => 'fas fa-home',
                    ];

                    foreach ($groups as $key => $group):
                        $icon = $groupIcons[$key] ?? 'fas fa-shield-alt';
                        $productCount = count($group['products']);
                        ?>
                        <button class="bg-transparent btn-option fw-medium"
                                data-target="group-<?= $key ?>"
                                type="button">
                            <i class="<?= $icon ?> me-2"></i>
                            <span><?= $group['title'] ?></span>
                            <span class="badge-count ms-2"><?= $productCount ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <!-- Content Area -->
                <div class="w-100 mt-4">
                    <!-- OSGO Content (Default Visible) -->
                    <div id="osgo-content" class="content-section">
                        <?php if ($osgoProduct): ?>
                            <?= $this->render('@frontend/modules/policy/views/osgo/_form_osgo', [
                                'model' => $model,
                                'companies' => $companies,
                                'result' => $result,
                            ]) ?>
                        <?php else: ?>
                            <div class="text-center text-white">
                                <?= Yii::t('frontend', 'OSGO mahsuloti topilmadi') ?>
                            </div>
                        <?php endif; ?>
                    </div>


                    <!-- Group Contents (Hidden by default) -->
                    <?php foreach ($groups as $groupKey => $group): ?>
                        <div id="group-<?= $groupKey ?>" class="content-section" style="display: none;">
                            <div class="container-mini mx-auto px-3">
                                <div class="row g-3 justify-content-center">

                                    <?php foreach ($group['products'] as $product): ?>
                                        <div class="col-md-6 col-lg-3 mb-4">
                                            <div class="card h-100 border-0 shadow product-card-new">
                                                <div class="card-body p-4 d-flex flex-column">
                                                    <div class="card-diagonal-accent"></div>

                                                    <?php if ($product->image): ?>
                                                        <div class="product-image-wrapper mb-3">
                                                            <img src="<?= $product->image ?>"
                                                                 alt="<?= $product->title ?>"
                                                                 class="product-image">
                                                        </div>
                                                    <?php endif; ?>

                                                    <h5 class="fw-bold mb-2 text-center product-title"><?= $product->title ?></h5>

                                                    <?php if ($product->subtitle): ?>
                                                        <p class="text-muted small mb-3 text-center product-subtitle"><?= $product->subtitle ?></p>
                                                    <?php endif; ?>

                                                    <div class="mt-auto text-center">
                                                        <?php if ($product->calc_link): ?>
                                                            <a href="<?= $product->calc_link ?>" class="btn btn-product-new w-100">
                                                                <?= Yii::t('frontend', 'SOTIB OLISH') ?>
                                                            </a>
                                                        <?php else: ?>
                                                            <button class="btn btn-product-new w-100" disabled>
                                                                <?= Yii::t('frontend', 'Tez kunda') ?>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>

                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <!-- All Products Content (Hidden by default) -->
                    <div id="all-products-content" class="content-section" style="display: none;">
                        <div class="container-mini mx-auto px-3">
                            <div class="row g-3 justify-content-center">

                                <?php foreach ($allActiveOnlineProducts as $product): ?>
                                    <div class="col-md-6 col-lg-3 mb-4">
                                        <div class="card h-100 border-0 shadow product-card-new">
                                            <div class="card-body p-4 d-flex flex-column">
                                                <div class="card-diagonal-accent"></div>

                                                <?php if ($product->image): ?>
                                                    <div class="product-image-wrapper mb-3">
                                                        <img src="<?= $product->image ?>"
                                                             alt="<?= $product->title ?>"
                                                             class="product-image">
                                                    </div>
                                                <?php endif; ?>

                                                <h5 class="fw-bold mb-2 text-center product-title"><?= $product->title ?></h5>

                                                <?php if ($product->subtitle): ?>
                                                    <p class="text-muted small mb-3 text-center product-subtitle"><?= $product->subtitle ?></p>
                                                <?php endif; ?>

                                                <div class="mt-auto text-center">
                                                    <?php if ($product->calc_link): ?>
                                                        <a href="<?= $product->calc_link ?>" class="btn btn-product-new w-100">
                                                            <?= Yii::t('frontend', 'SOTIB OLISH') ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <button class="btn btn-product-new w-100" disabled>
                                                            <?= Yii::t('frontend', 'Tez kunda') ?>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>

                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div class="overlay" id="tabLoadingOverlay" style="display: none;">
        <div class="spinner"></div>
    </div>
<?php endif; ?>

<style>
    /* Button Styles - Rectangular tabs with subtle red background */
    .kalkulator-button .btn-option {
        border: 1px solid var(--primary-red) !important;
        background: rgba(182, 55, 52, 0.08) !important; /* Very light red background */
        color: var(--primary-red) !important;
        border-radius: 8px;
        padding: 0 20px !important;
        width: auto !important;
        min-width: 140px;
        height: 50px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        margin: 5px;
        font-size: 16px;
        opacity: 1 !important;
        gap: 8px;
    }

    /* Icon styling */
    .kalkulator-button .btn-option i {
        font-size: 18px;
        flex-shrink: 0;
    }

    /* Badge count styling */
    .kalkulator-button .btn-option .badge-count {
        background: var(--primary-red);
        color: white;
        border-radius: 50%;
        width: 24px;
        height: 24px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 600;
        flex-shrink: 0;
    }

    .kalkulator-button .btn-option:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        color: var(--primary-red) !important;
        background: rgba(182, 55, 52, 0.12) !important; /* Slightly darker on hover */
        border: 1px solid var(--primary-red) !important;
        opacity: 1 !important;
    }

    /* Active state - Red background with white text */
    .kalkulator-button .btn-option.active {
        background: var(--primary-red) !important;
        border: 1px solid var(--primary-red) !important;
        box-shadow: 0 4px 10px rgba(182, 55, 52, 0.3);
        color: white !important;
        opacity: 1 !important;
    }

    .kalkulator-button .btn-option.active .badge-count {
        background: white;
        color: var(--primary-red);
    }

    .kalkulator-button .btn-option.active:hover {
        background: var(--primary-red) !important;
        border: 1px solid var(--primary-red) !important;
        color: white !important;
        opacity: 1 !important;
    }

    /* New Product Card Styles */
    .product-card-new {
        position: relative;
        border-radius: 12px;
        overflow: hidden; /* Changed back to hidden */
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        background: white;
        border: 1px solid #e0e0e0 !important;
        max-width: 280px; /* Reduced from 320px to fit 4 in row */
        margin: 0 auto;
    }

    .product-card-new .card-body {
        position: relative; /* For diagonal accent positioning */
    }

    .product-card-new:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 24px rgba(0,0,0,0.15) !important;
    }

    /* Product image wrapper with diagonal accent inside */
    .product-image-wrapper {
        width: 100%;
        height: 140px; /* Reduced from 180px */
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        z-index: 2;
        /*background: linear-gradient(135deg, #f5f5f5 0%, #ffffff 100%);*/
        border-radius: 8px;
        padding: 15px; /* Reduced padding */
        overflow: hidden; /* Keep diagonal inside */
    }

    /* Diagonal accent stripe - Inside image wrapper */
    .card-diagonal-accent {
        position: absolute;
        bottom: 0;
        right: 0;
        width: 0;
        height: 0;
        border-style: solid;
        border-width: 0 0 80px 80px; /* Reduced from 120px */
        border-color: transparent transparent var(--primary-red) transparent;
        z-index: 1;
    }

    .product-image {
        max-width: 90%; /* Reduced from 100% */
        max-height: 110px; /* Reduced from 160px */
        object-fit: contain;
        position: relative;
        z-index: 2;
    }

    .product-title {
        font-size: 1.1rem;
        color: #333;
        position: relative;
        z-index: 2;
    }

    .product-subtitle {
        font-size: 0.85rem;
        color: #666;
        position: relative;
        z-index: 2;
        line-height: 1.4;
    }

    /* Product Button - Small red style */
    .btn-product-new {
        background: white !important;
        color: var(--primary-red) !important;
        border: 1px solid var(--primary-red) !important;
        font-weight: 600;
        padding: 8px 20px;
        border-radius: 20px;
        transition: all 0.3s ease;
        font-size: 0.85rem;
        position: relative;
        z-index: 2;
    }

    .btn-product-new:hover {
        background: white !important;
        color: var(--primary-red) !important;
        border: 1px solid var(--primary-red) !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(182, 55, 52, 0.2);
    }

    .btn-product-new:disabled {
        background: #e0e0e0 !important;
        color: #999 !important;
        cursor: not-allowed;
        opacity: 0.6;
    }

    /* Old product card styles - keep for backward compatibility */
    .product-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border-radius: 15px;
        overflow: hidden;
        border: 2px solid var(--primary-red) !important;
    }

    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
    }

    .product-icon {
        height: 70px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .btn-product-card {
        background: white !important;
        color: var(--primary-red) !important;
        border: 1px solid var(--primary-red) !important;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-product-card:hover {
        background: white !important;
        color: var(--primary-red) !important;
        border: 1px solid var(--primary-red) !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(182, 55, 52, 0.2);
    }

    .btn-product-card:disabled {
        background: #f0f0f0 !important;
        color: #999 !important;
        border: 1px solid #ccc !important;
        cursor: not-allowed;
        opacity: 0.6;
    }

    /* Responsive adjustments */
    @media (max-width: 576px) {
        .kalkulator-button .btn-option {
            padding: 0 15px !important;
            font-size: 0.85rem;
            height: 45px;
            min-width: 120px;
            border-radius: 6px;
        }

        .kalkulator-button .btn-option i {
            font-size: 14px;
        }

        .kalkulator-button .btn-option .badge-count {
            width: 20px;
            height: 20px;
            font-size: 11px;
        }

        .product-image-wrapper {
            height: 120px; /* Reduced from 150px */
        }

        .product-image {
            max-height: 100px; /* Reduced from 130px */
        }

        .card-diagonal-accent {
            border-width: 0 0 60px 60px; /* Smaller on mobile */
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const buttons = document.querySelectorAll('.btn-option');
        const sections = document.querySelectorAll('.content-section');

        buttons.forEach(button => {
            button.addEventListener('click', function() {
                // Deactivate all buttons
                buttons.forEach(btn => btn.classList.remove('active'));

                // Activate clicked button
                this.classList.add('active');

                // Hide all sections
                sections.forEach(section => section.style.display = 'none');

                // Show target section
                const targetId = this.getAttribute('data-target');
                const targetSection = document.getElementById(targetId);
                if (targetSection) {
                    targetSection.style.display = 'block';

                    // Add animation class if needed
                    targetSection.classList.add('fade-in');
                }
            });
        });

        // Existing loading logic for OSGO form
        const tabLoadingOverlay = document.getElementById('tabLoadingOverlay');

        document.addEventListener('click', function(e) {
            if (e.target.closest('.calculate-result-js')) {
                // Only trigger if visible
                if(document.getElementById('osgo-content').style.display !== 'none') {
                    // e.preventDefault(); // Form submit handles this
                    if (tabLoadingOverlay) {
                        tabLoadingOverlay.style.display = 'block';
                    }
                }
            }
        });

        // PJAX events
        $(document).on('pjax:start', '#pjax_policy_osgo_calc_result', function() {
            if (tabLoadingOverlay) tabLoadingOverlay.style.display = 'block';
        });

        $(document).on('pjax:complete', '#pjax_policy_osgo_calc_result', function() {
            if (tabLoadingOverlay) tabLoadingOverlay.style.display = 'none';
        });

        $(document).on('pjax:error', '#pjax_policy_osgo_calc_result', function() {
            if (tabLoadingOverlay) tabLoadingOverlay.style.display = 'none';
        });
    });
</script>