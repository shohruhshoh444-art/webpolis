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
    'id' => 'policy-osgo-short-form',
    'options' => [
        'data-pjax' => false,
        'class' => 'v-form',
    ]
]); ?>

    <?php if (is_mobile_app()):?>
        <div class="help-block-hint fs-1-self fw-900 text-center my-3 primary-title-color"><?= $this->title ?></div>
    <?php endif;?>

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
                                    <div class="col-md-12 col-12 pinfl-block <?= ($model->owner_fy == PolicyOsgo::LEGAL_TYPE_YUR) ? 'd-none' : '' ?>">
                                        <div class="row">
                                            <div class="col-md-6 col-12">
                                                <div class="row justify-content-between">
                                                    <div class="col-xl-5 col-md-5 col-5 series-two-things">
                                                        <?php $label = Yii::t('policy', 'Owner Passport/ID sery number'); ?>
                                                        <?= $form->field($model, 'owner_pass_sery', ['options' => ['class' => 'form-group']])->textInput([
                                                            'maxlength' => 2,
                                                            'autofocus' => true,
                                                            'autocomplete' => 'off',
                                                            'class' => 'field__input form-control latin_letters_and_number',
                                                            'oninput' => 'this.value = this.value.toUpperCase()',
                                                            'placeholder' => Yii::t('policy', 'AA'),
                                                        ])->label($label, ['class' => 'control-label d-block w-100 overflow-visible visible ws-nowrap mb-1-custom small label-color my-1 ms-2']) ?>
                                                    </div>
                                                    <div class="col-xl-7 col-md-7 col-7 series-two-things-right-auto">
                                                        <?php $label = $model->getAttributeLabel('owner_pass_num'); ?>
                                                        <?= $form->field($model, 'owner_pass_num', ['options' => ['class' => 'form-group']])->textInput([
                                                            'maxlength' => 7,
                                                            'type' => 'number',
                                                            'class' => 'field__input form-control only_number',
                                                            'placeholder' => Yii::t('policy', '0000001'),
                                                        ])->label('label', ['class' => 'control-label invisible small label-color my-1 ms-2']) ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-12">
                                                <?php $label = $model->getAttributeLabel('owner_pinfl'); ?>
                                                <?= $form->field($model, 'owner_pinfl', ['options' => ['class' => 'form-group']])
                                                    ->textInput(['type' => 'text',
                                                        'maxlength' => 14,
                                                        'autocomplete' => 'off',
                                                        'class' => 'field__input form-control only_number',
                                                        'placeholder' => Yii::t('policy', 'XXXXXXXXXXXXXX'),
                                                    ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Owner INN Block (for YUR) -->
                                    <div class="col-md-12 col-12 inn-block <?= ($model->owner_fy == PolicyOsgo::LEGAL_TYPE_FIZ || !empty($model->owner_pinfl)) ? 'd-none' : '' ?>">
                                        <div class="row">
                                            <div class="col-md-6 col-12">
                                                <?php $label = $model->getAttributeLabel('owner_inn'); ?>
                                                <?= $form->field($model, 'owner_inn', ['options' => ['class' => 'form-group']])
                                                    ->textInput(['type' => 'text',
                                                        'maxlength' => 14,
                                                        'autocomplete' => 'off',
                                                        'class' => 'field__input form-control only_number',
                                                        'placeholder' => Yii::t('policy', '000000001')
                                                    ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                                            </div>

                                            <div class="col-md-6 col-12">
                                                <?php $label = $model->getAttributeLabel('owner_address');?>
                                                <?= $form->field($model, 'owner_address', ['options' => ['class' => 'form-group']])
                                                        ->textInput(['type' => 'text',
                                                                'maxlength' => true,
                                                                'autocomplete' => 'off',
                                                                'class' => 'field__input form-control',
                                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                        ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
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
                                                    'maxlength' => true,
                                                    'class' => 'field__input field--mask form-control mask-phone',
                                                    'placeholder' => Yii::t('policy', '+998XX-XXX-XX-XX'),
                                                ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if (!empty($model->company_id) && is_array($model->_getPeriodListByCompany($model->company_id)) && count($model->_getPeriodListByCompany($model->company_id))>1):?>
                                        <!--                                    --><?php //if (!empty($model->company_id) && is_countable($model->_getPeriodListByCompany($model->company_id)) && count($model->_getPeriodListByCompany($model->company_id)) > 1): ?>
                                        <div class="col-md-12 col-12">
                                            <div class="row">
                                                <div class="col-12 mt-2">
                                                    <?php $label = $model->getAttributeLabel('period_id');?>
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
                                    <?php endif;?>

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
                        <div id="applicant-info" class="bg-white mb-3 px-3 rounded-4 py-3 row row-gap-1 <?= ($model->owner_is_applicant || $model->isNewRecord) ? 'd-none' : ''; ?>">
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
                                <?php $label = $model->getAttributeLabel('app_pinfl'); ?>
                                <?= $form->field($model, 'app_pinfl', ['options' => ['class' => 'form-group']])->textInput([
                                        'maxlength' => 14,
                                        'type' => 'number',
                                        'class' => 'field__input form-control only_number',
                                        'placeholder' => Yii::t('policy', 'XXXXXXXXXXXXXX'),
                                ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                            </div>
                        </div>

                        <!-- Drivers Section (simplified - only PINFL and passport) -->
                        <?php if ($model->driver_limit_id == PolicyOsgo::DRIVER_LIMITED): ?>

                            <div class="row owner_is_driver-block <?php echo ($model->driver_limit_id == PolicyOsgo::DRIVER_LIMITED && $model->owner_fy != PolicyOsgo::LEGAL_TYPE_YUR) ? '' : '' ?>">
                                <div class="mb-0">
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

                            <div id="drivers-info" class="mb-3">
                            <?php DynamicFormWidget::begin([
                                'widgetContainer' => 'dynamicform_wrapper_driver_short',
                                'widgetBody' => '.container-items-driver-short',
                                'widgetItem' => '.item-driver-short',
                                'limit' => PolicyOsgo::MAX_DRIVER_LIMIT,
                                'min' => 1,
                                'insertButton' => '.add-item-driver-short',
                                'deleteButton' => '.remove-item-driver-short',
                                'model' => $modelDrivers[0],
                                'formId' => 'policy-osgo-short-form',
                                'formFields' => [
                                    'pinfl',
                                    'pass_sery',
                                    'pass_num',
                                        'relationship_id',
                                    'driver_limit',
                                ],
                            ]); ?>

                            <div class="container-items-driver-short">
                                <?php foreach ($modelDrivers as $i => $modelItem): ?>
                                    <div class="item-driver-short panel panel-default bg-white rounded-4 py-4 px-3 my-3" data-index="<?= $i ?>">
                                        <div class="panel-heading position-relative my-2">
                                            <h5 class="panel-title pull-left contact-us-page__label text-bold">
                                                <?= Yii::t('policy', 'Водитель: <span class="index">{0}</span>', [$i + 1]) ?>
                                            </h5>
                                            <div class="pull-right page-footer-button">
                                                <button type="button"
                                                        class="remove-item-driver-short btn btn-danger border-0 text-white btn-xs d-flex align-items-center justify-content-center"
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
                                                    <?php $label = $modelItem->getAttributeLabel('pinfl'); ?>
                                                    <?= $form->field($modelItem, "[{$i}]pinfl", ['options' => ['class' => 'form-group']])->textInput([
                                                        'type' => 'text',
                                                        'maxlength' => 14,
                                                        'autocomplete' => 'off',
                                                        'class' => 'field__input form-control only_number',
                                                        'placeholder' => Yii::t('policy', 'XXXXXXXXXXXXXX'),
                                                    ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                                                </div>
                                            </div>

                                            <div class="row driver-license-info pinfl-block <?= ($modelItem->isNewRecord) ? '' : ''; ?>">
                                                <div class="col-md-4 col-12 field">
                                                    <?php $label = $modelItem->getAttributeLabel('last_name'); ?>
                                                    <?= $form->field($modelItem, "[{$i}]last_name", ['options' => ['class' => 'form-group']])->textInput([
                                                        'maxlength' => true,
                                                        'readonly' => false,
                                                        'class' => 'field__input form-control latin_letters_no_number',
                                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                                        'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                            ['label' => $label]),
                                                    ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                                </div>
                                                <div class="col-md-4 col-12 field">
                                                    <?php $label = $modelItem->getAttributeLabel('first_name'); ?>
                                                    <?= $form->field($modelItem, "[{$i}]first_name", ['options' => ['class' => 'form-group']])->textInput([
                                                        'maxlength' => true,
                                                        'readonly' => false,
                                                        'class' => 'field__input form-control latin_letters_no_number',
                                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                                        'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                            ['label' => $label]),
                                                    ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                                </div>
                                                <div class="col-md-4 col-12 field">
                                                    <?php $label = $modelItem->getAttributeLabel('middle_name'); ?>
                                                    <?= $form->field($modelItem, "[{$i}]middle_name", ['options' => ['class' => 'form-group']])->textInput([
                                                        'maxlength' => true,
                                                        'readonly' => false,
                                                        'class' => 'field__input form-control latin_letters_no_number',
                                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                                        'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                            ['label' => $label]),
                                                    ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                                </div>

                                                <div class="col-lg-6 col-12 field d-none">
                                                    <?php $label = $modelItem->getAttributeLabel('_full_name'); ?>
                                                    <?= $form->field($modelItem, "[{$i}]_full_name", ['options' => ['class' => 'form-group']])->textInput([
                                                        'maxlength' => true,
                                                        'readonly' => true,
                                                        'autocomplete' => 'off',
                                                        'class' => 'field__input form-control latin_letters_no_number',
                                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                                        'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                            ['label' => $label]),
                                                    ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                                </div>
                                            </div>

                                            <div class="row driver-license-info license-block <?= ($modelItem->isNewRecord) ? '' : ''; ?>">
                                                <div class="col-lg-7 col-12 field">
                                                    <?php $label = $modelItem->getAttributeLabel('license_issue_date'); ?>
                                                    <?= $form->field($modelItem, "[{$i}]license_issue_date", ['options' => ['class' => 'form-group']])
                                                        ->textInput(['type' => 'text',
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
                                            <div class="row driver-license-info relationship-block  <?= ($i == 0 && $model->owner_is_driver) ? '' : ''; ?>">
                                                <div class="col-12 field">
                                                    <?php $label = $modelItem->getAttributeLabel('relationship_id'); ?>
                                                    <?= $form->field($modelItem, "[{$i}]relationship_id", ['options' => ['class' => 'form-group']])->dropDownList(PolicyOsgoDriver::_getRelationList(), [
                                                            'multiple' => false,
                                                            'maximumSelectionLength' => 1,
                                                            'class' => 'field__input form-control',
                                                            'prompt' => Yii::t('policy', 'Выберите',
                                                                    ['label' => $label]),
                                                    ])->label(Html::encode($label), ['class' => 'control-label small label-color my-1 ms-2 ']) ?>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="pull-right- page-footer-button mb-3">
                                <button type="button"
                                        class="add-item-driver-short btn text-white py-2 px-3"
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
                                        ->textInput(['type' => 'text',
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
                                        ->textInput(['type' => 'text',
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
            <?php ActiveForm::end(); ?>
        </div>

        <div class="col-lg-4 col-12 order-2">
            <div class="calculator-card position-sticky pt-2 pt-lg-0 policy_price-block">
                <div class="overlay-right" style="display: none;">
                    <div class="spinner"></div>
                </div>
                <div class="contact-us-page__info mb-3">
                    <?php Pjax::begin(['id' => 'pjax_policy_osgo_calc_result', 'options' => ['class' => 'd-flex flex-wrap justify-content-between bg-white rounded-4 px-3 py-3 flex-column'], 'enablePushState' => false, 'scrollTo' => false]); ?>

                    <?php if (!empty($model->_tmp_message)) : ?>
                        <div class="alert-alert-warning">
                            <?= $model->_tmp_message ?>
                        </div>
                    <?php endif; ?>

                    <h4 class="fs-5 text-black fw-bold mb-2 pb-2">
                        <?= Yii::t('policy', 'Transport vositasi ma`lumotlari:'); ?>
                    </h4>

                    <div class="calculator-card__item">
                        <div class="calculator-card__label text-bold mb-1 h5">
                            <?= Yii::t('policy', 'Davlat raqami') ?>:
                        </div>
                        <div class="calculator-card__value mb-2">
                            <span class="calc_vehicle_type_name text-muted">
                                <?= $model->vehicle_gov_number ?>
                            </span>
                        </div>
                    </div>

                    <div class="calculator-card__item">
                        <div class="calculator-card__label text-bold mb-1 h5">
                            <?= Yii::t('policy', 'Modeli') ?>:
                        </div>
                        <div class="calculator-card__value mb-2">
                            <span class="calc_vehicle_type_name text-muted">
                                <?= $model->vehicle_model_name ?>
                            </span>
                        </div>
                    </div>

                    <div class="calculator-card__item">
                        <div class="calculator-card__label text-bold mb-1 h5">
                            <?php echo Yii::t('policy', 'Texnik pasport seriyasi va raqami') ?>:
                        </div>
                        <div class="calculator-card__value mb-2">
                            <span class="calc_vehicle_type_name text-muted">
                                <?= $model->fullTechPassNumber ?>
                            </span>
                        </div>
                    </div>

                    <h4 class="fs-5 text-black fw-bold mt-3 pt-3 mb-2 pb-2">
                        <?= Yii::t('policy', 'Sug`urta kompaniyasi:'); ?>
                    </h4>

                    <div class="calculator-card__item">
                        <div class="calculator-card__label text-bold mb-1 h5">
                            <?= Yii::t('policy', 'Nomi') ?>:
                        </div>
                        <div class="calculator-card__value mb-2">
                            <span class="calc_vehicle_type_name text-muted">
                                <?php if (!empty($model->company->id)): ?>
                                    <?= $model->company->name ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>

                    <div class="calculator-card__item policy_price-block">
                        <div class="calculator-card__label text-bold mb-1 h5">
                            <?php echo Yii::t('policy', 'Полис нархи'); ?>:
                        </div>
                        <div class="calculator-card__value mb-2 fw-bold fs-1-self text-danger">
                            <span id="policy_price"><?= number_format($model->amount_uzs, 0, '.', ' ') ?></span>
                            <span class="currency"><?= Yii::t('policy', 'сўм'); ?></span>
                        </div>
                    </div>

                    <div class="calculator-card__item policy_price-block">
                        <div class="calculator-card__label text-bold mb-1 h5">
                            <?php echo Yii::t('policy', 'Суғурта суммаси'); ?>:
                        </div>
                        <div class="calculator-card__value mb-2 fw-bold fs-1-self text-danger">
                            <span id="policy_price"><?= number_format($model->_ins_amount, 0, '.', ' ') ?></span>
                            <span class="currency"><?= Yii::t('policy', 'сўм'); ?></span>
                        </div>
                    </div>

                    <div class="calculator-card__item">
                        <div class="calculator-card__label text-bold mb-1 h5">
                            <small class="text-muted"><?= Yii::t('policy', 'Period'); ?></small>:
                        </div>
                        <div class="calculator-card__value mb-2 fw-bold">
                            <span id="period_name"><?= $model->_getPeriodList($model->period_id) ?></span>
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