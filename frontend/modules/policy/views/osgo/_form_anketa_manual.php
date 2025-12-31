<?php

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\PolicyOsgoDriver;
use common\models\Settings;
use kartik\depdrop\DepDrop;
use wbraganca\dynamicform\DynamicFormWidget;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $program array */
/* @var $model backend\modules\policy\models\PolicyOsgo */
/* @var $modelDrivers backend\modules\policy\models\PolicyOsgoDriver */
/* @var $form yii\widgets\ActiveForm */

$insurance_sum_coverage_health = PolicyOsgo::INSURANCE_SUM_COVERAGE_HEALTH;
$insurance_sum_coverage_property = PolicyOsgo::INSURANCE_SUM_COVERAGE_PROPERTY;

$model->_ins_amount = PolicyOsgo::getCurrentInsuranceSum();
$model->_ins_docs_amount = PolicyOsgo::INSURANCE_DOCS_SUM;
?>

<?php //$use_territory_model = HandbookFondRegion::_getByTerritory($model->region_id) ?>
<?php //$use_territory_name = !empty($use_territory_model->shortName) ? $use_territory_model->shortName : null ?>

<?php //Pjax::begin(['id' => 'pjax_policy_travel_calc']); ?>
<?php $form = ActiveForm::begin([
    'id' => 'policy-osgo-form',
    'action' => ['form'],
    'options' => [
        'data-pjax' => false,
        'class' => 'v-form',
    ]
]); ?>

    <?php if (is_mobile_app()):?>
        <div class="help-block-hint fs-1-self fw-900 text-center my-3 primary-title-color"><?= $this->title ?></div>
    <?php endif;?>
    <div class="row mb-3"><!--mx-1-->
        <div class="col-lg-8 col-12">
            <div class="calculator-group container">
                <div class="row py-2 my-1"> <!--MX-1-->
                    <div class="col-12">
                        <div class="row"> <!--px-1-->
                            <div class="col-sm-4 col-12 px-0Mb ps-sm-0">
                                <?php
                                // necessary for update action.
                                if (!$model->isNewRecord) {
                                    echo Html::activeHiddenInput($model, "id");
                                }
                                echo Html::activeHiddenInput($model, "driver_limit_id");
                                echo Html::activeHiddenInput($model, "region_id");
                                echo Html::activeHiddenInput($model, "vehicle_owner_type");
                                echo Html::activeHiddenInput($model, "amount_uzs");
                                ?>
                            </div>
                        </div>

                        <?php if ($model->checkVehicleOwnerDataManual() || $model->isManual):?>
                        <div class="row bg-white py-3 px-1 rounded-top-4">
                            <div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 col-12">
                                <?php $label = $model->getAttributeLabel('vehicle_gov_number'); ?>
                                <?= $form->field($model, 'vehicle_gov_number')
                                    ->textInput(['type' => 'text',
                                        'minlength' => PolicyOsgo::VEHICLE_GOV_NUMBER_LENGTH_MIN,
                                        'maxlength' => PolicyOsgo::VEHICLE_GOV_NUMBER_LENGTH_MAX,
                                        'autocomplete' => 'off',
                                        'autofocus' => empty($model->vehicle_gov_number),
                                        'class' => 'field__input form-control form__anketa latin_letters_and_number',
                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                        'placeholder' => Yii::t('policy', '01A001AA'),
                                    ])->label($label, ['class' => 'control-label d-block  my-2']) ?>
                            </div>
                            <div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 col-6">
                                <?php $label = Yii::t('policy', 'Texnik pasport seriyasi va raqami'); ?>
                                <?= $form->field($model, 'tech_pass_series', ['options' => ['class' => 'form-group']])->textInput([
                                    'minlength' => PolicyOsgo::TECH_PASS_SERIES_LENGTH_MIN,
                                    'maxlength' => PolicyOsgo::TECH_PASS_SERIES_LENGTH_MAX,
                                    'autocomplete' => 'off',
                                    'class' => 'field__input form-control latin_letters_no_number form__anketa',
                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                    'placeholder' => Yii::t('policy', 'AAF'),
                                ])->label($label, ['class' => 'control-label w-100 d-block overflow-visible visible ws-nowrap my-2']) ?>
                            </div>
                            <div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 col-6">
                                <?php $label = $model->getAttributeLabel('tech_pass_number'); ?>
                                <?= $form->field($model, 'tech_pass_number', ['options' => ['class' => 'form-group']])->textInput([
                                    'minlength' => PolicyOsgo::TECH_PASS_NUMBER_LENGTH_MIN,
                                    'maxlength' => PolicyOsgo::TECH_PASS_NUMBER_LENGTH_MAX,
                                    'autocomplete' => 'off',
                                    'class' => 'field__input form-control only_number form__anketa',
                                    'placeholder' => Yii::t('policy', '0000000'),
                                    'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)',
                                ])->label('label', ['class' => 'control-label d-block  invisible  my-2']) ?>
                            </div>
                        </div>

                            <div id="vehicle-info" class="row bg-white py-3 px-1">

                                <div class="col-12">
                                    <div class="row">
                                        <div class="col-md-6 col-12 ">
                                            <?php $label = $model->getAttributeLabel('vehicle_model_name'); ?>
                                            <?= $form->field($model, 'vehicle_model_name', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => true,
                                                'autofocus' => empty($model->vehicle_model_name),
                                                'class' => 'field__input form-control ',
                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                    ['label' => $label]),
                                            ])->label($label, ['class' => 'control-label my-2']) ?>
                                        </div>
                                        <div class="col-md-6 col-12 field modal__field modal__field-col">
                                                <?php $label = $model->getAttributeLabel('vehicle_type_id'); ?>
                                                <?= $form->field($model, 'vehicle_type_id', ['options' => ['class' => 'form-group']])
                                                    ->dropDownList(
                                                        $model->getVehicleTypesList(),
                                                        [
                                                            'class' => 'field__input form-control get-calc-ajax',
                                                            'prompt' => Yii::t('policy', '{label}ни танланг', ['label' => $label]),
                                                        ]
                                                    )
                                                    ->label($label, ['class' => 'control-label my-2']) ?>

                                            <?php
                                            echo Html::hiddenInput('PolicyOsgo[vehicle_type_id]', $model->vehicle_type_id, ['id' => 'vehicle_type_id']);
                                            ?>
                                        </div>
                                    </div>
                                </div>

                                <?php if ($model->vehicle_owner_type != PolicyOsgo::VEHICLE_OWNER_TYPE_FOREIGN): ?>
                                <div class="col-12  owner-region-info ">
                                    <div class="row">
                                        <div class="col-md-6 col-12 ">
                                            <?php $label = $model->getAttributeLabel('owner_region'); ?>
                                            <?= $form->field($model, "owner_region", ['options' => ['class' => 'form-group']])->dropDownList(HandbookFondRegion::_getItemsListByInsParam(), [
                                                'multiple' => false,
                                                'autofocus' => empty($model->owner_region),
                                                'maximumSelectionLength' => 1,
                                                'class' => 'field__input form-control',
                                                'prompt' => Yii::t('policy', 'Выберите'),
                                            ])->label($label, ['class' => 'control-label my-2']) ?>
                                        </div>
                                        <div class="col-md-6 col-12 field">
                                            <?php $label = $model->getAttributeLabel('owner_district'); ?>
                                            <?= $form->field($model, 'owner_district')->widget(DepDrop::className(), [
                                                'data' => HandbookFondRegion::_getItemsListByInsParam('all'),
                                                'type' => DepDrop::TYPE_DEFAULT,
                                                'options' => [
                                                    'multiple' => false,
                                                    'id' => 'policyosgo-owner_district',
                                                    'class' => 'field__input form-control',
                                                ],
                                                'select2Options' => ['hideSearch' => true],
                                                'pluginOptions' => [
                                                    'depends' => ['policyosgo-owner_region'],
                                                    'url' => Url::to(['osgo/get-handbook-district']),
                                                    'placeholder' => Yii::t('policy', 'Выберите'),
                                                ]
                                            ])->label($label,['class' => 'control-label my-2']) ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <div class="col-12">
                                    <div class="row">
                                        <div class="col-md-6 col-sm-6 col-12">
                                            <?php $label = $model->getAttributeLabel('vehicle_body_number'); ?>
                                            <?= $form->field($model, 'vehicle_body_number', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => true,
                                                'class' => 'field__input form-control',
                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                    ['label' => $label]),
                                            ])->label($label, ['class' => 'control-label my-2']) ?>
                                        </div>
                                        <div class="col-md-6 col-sm-6 col-12">
                                            <?php $label = $model->getAttributeLabel('vehicle_engine_number'); ?>
                                            <?= $form->field($model, 'vehicle_engine_number', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => true,
                                                'class' => 'field__input form-control',
                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                    ['label' => $label]),
                                            ])->label($label, ['class' => 'control-label my-2']) ?>
                                        </div>
                                        <div class="col-md-6 col-sm-6 col-12">
                                            <?php $label = $model->getAttributeLabel('vehicle_issue_year'); ?>
                                            <?= $form->field($model, 'vehicle_issue_year', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => 4,
                                                'autofocus' => empty($model->vehicle_issue_year),
                                                'class' => 'field__input form-control only_number',
                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                    ['label' => $label]),
                                            ])->label($label, ['class' => 'control-label my-2']) ?>
                                        </div>
                                        <?php if ($model->vehicle_owner_type == PolicyOsgo::VEHICLE_OWNER_TYPE_FOREIGN): ?>
                                            <div class="col-md-6 col-sm-6 col-12">
                                                        <?php $label = $model->getAttributeLabel('country'); ?>
                                                        <?= $form->field($model, 'country', ['options' => ['class' => 'form-group']])
                                                            ->dropDownList(
                                                                $countries,
                                                                [
                                                                    'prompt' => Yii::t('policy', 'Давлатни танланг'),
                                                                    'class' => 'field__input form-control select2-travel',
                                                                ]
                                                            )
                                                            ->label($label, ['class' => 'control-label my-2'])
                                                        ?>
                                            </div>
                                        <?php endif;?>
                                        <?php if ($model->isManual): ?>
                                            <div class="col-md-6 col-sm-6 col-12">
                                                <?php $label = $model->getAttributeLabel('tech_pass_issue_date'); ?>
                                                <?= $form->field($model, 'tech_pass_issue_date', ['options' => ['class' => 'form-group']])
                                                    ->textInput(['type' => 'text',
                                                        'maxlength' => true,
                                                        'autofocus' => empty($model->tech_pass_issue_date),
                                                        'autocomplete' => 'off',
                                                        'class' => 'field__input form-control mask-birthday',
                                                        'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                                    ])->label($label, ['class' => 'control-label my-2']) ?>
                                            </div>
                                        <?php endif;?>
                                    </div>

                                </div>

                                <?php if (($model->isManual)):?>
                                    <div class="calculator-card__value mb-2">
                                        <div class="form-group field-policyosgo-company_id_select has-success my-3">
                                            <?= $label = $model->getAttributeLabel('company_id'); Yii::warning($model->attributes); ?>
                                            <?= Html::activeDropDownList($model, 'company_id', Company::getCompanyListAsArray(PolicyOsgo::_getUseTerritoryIdStatic($model->region_id), $model->driver_limit_id), [
                                                'id' => 'policyosgo-company_id_select',
                                                'class' => 'field__input form-control on-change-company-info change-company_id',
                                                'value' => $model->company_id
                                            ]) ?>

                                            <div class="help-block"></div>
                                        </div>
                                    </div>
                                <?php endif;?>

                                <?php if (!empty($model->company_id) && count($model->_getPeriodListByCompany($model->company_id))>1):?>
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
                        <?php endif;?>

                        <div style="margin-top: 20px" class="row">
                            <div id="owner-info" class="col-12">
                                <div class="row bg-white py-4 px-1 rounded-top-4">
                                    <div class="row">
                                        <div class="col-12 mb-2">
                                            <?php
                                            $label = $model->getAttributeLabel('owner_fy');
                                            $template = '{input}{error}{hint}';
                                            echo $form->field($model, 'owner_fy', [
                                                'template' => $template
                                            ])->checkbox([
                                                'class' => 'accent-color',
                                            ]);
                                            ?>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <h5 class="form-section-title mb-0 text-bold mb-2"><?= Yii::t('policy', 'Данные собственника транспортного средства') ?></h5>
                                    </div>
                                    <div class="col-md-12 col-12">
                                        <div class="row">
                                            <div class="col-md-6 col-12 modal__field-full-col">
                                                <?php $label = $model->getAttributeLabel('owner_orgname'); ?>
                                                <?= $form->field($model, 'owner_orgname', ['options' => ['class' => 'form-group']])->textInput([
                                                    'maxlength' => true,
                                                    'class' => 'field__input form-control',
                                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                                    'placeholder' => Yii::t('policy', '{label}ни киритинг', ['label' => $label]),
                                                ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                            </div>

                                            <div class="col-md-6 col-12">
                                                <?php $label = $model->getAttributeLabel('owner_inn'); ?>
                                                <?= $form->field($model, 'owner_inn', ['options' => ['class' => 'form-group']])
                                                    ->textInput([
                                                        'type' => 'text',
                                                        'maxlength' => 14,
                                                        'autocomplete' => 'off',
                                                        'class' => 'field__input form-control only_number',
                                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                                        'placeholder' => Yii::t('policy', '000000001')
                                                    ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-12 col-12 pinfl-block <?= (empty($model->owner_pinfl)) ? '' : '' ?>">
                                        <div class="row">
                                            <div class="col-md-6 col-12">
                                                <div class="row justify-content-between">
                                                    <div class="col-xl-5 col-md-5 col-5 series-two-things">
                                                        <?php $label = Yii::t('policy', 'Owner Passport/ID sery number'); ?>
                                                        <?= $form->field($model, 'owner_pass_sery', ['options' => ['class' => 'form-group']])->textInput([
                                                            'maxlength' => 2,
                                                            'autocomplete' => 'off',
                                                            'class' => 'field__input form-control latin_letters_and_number on-change-owner-fy-info',
                                                            'oninput' => 'this.value = this.value.toUpperCase()',
                                                            'placeholder' => Yii::t('policy', 'AA'),
                                                        ])->label($label, ['class' => 'control-label d-block w-100 overflow-visible visible ws-nowrap mb-1-custom small label-color my-1 ms-2 ']) ?>
                                                    </div>
                                                    <div class="col-xl-7 col-md-7 col-7 series-two-things-right-auto">
                                                        <?php $label = $model->getAttributeLabel('owner_pass_num'); ?>
                                                        <?= $form->field($model, 'owner_pass_num', ['options' => ['class' => 'form-group']])->textInput([
                                                            'maxlength' => 7,
                                                            'type' => 'text',
                                                            'class' => 'field__input form-control only_number on-change-owner-fy-info',
                                                            'placeholder' => Yii::t('policy', '0000001'),
                                                        ])->label('label', ['class' => 'control-label invisible small label-color my-1 ms-2 ']) ?>

                                                        <?php
                                                        echo Html::hiddenInput('vehicle_gov_number', $model->vehicle_gov_number, ['id' => 'policyosgo-vehicle_gov_number']);
                                                        echo Html::hiddenInput('owner_birthday', $model->owner_birthday, ['id' => 'owner_birthday']);
                                                        echo Html::hiddenInput('owner_pinfl', $model->owner_pinfl, ['id' => 'owner_pinfl']);
                                                        echo Html::hiddenInput('owner_pass_sery', $model->owner_pass_sery, ['id' => 'owner_pass_sery']);
                                                        echo Html::hiddenInput('owner_pass_num', $model->owner_pass_num, ['id' => 'owner_pass_num']);
                                                        echo Html::hiddenInput('owner_last_name', $model->app_last_name, ['id' => 'owner_last_name']);
                                                        echo Html::hiddenInput('owner_first_name', $model->app_first_name, ['id' => 'owner_first_name']);
                                                        echo Html::hiddenInput('owner_middle_name', $model->app_middle_name, ['id' => 'owner_middle_name']);
                                                        echo Html::hiddenInput('owner_address', $model->app_address, ['id' => 'owner_address']);
                                                        echo Html::hiddenInput('owner_inn', $model->owner_inn, ['id' => 'owner_inn']);
                                                        echo Html::hiddenInput('owner_fy', $model->owner_fy, ['id' => 'owner_fy']);
                                                        ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-12">
                                                <div class="row">
                                                    <div class="col-md-10 col-9">
                                                        <?php if ($model->vehicle_owner_type != PolicyOsgo::VEHICLE_OWNER_TYPE_FOREIGN): ?>
                                                            <?php $label = $model->getAttributeLabel('owner_pinfl'); ?>
                                                            <?= $form->field($model, 'owner_pinfl', ['options' => ['class' => 'form-group']])
                                                                ->textInput([
                                                                    'type' => 'text',
                                                                    'maxlength' => 14,
                                                                    'autocomplete' => 'off',
                                                                    'class' => 'field__input form-control only_number on-change-owner-fy-info',
                                                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                                                    'placeholder' => Yii::t('policy', 'XXXXXXXXXXXXXX'),
                                                                ])->label($label, [
                                                                    'class' => 'control-label main-form-label small label-color my-1 ms-2 '
                                                                ]) ?>
                                                        <?php else: ?>
                                                            <?= $form->field($model, 'owner_pinfl')
                                                                ->hiddenInput(['value' => str_repeat('0', 14)])
                                                                ->label(false) ?>
                                                        <?php endif; ?>

                                                    </div>
                                                    <div class="col-md-2 col-3 series-two-things-right-last-btn">
                                                        <label class="invisible main-form-label control-label main-form-label small label-color my-1 ms-2">hide</label>
                                                        <button type="button" id="check-owner"
                                                                class="ms-auto check-button btn btn-primary d-flex align-items-center justify-content-center anketa__check">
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
                                    </div>
<!--                                    <div class="col-md-12 col-12 inn-block  --><?php //= (empty($model->owner_inn) || $model->owner_fy == PolicyOsgo::LEGAL_TYPE_FIZ) ? '' : '' ?><!--">-->
<!---->
<!--                                    </div>-->
                                    <div class="col-md-12 col-12">
                                        <div class="row">
                                            <div class="col-md-4 col-12 field">
                                                <?php $label = $model->getAttributeLabel('owner_last_name'); ?>
                                                <?= $form->field($model, 'owner_last_name', ['options' => ['class' => 'form-group']])->textInput([
                                                    'maxlength' => true,
//                                                'readonly' => true,
                                                    'class' => 'field__input form-control latin_letters_no_number',
                                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                                    'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                        ['label' => $label]),
                                                ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                            </div>
                                            <div class="col-md-4 col-12 field">
                                                <?php $label = $model->getAttributeLabel('owner_first_name'); ?>
                                                <?= $form->field($model, 'owner_first_name', ['options' => ['class' => 'form-group']])->textInput([
                                                    'maxlength' => true,
//                                                'readonly' => true,
                                                    'class' => 'field__input form-control latin_letters_no_number',
                                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                                    'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                        ['label' => $label]),
                                                ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                            </div>
                                            <div class="col-md-4 col-12 field">
                                                <?php $label = $model->getAttributeLabel('owner_middle_name'); ?>
                                                <?= $form->field($model, 'owner_middle_name', ['options' => ['class' => 'form-group']])->textInput([
                                                    'maxlength' => true,
//                                                'readonly' => true,
                                                    'class' => 'field__input form-control latin_letters_no_number',
                                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                                    'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                        ['label' => $label]),
                                                ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                                            </div>
                                            <div class="col-md-4 col-12 field">
                                                <?php $label = $model->getAttributeLabel('app_phone'); ?>
                                                <?= $form->field($model, 'app_phone', ['options' => ['class' => 'form-group']])->textInput([
                                                    'type' => 'tel',
                                                    'maxlength' => true,
                                                    'class' => 'field__input form-control mask-phone',
                                                    'placeholder' => Yii::t('policy', '+998XX-XXX-XX-XX'),
                                                ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                                            </div>
                                            <div class="col-md-4 col-12 field">
                                                <?php $label = $model->getAttributeLabel('owner_address');?>
                                                <?= $form->field($model, 'owner_address', ['options' => ['class' => 'form-group']])
                                                    ->textInput(['type' => 'text',
                                                        'maxlength' => true,
                                                        'autocomplete' => 'off',
                                                        'class' => 'field__input form-control',
                                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                                    ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                            </div>
                                            <div class="col-md-4 col-12 field">
                                                <?php $label = $model->getAttributeLabel('owner_birthday'); ?>
                                                <?= $form->field($model, 'owner_birthday', ['options' => ['class' => 'form-group']])
                                                    ->textInput(['type' => 'text',
                                                        'maxlength' => true,
                                                        'readonly' => !empty($model->owner_birthday),
                                                        'autocomplete' => 'off',
                                                        'class' => 'field__input form-control mask-birthday owner_birthday on-change-app-info',
                                                        'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                                    ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12 col-12 owner-is-app rounded-bottom-4 bg-white py-3 px-3 mb-3 <?= ($model->owner_fy == PolicyOsgo::LEGAL_TYPE_YUR) ? '' : '' ?>">
                                        <div class="row">
                                            <div class="col-md-6 col-12">
                                                <div class="page-footer-button">
                                                    <?php
                                                    $label = $model->getAttributeLabel('owner_is_applicant');
                                                    $template = '{input}{error}{hint}';
                                                    echo $form->field($model, 'owner_is_applicant', [
                                                        'template' => $template
                                                    ])->checkbox([
                                                        'class' => 'on-change-insurer accent-color',
                                                        'checked' => false,
                                                    ])->label(false);
                                                    echo Html::activeHiddenInput($model, "app_pinfl");
                                                    echo Html::activeHiddenInput($model, "app_region");
                                                    echo Html::activeHiddenInput($model, "app_district");
                                                    ?>

                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="applicant-info" class="bg-white mb-3 px-3 rounded-4 py-3 <?= ($model->owner_is_applicant || $model->isNewRecord) ? '' : ''; ?>">

                                <p class="contact-us-page__label text-bold"><?= Yii::t('policy', 'Applicant information') ?></p>

                                <div class="">
                                    <div class="row row-gap-1">
                                        <div class="col-md-6 col-12">
                                            <?php $label = $model->getAttributeLabel('app_birthday'); ?>
                                            <?= $form->field($model, 'app_birthday', ['options' => ['class' => 'form-group']])
                                                ->textInput(['type' => 'text',
                                                    'maxlength' => true,
                                                    'readonly' => !empty($model->app_birthday),
                                                    'autocomplete' => 'off',
                                                    'class' => 'field__input form-control mask-birthday app_birthday on-change-app-info',
                                                    'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                                ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                        </div>
                                        <div class="col-md-6 col-12">
                                            <div class="row align-start justify-space-between">
                                                <div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 col-4 series-two-things">
                                                    <?php $label = Yii::t('policy', 'Applicant passport/ID sery number'); ?>
                                                    <?= $form->field($model, 'app_pass_sery', ['options' => ['class' => 'form-group']])->textInput([
                                                        'type' => 'text',
                                                        'maxlength' => 2,
                                                        'autocomplete' => 'off',
                                                        'readonly' => !empty($model->app_pass_sery),
                                                        'class' => 'field__input form-control latin_letters_no_number on-change-app-info',
                                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                                        'placeholder' => Yii::t('policy', 'AA'),
                                                    ])->label($label, ['class' => 'control-label d-block w-100 overflow-visible visible ws-nowrap mb-1-custom small label-color my-1 ms-2 ']) ?>
                                                </div>
                                                <div class="col-xl-5 col-lg-5 col-md-5 col-sm-5 col-5 px-md-auto px-0 series-two-things-right-middle">
                                                    <!--series-two-things-right-auto"-->
                                                    <?php $label = $model->getAttributeLabel('app_pass_num'); ?>
                                                    <?= $form->field($model, 'app_pass_num', ['options' => ['class' => 'form-group']])->textInput([
                                                        'maxlength' => 7,
                                                        'readonly' => !empty($model->app_pass_num),
                                                        'type' => 'number',
                                                        'class' => 'field__input form-control only_number on-change-app-info',
                                                        'placeholder' => Yii::t('policy', '0000001'),
                                                    ])->label('label', ['class' => 'control-label invisible small label-color my-1 ms-2 ']) ?>
                                                </div>
                                                <div class="col-xl-3 col-lg-3 col-md-3 col-sm-3 col-3 series-two-things-right-last-btn ms-auto">
                                                    <label for="" class="control-label invisible">btn</label>
                                                    <button type="button" id="check-applicant"
                                                            class="ms-auto p-0 btn search-btn bg-primary d-flex align-items-center justify-content-center border-0 text-capitalize check-button <?= ($model->isNewRecord) ? 'check' : 'clear' ?>">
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
    <path d="M285.08,230.397L456.218,59.27c6.076-6.077,6.076-15.911,0-21.986L423.511,4.565c-2.913-2.911-6.866-4.55-10.992-4.55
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
                                </div>

                                <div class="app-name-address-info mt-2 <?= ($model->owner_is_applicant || $model->isNewRecord) ? '' : ''; ?>">
                                    <div class="row row-gap-1">
                                        <?php if ($model->vehicle_owner_type != PolicyOsgo::VEHICLE_OWNER_TYPE_FOREIGN): ?>

                                        <div class="col-12  app-region-info">
                                            <div class="row row-gap-1">
                                                <div class="col-md-6 col-12 ">
                                                    <?php $label = $model->getAttributeLabel('app_region'); ?>
                                                    <?= $form->field($model, "app_region", ['options' => ['class' => 'form-group']])->dropDownList(HandbookFondRegion::_getItemsListByInsParam(), [
                                                        'multiple' => false,
//                                                        'readonly' => false,
                                                        'maximumSelectionLength' => 1,
                                                        'class' => 'field__input form-control',
                                                        'prompt' => Yii::t('policy', 'Выберите'),
                                                    ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                                                </div>
                                                <div class="col-md-6 col-12 field">
                                                    <?php $label = $model->getAttributeLabel('app_district'); ?>
                                                    <?= $form->field($model, 'app_district')->widget(DepDrop::className(), [
                                                        'data' => HandbookFondRegion::_getItemsListByInsParam('all'),
                                                        'type' => DepDrop::TYPE_DEFAULT,
                                                        'options' => [
                                                            'multiple' => false,
                                                            'id' => 'policyosgo-app_district',
                                                            'class' => 'field__input form-control',
                                                        ],
                                                        'select2Options' => ['hideSearch' => true],
                                                        'pluginOptions' => [
                                                            'depends' => ['policyosgo-app_region'],
                                                            'url' => Url::to(['osgo/get-handbook-district']),
                                                            'placeholder' => Yii::t('policy', 'Выберите'),
                                                        ]
                                                    ])->label($label,['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endif;?>
                                        <div class="col-md-4 col-12 field">
                                            <?php $label = $model->getAttributeLabel('app_last_name'); ?>
                                            <?= $form->field($model, 'app_last_name', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => true,
//                                                'readonly' => true,
                                                'class' => 'field__input form-control latin_letters_no_number',
                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                    ['label' => $label]),
                                            ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                        </div>
                                        <div class="col-md-4 col-12 field">
                                            <?php $label = $model->getAttributeLabel('app_first_name'); ?>
                                            <?= $form->field($model, 'app_first_name', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => true,
//                                                'readonly' => true,
                                                'class' => 'field__input form-control latin_letters_no_number',
                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                    ['label' => $label]),
                                            ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                        </div>
                                        <div class="col-md-4 col-12 field">
                                            <?php $label = $model->getAttributeLabel('app_middle_name'); ?>
                                            <?= $form->field($model, 'app_middle_name', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => true,
//                                                'readonly' => true,
                                                'class' => 'field__input form-control latin_letters_no_number',
                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                    ['label' => $label]),
                                            ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
                                        </div>
                                        <?php if ($model->vehicle_owner_type != PolicyOsgo::VEHICLE_OWNER_TYPE_FOREIGN): ?>
                                        <div class="col-md-4 col-12 field">
                                            <?php $label = $model->getAttributeLabel('app_pinfl'); ?>
                                            <?= $form->field($model, 'app_pinfl', ['options' => ['class' => 'form-group']])->textInput([
                                                'maxlength' => true,
//                                                'readonly' => false,
                                                'type' => 'number',
                                                'class' => 'field__input form-control only_number',
                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                    ['label' => $label]),
                                            ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                        </div>
                                        <?php endif;?>
                                    </div>
                                </div>

                            </div>

                            <div id="driver-info"  class="px-0 <?= (((empty($model->policyOsgoDrivers)) && $model->isNewRecord) && $model->owner_fy === PolicyOsgo::LEGAL_TYPE_FIZ) ? '' : ''; ?>">

                                <?php DynamicFormWidget::begin([
                                    'widgetContainer' => 'dynamicform_wrapper_driver', // required: only alphanumeric characters plus "_" [A-Za-z0-9_]
                                    'widgetBody' => '.container-items-driver', // required: css class selector
                                    'widgetItem' => '.item-driver', // required: css class
                                    'limit' => \backend\modules\policy\models\PolicyOsgo::MAX_DRIVER_LIMIT, // the maximum times, an element can be cloned (default 999)
                                    'min' => $model->minDriverLimit, // 0 or 1 (default 1)
                                    'insertButton' => '.add-item-driver', // css class
                                    'deleteButton' => '.remove-item-driver', // css class
                                    'model' => $modelDrivers[0],
                                    'formId' => 'policy-osgo-form',
                                    'formFields' => [
                                        'resident_id',
                                        'birthday',
                                        'pass_sery',
                                        'pass_num',
                                        'pinfl',
                                        '_full_name',
                                        'first_name',
                                        'last_name',
                                        'middle_name',
                                        'license_series',
                                        'license_number',
                                        'license_number',
                                        'license_issue_date',
                                        'relationship_id',
                                        'driver_limit',
                                    ],
                                ]); ?>

                                <div class="container-items-driver">
                                    <!-- widgetContainer -->
                                    <?php /** @var \backend\modules\policy\models\PolicyOsgoDriver $modelItem */
                                    foreach ($modelDrivers as $i => $modelItem): ?>
                                        <div class="item-driver panel panel-default driver-index-<?= $i ?> bg-white rounded-4 py-4 px-3 my-3"
                                             data-index="<?= $i ?>"><!-- widgetBody -->
                                            <div class="panel-heading position-relative my-3">
                                                <h5 class="panel-title pull-left panel-title-driver contact-us-page__label"><?= ($model->driver_limit_id == PolicyOsgo::DRIVER_LIMITED) ? Yii::t('policy', 'Водитель: <span class="index">{0}</span>', [$i + 1]) : Yii::t('policy', 'Родственник: <span class="index">{0}</span>', [$i + 1]) ?></h5>
                                                <div class="pull-right page-footer-button">
                                                    <button type="button"
                                                            class="remove-item-driver btn border-0 text-white bg-danger btn-xs d-flex align-items-center justify-content-center"
                                                            title="<?= Yii::t('policy', 'Delete') ?>">
                                                        <i class='bx bx-minus bx-sm'></i>

                                                    </button>
                                                </div>
                                                <div class="clearfix"></div>
                                            </div>
                                            <div class="panel-body">
                                                <?php
                                                $modelItem->resident_id = PolicyOsgoDriver::RESIDENT_UZB;
                                                // necessary for update action.
                                                if (!$modelItem->isNewRecord) {
                                                    echo Html::activeHiddenInput($modelItem, "[{$i}]id");
                                                }
                                                echo Html::activeHiddenInput($modelItem, "[{$i}]driver_limit");
                                                ?>
                                                <div class="row">
                                                    <div class="col-md-12 col-12 ">
                                                        <div class="row">
                                                            <div class="col-12 field">
                                                                <?php $label = $modelItem->getAttributeLabel('resident_id'); ?>
                                                                <?= $form->field($modelItem, "[{$i}]resident_id", ['options' => ['class' => 'form-group']])->dropDownList(PolicyOsgoDriver::_getResidentList(), [
                                                                    'multiple' => false,
                                                                    'maximumSelectionLength' => 1,
                                                                    'data-id-uz' => PolicyOsgoDriver::RESIDENT_UZB,
                                                                    'class' => 'field__input form-control on-change-driver-info change-resident_id',
                                                                ])->label($label, ['class' => 'control-label my-2']) ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-12 col-12 ">
                                                        <div class="row">
                                                            <div class="col-md-6 col-sm-6 col-12">
                                                                <div class="row">
                                                                    <?php $label = $modelItem->getAttributeLabel('birthday'); ?>
                                                                    <?= $form->field($modelItem, "[{$i}]birthday", ['options' => ['class' => 'form-group']])
                                                                        ->textInput(['type' => 'text',
                                                                            'maxlength' => true,
//                                                                            'readonly' => !empty($modelItem->birthday),
                                                                            'autocomplete' => 'off',
                                                                            'class' => 'field__input form-control mask-birthday driver_birthday on-change-driver-info',
                                                                            'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                                                        ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6 col-sm-6 col-12">
                                                                <div class="row series-number-row align-items-start justify-content-between">
                                                                    <div class="col-xl-4 col-md-4 col-4 series-three-things">
                                                                        <?php $label = Yii::t('policy', 'Passport/ID sery number'); ?>
                                                                        <?= $form->field($modelItem, "[{$i}]pass_sery", ['options' => ['class' => 'form-group']])->textInput([
                                                                            'type' => 'text',
                                                                            'maxlength' => 2,
                                                                            'readonly' => !empty($modelItem->pass_sery),
                                                                            'autocomplete' => 'off',
                                                                            'class' => 'field__input form-control latin_letters_no_number on-change-driver-info',
                                                                            'oninput' => 'this.value = this.value.toUpperCase()',
                                                                            'placeholder' => Yii::t('policy', 'AA'),
                                                                        ])->label($label, ['class' => 'control-label d-block w-100 overflow-visible visible ws-nowrap mb-1-custom small label-color my-1 ms-2 ']) ?>
                                                                    </div>
                                                                    <div class="col-xl-5 col-md-5 col-5 series-seven-numbers">
                                                                        <?php $label = $modelItem->getAttributeLabel('pass_num'); ?>
                                                                        <?= $form->field($modelItem, "[{$i}]pass_num", ['options' => ['class' => 'form-group']])->textInput([
                                                                            'type' => 'number',
                                                                            'maxlength' => 7,
                                                                            'readonly' => !empty($modelItem->pass_num),
                                                                            'autocomplete' => 'off',
                                                                            'class' => 'field__input form-control only_number on-change-driver-info',
                                                                            'oninput' => 'this.value = this.value.toUpperCase()',
                                                                            'placeholder' => Yii::t('policy', '0000001'),
                                                                        ])->label('label', ['class' => 'control-label invisible small label-color my-1 ms-2 ']) ?>
                                                                    </div>
                                                                    <div class="col-xl-3 col-md-3 col-3 ms-auto me-0">
                                                                        <label for=""
                                                                               class="control-label invisible mb-1-custom small label-color my-1 ms-2 ">btn</label>
                                                                        <button type="button"
                                                                                class="ms-auto me-0 p-0 check-driver d-flex align-items-center justify-content-center check-button btn bg-primary border-0 search-btn text-capitalize check-driver-index-<?= $i ?> btn <?= ($modelItem->isNewRecord) ? 'check' : 'clear' ?>"
                                                                                data-index="<?= $i ?>">
                                                                            <svg width="20" height="20"
                                                                                 viewBox="0 0 20 20"
                                                                                 fill="none"
                                                                                 xmlns="http://www.w3.org/2000/svg"
                                                                                 class="check-icon">
                                                                                <path fill-rule="evenodd"
                                                                                      clip-rule="evenodd"
                                                                                      d="M3.33366 9.16675C3.33366 5.94509 5.94533 3.33341 9.16699 3.33341C12.3887 3.33341 15.0003 5.94509 15.0003 9.16675C15.0003 10.7384 14.3788 12.1648 13.3682 13.2137C13.3396 13.2357 13.3122 13.2597 13.2861 13.2858C13.2599 13.312 13.2359 13.3394 13.214 13.3679C12.1651 14.3786 10.7386 15.0001 9.16699 15.0001C5.94533 15.0001 3.33366 12.3884 3.33366 9.16675ZM13.8484 15.0267C12.5653 16.053 10.9378 16.6667 9.16699 16.6667C5.02486 16.6667 1.66699 13.3089 1.66699 9.16675C1.66699 5.02461 5.02486 1.66675 9.16699 1.66675C13.3091 1.66675 16.667 5.02461 16.667 9.16675C16.667 10.9376 16.0533 12.5651 15.0269 13.8482L18.0896 16.9108C18.415 17.2363 18.415 17.7639 18.0896 18.0893C17.7641 18.4148 17.2365 18.4148 16.9111 18.0893L13.8484 15.0267Z"
                                                                                      fill="white"/>
                                                                            </svg>
                                                                            <svg width="20" height="20" version="1.1"
                                                                                 class="clear-icon "
                                                                                 xmlns="http://www.w3.org/2000/svg"
                                                                                 xmlns:xlink="http://www.w3.org/1999/xlink"
                                                                                 x="0px"
                                                                                 y="0px"
                                                                                 viewBox="0 0 460.775 460.775"
                                                                                 style="enable-background:new 0 0 460.775 460.775;"
                                                                                 xml:space="preserve">
<path d="M285.08,230.397L456.218,59.27c6.076-6.077,6.076-15.911,0-21.986L423.511,4.565c-2.913-2.911-6.866-4.55-10.992-4.55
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
                                                    </div>
                                                </div>

                                                <div class="row driver-license-info pinfl-block <?= ($modelItem->isNewRecord) ? '' : ''; ?>">
                                                    <div class="col-md-4 col-12 field">
                                                        <?php $label = $modelItem->getAttributeLabel('last_name'); ?>
                                                        <?= $form->field($modelItem, "[{$i}]last_name", ['options' => ['class' => 'form-group']])->textInput([
                                                            'maxlength' => true,
//                                                            'readonly' => false,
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
//                                                            'readonly' => false,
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
//                                                            'readonly' => false,
                                                            'class' => 'field__input form-control latin_letters_no_number',
                                                            'oninput' => 'this.value = this.value.toUpperCase()',
                                                            'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                                ['label' => $label]),
                                                        ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                                    </div>

                                                    <div class="col-lg-6 col-12 field ">
                                                        <?php $label = $modelItem->getAttributeLabel('_full_name'); ?>
                                                        <?= $form->field($modelItem, "[{$i}]_full_name", ['options' => ['class' => 'form-group']])->textInput([
                                                            'maxlength' => true,
//                                                            'readonly' => true,
                                                            'autocomplete' => 'off',
                                                            'class' => 'field__input form-control latin_letters_no_number',
                                                            'oninput' => 'this.value = this.value.toUpperCase()',
                                                            'placeholder' => Yii::t('policy', '{label}ни киритинг',
                                                                ['label' => $label]),
                                                        ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                                    </div>
                                                    <div class="col-lg-6 col-12 field">
                                                        <?php $label = $modelItem->getAttributeLabel('pinfl'); ?>
                                                        <?= $form->field($modelItem, "[{$i}]pinfl", ['options' => ['class' => 'form-group']])
                                                            ->textInput(['type' => 'number',
                                                                'maxlength' => 14,
                                                                'readonly' => !empty($modelItem->pinfl),
                                                                'autocomplete' => 'off',
                                                                'class' => 'field__input form-control only_number',
                                                                'oninput' => 'this.value = this.value.toUpperCase()',
                                                                'placeholder' => Yii::t('policy', 'XXXXXXXXXXXXXX'),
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

                                                <div class="row driver-license-info relationship-block  <?= ($modelItem->isNewRecord) ? '' : ''; ?>">
                                                    <div class="col-12 field">
                                                        <?php $label = $modelItem->getAttributeLabel('relationship_id'); ?>
                                                        <?= $form->field($modelItem, "[{$i}]relationship_id", ['options' => ['class' => 'form-group']])->dropDownList(PolicyOsgoDriver::_getRelationList(), [
                                                            'multiple' => false,
                                                            'maximumSelectionLength' => 1,
                                                            'class' => 'field__input form-control',
                                                            'prompt' => Yii::t('policy', 'Выберите',
                                                                ['label' => $label]),
                                                        ])->label($label, ['class' => 'control-label small label-color my-1 ms-2 ']) ?>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php if(!($model->owner_fy == PolicyOsgo::LEGAL_TYPE_YUR && $model->driver_limit_id == PolicyOsgo::DEFAULT_DRIVER_LIMIT)): ?>
                                    <div class="pull-right- page-footer-button mb-3 mt-4">
                                        <button type="button"
                                                class="add-item-driver btn btn-danger py-2 px-3">
                                            <?= ($model->driver_limit_id == PolicyOsgo::DRIVER_LIMITED) ? Yii::t('policy', 'Добавить водителя') : Yii::t('policy', 'Добавить родственник') ?>
                                        </button>
                                    </div>
                                <?php endif; ?>
                                <?php DynamicFormWidget::end(); ?>
                                <div>
                                    <div class="row mb-3 bg-white rounded-4 mt-2 w-100 mx-auto py-3">
                                        <div class="col-sm-6 col-12">
                                            <?php $label = $model->getAttributeLabel('start_date'); ?>
                                            <?= $form->field($model, 'start_date', ['options' => ['class' => 'form-group']])
                                                ->textInput(['type' => 'text',
                                                    'maxlength' => 10,
                                                    'autocomplete' => 'off',
                                                    'class' => 'field__input form-control mask-date',
                                                    'min' => date('Y-m-d'),
                                                    'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                                ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                        </div>
                                        <div class="col-sm-6 col-12">
                                            <?php $label = $model->getAttributeLabel('end_date'); ?>
                                            <?= $form->field($model, 'end_date', ['options' => ['class' => 'form-group']])
                                                ->textInput(['type' => 'text',
                                                    'maxlength' => 10,
                                                    'autocomplete' => 'off',
//                                                    'readonly' => true,
                                                    'disabled' => true,
                                                    'class' => 'field__input  form-control mask-date disabled ',
                                                    'placeholder' => Yii::t('policy', 'dd.mm.yyyy')
                                                ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2 ']) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12">

                <?php $submit_enbled = true; ?>
                <?php if ($submit_enbled): ?>
                    <div id="submit-button" class="flex-row <?= ($model->isNewRecord && $model->owner_fy == PolicyOsgo::LEGAL_TYPE_FIZ) ? '' : ''; ?> mt-3">

                        <div class="contact-us-page__left">

                            <div class="">
                                <div class="page-footer-button">
                                    <div class="form-group d-flex justify-content-start">
                                        <?= Html::submitButton(Yii::t('policy', 'Перейти к просмотру'), ['class' => 'text-white fs-7 btn btn-danger rounded-3 py-2 px-3 run-loader submitForm w-100Mb']) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="contact-us-page__right right-calc-block ml-2">
                        </div>
                    </div>
                <?php endif; ?>

                <input type="hidden" id="url_post_price_calc" value="<?= Url::to(['osgo/calculate-price']) ?>">
                <input type="hidden" id="url_post_tech_pass_data" value="<?= Url::to(['osgo/get-tech-pass-data']) ?>">
                <input type="hidden" id="url_post_pass_birthday" value="<?= Url::to(['osgo/get-pass-birthday-data']) ?>">
                <input type="hidden" id="url_post_pass_pinfl" value="<?= Url::to(['osgo/get-pass-pinfl-data']) ?>">
                <input type="hidden" id="label_driver" value="<?= ($model->driver_limit_id == PolicyOsgo::DRIVER_LIMITED) ? Yii::t('policy', 'Водитель') : Yii::t('policy', 'Родственник'); ?>">
                <input type="hidden" id="label_add_driver_0" value="<?= Yii::t('policy', 'Добавить родственник'); ?>">
                <input type="hidden" id="label_add_driver_1" value="<?= Yii::t('policy', 'Добавить водитель'); ?>">
                <?php ActiveForm::end(); ?>

            </div>

        </div>
        <div class="col-lg-4 col-12">
            <div class="calculator-card position-sticky pt-2 policy_price-block">

                <div class="overlay-right" style="display: none;">
                    <div class="spinner"></div>
                </div>
                <div class="contact-us-page__info mb-3 ">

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
                            <!--| mb-0 text-bold mb-2 |-->
                            <?php echo $model->getAttributeLabel('owner_orgname'); ?>:
                        </div>
                        <div class="calculator-card__value mb-2">
                            <span class="calc_vehicle_type_name text-muted">
                                <?= $model->owner_orgname ?>
                            </span>
                        </div>
                    </div>

                    <div class="calculator-card__item">
                        <div class="calculator-card__label text-bold mb-1 h5">
                            <!--| mb-0 text-bold mb-2 |-->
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
                            <!--| mb-0 text-bold mb-2 |-->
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
                            <!--| mb-0 text-bold mb-2 |-->
                            <?php echo Yii::t('policy', 'Texnik pasport seriyasi va raqami') ?>:
                        </div>
                        <div class="calculator-card__value mb-2">
                            <span class="calc_vehicle_type_name text-muted">
                                <?= $model->fullTechPassNumber ?>
                            </span>
                        </div>
                    </div>

                    <?php if (!empty($model->region_id)): ?>
                        <div class="calculator-card__item">
                            <div class="calculator-card__label text-bold mb-1 h5">
                                <!--| mb-0 text-bold mb-2 |-->
                                <?= Yii::t('policy', 'Hudud'); ?>:
                            </div>
                            <div class="calculator-card__value mb-2">
                            <span class="calc_vehicle_type_name text-muted">
                                    <span><?= $model->_getUseTerritoryList($model->region_id) ?></span>
                            </span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <h4 class="fs-5 text-black fw-bold mt-3 pt-3 mb-2 pb-2">
                        <?= Yii::t('policy', 'Sug`urta kompaniyasi:'); ?>
                    </h4>

                    <div class="calculator-card__item">
                        <div class="calculator-card__label text-bold mb-1 h5">
                            <!--| mb-0 text-bold mb-2 |-->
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
                            <span><?= $model->_getPeriodList($model->period_id) ?></span>
                        </div>
                    </div>

                    <?php Pjax::end(); ?>
                </div>
            </div>
        </div>
    </div>
    <!--
    ms-auto me-0
    -->
<?php
$labelDriver = ($model->driver_limit_id == PolicyOsgo::DRIVER_LIMITED) ? Yii::t('policy', 'Водитель') : Yii::t('policy', 'Родственник');
$jsPjax = <<<JS

JS;

$this->registerJs($jsPjax);
?>
<?php //Pjax::end(); ?>

<?php

$get_tech_pass_data = Url::to(['osgo/get-tech-pass-data']);
$get_driver_summary = Url::to(['osgo/get-driver-summary']);
$get_pass_birthday = Url::to(['osgo/get-pass-birthday-data']);
$get_pass_pinfl = Url::to(['osgo/get-pass-pinf-data']);
$JS = <<<JS
$(function() {
        
        $('#policy-osgo-form').submit(function() {
            this.submit();
            overlay.show();
        });
        
});
JS;
$this->registerJs($JS);
?>
<?php
$script = <<<JS
function toggleOwnerFields() {
    if ($("#policyosgo-owner_fy").is(":checked")) {

        $(".field-policyosgo-owner_orgname").show();
        $(".field-policyosgo-owner_inn").show();

        $(".field-policyosgo-owner_pass_sery").hide();
        $(".field-policyosgo-owner_pass_num").hide();
        $(".field-policyosgo-owner_pinfl").hide();
        $(".field-policyosgo-owner_last_name").hide();
        $(".field-policyosgo-owner_first_name").hide();
        $(".field-policyosgo-owner_middle_name").hide();
        $(".field-policyosgo-owner_birthday").hide();

        $("#check-owner").closest(".series-two-things-right-last-btn").hide();

    } else {
        $(".field-policyosgo-owner_orgname").hide();
        $(".field-policyosgo-owner_inn").hide();

        $(".field-policyosgo-owner_pass_sery").show();
        $(".field-policyosgo-owner_pass_num").show();
        $(".field-policyosgo-owner_pinfl").show();
        $(".field-policyosgo-owner_last_name").show();
        $(".field-policyosgo-owner_first_name").show();
        $(".field-policyosgo-owner_middle_name").show();
        $(".field-policyosgo-owner_birthday").show();

        $("#check-owner").closest(".series-two-things-right-last-btn").show();
    }
}

toggleOwnerFields();

$("#policyosgo-owner_fy").on("change", function() {
    toggleOwnerFields();
});
JS;

$this->registerJs($script);
$js = <<<JS
function fillOwnerOrgName() {
    if (!$("#policyosgo-owner_fy").is(":checked")) {
        let last = $("#policyosgo-owner_last_name").val() || "";
        let first = $("#policyosgo-owner_first_name").val() || "";
        let middle = $("#policyosgo-owner_middle_name").val() || "";

        let fullName = (last + " " + first + " " + middle).trim();
        $("#policyosgo-owner_orgname").val(fullName);
    }
}

$("#policyosgo-owner_last_name, #policyosgo-owner_first_name, #policyosgo-owner_middle_name").on("input", fillOwnerOrgName);
JS;

$this->registerJs($js);

?>






