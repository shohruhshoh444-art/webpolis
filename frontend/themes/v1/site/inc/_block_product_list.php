<?php

use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;

/* @var $model \backend\modules\policy\models\PolicyOsgo */
/* @var $companies \backend\modules\policy\models\Company */
/* @var $company \backend\modules\policy\models\Company */
/* @var $result array */
/* @var $product_list_online \backend\models\insurance\InsuranceProduct */
/* @var $item \backend\models\insurance\InsuranceProduct */

?>

<?php if (!empty($product_list_online)): ?>
    <!--==================== CALCULATOR | Shohrux ====================-->
    <section class="calculator-section py-5" id="purchase">
        <div class="container">
            <div class="calculator-box p-5 mx-auto">
                <h4 class="text-black fw-bold fs-3 text-center"><?= Yii::t('frontend', 'Онлайн страхование'); ?></h4>
                <?php if (0):?>
                    <div class="mt-md-5 mt-4 row align-items-center justify-content-center d-none">
                        <ul class="nav nav-tabs column-gap-3 column-gap-sm-4 border-none justify-content-center"
                            id="myTab" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="home-tab" data-bs-toggle="tab"
                                        data-bs-target="#home-tab-pane" type="button" role="tab"
                                        aria-controls="home-tab-pane" aria-selected="true">
                                    <i class="bx bxs-car-crash text-white fs-5"></i>
                                    <span class="d-none d-sm-block"><?= Yii::t('frontend', 'ОСАГО'); ?></span>
                                </button>
                            </li>
                            <li class="nav-item position-relative" role="presentation">
                                <p class="fs-9 bg-danger-subtle rounded-3 px-1 text-danger fw-normal position-absolute"
                                   style="right: 15px; top: -23px;">
                                    <?= Yii::t('frontend', 'Скоро!') ?>
                                </p>
                                <button class="nav-link disabled-button" id="profile-tab" data-bs-toggle="tab"
                                        data-bs-target="#profile-tab-pane" type="button" role="tab"
                                        aria-controls="profile-tab-pane" aria-selected="false">
                                    <i class="bx bx-briefcase-alt-2 fs-5"></i>
                                    <span class="d-none d-sm-block"><?= Yii::t('frontend', 'Путешествие'); ?></span>
                                </button>
                            </li>
                        </ul>
                    </div>
                <?php endif;?>
                <div class="row row-gap-4 mt-5">
                    <?php foreach ($product_list_online as $key_i => $item): ?>
                        <div class="col-lg-4 col-md-6 position-relative">
                            <?php if(empty($item->calc_link) || $item->calc_link == '#'):?>
                                <p class="fs-9 bg-danger-subtle rounded-3 px-1 text-danger fw-normal position-absolute z-2" style="right: 24px; top: 10px;"><?=Yii::t('frontend','Скоро!')?></p>
                            <?php endif;?>
                            <div class="card primary-hover transition rounded-3 h-100">
                                <div class="d-flex justify-content-center pt-3">
                                    <i class='<?= $item->icon; ?> text-danger'></i>
                                </div>
                                <div class="card-body d-flex flex-column align-items-center text-center">
                                    <h5 class="card-title fw-bold"><?= $item->title; ?></h5>
                                    <div class="card-text d-none mb-3"><?= $item->subtitle; ?></div>
                                    <a href="<?= !empty($item->calc_link) ? $item->calc_link : '#'?>" class="btn mt-auto <?= (empty($item->calc_link) || $item->calc_link == '#') ? 'btn-secondary disabled-button' : 'btn-primary'?>">
                                        <?= Yii::t('frontend', 'Купить полис') ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

<?php endif;?>

<?php
$progressValue = 0;
$CSS = <<<CSS

.overlay {
    position: fixed;
    z-index: 10001;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(255, 255, 255, 0.7);
    display: none;
}

.overlay .spinner {
    height: 30px;
    width: 30px;
    animation: rotate .8s infinite linear;
    border: 3px solid #2b3e71;
    border-right-color: transparent;
    border-radius: 50%;
    left: 50%;
    top: 50%;
    position: absolute;
}

@keyframes rotate {
    0% {
        transform: rotate(0deg);
    }
    100% {
        transform: rotate(360deg);
    }
}
/*overlay spinner end*/

CSS;

$this->registerCss($CSS);
?>
