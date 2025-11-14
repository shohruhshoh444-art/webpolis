<?php

use backend\models\insurance\InsuranceProduct;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOsgo;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;

/* @var $model PolicyOsgo */
/* @var $companies Company */
/* @var $company Company */
/* @var $result array */
/* @var $product_list_online InsuranceProduct[] */
/* @var $item InsuranceProduct */

// Faqat online bo'lgan productlarni olish (statusdan qat'i nazar)
$activeOnlineProducts = [];
$osgoProduct = null;

if (!empty($product_list_online)) {
    foreach ($product_list_online as $item) {
        if ($item->is_online == InsuranceProduct::IS_ONLINE) {
            $activeOnlineProducts[] = $item;

            // OSAGO productni topish (faqat online va osgo uchun tab content)
            if ($item->slug === 'osgo' && $item->is_online == InsuranceProduct::IS_ONLINE) {
                $osgoProduct = $item;
            }
        }
    }
}

?>

<?php if (!empty($activeOnlineProducts)): ?>
    <!--==================== ONLINE INSURANCE PRODUCTS | Nav Tabs ====================-->
    <div class="calculate-bg">
        <div class="container-lg container-fluid ps-0 pe-0 d-flex justify-content-center position-relative">
            <div class="bottom-image">
                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/rectangle.svg" class="z-1 position-absolute"
                    alt="">
            </div>

            <div class="kalkulator-polis d-flex align-items-center flex-column position-relative z-3">
                <div class="group-image position-absolute">
                    <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/Group 4.svg" alt="">
                </div>

                <div class="kalkulator-title pt-5 mb-4">
                    <h1 class="fw-bold"><?= Yii::t('frontend', 'Kalkulyator') ?></h1>
                </div>

                <!-- Nav Tabs - Asl maket dizayni -->
                <div class="kalkulator-button mb-3">
                    <?php foreach ($activeOnlineProducts as $key => $item): ?>
                        <?php
                        $isOsago = ($item->slug === 'osgo');
                        $hasCalcLink = !empty($item->calc_link) && $item->calc_link !== '#';
                        $isActive = $isOsago; // OSAGO har doim active

                        // Subtitle ni ishlatish
                        $navTitle = !empty($item->title) ? $item->title : $item->subtitle;

                        // Badge logika
                        $badgeText = '';
                        $badgeClass = '';
                        if ($item->status == InsuranceProduct::STATUS_INACTIVE) {
                            // Status 0 - Техник ишлар
                            $badgeText = Yii::t('frontend', 'Техник ишлар');
                            $badgeClass = 'bg-warning text-dark';
                        } elseif ($item->status == InsuranceProduct::STATUS_ACTIVE && !$hasCalcLink) {
                            // Status 1 ammo calc_link yo'q - Скоро!
                            $badgeText = Yii::t('frontend', 'Скоро!');
                            $badgeClass = 'bg-danger text-white';
                        }
                        ?>

                        <?php if ($isOsago): ?>
                            <!-- OSAGO - Tab button -->
                            <button id="btn-osago"
                                    class="bg-transparent btn-option fw-medium mb-3 <?= $isActive ? 'active' : '' ?>"
                                    data-bs-toggle="tab"
                                    data-bs-target="#osgo-tab-pane"
                                    type="button"
                                    role="tab"
                                    aria-controls="osgo-tab-pane"
                                    aria-selected="<?= $isActive ? 'true' : 'false' ?>">
                                <?= $navTitle ?>
                            </button>
                        <?php else: ?>
                            <!-- Boshqa productlar - Link button with badge -->
                            <div class="position-relative d-inline-block">
                                <button id="btn-<?= $item->slug ?>"
                                        class="bg-transparent fw-medium mb-3 <?= (!$hasCalcLink) ? 'opacity-50' : '' ?>"
                                    <?php if ($hasCalcLink): ?>
                                        onclick="window.open('<?= $item->calc_link ?>', '_blank')"
                                    <?php endif; ?>
                                >
                                    <?= $navTitle ?>
                                </button>
                                <?php if ($badgeText): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill <?= $badgeClass ?> fs-9">
                                            <?= $badgeText ?>
                                        </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Tab Content -->
                <div class="tab-content" id="insuranceProductTabsContent">
                    <?php if ($osgoProduct): ?>
                        <div class="tab-pane fade show active"
                            id="osgo-tab-pane"
                            role="tabpanel"
                            aria-labelledby="osgo-tab">
                            <!-- OSAGO Form Content -->
                            <?= $this->render('@frontend/modules/policy/views/osgo/_form_osgo', [
                                'model' => $model,
                                'companies' => $companies,
                                'result' => $result,
                            ]) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Boshqa productlar uchun tab content yo'q - ular link orqali boshqa sahifaga olib ketadi -->
                </div>
            </div>
        </div>
    </div>


    <!-- Loading Overlay for Tab Content -->
    <div class="overlay" id="tabLoadingOverlay" style="display: none;">
        <div class="spinner"></div>
    </div>
