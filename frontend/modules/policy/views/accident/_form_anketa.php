<?php

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\PolicyAccident;
use backend\modules\policy\models\PolicyOsgo;
use kartik\depdrop\DepDrop;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $program array */
/* @var $model backend\modules\policy\models\PolicyAccident */
/* @var $form yii\widgets\ActiveForm */

$model->_ins_amount = ((PolicyAccident::START_SUM_INSURANCE) * (PolicyAccident::INSURANCE_SUM_TIMES));


if (!empty($tariffs)) {
    $minSumInsurance = min(array_column($tariffs, 'insurance_premium'));
    $maxSumInsurance = max(array_column($tariffs, 'insurance_premium'));
    // If current amount is not set, use startSumInsurance or the min from tariffs
    if (empty($model->amount_uzs)) {
        $model->amount_uzs = $minSumInsurance;
    }
    
    // Find initial index for the slider
    $initialIndex = 0;
    foreach ($tariffs as $index => $t) {
        if ($t['insurance_premium'] == $model->amount_uzs) {
            $initialIndex = $index;
            break;
        }
    }
    $sliderMin = 0;
    $sliderMax = count($tariffs) - 1;
    $sliderValue = $initialIndex;
} else {
    $sliderMin = $minSumInsurance;
    $sliderMax = $maxSumInsurance;
    $sliderValue = $model->amount_uzs ?: 0;
}

?>

<?php //Pjax::begin(['id' => 'pjax_policy_travel_calc']); ?>
<?php $form = ActiveForm::begin([
    'id' => 'policy-accident-form',
    'options' => [
        'data-pjax' => false,
        'class' => 'v-form',
    ]
]); ?>
<?php if (is_mobile_app()):?>
    <div class="help-block-hint fs-1-self fw-900 text-center my-3 primary-title-color"><?= $this->title ?></div>
