<?php

use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;
use backend\models\insurance\InsuranceProduct;

/* @var $model \backend\modules\policy\models\PolicyOsgo */
/* @var $companies \backend\modules\policy\models\Company */
/* @var $company \backend\modules\policy\models\Company */
/* @var $result array */
$isShow = !empty($result['osgo']['prem']);

// Barcha online mahsulotlarni olish
$onlineProducts = InsuranceProduct::find()
    ->where(['!=', 'status', InsuranceProduct::STATUS_DELETED])
    ->andWhere(['is_online' => InsuranceProduct::IS_ONLINE])
    ->all();

// Turli mahsulotlarni aniqlash
$osgoProduct = null;
$osgopProduct = null;
$osgorProduct = null;

foreach ($onlineProducts as $product) {
    if (stripos($product->slug, 'osgo') !== false && stripos($product->slug, 'osgop') === false && stripos($product->slug, 'osgor') === false) {
        $osgoProduct = $product;
    } elseif (stripos($product->slug, 'osgop') !== false) {
        $osgopProduct = $product;
    } elseif (stripos($product->slug, 'osgor') !== false) {
        $osgorProduct = $product;
    }
}

?>
<?php if (!empty($companies) || 1): ?>
    <?php Pjax::begin(['id' => 'pjax_policy_osgo_calc_result', 'enablePushState' => false,]); ?>

    <!--==================== CALCULATOR | Shohrux ====================-->
    <div class="container-lg container-fluid ps-0 pe-0 d-flex justify-content-center position-relative">
        <div class="bottom-image">
            <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/rectangle.svg" class="z-n1 position-absolute"
                 alt="">
        </div>

        <div class="kalkulator-polis d-flex align-items-center flex-column position-relative z-3">
            <div class="group-image position-absolute">
                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/Group 4.svg" alt="">
            </div>

            <div class="kalkulator-title pt-5 mb-4">
                <h1 class="fw-bold"><?= Yii::t('frontend', 'Kalkulyator') ?></h1>
            </div>

            <!-- Buttonlar qismi - har qanday mahsulot online bo'lsa ko'rsatiladi -->
            <?php if ($osgoProduct || $osgopProduct || $osgorProduct): ?>
                <div class="kalkulator-button mb-4">
                    <!-- OSGO Button -->
                    <?php if ($osgoProduct): ?>
                        <button id="btn-osago" class="bg-transparent btn-option fw-medium mb-3 active">
                            <?= Yii::t('frontend', 'OSAGO') ?>
                        </button>
                    <?php endif; ?>
                    <!-- OSGOP Button - Badge logikasi -->
                    <?php if ($osgopProduct): ?>
                        <?php
                        $osgopActive = ($osgopProduct->status == InsuranceProduct::STATUS_ACTIVE);
                        $osgopHasLink = !empty($osgopProduct->calc_link) && $osgopProduct->calc_link != '#';
                        ?>
                        <div class="position-relative d-inline-block">
                            <button
                                    id="btn-osgop"
                                    class="bg-transparent fw-medium mb-3 <?= (!$osgopActive || !$osgopHasLink) ? 'opacity-50' : '' ?>"
                                <?php if ($osgopActive && $osgopHasLink): ?>
                                    onclick="window.open('<?= $osgopProduct->calc_link ?>', '_blank')"
                                <?php elseif (!$osgopActive): ?>
                                    onclick="window.open('<?= Url::to(['/policy/osgop/form'], true) ?>', '_blank')"
                                <?php endif; ?>
                            >
                                <?= Yii::t('frontend', 'OSGOP') ?>
                            </button>
                            <?php if (!$osgopActive): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark fs-9">
                    <?= Yii::t('frontend', 'Недоступен') ?>
                </span>
                            <?php elseif (!$osgopHasLink): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger text-white fs-9">
                    <?= Yii::t('frontend', 'Скоро!') ?>
                </span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- OSGOR Button - Badge logikasi -->
                    <?php if ($osgorProduct): ?>
                        <?php
                        $osgorActive = ($osgorProduct->status == InsuranceProduct::STATUS_ACTIVE);
                        $osgorHasLink = !empty($osgorProduct->calc_link) && $osgorProduct->calc_link != '#';
                        ?>
                        <div class="position-relative d-inline-block">
                            <button
                                    id="btn-osgor"
                                    class="bg-transparent fw-medium mb-3 <?= (!$osgorActive || !$osgorHasLink) ? 'opacity-50' : '' ?>"
                                <?php if ($osgorActive && $osgorHasLink): ?>
                                    onclick="window.open('<?= $osgorProduct->calc_link ?>', '_blank')"
                                <?php elseif (!$osgorActive): ?>
                                    onclick="window.open('<?= Url::to(['/policy/osgor/form'], true) ?>', '_blank')"
                                <?php endif; ?>
                            >
                                <?= Yii::t('frontend', 'OSGOR') ?>
                            </button>
                            <?php if (!$osgorActive): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark fs-9">
                    <?= Yii::t('frontend', 'Недоступен') ?>
                </span>
                            <?php elseif (!$osgorHasLink): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger text-white fs-9">
                    <?= Yii::t('frontend', 'Скоро!') ?>
                </span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Form qismi - faqat OSAGO online bo'lsagina ko'rsatiladi -->
            <?php if ($osgoProduct): ?>
                <!-- PJAX BEGIN -->
                <div class="kalkulator-input mb-lg-4 d-flex align-items-center flex-column">
                    <?php $form = ActiveForm::begin([
                        'id' => 'policy-osgo-form',
                        'action' => ['index'],
                        'method' => 'post',
                        'options' => [
                            'data-pjax' => true,
                            'enableAjaxValidation' => true,
                            'class' => 'd-md-flex mb-4',
                        ]
                    ]); ?>

                    <?php if (!$model->isNewRecord): ?>
                        <?= Html::activeHiddenInput($model, "id"); ?>
                    <?php endif; ?>

                    <!-- Car Number -->
                    <div class="d-flex mb-4 mb-md-0 align-items-center align-items-md-start flex-column form-style">
                        <label for="vehicle_gov_number" class="form-label fw-medium ms-1">
                            <?= $model->getAttributeLabel('vehicle_gov_number') ?> <span>*</span>
                        </label>
                        <div class="input-wrapper d-flex flex-column position-relative">
                            <?= $form->field($model, 'vehicle_gov_number')->textInput([
                                'maxlength' => 9,
                                'autocomplete' => 'off',
                                'class' => 'form-control kalkulator-number latin_letters_and_number form-style on-change-vehicle change-driver_limit',
                                'oninput' => 'this.value = this.value.toUpperCase()',
                                'placeholder' => Yii::t('policy', '01A001AA'),
                            ])->label(false) ?>
                        </div>
                    </div>

                    <!-- Tech Passport -->
                    <div class="ms-md-4 me-md-4 mb-4 mb-md-0 d-flex align-items-center align-items-md-start flex-column form-style">
                        <label class="form-label fw-medium ms-1">
                            <?= Yii::t('policy', 'Texnik pasport seriyasi va raqami') ?> <span>*</span>
                        </label>
                        <div class="kalkulator-input d-flex">
                            <div class="d-flex flex-column">
                                <?= $form->field($model, 'tech_pass_series')->textInput([
                                    'maxlength' => 3,
                                    'autocomplete' => 'off',
                                    'class' => 'form-control form-aag form-style on-change-vehicle change-driver_limit',
                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                    'placeholder' => Yii::t('policy', 'AAF'),
                                ])->label(false) ?>
                            </div>
                            <div class="d-flex flex-column position-relative input-wrapper">
                                <?= $form->field($model, 'tech_pass_number')->textInput([
                                    'maxlength' => 7,
                                    'autocomplete' => 'off',
                                    'class' => 'form-control pasport-namber kalkulator-number form-style on-change-vehicle change-driver_limit',
                                    'placeholder' => Yii::t('policy', '0000000'),
                                    'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)',
                                ])->label(false) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Driver Limit Dropdown -->
                    <div class="input-wrapper kalkulator-dropown d-flex align-items-center align-items-md-start flex-column">
                        <div class="custom-select-wrapper">
                            <?= $form->field($model, 'driver_limit_id', [
                                'options' => ['class' => 'form-group w-100'],
                            ])->dropDownList(
                                $model->_getDriverLimitList(),
                                ['class' => 'form-control get-calc-ajax custom-dropdown-select on-change-vehicle change-driver_limit',]
                            )->label($model->getAttributeLabel('driver_limit_id'), ['class' => 'form-label fw-medium ms-1']) ?>
                        </div>
                    </div>

                    <?php ActiveForm::end(); ?>

                    <!-- Calculate Button -->
                    <div class="col-lg-2 col-md-6 col-sm-6 col-12">
                        <div class="h-100">
                            <label class="control-label d-block w-100 invisible fs-7 fw-bold text-black my-2"></label>
                            <div class="cursor-responsive-calculate-js <?= (!empty($result['osgo']['prem'])) ? 'cursor-not-allowed' : '' ?>">
                                <button type="submit"
                                        class="border-0 mb-5 kalkulator-akkardion fw-medium calculate-result-js scrollButton-js fs-7 fw-bold w-100 <?= (!empty($result['osgo']['prem'])) ? 'disabled' : '' ?>">
                                    <?= Yii::t('frontend', 'Hisoblash') ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="collapse mb-5 <?= $result ? 'show' : '' ?>" id="collapseExample">
                <?php if (!empty($companies)): ?>
                    <div class="insurance-company d-flex flex-column align-items-center">
                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/company-line.svg"
                             class="company-line" alt="">
                        <div class="kalkulator-title pt-4 mb-4">
                            <h1 class="fw-bold text-center"><?= Yii::t('frontend', 'Sug\'urta kompaniyalari') ?></h1>
                        </div>

                        <div class="row">
                            <div class="col-md-12 col-sm-6 col-12 mb-4">
                                <div class="kalkulator-sugurta d-flex flex-column align-items-center">
                                    <div class="header-row d-none d-md-flex align-items-center justify-content-between">
                                        <div class="column-insurance fw-semibold"><?= Yii::t('frontend', 'Kompaniyalar') ?></div>
                                        <div class="column-term fw-semibold"><?= Yii::t('frontend', 'Muddati') ?></div>
                                        <div class="column-price fw-semibold"><?= Yii::t('frontend', 'Narxi') ?></div>
                                    </div>
                                </div>
                            </div>

                            <?php foreach ($companies as $company): ?>
                                <div class="col-md-12 col-sm-6 col-12 mb-4">
                                    <div class="kalkulator-sugurta d-flex flex-column align-items-center">
                                        <div class="content-row d-md-flex align-items-center justify-content-between">
                                            <div class="kalkulator-image-insurace mb-3 mb-md-0 ps-0">
                                                <div class="column">
                                                    <img style="height: 30px" src="<?= $company->logo ?>"
                                                         alt="<?= $company->name ?>">
                                                </div>
                                            </div>
                                            <h4 class="column fw-medium mb-3 mb-md-0"><?= Yii::t('frontend', '1 yil') ?></h4>
                                            <h4 class="column fw-medium mb-3 mb-md-0">
                                                <?= isset($result['osgo']['prem']) ? number_format($result['osgo']['prem']) : '' ?> <?= Yii::t('frontend', 'UZS') ?>
                                            </h4>
                                            <a href="<?= Url::to(['/policy/osgo/form', 'cid' => $company->id]) ?>"
                                               class="text-white" data-pjax="0">
                                                <button class="colu border-0 fw-medium">
                                                    <?= Yii::t('frontend', 'sotib olish') ?>
                                                </button>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
    <?php Pjax::end(); ?>
<?php endif; ?>

<style>
    .opacity-50 {
        opacity: 0.5;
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

    .kalkulator-button .position-relative {
        margin-right: 1rem;
    }

    .kalkulator-button .position-relative:last-child {
        margin-right: 0;
    }
</style>

<script>
    document.addEventListener('click', function (e) {
        if (e.target.closest('.calculate-result-js')) {
            e.preventDefault();
            $('#policy-osgo-form').trigger('submit');
        }
    });
</script>