<?php endif; ?>

<style>
    .nav-tabs {
        border: none !important;
    }

    .nav-tabs .nav-link {
        border: none !important;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white !important;
        border-radius: 25px !important;
        padding: 12px 20px;
        margin: 0 5px;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        text-decoration: none;
    }

    .nav-tabs .nav-link:hover {
        background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }

    .nav-tabs .nav-link.active {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important;
        color: white !important;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
    }

    .nav-tabs .nav-link.disabled-button {
        opacity: 0.6;
        cursor: not-allowed;
        background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
    }

    .nav-tabs .nav-link.disabled-button:hover {
        transform: none;
        box-shadow: none;
    }

    .fs-9 {
        font-size: 0.7rem;
    }

    .badge {
        font-size: 0.65rem !important;
        padding: 0.25rem 0.5rem;
        white-space: nowrap;
    }

    .position-relative .badge {
        z-index: 10;
    }

    .nav-item.position-relative {
        margin-right: 1rem;
    }

    .nav-item.position-relative:last-child {
        margin-right: 0;
    }

    /* Mobile responsive */
    @media (max-width: 768px) {
        .nav-tabs .nav-link {
            padding: 10px 15px;
            font-size: 0.9rem;
        }

        .nav-tabs .nav-link i {
            font-size: 1.2rem !important;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Bootstrap tabs initialization
        const tabButtons = document.querySelectorAll('[data-bs-toggle="tab"]');
        tabButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();

                // Remove active class from all buttons
                document.querySelectorAll('.kalkulator-button button').forEach(btn => {
                    btn.classList.remove('active');
                });

                // Add active class to clicked button
                this.classList.add('active');

                // Show corresponding tab content
                const target = this.getAttribute('data-bs-target');
                document.querySelectorAll('.tab-pane').forEach(pane => {
                    pane.classList.remove('show', 'active');
                });

                const targetPane = document.querySelector(target);
                if (targetPane) {
                    targetPane.classList.add('show', 'active');
                }
            });
        });

        // Disabled buttons (calc_link yo'q bo'lganlar) click prevention
        document.querySelectorAll('.kalkulator-button button').forEach(button => {
            if (button.classList.contains('opacity-50') && !button.hasAttribute('data-bs-toggle')) {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                });
            }
        });

        // Tab content ichidagi OSAGO form uchun loading logic
        const tabLoadingOverlay = document.getElementById('tabLoadingOverlay');

        // Tab content ichidagi calculate buttonlar uchun
        document.addEventListener('click', function(e) {
            if (e.target.closest('.calculate-result-js')) {
                e.preventDefault();

                // Loading ko'rsatish
                if (tabLoadingOverlay) {
                    tabLoadingOverlay.style.display = 'block';
                }

                // Button disable qilish
                const button = e.target.closest('.calculate-result-js');
                button.disabled = true;
                button.classList.add('disabled');

                // Form submit qilish
                $('#policy-osgo-form').trigger('submit');
            }
        });

        // PJAX events for tab content
        $(document).on('pjax:start', '#pjax_policy_osgo_calc_result', function() {
            if (tabLoadingOverlay) {
                tabLoadingOverlay.style.display = 'block';
            }
        });

        $(document).on('pjax:complete', '#pjax_policy_osgo_calc_result', function() {
            if (tabLoadingOverlay) {
                tabLoadingOverlay.style.display = 'none';
            }

            // Button enable qilish
            document.querySelectorAll('.calculate-result-js').forEach(button => {
                button.disabled = false;
                button.classList.remove('disabled');
            });
        });

        $(document).on('pjax:error', '#pjax_policy_osgo_calc_result', function() {
            if (tabLoadingOverlay) {
                tabLoadingOverlay.style.display = 'none';
            }

            // Button enable qilish
            document.querySelectorAll('.calculate-result-js').forEach(button => {
                button.disabled = false;
                button.classList.remove('disabled');
            });
        });
    });
</script>