<?php endif;?>
    <div class="row custom-row--lg <?= is_mobile_app() ? 'mb-0' : 'mb-3' ?>">
        <div class="col-lg-8 col-12">
            <div class="calculator-group">
                <h3 class="fs-4 fw-bold text-uppercase mb-5 d-none"><?= Yii::t('policy', 'Fill in personal information'); ?></h3>
                <div class="row">
                    <div class="col-12">
                        <div class="bg-white rounded-4 p-3">
                            <div class="row">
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
                                        <div class="col-md-5 col-3 series-two-things">
                                            <?php $label = Yii::t('policy', 'Applicant passport/ID sery number'); ?>
                                            <?= $form->field($model, 'app_pass_sery', ['options' => ['class' => 'form-group']])->textInput([
                                                'type' => 'text',
                                                'maxlength' => 2,
                                                'autocomplete' => 'off',
                                                'readonly' => !empty($model->app_pass_sery),
                                                'class' => 'field__input form-control on-change-app-info',
                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                'placeholder' => Yii::t('policy', 'AA'),
                                            ])->label($label, ['class' => 'control-label small label-color my-1 ms-2 overflow-visible visible ws-nowrap']) ?>
                                        </div>
                                        <div class="col-md-5 col-6 series-two-things-right-middle">
                                            <!--series-two-things-right-auto"-->
                                            <?php $label = $model->getAttributeLabel('app_pass_num'); ?>
                                            <?= $form->field($model, 'app_pass_num', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => 7,
                                                'readonly' => !empty($model->app_pass_num),
                                                'class' => 'field__input form-control only_number on-change-app-info',
                                                'placeholder' => Yii::t('policy', '0000001'),
                                            ])->label($label, ['class' => 'control-label small label-color my-1 ms-2 invisible']) ?>
                                        </div>
                                        <div class="col-md-2 col-3 series-two-things-right-last-btn">
                                            <label class="invisible main-form-label">hide</label>
                                            <button type="button" id="check-applicant"
                                                    class="ms-auto check-button btn btn-danger d-flex align-items-center justify-content-center anketa__check <?= ($model->isNewRecord) ? 'check' : 'clear' ?>">
                                                <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                                     xmlns="http://www.w3.org/2000/svg" class="check-icon">
                                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                                          d="M3.33366 9.16675C3.33366 5.94509 5.94533 3.33341 9.16699 3.33341C12.3887 3.33341 15.0003 5.94509 15.0003 9.16675C15.0003 10.7384 14.3788 12.1648 13.3682 13.2137C13.3396 13.2357 13.3122 13.2597 13.2861 13.2858C13.2599 13.312 13.2359 13.3394 13.214 13.3679C12.1651 14.3786 10.7386 15.0001 9.16699 15.0001C5.94533 15.0001 3.33366 12.3884 3.33366 9.16675ZM13.8484 15.0267C12.5653 16.053 10.9378 16.6667 9.16699 16.6667C5.02486 16.6667 1.66699 13.3089 1.66699 9.16675C1.66699 5.02461 5.02486 1.66675 9.16699 1.66675C13.3091 1.66675 16.667 5.02461 16.667 9.16675C16.667 10.9376 16.0533 12.5651 15.0269 13.8482L18.0896 16.9108C18.415 17.2363 18.415 17.7639 18.0896 18.0893C17.7641 18.4148 17.2365 18.4148 16.9111 18.0893L13.8484 15.0267Z"
                                                          fill="white"/>
                                                </svg>
                                                <svg width="20" height="20" version="1.1" class="clear-icon"
                                                     xmlns="http://www.w3.org/2000/svg"
                                                     xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px"
                                                     viewBox="0 0 460.775 460.775"
                                                     style="enable-background:new 0 0 460.775 460.775;"
                                                     xml:space="preserve">
    <path fill="white" d="M285.08,230.397L456.218,59.27c6.076-6.077,6.076-15.911,0-21.986L423.511,4.565c-2.913-2.911-6.866-4.55-10.992-4.55
        c-4.127,0-8.08,1.639-10.993,4.55l-171.138,171.14L59.25,4.565c-2.913-2.911-6.866-4.55-10.993-4.55
        c-4.126,0-8.08,1.639-10.992,4.55L4.558,37.284c-6.077,6.075-6.077,15.909,0,21.986l171.138,171.128L4.575,401.505
        c-6.074,6.077-6.074,15.911,0,21.986l32.709,32.719c2.911,2.911,6.865,4.55,10.992,4.55c4.127,0,8.08-1.639,10.994-4.55
        l171.117-171.12l171.118,171.12c2.913,2.911,6.866,4.55,10.993,4.55c4.128,0,8.081-1.639,10.992-4.55l32.709-32.719
        c6.074-6.075,6.074-15.909,0-21.986L285.08,230.397z"/>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
                                                    <g>
                                                    </g>
    </svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="applicant-info" class="mt-4">
                                <div class="app-name-address-info">
                                    <div class="row custom-row--sm">
                                        <div class="col-md-4 col-12 field">
                                            <?php $label = $model->getAttributeLabel('app_last_name'); ?>
                                            <?= $form->field($model, 'app_last_name', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => true,
                                                'readonly' => true,
                                                'class' => 'field__input form-control latin_letters_no_number',
                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                    ['label' => $label]),
                                            ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                        </div>
                                        <div class="col-md-4 col-12 field">
                                            <?php $label = $model->getAttributeLabel('app_first_name'); ?>
                                            <?= $form->field($model, 'app_first_name', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => true,
                                                'readonly' => true,
                                                'class' => 'field__input form-control latin_letters_no_number',
                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                    ['label' => $label]),
                                            ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                        </div>
                                        <div class="col-md-4 col-12 field">
                                            <?php $label = $model->getAttributeLabel('app_middle_name'); ?>
                                            <?= $form->field($model, 'app_middle_name', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => true,
                                                'readonly' => true,
                                                'class' => 'field__input form-control latin_letters_no_number',
                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                    ['label' => $label]),
                                            ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                        </div>
                                        <div class="col-md-4 col-12 field">
                                            <?php $label = $model->getAttributeLabel('app_pinfl'); ?>
                                            <?= $form->field($model, 'app_pinfl', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => 14,
                                                'readonly' => false,
                                                'class' => 'field__input form-control only_number',
                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                    ['label' => $label]),
                                            ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="owner-info" class="row custom-row--sm mt-3">
                                <div class="col-12  owner-region-info">
                                    <div class="row custom-row--sm">
                                        <div class="col-md-6 col-12 ">
                                            <?php $label = $model->getAttributeLabel('region_id'); ?>
                                            <?= $form->field($model, "region_id", ['options' => ['class' => 'form-group']])->dropDownList(HandbookFondRegion::_getItemsListByInsParam(), [
                                                'multiple' => false,
                                                'readonly' => !($model->isNewRecord),
                                                'maximumSelectionLength' => 1,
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
                                                    'multiple' => false,
                                                    'readonly' => !($model->isNewRecord),
                                                    'id' => 'district_id',
                                                    'class' => 'field__input form-control',
                                                    'prompt' => Yii::t('policy', 'Выберите'),
                                                ],
                                                'select2Options' => ['hideSearch' => true],
                                                'pluginOptions' => [
                                                    'depends' => ['policyaccident-region_id'],
                                                    'url' => Url::to(['accident/get-handbook-district']),
                                                    'placeholder' => Yii::t('policy', 'Выберите'),
                                                ]
                                            ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-3">
                                <div id="owner-info" class="col-12">
                                    <div class="row">
                                        <div class="col-md-12 col-12">
                                            <div class="row">
                                                <div class="col-md-4 col-12">
                                                    <?php $label = $model->getAttributeLabel('app_phone'); ?>
                                                    <?= $form->field($model, 'app_phone', ['options' => ['class' => 'form-group']])->textInput([
                                                        'type' => 'tel',
                                                        'maxlength' => true,
                                                        'autocomplete' => 'off',
                                                        'class' => 'field__input field--mask form-control mask-phone',
                                                        'placeholder' => Yii::t('policy', '+998XX-XXX-XX-XX'),
                                                    ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                                    <div class="help-block-hint small d-none">
                                                        <small><i><?= Yii::t('policy', 'Iltimos mavjud telefon raqamni kiriting, chunki polis sotib olinganligi haqida sms shu raqamga jo`natiladi.') ?></i></small>
                                                    </div>
                                                </div>
                                                <div class="col-md-8 col-12 field">
                                                    <?php $label = $model->getAttributeLabel('app_address'); ?>
                                                    <?= $form->field($model, 'app_address', ['options' => ['class' => 'form-group']])->textInput([
                                                        'maxlength' => true,
                                                        'class' => 'field__input form-control',
                                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                                        'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                            ['label' => $label]),
                                                    ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="insured-person-block mt-3">
                                    <div class="row">
                                        <div class="col-12">
                                            <div class="bg-white rounded-4 p-3 border">
                                                <div class="row">
                                                    <div class="col-12 d-flex align-items-center">
                                                        <h6 class="me-1 d-none"><?= Yii::t('policy', 'Insured person is applicant') ?></h6>

                                                        <?= $form->field($model, 'insured_is_applicant')
                                                                ->checkbox([
                                                                        'id' => 'policyaccident-insured_is_applicant',
                                                                        'class' => 'on-change-insured-is-applicant accent-color',
                                                                ])
                                                                ->label(false)
                                                        ?>
                                                    </div>
                                                </div>

                                                <div id="insured-info-section" class="<?= $model->insured_is_applicant ? 'd-none' : '' ?>">
                                                    <h5 class="fw-bold mb-3"><?= Yii::t('policy', 'Insured person information'); ?></h5>
                                                    <div class="row">
                                                        <div class="col-md-6 col-12">
                                                            <?php $label = $model->getAttributeLabel('insured_birthday'); ?>
                                                            <?= $form->field($model, 'insured_birthday', ['options' => ['class' => 'form-group']])
                                                                ->textInput(['type' => 'text',
                                                                    'maxlength' => true,
                                                                    'autocomplete' => 'off',
                                                                    'class' => 'field__input form-control mask-birthday insured_birthday',
                                                                    'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                                                ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                                        </div>
                                                        <div class="col-md-6 col-12">
                                                            <div class="row">
                                                                <div class="col-md-5 col-3 series-two-things">
                                                                    <?php $label = $model->getAttributeLabel('insured_pass_sery'); ?>
                                                                    <?= $form->field($model, 'insured_pass_sery', ['options' => ['class' => 'form-group']])->textInput([
                                                                        'type' => 'text',
                                                                        'maxlength' => 2,
                                                                        'autocomplete' => 'off',
                                                                        'class' => 'field__input form-control',
                                                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                                                        'placeholder' => Yii::t('policy', 'AA'),
                                                                    ])->label($label, ['class' => 'control-label small label-color my-1 ms-2 overflow-visible visible ws-nowrap']) ?>
                                                                </div>
                                                                <div class="col-md-5 col-6 series-two-things-right-middle">
                                                                    <?php $label = $model->getAttributeLabel('insured_pass_num'); ?>
                                                                    <?= $form->field($model, 'insured_pass_num', ['options' => ['class' => 'form-group']])->textInput([
                                                                        'maxlength' => 7,
                                                                        'class' => 'field__input form-control only_number',
                                                                        'placeholder' => Yii::t('policy', '0000001'),
                                                                    ])->label($label, ['class' => 'control-label small label-color my-1 ms-2 overflow-visible visible ws-nowrap']) ?>
                                                                </div>
                                                                <div class="col-md-2 col-3 series-two-things-right-last-btn mt-3">
                                                                    <label class="invisible main-form-label">hide</label>
                                                                    <button type="button" id="check-insured"
                                                                            class="ms-auto check-button btn btn-primary d-flex align-items-center justify-content-center anketa__check check">
                                                                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                                                             xmlns="http://www.w3.org/2000/svg" class="check-icon">
                                                                            <path fill-rule="evenodd" clip-rule="evenodd"
                                                                                  d="M3.33366 9.16675C3.33366 5.94509 5.94533 3.33341 9.16699 3.33341C12.3887 3.33341 15.0003 5.94509 15.0003 9.16675C15.0003 10.7384 14.3788 12.1648 13.3682 13.2137C13.3396 13.2357 13.3122 13.2597 13.2861 13.2858C13.2599 13.312 13.2359 13.3394 13.214 13.3679C12.1651 14.3786 10.7386 15.0001 9.16699 15.0001C5.94533 15.0001 3.33366 12.3884 3.33366 9.16675ZM13.8484 15.0267C12.5653 16.053 10.9378 16.6667 9.16699 16.6667C5.02486 16.6667 1.66699 13.3089 1.66699 9.16675C1.66699 5.02461 5.02486 1.66675 9.16699 1.66675C13.3091 1.66675 16.667 5.02461 16.667 9.16675C16.667 10.9376 16.0533 12.5651 15.0269 13.8482L18.0896 16.9108C18.415 17.2363 18.415 17.7639 18.0896 18.0893C17.7641 18.4148 17.2365 18.4148 16.9111 18.0893L13.8484 15.0267Z"
                                                                                  fill="white"/>
                                                                        </svg>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="row custom-row--sm mt-3">
                                                        <div class="col-md-4 col-12 field">
                                                            <?php $label = $model->getAttributeLabel('insured_last_name'); ?>
                                                            <?= $form->field($model, 'insured_last_name', ['options' => ['class' => 'form-group']])->textInput([
                                                                'maxlength' => true,
                                                                'class' => 'field__input form-control latin_letters_no_number',
                                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                                    ['label' => $label]),
                                                            ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                                        </div>
                                                        <div class="col-md-4 col-12 field">
                                                            <?php $label = $model->getAttributeLabel('insured_first_name'); ?>
                                                            <?= $form->field($model, 'insured_first_name', ['options' => ['class' => 'form-group']])->textInput([
                                                                'maxlength' => true,
                                                                'class' => 'field__input form-control latin_letters_no_number',
                                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                                    ['label' => $label]),
                                                            ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                                        </div>
                                                        <div class="col-md-4 col-12 field">
                                                            <?php $label = $model->getAttributeLabel('insured_middle_name'); ?>
                                                            <?= $form->field($model, 'insured_middle_name', ['options' => ['class' => 'form-group']])->textInput([
                                                                'maxlength' => true,
                                                                'class' => 'field__input form-control latin_letters_no_number',
                                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                                    ['label' => $label]),
                                                            ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                                        </div>
                                                        <div class="col-md-4 col-12 field mt-3">
                                                            <?php $label = $model->getAttributeLabel('insured_pinfl'); ?>
                                                            <?= $form->field($model, 'insured_pinfl', ['options' => ['class' => 'form-group']])->textInput([
                                                                'maxlength' => 14,
                                                                'class' => 'field__input form-control only_number',
                                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                                    ['label' => $label]),
                                                            ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 mt-3">
                                    <div class="price-range-block row custom-row--sm">
                                        <?php $price_cur = $model->amount_uzs ?: 0 ?>
                                        <div class="col-12 ">
                                            <div class="field  modal__field mt-0 mb-0">
                                                <?php $label = $model->getAttributeLabel('amount_uzs'); ?>
                                                <div class="form-group ">
                                                    <?php $label = $model->getAttributeLabel('amount_uzs'); ?>
                                                    <label class="control-label small label-color my-1 ms-2"><?= $label ?></label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12 ">
                                            <div class="row">
                                                <div class="field col-md-6 col-12">
                                                    <div class="form-group">
                                                        <div class="d-flex justify-content-between">
                                                            <p id="min-range" align="left" class="control-label mb-0">
                                                                <?= number_format($minSumInsurance, 0, '.', ' ') ?>
                                                            </p>
                                                            <p id="max-range" align="right" class="control-label mb-0">
                                                                <?= number_format($maxSumInsurance, 0, '.', ' ') ?>
                                                            </p>
                                                        </div>
                                                        <input type="range" min="<?= $sliderMin ?>"
                                                               max="<?= $sliderMax ?>" step="1" id="price-range"
                                                               class="get-calc-ajax" value="<?= $sliderValue ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-6 col-12 mt-2">
                                                    <?php $label = $model->getAttributeLabel('amount_uzs'); ?>
                                                    <div class="form-group ">
                                                        <input type="text" id="range-input-price"
                                                               class="form-control field__input get-calc-ajax"
                                                               value="<?= number_format($price_cur, 0, '.', ' ') ?>">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <?php $label = $model->getAttributeLabel('amount_uzs'); ?>
                                        <?= Html::activeHiddenInput($model, 'amount_uzs', ['min' => 1, 'max' => 100, 'class' => 'form-control field__input get-calc-ajax', 'readonly' => true]) ?>
                                        <?= Html::activeHiddenInput($model, 'tariff_id') ?>

                                    </div>

                                    <div id="driver-info" class="">
                                        <div class="row mt-2 mb-3">
                                            <div class="col-sm-6 col-12">
                                                <?php $label = $model->getAttributeLabel('start_date'); ?>
                                                <?= $form->field($model, 'start_date', ['options' => ['class' => 'form-group']])
                                                    ->textInput(['type' => 'text',
                                                        'maxlength' => 10,
                                                        'autocomplete' => 'off',
                                                        'class' => 'field__input form-control mask-date',
                                                        'min' => date('Y-m-d'),
                                                        'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                                    ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
                                            </div>
                                            <div class="col-sm-6 col-12">
                                                <?php $label = $model->getAttributeLabel('end_date'); ?>
                                                <?= $form->field($model, 'end_date', ['options' => ['class' => 'form-group']])
                                                    ->textInput(['type' => 'text',
                                                        'maxlength' => 10,
                                                        'autocomplete' => 'off',
                                                        'readonly' => true,
                                                        'disabled' => true,
                                                        'class' => 'field__input  form-control mask-date disabled readonly',
                                                        'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                                    ])->label($label, ['class' => 'control-label small label-color my-1 ms-2']) ?>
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
        <div class="col-lg-4 col-12">
            <div class="calculator-card position-sticky d-flex flex-wrap justify-content-between bg-white rounded-4 px-3 py-3 flex-column mt-3 mt-lg-0">

<!--                <div class="overlay-right" style="display: none;">-->
<!--                    <div class="spinner"></div>-->
<!--                </div>-->
                <div class="main-title-sm text-uppercase mb-2 fs-5 fw-bold"><?= Yii::t('policy', 'Ҳисоблаш натижалари'); ?></div>

                <div class="contact-us-page__info">

                    <?php Pjax::begin(['id' => 'pjax_policy_osgo_calc_result', 'enablePushState' => false, 'scrollTo' => false]); ?>

                    <?php if (!empty($model->_tmp_message)) : ?>
                        <div class="alert-alert-warning">
                            <?= $model->_tmp_message ?>
                        </div>
                    <?php endif; ?>

                    <div class="calculator-card__item policy_price-block">
                        <div class="calculator-card__label fs-7 fw-normal text-muted">
                            <?= Yii::t('policy', 'Sug\'urta mukofoti'); ?>
                        </div>
                        <div class="calculator-card__value fs-8 fw-bold text-danger">
                            <span id="policy_price"><?= number_format($model->amount_uzs, 2, '.', ' ') ?> </span>
                            <span class="currency"><?= Yii::t('policy', 'сўм'); ?></span>
                        </div>
                    </div>

                    <div class="calculator-card__item">
                        <div class="calculator-card__label fs-7 fw-normal text-muted">
                            <?php echo Yii::t('policy', 'Суғурта суммаси'); ?>
                        </div>
                        <div class="calculator-card__value fs-8 fw-bold text-danger">
                            <span id="policy_gift_price">
                                <?php echo number_format($model->_ins_amount, 2, '.', ' ') ?></span>
                            <span class="currency">
                                <?php echo Yii::t('policy', 'сўм'); ?>
                            </span>
                        </div>
                    </div>

                    <?php Pjax::end(); ?>
                </div>
            </div>
        </div>
        <div class="col-12">

            <?php $submit_enbled = true; ?>
            <?php if ($submit_enbled): ?>
                <div id="submit-button" class="flex-column mt-3">

                    <div class="page-footer-button mt-2">
                        <?php
                        $label = $model->getAttributeLabel('offer');
                        $lang = _lang();
                        $offer_link = Url::to(['/rules/view', 'slug' => 'accident']);
                        $offer_label = Yii::t('policy', '«Пользовательского соглашения»');
                        $offer_label = '<a href="' . $offer_link . '" data-pjax="0" class="offer text-danger fw-bold" type="button" data-toggle="" data-target="#offerModal" target="_blank"><i>' . $offer_label . '</i></a>';
                        $label_complate = Yii::t('policy', '{label} {link}', ['label' => $label, 'link' => $offer_label]);
                        $template = '{input} {error}{hint}';
                        echo $form->field($model, 'offer', [
                            'template' => $template
                        ])->checkbox([
                            'label' => $label_complate,
                            'class' => 'accent-color fs-3',
                            'style' => 'accent-color: #dc3545;',
                        ])->label($label_complate);
                        ?>

                    </div>

                    <div class="contact-us-page__left">

                        <div class="">
                            <div class="page-footer-button">
                                <div class="form-group">
                                    <?php $btn_class = is_mobile_app() ? 'mb-0' : 'mb-5' ?>
                                    <?= Html::submitButton(Yii::t('policy', 'Перейти к просмотру'), ['class' => 'btn btn-success btn-xs s-custom-btn s-custom-primary s-custom-btn--icon mt-3 btn btn-success submitForm ' . $btn_class, 'data-pjax' => false, 'disabled' => true]) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="contact-us-page__right right-calc-block ml-2">
                    </div>
                </div>
            <?php endif; ?>

            <?php
            echo Html::activeHiddenInput($model, "app_pinfl");
            ?>

            <input type="hidden" id="url_post_price_calc" value="<?= Url::to(['accident/calculate-price']) ?>">
            <input type="hidden" id="url_post_tech_pass_data" value="<?= Url::to(['accident/get-tech-pass-data']) ?>">
            <input type="hidden" id="url_post_pass_birthday"
                   value="<?= Url::to(['accident/get-pass-birthday-data']) ?>">
            <?php ActiveForm::end(); ?>

        </div>

    </div>

<?php
$labelDriver = '';
$tariffsJson = json_encode($tariffs);
$jsPjax = <<<JS

    var ceil_val = 5000; 
    var tariffs = $tariffsJson;
        
    $(function() {
          
        var slider = document.getElementById("price-range");
        var output = document.getElementById("policyaccident-amount_uzs");
        var output_top = document.getElementById("policy_price");
        var output_range_input = document.getElementById("range-input-price");
        
        let index = parseInt(slider.value);
        if (tariffs && tariffs.length > 0 && tariffs[index]) {
            let price = tariffs[index].insurance_premium;
            output.value = price;
            output_range_input.value = price.toLocaleString('fr');
            $('#policy_price').text(price.toLocaleString('fr'));
            updateLiability(price);
        } else {
            slider.value = ceil_custom(slider.value,ceil_val);
            output.value = slider.value;
            let price = parseInt(slider.value);
            output_range_input.value = price.toLocaleString('fr');
            $('#policy_price').text(price.toLocaleString('fr'));
            updateLiability(price);
        }
        
        function updateLiability(premium) {
            if (tariffs && tariffs.length > 0) {
                let tariff = tariffs.find(t => t.insurance_premium == premium);
                if (tariff) {
                    $('#policy_gift_price').text(parseInt(tariff.insurance_otv).toLocaleString('fr'));
                    $('#policyaccident-tariff_id').val(tariff.id);
                }
            }
        }
        
        slider.oninput = function() {
            if (tariffs && tariffs.length > 0) {
                let index = parseInt(this.value);
                let tariff = tariffs[index];
                if (tariff) {
                    let price = tariff.insurance_premium;
                    output.value = price;
                    output_range_input.value = price.toLocaleString('fr');
                    $('#policy_price').text(price.toLocaleString('fr'));
                    updateLiability(price);
                }
            } else {
                this.value = ceil_custom(this.value,ceil_val);
                output.value = this.value;
                let price = parseInt(this.value);
                output_range_input.value = price.toLocaleString('fr');
                $('#policy_price').text(price.toLocaleString('fr'));
                updateLiability(price);
            }
        }
      
        $(document).on('change', '#range-input-price', function (){
            let e = $(this).val();
            e = e.replaceAll(" ","").replaceAll(" ","");
            let price = parseInt(e);

            if (tariffs && tariffs.length > 0) {
                // Find the closest tariff
                let closestIndex = 0;
                let minDiff = Infinity;
                tariffs.forEach((t, i) => {
                    let diff = Math.abs(t.insurance_premium - price);
                    if (diff < minDiff) {
                        minDiff = diff;
                        closestIndex = i;
                    }
                });

                let finalTariff = tariffs[closestIndex];
                let finalPrice = finalTariff.insurance_premium;

                slider.value = closestIndex;
                output.value = finalPrice;
                output_range_input.value = finalPrice.toLocaleString('fr');
                $('#policy_price').text(finalPrice.toLocaleString('fr'));
                updateLiability(finalPrice);
            } else {
                price = ceil_custom(price,ceil_val);
                var a = $('#price-range');
                let min = parseInt(a.attr('min'));
                let max = parseInt(a.attr('max'));
                
                if (price<min) {
                    price = min;
                }
                if (price>max) {
                    price = max;
                }
                slider.value = price;
                output.value = price;
                output_range_input.value = price.toLocaleString('fr');
                $('#policy_price').text(price.toLocaleString('fr'));
                updateLiability(price);
            }
        })
            
    })
JS;

$this->registerJs($jsPjax);
?>
<?php //Pjax::end(); ?>

<?php

$get_tech_pass_data = Url::to(['accident/get-tech-pass-data']);
$get_driver_summary = Url::to(['accident/get-driver-summary']);
$get_pass_birthday = Url::to(['accident/get-pass-birthday-data']);
$get_pass_pinfl = Url::to(['accident/get-pass-pinf-data']);
$JS = <<<JS
$(function() {
        
        // $.pjax.defaults.scrollTo = false;
        function checkAgree() {
          if ($('#policyaccident-offer').prop('checked')) {
              $('.submitForm').removeAttr('disabled')
              return true;
          } else {
              $('.submitForm').attr('disabled',true)
              return false;
          }
        }
        
        checkAgree();
        
        jQuery(document).on('change', '#policyaccident-offer', function (event) {
           if ($(this).prop('checked')) {
              $('.submitForm').removeAttr('disabled')
          } else {
              $('.submitForm').attr('disabled',true)
          }
        });
         jQuery(document).on('change', '#policyaccident-insured_is_applicant', function (event) {
           if ($(this).prop('checked')) {
              $('#insured-info-section').addClass('d-none');
          } else {
              $('#insured-info-section').removeClass('d-none');
          }
        });

        jQuery(document).on('click', '#check-insured', function (event) {
            var birthday = $('.insured_birthday').val();
            var pass_series = $('#policyaccident-insured_pass_sery').val();
            var pass_number = $('#policyaccident-insured_pass_num').val();
            var url = $('#url_post_pass_birthday').val();

            if (birthday && pass_series && pass_number) {
                 $.ajax({
                    url: url,
                    type: 'POST',
                    data: {birthday: birthday, pass_series: pass_series, pass_number: pass_number},
                    success: function (data) {
                        if (data && !data.ERROR) {
                            $('#policyaccident-insured_first_name').val(data.FIRST_NAME);
                            $('#policyaccident-insured_last_name').val(data.LAST_NAME);
                            $('#policyaccident-insured_middle_name').val(data.MIDDLE_NAME);
                            $('#policyaccident-insured_pinfl').val(data.PINFL);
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
$this->registerJs($JS);
?>