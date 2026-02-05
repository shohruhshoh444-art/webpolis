<?php

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\PolicyAccident;
use backend\modules\policy\models\PolicySportList;
use kartik\depdrop\DepDrop;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyAccident */
/* @var $modelInsurer backend\modules\policy\models\PolicyAccidentInsurer */
/* @var $form yii\widgets\ActiveForm */

?>

<?php $form = ActiveForm::begin([
    'id' => 'policy-accident-form',
    'options' => [
        'data-pjax' => false,
        'class' => 'v-form',
    ]
]); ?>

<div class="row custom-row--lg <?= is_mobile_app() ? 'mb-0' : 'mb-3' ?>">
    <div class="col-lg-8 col-12">
        <div class="calculator-group">
            <div class="row">
                <div class="col-12">
                    <div class="bg-white rounded-4 p-4 shadow-sm mb-4">
                        <h4 class="form-section-title mb-4 fw-bold"><?= Yii::t('policy', 'Applicant information') ?></h4>
                        
                        <div class="row mb-3">
                            <div class="col-md-6 col-12">
                                <?php $label = $model->getAttributeLabel('app_birthday'); ?>
                                <?= $form->field($model, 'app_birthday', ['options' => ['class' => 'form-group']])
                                    ->textInput(['type' => 'text',
                                        'maxlength' => true,
                                        'readonly' => !empty($model->app_birthday),
                                        'autocomplete' => 'off',
                                        'class' => 'field__input form-control mask-birthday app_birthday on-change-app-info',
                                        'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                    ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                            </div>
                            <div class="col-md-6 col-12">
                                <div class="row">
                                    <div class="col-md-5 col-4 series-two-things">
                                        <?php $label = Yii::t('policy', 'Sery'); ?>
                                        <?= $form->field($model, 'app_pass_sery', ['options' => ['class' => 'form-group']])->textInput([
                                            'type' => 'text',
                                            'maxlength' => 2,
                                            'autocomplete' => 'off',
                                            'readonly' => !empty($model->app_pass_sery),
                                            'class' => 'field__input form-control on-change-app-info',
                                            'oninput' => 'this.value = this.value.toUpperCase()',
                                            'placeholder' => Yii::t('policy', 'AA'),
                                        ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                    </div>
                                    <div class="col-md-5 col-5 series-two-things-right-middle">
                                        <?php $label = $model->getAttributeLabel('app_pass_num'); ?>
                                        <?= $form->field($model, 'app_pass_num', ['options' => ['class' => 'form-group']])->textInput([
                                            'maxlength' => 7,
                                            'readonly' => !empty($model->app_pass_num),
                                            'class' => 'field__input form-control only_number on-change-app-info',
                                            'placeholder' => Yii::t('policy', '0000001'),
                                        ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                    </div>
                                    <div class="col-md-2 col-3 series-two-things-right-last-btn pt-4">
                                        <button type="button" id="check-applicant"
                                                class="ms-auto check-button btn btn-danger d-flex align-items-center justify-content-center anketa__check <?= ($model->isNewRecord) ? 'check' : 'clear' ?>">
                                            <i class="bi bi-search"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="applicant-details" class="row">
                            <div class="col-md-4 col-12 field">
                                <?php $label = $model->getAttributeLabel('app_last_name'); ?>
                                <?= $form->field($model, 'app_last_name')->textInput([
                                    'maxlength' => true, 'readonly' => true,
                                    'class' => 'field__input form-control latin_letters_no_number',
                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                            </div>
                            <div class="col-md-4 col-12 field">
                                <?php $label = $model->getAttributeLabel('app_first_name'); ?>
                                <?= $form->field($model, 'app_first_name')->textInput([
                                    'maxlength' => true, 'readonly' => true,
                                    'class' => 'field__input form-control latin_letters_no_number',
                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                            </div>
                            <div class="col-md-4 col-12 field">
                                <?php $label = $model->getAttributeLabel('app_middle_name'); ?>
                                <?= $form->field($model, 'app_middle_name')->textInput([
                                    'maxlength' => true, 'readonly' => true,
                                    'class' => 'field__input form-control latin_letters_no_number',
                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                            </div>
                            <div class="col-md-4 col-12 field">
                                <?php $label = $model->getAttributeLabel('app_pinfl'); ?>
                                <?= $form->field($model, 'app_pinfl')->textInput([
                                    'maxlength' => 14,
                                    'readonly' => false,
                                    'class' => 'field__input form-control only_number',
                                ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-6 col-12">
                                <?php $label = $model->getAttributeLabel('region_id'); ?>
                                <?= $form->field($model, "region_id")->dropDownList(HandbookFondRegion::_getItemsListByInsParam(), [
                                    'class' => 'field__input form-control',
                                    'prompt' => Yii::t('policy', 'Выберите'),
                                ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                            </div>
                            <div class="col-md-6 col-12 field">
                                <?php $label = $model->getAttributeLabel('district_id'); ?>
                                <?= $form->field($model, 'district_id')->widget(DepDrop::className(), [
                                    'data' => HandbookFondRegion::_getItemsListByInsParam('all'),
                                    'type' => DepDrop::TYPE_DEFAULT,
                                    'options' => [
                                        'id' => 'district_id',
                                        'class' => 'field__input form-control',
                                    ],
                                    'pluginOptions' => [
                                        'depends' => ['policyaccident-region_id'],
                                        'url' => Url::to(['sport/get-handbook-district']),
                                        'placeholder' => Yii::t('policy', 'Выберите'),
                                    ]
                                ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-6 col-12">
                                <?php $label = $model->getAttributeLabel('app_phone'); ?>
                                <?= $form->field($model, 'app_phone')->textInput([
                                    'class' => 'field__input field--mask form-control mask-phone',
                                    'placeholder' => Yii::t('policy', '+998XX-XXX-XX-XX'),
                                ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                            </div>
                            <div class="col-md-6 col-12">
                                <?php $label = $model->getAttributeLabel('app_address'); ?>
                                <?= $form->field($model, 'app_address')->textInput([
                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Sport Specific Information -->
                    <div class="bg-white rounded-4 p-4 shadow-sm mb-4 border-start border-danger border-4">
                        <h4 class="form-section-title mb-4 fw-bold text-danger"><?= Yii::t('policy', 'Sport details') ?></h4>
                        <div class="row">
                            <div class="col-md-6 col-12">
                                <?php $label = $model->getAttributeLabel('sport_type'); ?>
                                <?= $form->field($model, "sport_type")->dropDownList($model->getSportProgramList(), [
                                    'class' => 'field__input form-control',
                                    'prompt' => Yii::t('policy', 'Выберите'),
                                ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                            </div>
                            <div class="col-md-6 col-12">
                                <?php $label = $model->getAttributeLabel('sport_list'); ?>
                                <?= $form->field($model, 'doc_type')->widget(DepDrop::className(), [
                                    'data' => PolicySportList::_getItemsListByInsParam($model->sport_type),
                                    'type' => DepDrop::TYPE_DEFAULT,
                                    'options' => [
                                        'id' => 'sport_list',
                                        'class' => 'field__input form-control',
                                    ],
                                    'pluginOptions' => [
                                        'depends' => ['policyaccident-sport_type'],
                                        'url' => Url::to(['sport/get-handbook-sport']),
                                        'placeholder' => '',
                                    ],
                                ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Insured Person -->
                    <div class="bg-white rounded-4 p-4 shadow-sm mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="form-section-title mb-0 fw-bold"><?= Yii::t('policy', 'Insured person information') ?></h4>
                            <?= $form->field($model, 'insured_is_applicant')->checkbox([
                                'id' => 'policyaccident-insured_is_applicant',
                                'class' => 'accent-color on-change-insured-is-applicant',
                            ])->label(Yii::t('policy', 'Insured is applicant'), ['class' => 'ms-2 fw-bold text-muted small text-uppercase']) ?>
                        </div>

                        <div id="insured-info-section" class="<?= $model->insured_is_applicant ? 'd-none' : '' ?>">
                            <div class="row mb-3">
                                <div class="col-md-6 col-12">
                                    <?php $label = $model->getAttributeLabel('insured_birthday'); ?>
                                    <?= $form->field($model, 'insured_birthday')->textInput([
                                        'class' => 'field__input form-control mask-birthday insured_birthday',
                                        'placeholder' => 'dd.mm.yyyy'
                                    ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                </div>
                                <div class="col-md-6 col-12">
                                    <div class="row">
                                        <div class="col-md-5 col-5">
                                            <?= $form->field($model, 'insured_pass_sery')->textInput([
                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                'placeholder' => 'AA',
                                            ])->label(Yii::t('policy', 'Sery'), ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                        </div>
                                        <div class="col-md-5 col-5">
                                            <?= $form->field($model, 'insured_pass_num')->textInput([
                                                'class' => 'field__input form-control only_number',
                                                'placeholder' => '0000001',
                                            ])->label(Yii::t('policy', 'Number'), ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                        </div>
                                        <div class="col-md-2 col-2 pt-4">
                                            <button type="button" id="check-insured" class="check-button btn btn-danger d-flex align-items-center justify-content-center">
                                                <i class="bi bi-search text-white"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 col-12 field">
                                    <?= $form->field($model, 'insured_last_name')->textInput([
                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                    ])->label($model->getAttributeLabel('insured_last_name'), ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                </div>
                                <div class="col-md-4 col-12 field">
                                    <?= $form->field($model, 'insured_first_name')->textInput([
                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                    ])->label($model->getAttributeLabel('insured_first_name'), ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                </div>
                                <div class="col-md-4 col-12 field">
                                    <?= $form->field($model, 'insured_middle_name')->textInput([
                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                    ])->label($model->getAttributeLabel('insured_middle_name'), ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                </div>
                                <div class="col-md-4 col-12 field mt-3">
                                    <?= $form->field($model, 'insured_pinfl')->textInput([
                                        'maxlength' => 14,
                                        'class' => 'field__input form-control only_number',
                                    ])->label($model->getAttributeLabel('insured_pinfl'), ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Policy Dates -->
                    <div class="bg-white rounded-4 p-4 shadow-sm mb-4">
                        <h4 class="form-section-title mb-4 fw-bold"><?= Yii::t('policy', 'Policy dates') ?></h4>
                        <div class="row">
                            <div class="col-md-6 col-12">
                                <?= $form->field($model, 'start_date')->textInput([
                                    'class' => 'field__input form-control mask-date',
                                    'placeholder' => 'dd.mm.yyyy'
                                ])->label($model->getAttributeLabel('start_date'), ['class' => 'control-label small label-color my-1 ms-2']) ?>
                            </div>
                            <div class="col-md-6 col-12">
                                <?= $form->field($model, 'end_date')->textInput([
                                    'readonly' => true, 'disabled' => true,
                                    'class' => 'field__input form-control mask-date disabled readonly',
                                ])->label($model->getAttributeLabel('end_date'), ['class' => 'control-label small label-color my-1 ms-2']) ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Card -->
    <div class="col-lg-4 col-12">
        <div class="calculator-card position-sticky top-0 bg-white rounded-4 shadow-sm p-4 overflow-hidden">
            <h5 class="fw-bold mb-4 text-center text-uppercase"><?= Yii::t('policy', 'Summary') ?></h5>
            
            <?php Pjax::begin(['id' => 'pjax_policy_osgo_calc_result', 'enablePushState' => false]); ?>
                <div class="mb-4 text-center">
                    <div class="text-muted small mb-1"><?= Yii::t('policy', 'Sug\'urta mukofoti') ?></div>
                    <div class="fs-4 fw-bold text-danger">
                        <?= number_format($model->amount_uzs, 0, '.', ' ') ?> 
                        <span class="fs-6"><?= Yii::t('policy', 'сўм') ?></span>
                    </div>
                </div>
                <div class="mb-4 text-center">
                    <div class="text-muted small mb-1"><?= Yii::t('policy', 'Sug\'urta summasi (Qoplama)') ?></div>
                    <div class="fs-5 fw-bold text-dark">
                        <?= number_format($model->amount_otv_uzs, 0, '.', ' ') ?> 
                        <span class="fs-6"><?= Yii::t('policy', 'сўм') ?></span>
                    </div>
                </div>
            <?php Pjax::end(); ?>

            <hr class="my-4">

            <div class="mb-4">
                <?= $form->field($model, 'offer')->checkbox([
                    'id' => 'policy-offer',
                    'class' => 'accent-color',
                ])->label(Yii::t('policy', 'I agree with {link}', [
                    'link' => Html::a(Yii::t('policy', 'the offer'), ['/rules/view', 'slug' => 'sport'], ['target' => '_blank', 'class' => 'text-danger fw-bold'])
                ]), ['class' => 'small ms-2']) ?>
            </div>

            <?= Html::submitButton(Yii::t('policy', 'Polisni rasmiylashtirish'), [
                'class' => 'btn btn-danger w-100 py-3 fw-bold rounded-3 shadow-sm submit-form-btn',
                'disabled' => true
            ]) ?>
        </div>
    </div>
</div>

<?php
echo Html::activeHiddenInput($model, "company_id");
echo Html::activeHiddenInput($model, "amount_uzs");
echo Html::activeHiddenInput($model, "amount_otv_uzs");
echo Html::activeHiddenInput($model, "tariff_id");

ActiveForm::end();

$js = <<<JS
$(function() {
    // Control submit button based on offer
    $(document).on('change', '#policy-offer', function() {
        $('.submit-form-btn').prop('disabled', !$(this).prop('checked'));
    });

    // Toggle insured sections
    $(document).on('change', '#policyaccident-insured_is_applicant', function() {
        if ($(this).prop('checked')) {
            $('#insured-info-section').addClass('d-none');
        } else {
            $('#insured-info-section').removeClass('d-none');
        }
    });

    // Handle check applicant
    $(document).on('click', '#check-applicant', function() {
        let birthday = $('.app_birthday').val();
        let passSery = $('input[name="PolicyAccident[app_pass_sery]"]').val();
        let passNum = $('input[name="PolicyAccident[app_pass_num]"]').val();
        
        if(birthday && passSery && passNum) {
            $.ajax({
                url: '/policy/sport/get-pass-birthday-data',
                type: 'POST',
                data: {birthday: birthday, pass_series: passSery, pass_number: passNum},
                success: function(data) {
                    if (data && !data.ERROR) {
                        $('input[name="PolicyAccident[app_first_name]"]').val(data.FIRST_NAME);
                        $('input[name="PolicyAccident[app_last_name]"]').val(data.LAST_NAME);
                        $('input[name="PolicyAccident[app_middle_name]"]').val(data.MIDDLE_NAME);
                        $('input[name="PolicyAccident[app_pinfl]"]').val(data.PINFL);
                        $('input[name="PolicyAccident[app_address]"]').val(data.ADDRESS);
                        
                        // Select region and trigger district load
                        if (data.REGION_ID) {
                            $('#policyaccident-region_id').val(data.REGION_ID).trigger('change');
                            // Small delay to ensure DepDrop starts loading districts before we try to set it
                            setTimeout(function() {
                                if (data.DISTRICT_ID) {
                                    $('#district_id').val(data.DISTRICT_ID);
                                }
                            }, 500);
                        }
                    } else {
                        alert(data.ERROR_MESSAGE || 'Data not found');
                    }
                }
            });
        } else {
            alert('Please fill birthday and passport data');
        }
    });

    // Handle check insured
    $(document).on('click', '#check-insured', function() {
        let birthday = $('.insured_birthday').val();
        let passSery = $('input[name="PolicyAccident[insured_pass_sery]"]').val();
        let passNum = $('input[name="PolicyAccident[insured_pass_num]"]').val();
        
        if(birthday && passSery && passNum) {
            $.ajax({
                url: '/policy/sport/get-pass-birthday-data',
                type: 'POST',
                data: {birthday: birthday, pass_series: passSery, pass_number: passNum},
                success: function(data) {
                    if (data && !data.ERROR) {
                        $('input[name="PolicyAccident[insured_first_name]"]').val(data.FIRST_NAME);
                        $('input[name="PolicyAccident[insured_last_name]"]').val(data.LAST_NAME);
                        $('input[name="PolicyAccident[insured_middle_name]"]').val(data.MIDDLE_NAME);
                        $('input[name="PolicyAccident[insured_pinfl]"]').val(data.PINFL);
                    } else {
                        alert(data.ERROR_MESSAGE || 'Data not found');
                    }
                }
            });
        } else {
            alert('Please fill birthday and passport data');
        }
    });
});
JS;
$this->registerJs($js);
?>