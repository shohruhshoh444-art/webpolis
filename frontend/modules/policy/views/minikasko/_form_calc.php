<?php

use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOsgo;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this    yii\web\View */
/* @var $model   PolicyOsgo */
/* @var $tariffs array */

$vibrantRed = '#e31e24';
$lang       = substr(Yii::$app->language, 0, 2);
$descKey    = 'description_' . $lang;
?>

<div class="row g-4 justify-content-center">

    <?php if (!empty($tariffs)): ?>

        <?php foreach ($tariffs as $tariff):
            $id          = (int)($tariff['id'] ?? 0);
            $name        = $tariff['name'] ?? 'Mini Kasko';
            $price       = (int)($tariff['price'] ?? 0);
            $liability   = (int)($tariff['liability'] ?? 0);
            $description = $tariff[$descKey] ?? ($tariff['description_uz'] ?? '');
            $formUrl     = Url::to(['/policy/minikasko/form', 'cid' => Company::COMPANY_NEO, 'tariff_id' => $id]);
        ?>

        <div class="col-12 col-md-6 col-lg-4">
            <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden tariff-card">

                <div class="card-body p-4 d-flex flex-column">

                    <?php /* Header */ ?>
                    <div class="mb-4">
                        <h4 class="fw-bold mb-0 tariff-title"><?= Html::encode($name) ?></h4>
                    </div>

                    <?php /* Price */ ?>
                    <div class="tariff-price-box rounded-4 p-4 mb-4 text-center">
                        <div class="text-muted small mb-1 fw-medium"><?= Yii::t('kasko', "Sug'urta mukofoti") ?></div>
                        <div class="fs-2 fw-black text-dark">
                            <?= number_format($price, 0, '.', ' ') ?>
                            <span class="fs-6 fw-normal text-muted ms-1"><?= Yii::t('kasko', 'сўм') ?></span>
                        </div>
                    </div>

                    <?php /* Details */ ?>
                    <div class="flex-grow-1 mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom border-light">
                            <span class="text-secondary small fw-medium"><?= Yii::t('kasko', "Sug'urta summasi") ?></span>
                            <span class="fw-bold text-secondary-dark">
                                <?= number_format($liability, 0, '.', ' ') ?>
                                <small class="text-muted fw-normal"><?= Yii::t('kasko', "so'm") ?></small>
                            </span>
                        </div>

                        <?php if (!empty($description)): ?>
                        <div class="tariff-description small text-muted lh-base">
                            <i class="bi bi-shield-check text-success me-1"></i>
                            <?= nl2br(Html::encode($description)) ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php /* Buy button */ ?>
                    <a href="<?= $formUrl ?>" class="btn btn-lg w-100 fw-bold rounded-3 tariff-buy-btn py-3 text-uppercase" data-pjax="0">
                        <?= Yii::t('kasko', 'Sоtib оlish') ?> <i class="bi bi-arrow-right ms-2"></i>
                    </a>

                </div>
            </div>
        </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="col-12">
            <div class="alert border-0 rounded-4 shadow-sm text-center py-5 bg-white">
                <i class="bi bi-exclamation-triangle-fill fs-1 mb-3 d-block tariff-title"></i>
                <h4 class="fw-bold mb-0 text-dark">
                    <?= Yii::t('kasko', "Hozirda tariflar mavjud emas. Iltimos, birozdan so'ng qayta urinib ko'ring.") ?>
                </h4>
            </div>
        </div>

    <?php endif; ?>

</div>

<?php $this->registerCss("
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap');

    .tariff-card,
    .tariff-description {
        font-family: 'Inter', sans-serif;
    }
    .fw-black { font-weight: 900; }

    .tariff-card {
        border-top: 6px solid {$vibrantRed} !important;
        background: linear-gradient(to bottom, #ffffff, #fdfdfd);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .tariff-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(227, 30, 36, 0.1) !important;
    }

    .tariff-title  { color: {$vibrantRed}; letter-spacing: -0.5px; }
    .tariff-price-box { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border: 1px solid rgba(0,0,0,0.03); }

    .tariff-buy-btn {
        background-color: {$vibrantRed};
        color: #fff;
        font-size: 0.9rem;
        border: none;
        box-shadow: 0 4px 15px rgba(227, 30, 36, 0.3);
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .tariff-buy-btn:hover {
        background-color: #c4191e;
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(227, 30, 36, 0.4);
    }
"); ?>