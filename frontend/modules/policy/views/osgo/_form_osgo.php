<?php

use backend\modules\policy\models\PolicyOsgo;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;

/* @var $model \backend\modules\policy\models\PolicyOsgo */
/* @var $companies \backend\modules\policy\models\Company */
/* @var $company \backend\modules\policy\models\Company */
/* @var $result array */

$isShow = !empty($result['osgo']['prem']);

?>
<?php if (!empty($companies) || 1): ?>
    <?php Pjax::begin([
        'id' => 'pjax_policy_osgo_calc_result',
        'enablePushState' => false,
    ]); ?>

    <!--==================== OSAGO CALCULATOR FORM ====================-->
    <div class="container-lg container-fluid ps-0 pe-0 d-flex justify-content-center position-relative">
        <?php if (is_front()): ?>
        <?php else: ?>
            <div class="bottom-image">
                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/rectangle.svg" class="z-n1 position-absolute"
                     alt="">
            </div>
        <?php endif; ?>
        <div class="<?php if (is_front()): ?><?php else: ?>kalkulator-polis d-flex align-items-center flex-column position-relative z-3<?php endif; ?> d-flex align-items-center flex-column position-relative z-3 ">
            <?php if (is_front()): ?>
            <?php else: ?>
            <div class="group-image position-absolute">
                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/Group 4.svg" alt="">
            </div>
            <?php endif; ?>
            <?php if (is_front()): ?>

            <?php else: ?>
            <div class="kalkulator-title d-none d-md-block pt-5 mb-md-4 mb-2">
                <h1 class="fw-bold"><?= Yii::t('frontend', 'Kalkulyator') ?></h1>
            </div>
            <?php endif; ?>
            <!-- OSAGO Form -->
            <div class="kalkulator-input pt-md-0 pt-3 mb-lg-4 d-flex align-items-center flex-column">
                <?php $form = ActiveForm::begin([
                    'id' => 'policy-osgo-form',
                    'action' => ['index'],
                    'method' => 'post',
                    'options' => [
                        'data-pjax' => true,
                        'enableAjaxValidation' => true,
                        'class' => 'osgo-form',
                    ]
                ]); ?>

                <?php if (!$model->isNewRecord): ?>
                    <?= Html::activeHiddenInput($model, 'id'); ?>
                <?php endif; ?>

                <!-- Calculate Button -->
                <div class="col-12 px-md-3">
                    <div class="field modal__field d-flex justify-content-center justify-content-md-start col-12 mb-4">
                        <?php $label = $model->getAttributeLabel('vehicle_owner_type'); ?>
                        <?= $form->field($model, 'vehicle_owner_type')->radioList(
                                PolicyOsgo::getVehicleOwnerTypeList(),
                                [ 'encode' => false, 'separator' => '',
                                    'class' => 'd-flex flex-wrap gap-3',
                                    'item' => function ($index, $label, $name, $checked, $value) {
                                    $checked = $checked ? 'checked' : '';
                                    return "
                                     <label class='d-flex align-items-center border rounded px-3 py-2 shadow-sm cursor-pointer'>
                                      <input type='checkbox' {$checked} name='{$name}' value='{$value}' class='form-check-input me-2' style='width:15px !important; height:15px; margin: 0'> 
                                      <span>{$label}</span> </label> ";
                                    } ] )->label($label, ['class' => 'control-label fs-7 fw-bold text-black my-2']) ?>
                        </div>

                </div>
                <div class="col-12 d-md-flex mb-4">
                    <div class="kalkulator-inputs-blog px-md-3 d-md-flex">

                    
                    <!-- Car Number -->
                    <div class="d-flex mb-4 mb-md-0 align-items-start flex-column form-style">
                        <label for="vehicle_gov_number" class="form-label fw-medium ms-1">
                            <?= $model->getAttributeLabel('vehicle_gov_number') ?> <span>*</span>
                        </label>
                        <div class="input-wrapper d-flex flex-column position-relative">
                            <?= $form->field($model, 'vehicle_gov_number')->textInput([
                                'minlength' => PolicyOsgo::VEHICLE_GOV_NUMBER_LENGTH_MIN,
                                'maxlength' => PolicyOsgo::VEHICLE_GOV_NUMBER_LENGTH_MAX,
                                'autocomplete' => 'off',
                                'class' => 'form-control kalkulator-number latin_letters_and_number form-style on-change-vehicle change-driver_limit',
                                'oninput' => 'this.value = this.value.toUpperCase()',
                                'placeholder' => Yii::t('policy', '01A001AA'),
                            ])->label(false) ?>
                        </div>
                    </div>

                    <!-- Tech Passport -->
                    <div class="ms-md-4 me-md-4 mb-4 mb-md-0 d-flex align-items-start flex-column form-style">
                        <label class="form-label fw-medium ms-1">
                            <?= Yii::t('policy', 'Texnik pasport seriyasi va raqami') ?> <span>*</span>
                        </label>
                        <div class="kalkulator-input d-flex">
                            <div class="d-flex flex-column">
                                <?= $form->field($model, 'tech_pass_series')->textInput([
                                    'minlength' => PolicyOsgo::TECH_PASS_SERIES_LENGTH_MIN,
                                    'maxlength' => PolicyOsgo::TECH_PASS_SERIES_LENGTH_MAX,
                                    'autocomplete' => 'off',
                                    'class' => 'form-control form-aag form-style on-change-vehicle change-driver_limit',
                                    'oninput' => 'this.value = this.value.toUpperCase()',
                                    'placeholder' => Yii::t('policy', 'AAF'),
                                ])->label(false) ?>
                            </div>
                            <div class="d-flex flex-column position-relative input-wrapper">
                                <?= $form->field($model, 'tech_pass_number')->textInput([
                                    'minlength' => PolicyOsgo::TECH_PASS_NUMBER_LENGTH_MIN,
                                    'maxlength' => PolicyOsgo::TECH_PASS_NUMBER_LENGTH_MAX,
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
                        <div class="custom-select-wrapper px-0">
                            <?= $form->field($model, 'driver_limit_id', [
                                'options' => ['class' => 'form-group w-100'],
                            ])->dropDownList(
                                $model->_getDriverLimitList(),
                                [
                                    'class' => 'form-control get-calc-ajax custom-dropdown-select on-change-vehicle change-driver_limit',
                                ]
                            )->label($model->getAttributeLabel('driver_limit_id'), ['class' => 'form-label fw-medium ms-1']) ?>
                        </div>
                    </div>

                    <!-- Vehicle type Dropdown -->
                    <div class="input-wrapper kalkulator-dropown d-flex align-items-center align-items-md-start flex-column">
                        <div class="custom-select-wrapper px-0">
                            <?php $label = $model->getAttributeLabel('vehicle_type_id'); ?>
                            <?= $form->field($model, 'vehicle_type_id', ['options' => ['class' => 'form-group']])
                                    ->dropDownList(
                                            $model->getVehicleTypesList(),
                                            [
                                                    'class' => 'form-control get-calc-ajax custom-dropdown-select on-change-vehicle change-driver_limit',
                                                    'prompt' => Yii::t('policy', '{label}ни танланг', ['label' => $label]),
                                            ]
                                    )
                                    ->label($label, ['class' => 'form-label fw-medium ms-1']) ?>

                        </div>
                    </div>

                    </div>
                </div>

                <?php ActiveForm::end(); ?>

                <!-- Calculate Button -->
                <div class="col-lg-2 col-md-6 col-sm-6 col-12 mb-md-5 mb-3 d-flex justify-content-center">
                    <div class="h-100">
                        <label class="control-label d-block w-100 invisible fs-7 fw-bold text-black my-2"></label>
                        <div class="cursor-responsive-calculate-js <?= (!empty($result['osgo']['prem'])) ? 'cursor-not-allowed' : '' ?>">
                            <button type="submit"
                                    class="border-0 kalkulator-akkardion fw-medium calculate-result-js scrollButton-js fs-7 fw-bold <?= (!empty($result['osgo']['prem'])) ? 'disabled' : '' ?>">
                                <?= Yii::t('frontend', 'Hisoblash') ?>
                            </button>
                        </div>
                    </div>
                </div>
                <?php  // Identity orqali tekshiramiz
                if ((Yii::$app->user->can('agent') && Yii::$app->user->identity->can_use_api) && 0) :?>
                    <div class="col-12">
                        <div class="d-flex justify-content-end align-items-end">
                            <a href="<?= Url::to(['/policy/osgo/check-osgo'])?>" class="link-primary" target="_blank"><?= Yii::t('policy', "Mavjud Polis orqali ma'lumotlarni yuklash")?></a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Results Section -->
            <div class="collapse mb-md-5 mb-4 <?= $result ? 'show' : '' ?>" id="collapseExample">
                <?php if (!empty($companies)): ?>
                    <div class="insurance-company d-flex flex-column align-items-center">
                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/company-line.svg"
                             class="company-line" alt="">
                        <div class="kalkulator-title pt-4 mb-4">
                            <h1 class="fw-bold text-center"><?= Yii::t('frontend', "Sug'urta kompaniyalari") ?></h1>
                        </div>

                        <div class="row px-md-5 px-3 gy-4">
                            <div class="col-md-12 col-sm-6 d-none d-md-flex col-12">
                                <div class="kalkulator-sugurta d-flex flex-column align-items-center">
                                    <div class="header-row d-flex align-items-center justify-content-between">
                                        <div class="column-insurance fw-semibold"><?= Yii::t('frontend', 'Kompaniyalar') ?></div>
                                        <div class="column-term fw-semibold"><?= Yii::t('frontend', 'Muddati') ?></div>
                                        <div class="column-price fw-semibold"><?= Yii::t('frontend', 'Narxi') ?></div>
                                    </div>
                                </div>
                            </div>

                            <?php foreach ($companies as $company): ?>
                                <div class="col-md-12 col-sm-6 col-12">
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
                <?php elseif (!empty($result)): ?>
                    <section class="calculator-section py-1" id="purchase">
                        <div class="container">
                            <div class="calculator-box p-5 mx-auto">
                                <h5 class="text-black fw-bold fs-3 text-center"><?= Yii::t('policy', 'Yuqoridagi shartlarga mos sug`urta kompaniyasi topilmadi!') ?></h5>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <?php
// Bu script Pjax tashqarisida bo‘lishini tekshirish kerak
    $flashes = Yii::$app->session->getAllFlashes();
    $js = '';
    foreach ($flashes as $type => $messages) {
        if (is_array($messages)) {
            foreach ($messages as $message) {
                $js .= "toastr['$type']('$message');";
            }
        } else {
            $js .= "toastr['$type']('$messages');";
        }
    }

    $this->registerJs("
    $(document).off('pjax:end.toastr').on('pjax:end.toastr', function() {
        $js
    });
");
    ?>
    <?php Pjax::end(); ?>
<?php endif; ?>

<script>
    document.addEventListener('click', function (e) {
        if (e.target.closest('.calculate-result-js')) {
            e.preventDefault();
            $('#policy-osgo-form').trigger('submit');
        }
    });
</script>
