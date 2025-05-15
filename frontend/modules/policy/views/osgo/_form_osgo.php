<?php

use backend\modules\policy\models\PolicyOsgo;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;

/* @var $model \backend\modules\policy\models\PolicyOsgo */
/* @var $companies \backend\modules\policy\models\Company */
/* @var $company \backend\modules\policy\models\Company */
/* @var $result array */
/* @var $type string */

?>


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
<div class="field modal__field col-12 d-none">
    <?php $label = $model->getAttributeLabel('vehicle_owner_type');?>
    <?= $form->field($model, 'vehicle_owner_type')->radioList(PolicyOsgo::getVehicleOwnerTypeList(), [
        'class' => 'field__input form-control ',
        'item' => function ($index, $label, $name, $checked, $value) {
            $checked = $checked ? 'checked' : '';
            return "<label class='checkbox me-4'><input type='radio' {$checked} name='{$name}' value='{$value}'><i class='ms-1'></i>{$label}</label>";
        }
    ])->label($label, ['class' => 'control-label fs-7 fw-bold text-black my-2']) ?>
</div>
<div class="clearfix"></div>

<div class="col-lg-2">
    <?php echo Html::hiddenInput('type', "osgo"); ?>
    <?php $label = $model->getAttributeLabel('vehicle_gov_number'); ?>
    <?= $form->field($model, 'vehicle_gov_number')
        ->textInput(['type' => 'text',
            'minlength' => PolicyOsgo::VEHICLE_GOV_NUMBER_LENGTH_MIN,
            'maxlength' => PolicyOsgo::VEHICLE_GOV_NUMBER_LENGTH_MAX,
            'autocomplete' => 'off',
            'class' => 'field__input form-control on-change-vehicle form__anketa latin_letters_and_number',
            'oninput' => 'this.value = this.value.toUpperCase()',
            'placeholder' => Yii::t('policy', '01A001AA'),
        ])->label($label, ['class' => 'control-label fs-7 fw-bold text-black my-2']) ?>
</div>
<div class="col-lg-2 col-4 tech_series">
    <?php $label = Yii::t('policy', 'Texnik pasport seriyasi va raqami'); ?>
    <?= $form->field($model, 'tech_pass_series', ['options' => ['class' => 'form-group']])->textInput([
        'maxlength' => 3,
        'autocomplete' => 'off',
        'class' => 'field__input form-control latin_letters_no_number  on-change-vehicle form__anketa',
        'oninput' => 'this.value = this.value.toUpperCase()',
        'placeholder' => Yii::t('policy', 'AAF'),
    ])->label($label, ['class' => 'control-label d-block w-100 fs-7 fw-bold text-black text-nowrap my-2']) ?>
</div>
<div class="col-lg-3 col-8">
    <?php $label = $model->getAttributeLabel('tech_pass_number'); ?>
    <?= $form->field($model, 'tech_pass_number', ['options' => ['class' => 'form-group']])->textInput([
        'maxlength' => 7,
        'autocomplete' => 'off',
        'class' => 'field__input form-control only_number on-change-vehicle form__anketa',
        'placeholder' => Yii::t('policy', '0000000'),
        'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)',
    ])->label('label', ['class' => 'control-label invisible  my-2']) ?>
</div>
<div class="col-lg-3 col-md-7 col-sm-6 col-12">
    <div class="row justify-content-start">
        <div class="col-12 position-relative">
            <?php $label = $model->getAttributeLabel('driver_limit_id'); ?>
            <?= $form->field($model, "driver_limit_id", ['options' => ['class' => 'form-group ']])->dropDownList($model->_getDriverLimitList(), [
                'multiple' => false,
                'maximumSelectionLength' => 1,
                'class' => 'field__input change-driver_limit form-select get-calc-ajax',
            ])->label($label, ['class' => 'control-label d-block w-100 overflow-visible visible ws-nowrap fs-7 fw-bold text-black my-2']) ?>
        </div>
    </div>
</div>
<div class="col-lg-2 col-md-5 col-sm-6 col-12">
    <div class="h-100 ">
        <label class="control-label d-sm-block d-none w-100 invisible fs-7 fw-bold text-black my-2">button</label>
        <div class="cursor-responsive-calculate-js <?= (!empty($result['osgo']['prem'])) ? 'cursor-not-allowed' : '' ?>">
            <button type="submit" class="btn btn-primary primary-radius py-2 fs-7 fw-bold w-100 mt-2 mt-sm-0 <?= (!empty($result['osgo']['prem'])) ? 'disabled' : '' ?>">
                <?= Yii::t('frontend', 'Расчет') ?>
            </button>
        </div>
    </div>
</div>
<?php ActiveForm::end(); ?>
<div class="row gx-5 gy-3 justify-content-between mt-4">
    <?php if (!empty($companies)): ?>

        <?php foreach ($companies as $key => $company): ?>
            <div class="col-12 col-lg-3 col-md-6">
                <div class="organization h-100">
                    <div class="row align-items-center justify-content-between bg-white primary-shadow primary-radius p-3 primary-border h-100">
                        <div class="col-12 mb-3">
                            <div class="calc-company-logo mx-auto">
                                <img class="w-100 object-fit-contain" height="50" src="<?= $company->logo ?>" alt="">
                            </div>
                        </div>
                        <div class="col-12 mt-auto">
                            <div class="row align-items-center justify-content-between">
                                <div class="col-3 d-none invisible <?= (!empty($result['osgo']['prem'])) ? '' : 'ms-auto' ?>">
                                    <div class="circular-progress <?= (!empty($result['osgo']['prem'])) ? '' : 'ms-auto' ?>"
                                         style="background:
                                             conic-gradient(#479179 calc(<?= $company->rate ?>deg*3.6), #e9ecef calc(<?= $company->rate ?>deg*3.6));">
                                        <div class="value-container"><?= $company->rate ?>%</div>
                                    </div>
                                </div>
                                <?php if (!empty($result['osgo']['prem'])): ?>
                                    <div class="col-12 ">
                                        <div class="row align-items-center justify-content-center">
                                            <div class="col-12">
                                                <div class="fs-7 fw-bold text-black text-center d-flex justify-content-center align-items-center">
                                                    <div class="text-black d-none"><?= Yii::t('frontend', '1 yil') ?></div>
                                                    <div class="fs-7"><?= Yii::t('frontend', 'UZS') ?> <?= number_format($result['osgo']['prem']) ?></div>
                                                </div>
                                            </div>
                                            <div class="col-12 mt-2">
                                                <div class="d-flex align-items-center justify-content-center">
                                                    <div class="d-inline-block cursor-responsive-js">
                                                        <a href="<?= Url::to(['/policy/osgo/form', 'cid' => $company->id]) ?>"
                                                           class="btn btn-primary d-flex align-items-center justify-content-center primary-radius p-2 run-loader fs-8 buy-now-js ms-auto"
                                                           style="width: max-content"
                                                           data-pjax="0">
                                                            <span class="d-lg-block"><?= Yii::t('frontend', 'Купить') ?></span>
                                                            <i class="bx bx-cart-add bx-sm d-inline-block d-lg-none"></i>
                                                        </a>
                                                    </div>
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


<?php
$progressValue = 0;
$JS = <<<JS

    $(document).on('keyup', '#policyosgo-vehicle_gov_number', function(e) {
        let minlength = $(this).attr('minlength');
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
    $(document).delegate('.get-calc-ajax','change',  function(e) {
        $(".activate").trigger('click')
    })
JS;

$this->registerJs($JS);

?>
