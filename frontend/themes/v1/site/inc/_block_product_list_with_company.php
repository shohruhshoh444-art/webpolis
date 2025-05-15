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

?>
<?php if (!empty($companies)): ?>
    <!--==================== CALCULATOR | Omonjon ====================-->
    <section class="calculator-section py-5" id="purchase">
        <div class="container">
            <div class="calculator-box p-5 mx-auto">
                <?php Pjax::begin(['id' => 'pjax_policy_osgo_calc_result', 'enablePushState' => false,]); ?>
                <h4 class="text-black fw-bold fs-3 text-center"><?= Yii::t('frontend','Calculator'); ?></h4>
                <div class="mt-md-5 mt-4 row align-items-center justify-content-center">
                    <ul class="nav nav-tabs column-gap-3 column-gap-sm-4 border-none justify-content-center"
                        id="myTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="home-tab" data-bs-toggle="tab"
                                    data-bs-target="#home-tab-pane" type="button" role="tab"
                                    aria-controls="home-tab-pane" aria-selected="true">
                                <i class="bx bxs-car-crash text-white fs-5"></i>
                                <span class="d-none d-sm-block"><?= Yii::t('frontend','ОСАГО'); ?></span>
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
                                    <span class="d-none d-sm-block"><?= Yii::t('frontend','Путешествие'); ?></span>
                            </button>
                        </li>
                    </ul>
                    <div class="tab-content mt-4" id="myTabContent">
                        <div class="tab-pane fade show active" id="home-tab-pane" role="tabpanel"
                             aria-labelledby="home-tab" tabindex="0">

                            <!--| PJAX BEGIN |-->


                            <?php $form = ActiveForm::begin([
                                'id' => 'policy-osgo-form',
                                'options' => [
                                    'data-pjax' => true,
                                    'enableAjaxValidation' => true,
                                    'class' => 'row justify-content-between row-gap-2',
                                ]
                            ]); ?>

                            <?php
                            // necessary for update action.
                            if (!$model->isNewRecord) {
                                echo Html::activeHiddenInput($model, "id");
                            }
                            ?>
                            <div class="col-lg-2 col-md-6 col-sm-4 col-12">
                                <?php $label = $model->getAttributeLabel('vehicle_gov_number'); ?>
                                <?= $form->field($model, 'vehicle_gov_number')
                                    ->textInput(['type' => 'text',
                                        'maxlength' => 8,
                                        'autocomplete' => 'off',
                                        'class' => 'field__input form-control on-change-vehicle form__anketa latin_letters_and_number',
                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                        'placeholder' => Yii::t('policy', '01A001AA'),
                                    ])->label($label, ['class' => 'control-label fs-7 fw-bold text-black my-2']) ?>
                            </div>
                            <div class="col-lg-2 col-md-3 col-sm-3 col-4 tech_series">
                                <?php $label = Yii::t('policy', 'Texnik pasport seriyasi va raqami'); ?>
                                <?= $form->field($model, 'tech_pass_series', ['options' => ['class' => 'form-group']])->textInput([
                                    'maxlength' => 3,
                                    'autocomplete' => 'off',
//                                    'value' => !empty($model->tech_pass_series),
                                    'class' => 'field__input form-control latin_letters_no_number  on-change-vehicle form__anketa',
                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                    'placeholder' => Yii::t('policy', 'AAF'),
                                ])->label($label, ['class' => 'control-label d-block w-100 overflow-visible visible ws-nowrap fs-7 fw-bold text-black my-2']) ?>
                            </div>
                            <div class="col-lg-3 col-md-4 col-sm-5 col-7">
                                <?php $label = $model->getAttributeLabel('tech_pass_number'); ?>
                                <?= $form->field($model, 'tech_pass_number', ['options' => ['class' => 'form-group']])->textInput([
                                    'maxlength' => 7,
                                    'autocomplete' => 'off',
//                                    'value' => !empty($model->tech_pass_number),
                                    'class' => 'field__input form-control only_number on-change-vehicle form__anketa',
                                    'placeholder' => Yii::t('policy', '0000000'),
                                    'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)',
                                ])->label('label', ['class' => 'control-label invisible  my-2']) ?>
                            </div>
                            <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                                <div class="row justify-content-start">
                                    <div class="col-12 position-relative">
                                        <?php $label = $model->getAttributeLabel('driver_limit_id'); ?>
                                        <?= $form->field($model, "driver_limit_id", ['options' => ['class' => 'form-group ']])->dropDownList($model->_getDriverLimitList(), [
                                            'multiple' => false,
                                            'maximumSelectionLength' => 1,
                                            'class' => 'field__input change-driver_limit form-control get-calc-ajax',
                                        ])->label($label, ['class' => 'control-label d-block w-100 overflow-visible visible ws-nowrap fs-7 fw-bold text-black my-2']) ?>
                                        <span class="arrow-down">
                                            <i class='bx bx-chevron-down'></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-6 col-sm-6 col-12">
                                <div class="h-100 ">
                                    <label class="control-label d-block w-100 invisible ws-nowrap fs-7 fw-bold text-black my-2">button</label>
                                    <div class="cursor-responsive-calculate-js <?= (!empty($result['prem'])) ? 'cursor-not-allowed' : '' ?>">
                                        <button type="submit"
                                                class="btn btn-primary calculate-result-js scrollButton-js fs-7 fw-bold w-100 <?= (!empty($result['prem'])) ? 'disabled' : '' ?>">
                                            <?= Yii::t('frontend', 'Расчет') ?>

                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php ActiveForm::end(); ?>
                            <div class="row gx-5 gy-3 justify-content-between mt-4">
                                <?php if (!empty($companies)): ?>

                                    <?php foreach ($companies as $key => $company): ?>
                                        <div class="col-12 col-lg-6">
                                            <div class="organization h-100">
                                                <div class="row row-gap-3 align-items-center justify-content-center bg-white primary-shadow rounded-3 py-3 border border-1 h-100">
                                                    <div class="col-md-4 col-sm-3 col-5 pe-0">
                                                        <div class="calculator-w d-flex align-items-center justify-content-center">
                                                            <img class="ins-img w-100" src="<?= $company->logo ?>"
                                                                 alt="">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-8 col-sm-9 col-12">
                                                        <div class="row align-items-center justify-content-between">
                                                            <div class="col-3 d-none invisible <?= (!empty($result['prem'])) ? '' : 'ms-auto' ?>">
                                                                <div class="circular-progress <?= (!empty($result['prem'])) ? '' : 'ms-auto' ?>"
                                                                     style="background:
                                                                             conic-gradient(#479179 calc(<?= $company->rate ?>deg*3.6), #e9ecef calc(<?= $company->rate ?>deg*3.6));">
                                                                    <div class="value-container"><?= $company->rate ?>
                                                                        %
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <?php if (!empty($result['prem'])): ?>
                                                                <div class="row align-items-center mx-auto">
                                                                    <div class="col-xl-7 col-md-7 col-sm-7 col-7">
                                                                        <div class="fs-7 fw-bold text-black text-sm-end ms-lg-3 ms-sm-2 ms-0 d-flex flex-wrap justify-content-between align-items-center">
                                                                            <div class=""><?= Yii::t('frontend', 'UZS') ?> <?= number_format($result['prem']) ?></div>
                                                                            <div class="text-black d-md-block"><?= Yii::t('frontend', '1 yil') ?></div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-xl-5 col-md-5 col-sm-5 col-5">
                                                                        <div class="ms-auto d-flex justify-content-end">
                                                                            <div class="d-inline-block cursor-responsive-js">
                                                                                <a href="<?= Url::to(['/policy/osgo/form', 'cid' => $company->id]) ?>"
                                                                                   class="btn-primary d-flex align-items-center justify-content-between py-2 px-2 run-loader fs-8 buy-now-js ms-auto"
                                                                                   style="width: max-content"
                                                                                   data-pjax="0">
                                                                                    <span class=" d-lg-block"><?= Yii::t('frontend', 'Купить') ?></span>
                                                                                    <i class="bx bx-cart-add bx-sm d-inline-block d-lg-none"></i>
                                                                                </a>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>

                                <?php endif; ?>
                            </div>

                        </div>
                        <div class="tab-pane fade" id="profile-tab-pane" role="tabpanel"
                             aria-labelledby="profile-tab"
                             tabindex="0">
                            <form class="row justify-content-center row-gap-3" action="" method="post">
                                <div class="col-12 col-md-3 col-sm-4">
                                    <label for="exampleInputEmail2" class="form-label fs-7 fw-bold text-black">Car
                                        number</label>
                                    <input required type="text" autocomplete="off" class="form-control"
                                           id="exampleInputEmail2" placeholder="01S213BU"
                                           aria-describedby="emailHelp">
                                </div>
                                <div class="col-12 col-md-3 col-sm-4">
                                    <label for="exampleInputPassword3" class="form-label fs-7 fw-bold text-black">Passport</label>
                                    <input required type="text" autocomplete="off" class="form-control"
                                           placeholder="AA3344566" id="exampleInputPassword3">
                                </div>
                                <div class="col-12 col-md-3 col-sm-4">
                                    <label for="exampleInputPassword4"
                                           class="form-label fs-7 fw-bold text-black">Type</label>
                                    <select class="form-select" id="exampleInputPassword4"
                                            aria-label="Default select example">
                                        <option selected>Select</option>
                                        <option value="1">One</option>
                                        <option value="2">Two</option>
                                        <option value="3">Three</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-3 col-sm-4">
                                    <div class="d-flex align-items-end h-100">
                                        <button type="submit" class="btn btn-primary fs-7 fw-bold w-100">Submit
                                        </button>
                                    </div>
                                </div>
                            </form>

                            <div class="row gx-5 gy-3 justify-content-between mt-4">

                                <div class="col-12 col-lg-6">
                                    <div class="organization">
                                        <div class="row row-gap-3 align-items-center justify-content-between bg-white primary-shadow rounded-3 py-3 border  border-1">
                                            <div class="col-lg-3 col-12 pe-0">
                                                <div class="calculator-w me-auto">
                                                    <img class="ins-img w-100"
                                                         src="/themes/v1/images/oson/partners/kapitalS.png" alt="">
                                                </div>
                                            </div>
                                            <div class="col-lg-9 col-12">
                                                <div class="row align-items-center justify-content-between">
                                                    <div class="col-12 ">
                                                        <div class="row align-items-center justify-content-center">
                                                            <div class="col-xl-7 col-md-7 col-12 mt-md-0 mt-3">
                                                                <div class="fs-7 fw-bold text-black text-sm-end ms-lg-3 ms-sm-2 ms-0 d-flex flex-wrap justify-content-between align-items-center">
                                                                    <div class="">UZS 168,000</div>
                                                                    <div class="text-black d-md-block">1 yil</div>
                                                                </div>
                                                            </div>
                                                            <div class="col-xl-5 col-md-5 col-12 mt-md-0 mt-3">
                                                                <div class="ms-auto d-flex justify-content-end">
                                                                    <div class="d-inline-block cursor-responsive-js">
                                                                        <a href="#!"
                                                                           class="btn-primary d-flex align-items-center justify-content-between py-2 px-2 run-loader fs-8 buy-now-js ms-auto"
                                                                           style="width: max-content" data-pjax="0">
                                                                            <span class=" d-lg-block">Купить</span>
                                                                            <i class="bx bx-cart-add bx-sm d-inline-block d-lg-none"></i>
                                                                        </a>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <div class="organization">
                                        <div class="row row-gap-3 align-items-center justify-content-between bg-white primary-shadow rounded-3 py-3 border  border-1">
                                            <div class="col-lg-3 col-12 pe-0">
                                                <div class="calculator-w me-auto">
                                                    <img class="ins-img w-100"
                                                         src="/themes/v1/images/oson/partners/inson.png" alt="">
                                                </div>
                                            </div>
                                            <div class="col-lg-9 col-12">
                                                <div class="row align-items-center justify-content-between">
                                                    <div class="col-12 ">
                                                        <div class="row align-items-center justify-content-center">
                                                            <div class="col-xl-7 col-md-7 col-12 mt-md-0 mt-3">
                                                                <div class="fs-7 fw-bold text-black text-sm-end ms-lg-3 ms-sm-2 ms-0 d-flex flex-wrap justify-content-between align-items-center">
                                                                    <div class="">UZS 168,000</div>
                                                                    <div class="text-black d-md-block">1 yil</div>
                                                                </div>
                                                            </div>
                                                            <div class="col-xl-5 col-md-5 col-12 mt-md-0 mt-3">
                                                                <div class="ms-auto d-flex justify-content-end">
                                                                    <div class="d-inline-block cursor-responsive-js">
                                                                        <a href="#!"
                                                                           class="btn-primary d-flex align-items-center justify-content-between py-2 px-2 run-loader fs-8 buy-now-js ms-auto"
                                                                           style="width: max-content" data-pjax="0">
                                                                            <span class=" d-lg-block">Купить</span>
                                                                            <i class="bx bx-cart-add bx-sm d-inline-block d-lg-none"></i>
                                                                        </a>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-start text-gray mt-3 w-100" style="font-size: 14px;">
                                    *Компании сортируются по покрытию продаваемого страхового полиса и уровню выплаты
                                    страховой премии клиентам.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php Pjax::end(); ?>
            </div>
        </div>
    </section>

<?php endif; ?>

<?php
$progressValue = 0;
$JS = <<<JS

    var error_message = $('#error_message').val();

    $(document).on('keyup', '#policyosgo-vehicle_gov_number', function(e) {
        let maxLength = $(this).attr('maxlength');
        if ($(this).val().length >= maxLength) {
            $('#policyosgo-tech_pass_series').focus();
        }
    })

    $(document).on('keyup', '#policyosgo-tech_pass_series', function(e) {
        let maxLength = $(this).attr('maxlength');
        if ($(this).val().length >= maxLength) {
            $('#policyosgo-tech_pass_number').focus();
        }
    })

    let isLoading = false;
    var overlay = jQuery('.overlay');
    jQuery(document).on('pjax:start', '#pjax_policy_osgo_calc_result', function () {
        overlay.fadeIn('slow');
        isLoading = true;
    });
    

    jQuery(document).on('pjax:complete', '#pjax_policy_osgo_calc_result', function () {
        overlay.fadeOut('slow');
        // overlay.hide('slow');
        isLoading = false
    });
    
    jQuery(document).on('pjax:error', '#pjax_policy_osgo_calc_result', function () {
        alert(error_message);
        event.preventDefault();
    });
    
JS;

$this->registerJs($JS);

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
