<?php

use backend\modules\policy\models\PolicyOsgo;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $program array */
/* @var $model backend\modules\policy\models\PolicyOsgo */
/* @var $form yii\widgets\ActiveForm */

$minikasko_css_path = Yii::$app->assetManager->publish(Yii::getAlias('@frontend/modules/policy/public/css/minikasko.css'));
$this->registerCssFile($minikasko_css_path[1]);
?>

<?php $form = ActiveForm::begin([
    'id' => 'policy-osgo-form',
    'options' => [
        'data-pjax' => false,
        'class' => 'v-form',
    ]
]); ?>

    <div class="row g-4 <?= is_mobile_app() ? 'mb-0' : 'mb-5'?>">
        <!-- Left Side: Form Content -->
        <div class="col-lg-8">
            <div class="premium-card p-4 h-100">
                
                <!-- Section 1: Vehicle Details -->
                <div class="mb-5">
                    <h5 class="section-title"><?= Yii::t('policy', 'Avtomobil ma\'lumotlari'); ?></h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <?= $form->field($model, 'vehicle_gov_number')->textInput([
                                'maxlength' => 9,
                                'class' => 'field__input form-control',
                                'oninput' => 'this.value = this.value.toUpperCase()',
                                'placeholder' => '01A123AA'
                            ])->label(Yii::t('policy', 'Davlat raqami'), ['class' => 'control-label']) ?>
                        </div>
                        <div class="col-md-4 col-6">
                            <?= $form->field($model, 'tech_pass_series')->textInput([
                                'maxlength' => 3,
                                'class' => 'field__input form-control',
                                'oninput' => 'this.value = this.value.toUpperCase()',
                                'placeholder' => 'AAF'
                            ])->label(Yii::t('policy', 'Tex. pasport seriyasi'), ['class' => 'control-label']) ?>
                        </div>
                        <div class="col-md-4 col-6">
                            <?= $form->field($model, 'tech_pass_number')->textInput([
                                'maxlength' => 7,
                                'class' => 'field__input form-control only_number',
                                'placeholder' => '1234567'
                            ])->label(Yii::t('policy', 'Tex. pasport raqami'), ['class' => 'control-label']) ?>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Applicant Information -->
                <div class="mb-5">
                    <h5 class="section-title"><?= Yii::t('policy', 'Shaxsiy ma\'lumotlar'); ?></h5>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <?php $label = $model->getAttributeLabel('app_birthday'); ?>
                            <?= $form->field($model, 'app_birthday', ['options' => ['class' => 'form-group m-0']])
                                ->textInput([
                                    'maxlength' => true,
                                    'readonly' => !empty($model->app_birthday),
                                    'autocomplete' => 'off',
                                    'class' => 'field__input form-control mask-birthday app_birthday on-change-app-info',
                                    'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                ])->label($label, ['class' => 'control-label']) ?>
                        </div>
                        <div class="col-md-2 col-4">
                            <?php $label = Yii::t('policy', 'Seriya'); ?>
                            <?= $form->field($model, 'app_pass_sery', ['options' => ['class' => 'form-group m-0']])->textInput([
                                'maxlength' => 2,
                                'autocomplete' => 'off',
                                'readonly' => !empty($model->app_pass_sery),
                                'class' => 'field__input form-control on-change-app-info',
                                'oninput' => 'this.value = this.value.toUpperCase()',
                                'placeholder' => 'AA',
                            ])->label($label, ['class' => 'control-label']) ?>
                        </div>
                        <div class="col-md-4 col-5">
                            <?php $label = Yii::t('policy', 'Raqam'); ?>
                            <?= $form->field($model, 'app_pass_num', ['options' => ['class' => 'form-group m-0']])->textInput([
                                'maxlength' => 7,
                                'readonly' => !empty($model->app_pass_num),
                                'class' => 'field__input form-control only_number on-change-app-info',
                                'placeholder' => '0000001',
                            ])->label($label, ['class' => 'control-label']) ?>
                        </div>
                        <div class="col-md-2 col-3">
                            <label class="control-label d-none d-md-block" style="visibility: hidden;">Check</label>
                            <button type="button" id="check-applicant"
                                    class="check-button btn btn-danger <?= ($model->isNewRecord) ? 'check' : 'clear' ?>">
                                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" class="check-icon">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M3.33366 9.16675C3.33366 5.94509 5.94533 3.33341 9.16699 3.33341C12.3887 3.33341 15.0003 5.94509 15.0003 9.16675C15.0003 10.7384 14.3788 12.1648 13.3682 13.2137C13.3396 13.2357 13.3122 13.2597 13.2861 13.2858C13.2599 13.312 13.2359 13.3394 13.214 13.3679C12.1651 14.3786 10.7386 15.0001 9.16699 15.0001C5.94533 15.0001 3.33366 12.3884 3.33366 9.16675ZM13.8484 15.0267C12.5653 16.053 10.9378 16.6667 9.16699 16.6667C5.02486 16.6667 1.66699 13.3089 1.66699 9.16675C1.66699 5.02461 5.02486 1.66675 9.16699 1.66675C13.3091 1.66675 16.667 5.02461 16.667 9.16675C16.667 10.9376 16.0533 12.5651 15.0269 13.8482L18.0896 16.9108C18.415 17.2363 18.415 17.7639 18.0896 18.0893C17.7641 18.4148 17.2365 18.4148 16.9111 18.0893L13.8484 15.0267Z" fill="white"/>
                                </svg>
                                <svg width="20" height="20" viewBox="0 0 460.775 460.775" fill="white" class="clear-icon">
                                    <path d="M285.08,230.397L456.218,59.27c6.076-6.077,6.076-15.911,0-21.986L423.511,4.565c-2.913-2.911-6.866-4.55-10.992-4.55c-4.127,0-8.08,1.639-10.993,4.55l-171.138,171.14L59.25,4.565c-2.913-2.911-6.866-4.55-10.993-4.55c-4.126,0-8.08,1.639-10.992,4.55L4.558,37.284c-6.077,6.075-6.077,15.909,0,21.986l171.138,171.128L4.575,401.505c-6.074,6.077-6.074,15.911,0,21.986l32.709,32.719c2.911,2.911,6.865,4.55,10.992,4.55c4.127,0,8.08-1.639,10.994-4.55l171.117-171.12l171.118,171.12c2.913,2.911,6.866,4.55,10.993,4.55c4.128,0,8.081-1.639,10.992-4.55l32.709-32.719c6.074-6.075,6.074-15.909,0-21.986L285.08,230.397z"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Policy Timing -->
                <div>
                    <h5 class="section-title"><?= Yii::t('policy', 'Sug\'urta muddati'); ?></h5>
                    <div class="row g-3">
                        <div class="col-md-6 col-6">
                            <?php $label = $model->getAttributeLabel('start_date'); ?>
                            <?= $form->field($model, 'start_date')->textInput([
                                'maxlength' => 10,
                                'readonly' => true,
                                'autocomplete' => 'off',
                                'class' => 'field__input form-control mask-date',
                                'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                            ])->label($label, ['class' => 'control-label']) ?>
                        </div>
<!--                        <div class="col-md-6 col-6">-->
<!--                            --><?php //$label = $model->getAttributeLabel('end_date'); ?>
<!--                            --><?php //= $form->field($model, 'end_date')->textInput([
//                                'maxlength' => 10,
//                                'autocomplete' => 'off',
//                                'readonly' => true,
//                                'disabled' => true,
//                                'class' => 'field__input form-control mask-date bg-light',
//                                'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
//                            ])->label($label, ['class' => 'control-label']) ?>
<!--                        </div>-->
                        <div class="col-md-5">
                            <?php $label = $model->getAttributeLabel('app_phone'); ?>
                            <?= $form->field($model, 'app_phone')->textInput([
                                'type' => 'tel',
                                'class' => 'field__input form-control mask-phone',
                                'placeholder' => '+998XX-XXX-XX-XX',
                            ])->label($label, ['class' => 'control-label']) ?>
                            <small class="text-muted" style="font-size: 0.75rem;">
                                <i><?=Yii::t('policy','Iltimos mavjud telefon raqamni kiriting, chunki polis sotib olinganligi haqida sms shu raqamga jo`natiladi.')?></i>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side: Sticky Results Card -->
        <div class="col-lg-4">
            <div class="premium-card result-card p-4 sticky-top" style="top: 100px; z-index: 10;">
                <h5 class="fw-bold text-uppercase mb-4" style="color: #333; font-size: 1.1rem;"><?= Yii::t('policy', 'Ҳисоблаш натижаlari'); ?></h5>
                
                <div class="position-relative">
                    <div class="overlay-right" style="display: none; background: rgba(255,255,255,0.7); border-radius: 1rem;">
                        <div class="spinner-border text-danger" role="status"></div>
                    </div>

                    <?php Pjax::begin(['id' => 'pjax_policy_osgo_calc_result', 'enablePushState' => false, 'scrollTo' => false]); ?>
                        
                        <?php if (!empty($model->_tmp_message)) : ?>
                            <div class="alert alert-warning small rounded-3 border-0 py-2">
                                <?= $model->_tmp_message ?>
                            </div>
                        <?php endif; ?>

                        <div class="calculator-card__item">
                            <div class="small fw-bold text-muted text-uppercase mb-1" style="letter-spacing: 0.5px;">
                                <?= Yii::t('policy', 'Sug\'urta mukofoti'); ?>
                            </div>
                            <div class="d-flex align-items-baseline">
                                <span class="policy_price-value" id="policy_price"><?= number_format($model->amount_uzs, 0, '.', ' ') ?></span>
                                <span class="ms-2 fw-bold text-muted small"><?= Yii::t('policy', 'сўм'); ?></span>
                            </div>
                        </div>

                        <div class="calculator-card__item">
                            <div class="small fw-semibold text-muted mb-1">
                                <?= Yii::t('policy', 'Суғурта суммаси'); ?>
                            </div>
                            <div class="fw-bold text-dark">
                                <span id="policy_gift_price"><?= number_format($model->amount_uzs_otv, 0, '.', ' ') ?></span>
                                <span class="ms-1 small text-secondary fw-normal"><?= Yii::t('policy', 'сўм'); ?></span>
                            </div>
                        </div>

                    <?php Pjax::end(); ?>
                </div>

                <div class="mt-4">
                    <div class="offer-checkbox mb-4">
                        <?php
                        $offer_link = Url::to(['/rules/view', 'slug' => 'eco']);
                        $offer_label = Yii::t('policy', '«Пользовательского соглашения»');
                        $offer_html = '<a href="' . $offer_link . '" data-pjax="0" class="text-danger fw-bold text-decoration-none" target="_blank">' . $offer_label . '</a>';
                        $label_complate = Yii::t('policy', '{label} {link}', ['label' => $model->getAttributeLabel('offer'), 'link' => $offer_html]);
                        
                        echo $form->field($model, 'offer', [
                            'template' => "<div class='d-flex align-items-center'>{input} {label}</div>\n{error}"
                        ])->checkbox([
                            'label' => $label_complate,
                            'class' => 'on-change-insurer',
                            'uncheck' => 0,
                        ], false);
                        ?>
                    </div>

                    <?= Html::submitButton(Yii::t('policy', 'Перейти к просмотру') . ' <i class="bi bi-chevron-right ms-2"></i>', [
                        'class' => 'btn btn-danger w-100 submit-btn-premium submitForm',
                        'data-pjax' => false,
                        'disabled' => true
                    ]) ?>
                </div>
            </div>
        </div>
    </div>

    <?= $form->field($model, 'tariff_id')->hiddenInput()->label(false) ?>
    <input type="hidden" id="url_post_price_calc" value="<?= Url::to(['minikasko/calculate-price']) ?>">
    <input type="hidden" id="url_post_tech_pass_data" value="<?= Url::to(['minikasko/get-tech-pass-data']) ?>">
    <input type="hidden" id="url_post_pass_birthday" value="<?= Url::to(['minikasko/get-pass-birthday-data']) ?>">

<?php ActiveForm::end(); ?>

<?php
$JS = <<<JS
$(function() {
    function checkAgree() {
        if ($('#policyosgo-offer').prop('checked')) {
            $('.submitForm').removeAttr('disabled');
        } else {
            $('.submitForm').attr('disabled', true);
        }
    }
    
    checkAgree();
    
    $(document).on('change', '#policyosgo-offer', function() {
        checkAgree();
    });

    // Auto-advance to next field when maxlength is reached
    $('#policy-osgo-form').on('input', 'input[maxlength]', function() {
        var maxLen = parseInt($(this).attr('maxlength'), 10);
        if ($(this).val().length >= maxLen) {
            var allInputs = $('#policy-osgo-form input:visible:not([disabled]):not([readonly])').toArray();
            var currentIndex = allInputs.indexOf(this);
            if (currentIndex > -1 && currentIndex < allInputs.length - 1) {
                $(allInputs[currentIndex + 1]).focus();
            }
        }
    });
});
JS;
$this->registerJs($JS);
?>