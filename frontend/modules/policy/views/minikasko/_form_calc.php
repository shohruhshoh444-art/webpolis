<?php

use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOsgo;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model PolicyOsgo */
/* @var $companies backend\modules\policy\models\Company[] */
/* @var $tariffs array */
?>

<div class="row g-4 justify-content-center">
    <?php if (!empty($tariffs)): ?>
        <?php foreach ($tariffs as $t): ?>
            <?php 
                $vibrant_red = '#e31e24'; // Premium vibrant red
                $tariff_id = $t['id'] ?? 0;
                $price = $t['price'] ?? 0;
                $liability = $t['liability'] ?? 0;
                $lang = substr(Yii::$app->language, 0, 2);
                $descKey = 'description_' . $lang;
                $description = $t[$descKey] ?? ($t['description_uz'] ?? '');
                $name = $t['name'] ?? 'Mini Kasko';
            ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden tariff-card-neo" 
                     style="transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); border-top: 6px solid <?= $vibrant_red ?> !important; background: linear-gradient(to bottom, #ffffff, #fdfdfd);">
                    <div class="card-body p-4 d-flex flex-column">
                        <!-- Tariff Header -->
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h4 class="fw-bold mb-0" style="color: <?= $vibrant_red ?>; letter-spacing: -0.5px;"><?= Html::encode($name) ?></h4>
                            </div>

                        </div>

                        <!-- Price Section -->
                        <div class="rounded-4 p-4 mb-4 text-center" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border: 1px solid rgba(0,0,0,0.03);">
                            <div class="text-muted small mb-1 fw-medium"><?= Yii::t('kasko', 'Sug\'urta mukofoti') ?></div>
                            <div class="fs-2 fw-black" style="color: #1a1a1a;">
                                <?= number_format($price, 0, '.', ' ') ?> 
                                <span class="fs-6 fw-normal text-muted ms-1"><?= Yii::t('kasko', 'сўм') ?></span>
                            </div>
                        </div>

                        <!-- Details -->
                        <div class="flex-grow-1 mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom border-light">
                                <span class="text-secondary small fw-medium"><?= Yii::t('kasko', 'Sug\'urta summasi') ?></span>
                                <span class="fw-bold" style="color: #444;"><?= number_format($liability, 0, '.', ' ') ?> <small class="text-muted fw-normal"><?= Yii::t('kasko', 'so\'m') ?></small></span>
                            </div>
                            <?php if (!empty($description)): ?>
                                <div class="tariff-description small text-muted lh-base">
                                    <i class="bi bi-shield-check text-success me-1"></i>
                                    <?= nl2br(Html::encode($description)) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Buy Button -->
                        <a href="<?= Url::to(['/policy/minikasko/form', 'cid' => Company::COMPANY_NEO, 'tariff_id' => $tariff_id]) ?>" 
                           class="btn btn-lg w-100 fw-bold rounded-3 shadow-sm transition-all buy-btn-neo py-3 text-uppercase"
                           style="background-color: <?= $vibrant_red ?>; color: white; font-size: 0.9rem; border: none;"
                           data-pjax="0">
                            <?= Yii::t('kasko', 'Sоtib оlish') ?> <i class="bi bi-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="alert alert-danger border-0 rounded-4 shadow-sm text-center py-5" style="background: white;">
                <i class="bi bi-exclamation-triangle-fill fs-1 mb-3 d-block" style="color: <?= $vibrant_red ?>"></i>
                <h4 class="fw-bold mb-0" style="color: #333;"><?= Yii::t('kasko', 'Hozirda tariflar mavjud emas. Iltimos, birozdan so\'ng qayta urinib ko\'ring.') ?></h4>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap');

.card { font-family: 'Inter', sans-serif; }
.fw-black { font-weight: 900; }

.tariff-card-neo:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(227, 30, 36, 0.1) !important;
}

.buy-btn-neo {
    box-shadow: 0 4px 15px rgba(227, 30, 36, 0.3) !important;
}

.buy-btn-neo:hover {
    background-color: #c4191e !important;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(227, 30, 36, 0.4) !important;
}

.transition-all {
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}
</style>