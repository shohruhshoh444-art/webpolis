<?php

use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\PolicyOsgoDriver;
use wbraganca\dynamicform\DynamicFormWidget;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyOsgo */
/* @var $modelDrivers backend\modules\policy\models\PolicyOsgoDriver[] */
/* @var $form yii\widgets\ActiveForm */

$insurance_sum_coverage_health = PolicyOsgo::INSURANCE_SUM_COVERAGE_HEALTH;
$insurance_sum_coverage_property = PolicyOsgo::INSURANCE_SUM_COVERAGE_PROPERTY;

$model->_ins_amount = PolicyOsgo::getCurrentInsuranceSum();
$model->_ins_docs_amount = PolicyOsgo::INSURANCE_DOCS_SUM;

?>

<?php $form = ActiveForm::begin([
    'id' => 'policy-osgo-form',
    'enableClientValidation' => true,
    'options' => [
        'data-pjax' => false,
        'class' => 'v-form',
    ]
]); ?>

<?php if (is_mobile_app()): ?>
    <div class="help-block-hint fs-1-self fw-900 text-center my-3 primary-title-color"><?= $this->title ?></div>
<?php endif; ?>

<div class="row mb-3">
    <div class="col-lg-8 col-12">
        <div class="calculator-group container">
            <div class="row py-2 my-1">
                <div class="col-12">
                    <div class="row">
                        <div class="col-sm-4 col-12 px-0Mb ps-sm-0">
                            <?php
                            // Hidden fields
                            if (!$model->isNewRecord) {
                                echo Html::activeHiddenInput($model, "id");
                            }
                            echo Html::activeHiddenInput($model, "driver_limit_id");
                            echo Html::activeHiddenInput($model, "company_id");
                            echo Html::activeHiddenInput($model, "region_id");
                            echo Html::activeHiddenInput($model, "amount_uzs");
                            echo Html::activeHiddenInput($model, "vehicle_type_id");
                            echo Html::hiddenInput('PolicyOsgo[vehicle_type_id]', $model->vehicle_type_id, ['id' => 'vehicle_type_id']);

                            echo Html::hiddenInput('vehicle_gov_number', $model->vehicle_gov_number, ['id' => 'policyosgo-vehicle_gov_number']);
                            echo Html::hiddenInput('owner_fy', $model->owner_fy, ['id' => 'owner_fy']);
                            ?>
                        </div>
                    </div>

                    <!-- Tech Passport Section -->
                    <div class="row">
                        <div id="tech-passport-info" class="col-12">
                            <div class="row bg-white py-4 px-1 rounded-4 mb-3">
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <h5 class="form-section-title mb-0 text-bold">
                                            <?= Yii::t('policy', 'Texnik pasport ma\'lumotlari') ?>
                                        </h5>
                                    </div>
                                </div>

                                <div class="col-md-4 col-12">
                                    <?php $label = $model->getAttributeLabel('vehicle_gov_number'); ?>
                                    <?= $form->field($model, 'vehicle_gov_number', ['options' => ['class' => 'form-group']])->textInput([
                                        'maxlength' => true,
                                        'readonly' => !empty($model->vehicle_gov_number),
                                        'class' => 'field__input form-control',
                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                        'placeholder' => Yii::t('policy', '01X111XX'),
                                    ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                                </div>

                                <div class="col-md-8 col-12">
                                    <div class="row">
                                        <div class="col-5">
                                            <?php $label = Yii::t('policy', 'Texnik pasport seriyasi va raqami'); ?>
                                            <?= $form->field($model, 'tech_pass_series', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => 3,
                                                'class' => 'field__input form-control latin_letters_no_number',
                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                'placeholder' => Yii::t('policy', 'AAF'),
                                            ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                                        </div>
                                        <div class="col-7">
                                            <?php $label = $model->getAttributeLabel('tech_pass_number'); ?>
                                            <?= $form->field($model, 'tech_pass_number', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => 7,
                                                'type' => 'number',
                                                'class' => 'field__input form-control only_number',
                                                'placeholder' => Yii::t('policy', '1234567'),
                                            ])->label('label', ['class' => 'control-label invisible small label-color my-1 ms-2']) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Owner Section -->
                    <div class="row">
                        <div id="owner-info" class="col-12">
                            <div class="row bg-white py-4 px-1 rounded-4 mb-3">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <h5 class="form-section-title mb-0 text-bold">
                                            <?= Yii::t('policy', 'Данные собственника транспортного средства') ?>
                                        </h5>
                                    </div>
                                    <div class="col-md-6 pb-3 d-flex justify-content-end align-items-end">
                                        <a href="https://imei.customs.uz/form-tpo" class="link-primary text-center" target="_blank">
                                            <?= Yii::t('policy', 'JSHSHIR orqali pasport malumotlarini qidirish') ?>
                                        </a>
                                    </div>
                                </div>

                                <!-- Owner PINFL Block (for FIZ) -->
                                <div class="col-md-12 col-12 pinfl-block <?= ($model->owner_fy == PolicyOsgo::LEGAL_TYPE_YUR) ? 'd-none' : '' ?> mb-4">
                                    <div class="row g-3">
                                        <!-- Passport/ID qismi -->
                                        <div class="col-md-6 col-12">
                                            <label class="form-label small fw-bold text-secondary ms-2 mb-1">
                                                <?= Yii::t('policy', 'Owner Passport/ID sery number'); ?>
                                            </label>

                                            <div class="input-group custom-input-group shadow-sm rounded-3 overflow-hidden">
                                                <!-- Seriya -->
                                                <div style="width: 35%;">
                                                    <?= $form->field($model, 'owner_pass_sery', ['template' => '{input}{error}', 'options' => ['class' => 'm-0']])->textInput([
                                                        'maxlength' => 2,
                                                        'class' => 'form-control border-0 border-end py-2 text-center fw-bold latin_letters_and_number',
                                                        'style' => 'background: #f8f9fa;',
                                                        'placeholder' => 'AA',
                                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                                    ]) ?>
                                                </div>
                                                <!-- Raqam -->
                                                <div style="width: 65%;">
                                                    <?= $form->field($model, 'owner_pass_num', ['template' => '{input}{error}', 'options' => ['class' => 'm-0']])->textInput([
                                                        'maxlength' => 7,
                                                        'type' => 'number',
                                                        'class' => 'form-control border-0 py-2 only_number',
                                                        'placeholder' => '1234567',
                                                    ]) ?>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Tug'ilgan sana qismi -->
                                        <div class="col-md-6 col-12">
                                            <?php $label = $model->getAttributeLabel('owner_birthday'); ?>
                                            <label class="form-label small fw-bold text-secondary ms-2 mb-1"><?= $label ?></label>

                                            <div class="input-group shadow-sm rounded-3 overflow-hidden">
                                                <span class="input-group-text border-0 bg-white pe-0">
                                                    <i class="bi bi-calendar3 text-muted"></i>
                                                </span>
                                                <?= $form->field($model, 'owner_birthday', ['template' => '{input}{error}', 'options' => ['class' => 'm-0 flex-grow-1']])
                                                    ->textInput([
                                                        'class' => 'form-control border-0 py-2 mask-birthday app_birthday',
                                                        'placeholder' => 'dd.mm.yyyy'
                                                    ]) ?>
                                            </div>
                                        </div>

                                    </div>
                                </div>

                                <style>
                                    /* Chiroyli ko'rinish uchun qo'shimcha CSS */
                                    .custom-input-group .form-control:focus {
                                        box-shadow: none;
                                        background-color: #fff !important;
                                        z-index: 3;
                                    }

                                    .input-group:focus-within {
                                        ring: 2px solid #0d6efd;
                                        /* Fokus bo'lganda ko'k hoshiya */
                                        outline: 1px solid #0d6efd;
                                    }

                                    .form-control::placeholder {
                                        color: #adb5bd;
                                        font-weight: normal;
                                    }
                                </style>


                                <!-- Owner INN Block (for YUR) -->
                                <div class="col-md-12 col-12 inn-block <?= ($model->owner_fy == PolicyOsgo::LEGAL_TYPE_FIZ || !empty($model->owner_pinfl)) ? 'd-none' : '' ?> mb-4">
                                    <div class="row">
                                        <div class="col-md-6 col-12">
                                            <?php $label = $model->getAttributeLabel('owner_inn'); ?>
                                            <label class="form-label small fw-bold text-secondary ms-2 mb-1">
                                                <i class="bi bi-building me-1"></i> <?= $label ?>
                                            </label>

                                            <div class="input-group shadow-sm rounded-3 overflow-hidden">
                                                <span class="input-group-text border-0 bg-white pe-0">
                                                    <span class="text-muted small fw-bold">№</span>
                                                </span>
                                                <?= $form->field($model, 'owner_inn', [
                                                    'template' => '{input}{error}',
                                                    'options' => ['class' => 'm-0 flex-grow-1']
                                                ])->textInput([
                                                    'type' => 'text',
                                                    'maxlength' => 9,
                                                    'autocomplete' => 'off',
                                                    'class' => 'form-control border-0 py-2 only_number',
                                                    'placeholder' => '123456789',
                                                    'style' => 'letter-spacing: 2px; font-weight: 500;'
                                                ]) ?>
                                            </div>
                                            <div class="form-text ms-2 small text-muted">
                                                <?= Yii::t('policy', 'Yuridik shaxsning 9 xonali INN raqamini kiriting'); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Phone -->
                                <div class="col-md-12 col-12">
                                    <div class="row">
                                        <div class="col-md-6 col-12">
                                            <?php $label = $model->getAttributeLabel('app_phone'); ?>
                                            <?= $form->field($model, 'app_phone', ['options' => ['class' => 'form-group']])->textInput([
                                                'type' => 'tel',
                                                'value' => $model->isNewRecord ? (Yii::$app->user->identity->phone ?? '+998') : '+998',
                                                'maxlength' => true,
                                                'class' => 'field__input field--mask form-control mask-phone',
                                                'placeholder' => Yii::t('policy', '+998XX-XXX-XX-XX'),
                                            ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>

                                        </div>
                                    </div>
                                </div>
                                <?php if (!empty($model->company_id) && is_array($model->_getPeriodListByCompany($model->company_id)) && count($model->_getPeriodListByCompany($model->company_id)) > 1): ?>
                                    <?php //if (!empty($model->company_id) && is_countable($model->_getPeriodListByCompany($model->company_id)) && count($model->_getPeriodListByCompany($model->company_id)) > 1):  
                                    ?>
                                    <div class="col-md-12 col-12">
                                        <div class="row">
                                            <div class="col-12 mt-2">
                                                <?php $label = $model->getAttributeLabel('period_id'); ?>
                                                <?= $form->field($model, 'period_id')->radioList($model->_getPeriodListByCompany($model->company_id), [
                                                    'class' => 'field__input form-control  get-calc-ajax',
                                                    'item' => function ($index, $label, $name, $checked, $value) {
                                                        $checked = $checked ? 'checked' : '';
                                                        return "<label class='checkbox ms-1'><input type='radio' {$checked} name='{$name}' value='{$value}'><i class='ml-05'></i>{$label}</label>";
                                                    }
                                                ]) ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Owner is Applicant Checkbox -->
                            <div class="row">
                                <div class="col-md-12 col-12 owner-is-app rounded-4 bg-white py-3 px-3 mb-3 <?= ($model->owner_fy == PolicyOsgo::LEGAL_TYPE_YUR) ? 'd-none' : '' ?>">
                                    <div class="row">
                                        <div class="col-md-6 col-12">
                                            <div class="page-footer-button">
                                                <?php
                                                $label = $model->getAttributeLabel('owner_is_applicant');
                                                $template = '{input}{error}{hint}';
                                                echo $form->field($model, 'owner_is_applicant', [
                                                    'template' => $template
                                                ])->checkbox([
                                                    'class' => 'on-change-insurer-short accent-color',
                                                ])->label(false);
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Applicant Section (shown when owner is not applicant) -->
                    <div id="applicant-info" class="bg-white mb-3 px-3 rounded-4 py-3 row row-gap-1 <?= ($model->owner_is_applicant) ? 'd-none' : ''; ?>">
                        <p class="contact-us-page__label text-bold"><?= Yii::t('policy', 'Applicant information') ?></p>

                        <div class="col-md-6 col-12">
                            <div class="row align-start justify-space-between">
                                <div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 col-4 series-two-things">
                                    <?php $label = Yii::t('policy', 'Applicant passport/ID sery number'); ?>
                                    <?= $form->field($model, 'app_pass_sery', ['options' => ['class' => 'form-group']])->textInput([
                                        'type' => 'text',
                                        'maxlength' => 2,
                                        'autocomplete' => 'off',
                                        'class' => 'field__input form-control latin_letters_no_number',
                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                        'placeholder' => Yii::t('policy', 'AA'),
                                    ])->label($label, ['class' => 'control-label d-block w-100 overflow-visible visible ws-nowrap mb-1-custom small label-color my-1 ms-2']) ?>
                                </div>
                                <div class="col-xl-8 col-lg-8 col-md-8 col-sm-8 col-8 series-two-things-right-auto">
                                    <?php $label = $model->getAttributeLabel('app_pass_num'); ?>
                                    <?= $form->field($model, 'app_pass_num', ['options' => ['class' => 'form-group']])->textInput([
                                        'maxlength' => 7,
                                        'type' => 'number',
                                        'class' => 'field__input form-control only_number',
                                        'placeholder' => Yii::t('policy', '0000001'),
                                    ])->label('label', ['class' => 'control-label invisible small label-color my-1 ms-2']) ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-12">
                            <?php $label = $model->getAttributeLabel('app_birthday'); ?>
                            <?= $form->field($model, 'app_birthday', ['options' => ['class' => 'form-group']])
                                ->textInput([
                                    'type' => 'text',
                                    'maxlength' => true,
                                    'autocomplete' => 'off',
                                    'class' => 'field__input form-control mask-birthday app_birthday',
                                    'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                        </div>
                    </div>

                    <!-- Drivers Section (simplified - only PINFL and passport) -->
                    <?php if ($model->driver_limit_id == PolicyOsgo::DRIVER_LIMITED): ?>

                        <div class="row owner_is_driver-block <?php echo ($model->driver_limit_id == PolicyOsgo::DRIVER_LIMITED && $model->owner_fy != PolicyOsgo::LEGAL_TYPE_YUR) ? '' : 'd-none' ?>">
                            <div class="mb-0 px-0">
                                <div class="page-footer-button bg-white py-3 px-3 rounded-4">
                                    <?php
                                    $label = $model->getAttributeLabel('owner_is_driver');
                                    $template = '{input}{error}{hint}';
                                    echo $form->field($model, 'owner_is_driver', [
                                        'template' => $template
                                    ])->checkbox([
                                        'class' => 'on-change-owner_is_driver accent-color',
                                    ])->label(false);
                                    ?>
                                </div>
                            </div>
                        </div>

                        <div id="drivers-info" class="row mb-3">
                            <?php DynamicFormWidget::begin([
                                'widgetContainer' => 'dynamicform_wrapper_driver',
                                'widgetBody' => '.container-items-driver',
                                'widgetItem' => '.item-driver',
                                'limit' => PolicyOsgo::MAX_DRIVER_LIMIT,
                                'min' => 1,
                                'insertButton' => '.add-item-driver',
                                'deleteButton' => '.remove-item-driver',
                                'model' => $modelDrivers[0],
                                'formId' => 'policy-osgo-form',
                                'formFields' => [
                                    'birthday',
                                    'pass_sery',
                                    'pass_num',
                                    'relationship_id',
                                    'driver_limit',
                                ],
                            ]); ?>

                            <div class="container-items-driver">
                                <?php foreach ($modelDrivers as $i => $modelItem): ?>
                                    <div class="item-driver panel panel-default bg-white rounded-4 py-4 px-3 my-3" data-index="<?= $i ?>">
                                        <div class="panel-heading position-relative my-2">
                                            <h5 class="panel-title pull-left panel-title-driver contact-us-page__label text-bold">
                                                <?= Yii::t('policy', 'Водитель: <span class="index">{0}</span>', [$i + 1]) ?>
                                            </h5>
                                            <div class="pull-right page-footer-button">
                                                <button type="button"
                                                    class="remove-item-driver btn btn-danger border-0 text-white btn-xs d-flex align-items-center justify-content-center"
                                                    title="<?= Yii::t('policy', 'Delete') ?>">
                                                    <i class='bx bx-minus bx-sm'></i>
                                                </button>
                                            </div>
                                            <div class="clearfix"></div>
                                        </div>
                                        <div class="panel-body">
                                            <?php
                                            if (!$modelItem->isNewRecord) {
                                                echo Html::activeHiddenInput($modelItem, "[{$i}]id");
                                            }
                                            echo Html::activeHiddenInput($modelItem, "[{$i}]driver_limit");
                                            ?>
                                            <div class="row">
                                                <div class="col-md-6 col-12">
                                                    <div class="row align-items-start justify-content-between">
                                                        <div class="col-xl-4 col-md-4 col-4 series-two-things">
                                                            <?php $label = Yii::t('policy', 'Passport/ID sery number'); ?>
                                                            <?= $form->field($modelItem, "[{$i}]pass_sery", ['options' => ['class' => 'form-group']])->textInput([
                                                                'type' => 'text',
                                                                'maxlength' => 2,
                                                                'autocomplete' => 'off',
                                                                'class' => 'field__input form-control latin_letters_no_number',
                                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                                'placeholder' => Yii::t('policy', 'AA'),
                                                            ])->label($label, ['class' => 'control-label d-block w-100 overflow-visible visible ws-nowrap mb-1-custom small label-color my-1 ms-2']) ?>
                                                        </div>
                                                        <div class="col-xl-8 col-md-8 col-8 series-seven-numbers">
                                                            <?php $label = $modelItem->getAttributeLabel('pass_num'); ?>
                                                            <?= $form->field($modelItem, "[{$i}]pass_num", ['options' => ['class' => 'form-group']])->textInput([
                                                                'type' => 'number',
                                                                'maxlength' => 7,
                                                                'autocomplete' => 'off',
                                                                'class' => 'field__input form-control only_number',
                                                                'placeholder' => Yii::t('policy', '0000001'),
                                                            ])->label('label', ['class' => 'control-label invisible small label-color my-1 ms-2']) ?>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-md-6 col-12">
                                                    <?php $label = $modelItem->getAttributeLabel('birthday'); ?>
                                                    <?= $form->field($modelItem, "[{$i}]birthday", ['options' => ['class' => 'form-group']])
                                                        ->textInput([
                                                            'type' => 'text',
                                                            'maxlength' => true,
                                                            'autocomplete' => 'off',
                                                            'class' => 'field__input form-control mask-birthday driver_birthday',
                                                            'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                                        ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                                </div>
                                                <div class="col-12 mt-3 mb-2">
                                                    <label class="checkbox d-inline-flex align-items-center mb-0 cursor-pointer">
                                                        <input type="checkbox" class="toggle-license-checkbox">
                                                        <i class="ml-05"></i>
                                                        <span class="text-danger text-decoration-underline ms-2"><?= Yii::t('policy', 'Haydovchilik guvohnomasini to\'ldirish (majburiy emas)') ?></span>
                                                    </label>
                                                </div>
                                                <div class="row driver-license-info license-block d-none">
                                                    <div class="col-lg-7 col-12 field">
                                                        <?php $label = $modelItem->getAttributeLabel('license_issue_date'); ?>
                                                        <?= $form->field($modelItem, "[{$i}]license_issue_date", ['options' => ['class' => 'form-group']])
                                                            ->textInput([
                                                                'type' => 'text',
                                                                'maxlength' => true,
                                                                'readonly' => !empty($modelItem->license_issue_date),
                                                                'autocomplete' => 'off',
                                                                'class' => 'field__input form-control mask-birthday license_issue_date',
                                                                'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                                            ])->label($label, ['class' => 'control-label small label-color my-1 ms-2 ']) ?>
                                                    </div>
                                                    <div class="col-lg-5 col-12 field">
                                                        <div class="row series-number-row-without-btn justify-space-between align-start">
                                                            <div class="col-4 series-two-things">
                                                                <?php $label = $modelItem->getAttributeLabel('license_series'); ?>
                                                                <?= $form->field($modelItem, "[{$i}]license_series", ['options' => ['class' => 'form-group']])->textInput([
                                                                    'type' => 'text',
                                                                    'maxlength' => 3,
                                                                    'readonly' => !empty($modelItem->license_series),
                                                                    'autocomplete' => 'off',
                                                                    'class' => 'field__input form-control latin_letters_no_number ',
                                                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                                                    'placeholder' => Yii::t('policy', 'AF'),
                                                                ])->label($label, ['class' => 'control-label d-block w-100 overflow-visible visible ws-nowrap mb-1-custom small label-color my-1 ms-2 ']) ?>
                                                            </div>
                                                            <div class="col-8 series-two-things-right-auto field">
                                                                <?php $label = $modelItem->getAttributeLabel('license_number'); ?>
                                                                <?= $form->field($modelItem, "[{$i}]license_number", ['options' => ['class' => 'form-group']])->textInput([
                                                                    'maxlength' => 7,
                                                                    'readonly' => !empty($modelItem->license_number),
                                                                    'autocomplete' => 'off',
                                                                    'type' => 'number',
                                                                    'class' => 'field__input form-control only_number',
                                                                    'placeholder' => Yii::t('policy', '0000001'),
                                                                ])->label('label', ['class' => 'control-label invisible small label-color my-1 ms-2 ']) ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row driver-license-info relationship-block  <?= ($i == 0 && $model->owner_is_driver) ? '' : ''; ?>">
                                                <div class="col-12 field">
                                                    <?php $label = $modelItem->getAttributeLabel('relationship_id'); ?>
                                                    <?= $form->field($modelItem, "[{$i}]relationship_id", ['options' => ['class' => 'form-group']])->dropDownList(PolicyOsgoDriver::_getRelationList(), [
                                                        'multiple' => false,
                                                        'maximumSelectionLength' => 1,
                                                        'class' => 'field__input form-control',
                                                        'prompt' => Yii::t(
                                                            'policy',
                                                            'Выберите',
                                                            ['label' => $label]
                                                        ),
                                                    ])->label(Html::encode($label), ['class' => 'control-label small label-color my-1 ms-2 ']) ?>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="pull-right- page-footer-button mb-3">
                                <button type="button"
                                    class="add-item-driver btn text-white py-2 px-3"
                                    style="background-color: rgba(182, 55, 52, 1); border-color: rgba(182, 55, 52, 1)">
                                    <?= Yii::t('policy', 'Добавить водителя') ?>
                                </button>
                            </div>
                            <?php DynamicFormWidget::end(); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Period Section -->
                    <div class="row mb-3 bg-white rounded-4 mt-2 py-3 px-3" id="period-info">
                        <div class="col-sm-6 col-12">
                            <?php $label = $model->getAttributeLabel('start_date'); ?>
                            <?= $form->field($model, 'start_date', ['options' => ['class' => 'form-group']])
                                ->textInput([
                                    'type' => 'text',
                                    'maxlength' => 10,
                                    'autocomplete' => 'off',
                                    'class' => 'field__input form-control mask-date',
                                    'min' => date('Y-m-d'),
                                    'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                        </div>
                        <div class="col-sm-6 col-12">
                            <?php $label = $model->getAttributeLabel('end_date'); ?>
                            <?= $form->field($model, 'end_date', ['options' => ['class' => 'form-group']])
                                ->textInput([
                                    'type' => 'text',
                                    'maxlength' => 10,
                                    'autocomplete' => 'off',
                                    'readonly' => true,
                                    'disabled' => true,
                                    'class' => 'field__input form-control mask-date disabled readonly',
                                    'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-8 col-12 order-3">
        <div id="submit-button" class="flex-row mt-3">
            <div class="contact-us-page__left">
                <div class="">
                    <div class="page-footer-button">
                        <div class="form-group m-top d-flex justify-content-start">
                            <?= Html::submitButton(Yii::t('policy', 'Перейти к просмотру'), ['class' => 'text-white fs-7 btn rounded-3 py-2 px-3 submitForm w-100Mb', 'style' => 'background: rgba(182, 55, 52, 1); border-color: rgba(182, 55, 52, 1);']) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <input type="hidden" id="url_post_price_calc" value="<?= Url::to(['osgo/calculate-price']) ?>">
        <input type="hidden" id="url_post_tech_pass_data" value="<?= Url::to(['osgo/get-tech-pass-data']) ?>">
        <input type="hidden" id="url_post_pass_birthday" value="<?= Url::to(['osgo/get-pass-birthday-data']) ?>">
        <input type="hidden" id="url_post_pass_pinfl" value="<?= Url::to(['osgo/get-pass-pinfl-data']) ?>">
        <input type="hidden" id="url_post_pass_pinfl" value="<?= Url::to(['osgo/get-pass-pinfl-data']) ?>">
        <?= Html::hiddenInput('url_post_check_vehicle', Url::to(['/policy/osgo/check-vehicle']), ['id' => 'url_post_check_vehicle']) ?>

        <input type="hidden" id="url_get_owner_inn" value="/policy/osgo/get-owner-inn-data">
        <input type="hidden" id="label_driver" value="<?= ($model->driver_limit_id == PolicyOsgo::DRIVER_LIMITED) ? Yii::t('policy', 'Водитель') : Yii::t('policy', 'Родственник'); ?>">
        <input type="hidden" id="label_add_driver_0" value="<?= Yii::t('policy', 'Добавить родственник'); ?>">
        <input type="hidden" id="label_add_driver_1" value="<?= Yii::t('policy', 'Добавить водитель'); ?>">
        <?php ActiveForm::end(); ?>
    </div>
    <div class="col-lg-4 col-12 order-2">
        <div class="calculator-card shadow-sm border-0 rounded-4 overflow-hidden bg-white sticky-top" style="top: 20px;">
            <div class="p-4">
                <?php Pjax::begin(['id' => 'pjax_policy_osgo_calc_result', 'enablePushState' => false]); ?>

                <!-- Transport ma'lumotlari -->
                <div class="mb-4">
                    <h4 class="h6 text-uppercase fw-bold text-secondary border-bottom pb-2 mb-3">
                        <i class="bi bi-car-front me-2"></i><?= Yii::t('policy', 'Transport vositasi'); ?>
                    </h4>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small"><?= Yii::t('policy', 'Davlat raqami') ?>:</span>
                        <span class="fw-bold"><?= $model->vehicle_gov_number ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small"><?= Yii::t('policy', 'Modeli') ?>:</span>
                        <span class="fw-bold"><?= $model->vehicle_model_name ?: '—' ?></span>
                    </div>
                </div>

                <!-- Sug'urta kompaniyasi -->
                <div class="mb-4">
                    <h4 class="h6 text-uppercase fw-bold text-secondary border-bottom pb-2 mb-3">
                        <i class="bi bi-shield-check me-2"></i><?= Yii::t('policy', 'Sug`urta shartlari'); ?>
                    </h4>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small"><?= Yii::t('policy', 'Kompaniya') ?>:</span>
                        <span class="fw-bold text-primary"><?= $model->company->name ?? '—' ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small"><?= Yii::t('policy', 'Muddati') ?>:</span>
                        <span class="badge bg-light text-dark fw-normal"><?= $model->_getPeriodList($model->period_id) ?></span>
                    </div>
                </div>

                <!-- Narxlar bloki (Eng muhim qism) -->
                <div class="bg-light rounded-3 p-3 border-start border-4 border-danger">
                    <div class="mb-2">
                        <div class="text-muted small mb-1"><?= Yii::t('policy', 'Sug`urta summasi'); ?>:</div>
                        <div class="h5 mb-0 fw-bold"><?= number_format($model->_ins_amount, 0, '.', ' ') ?> <small>so'm</small></div>
                    </div>
                    <hr class="my-2 opacity-10">
                    <div>
                        <div class="text-danger fw-bold small mb-1"><?= Yii::t('policy', 'Polis narxi'); ?>:</div>
                        <div class="h3 mb-0 fw-bolder text-danger">
                            <?= number_format($model->amount_uzs, 0, '.', ' ') ?>
                            <span class="fs-6 fw-normal">so'm</span>
                        </div>
                    </div>
                </div>

                <?php Pjax::end(); ?>
            </div>
        </div>
    </div>

</div>

<?php
// JavaScript for toggling applicant section
$jsShortForm = <<<JS
$(function() {
    // Toggle applicant section based on checkbox
    $('.on-change-insurer-short').on('change', function() {
        if ($(this).is(':checked')) {
            $('#applicant-info').addClass('d-none');
        } else {
            $('#applicant-info').removeClass('d-none');
        }
    });

    $(document).on('change', '.toggle-license-checkbox', function(e) {
        var \$item = $(this).closest('.item-driver');
        if ($(this).is(':checked')) {
            \$item.find('.license-block').removeClass('d-none');
        } else {
            \$item.find('.license-block').addClass('d-none');
        }
    });

    // Phone validation
    function validatePhone(\$input) {
        var phone = \$input.val();
        var cleanPhone = phone.replace(/[^0-9]/g, '');
        var \$errorDiv = \$input.closest('.form-group').find('.help-block');
        var \$formGroup = \$input.closest('.form-group');

        if (cleanPhone.length >= 12 && cleanPhone.substring(0, 3) === '998') {
            var phoneNumber = cleanPhone.substring(3);

            if (/^(\d)\\1{8}$/.test(phoneNumber)) {
                \$errorDiv.text('Телефон рақамида барча рақамлар бир хил бўлиши мумкин эмас').show();
                \$formGroup.addClass('has-error');
                return false;
            }
        }

        \$errorDiv.hide();
        \$formGroup.removeClass('has-error');
        return true;
    }

    $('#policyosgo-app_phone').on('input focus blur', function() {
        validatePhone($(this));
    });
});
JS;

$this->registerJs($jsShortForm);

?>