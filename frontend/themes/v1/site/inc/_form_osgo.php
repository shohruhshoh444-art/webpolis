<?php

use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOsgo;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;

/* @var $model PolicyOsgo */
/* @var $companies Company */
/* @var $company Company */
/* @var $result array */
/* @var $type string */
$isShow = !empty($result['osgo']['prem']);
?>
<?php $form = ActiveForm::begin([
    'id' => 'policy-osgo-form',
    'options' => [
        'data-pjax' => true,
        'enableAjaxValidation' => true,
        'class' => 'container-mini mx-auto mb-xl-4 pb-5',
    ]
]); ?>
<?php
// necessary for update action.
if (!$model->isNewRecord) {
    echo Html::activeHiddenInput($model, "id");
}
?>
<div class="row row-gap-3">
    <div class="col-lg-3 col-sm-5">
        <?php echo Html::hiddenInput('type', "osgo"); ?>
        <?php $label = $model->getAttributeLabel('vehicle_gov_number'); ?>
        <?= $form->field($model, 'vehicle_gov_number')
            ->textInput(['type' => 'text',
                'maxlength' => 8,
                'autocomplete' => 'off',
                'class' => 'form-control text-black on-change-vehicle mask-vehicle-gov-number',
                'oninput' => 'this.value = this.value.toUpperCase()',
                'placeholder' => Yii::t('policy', '01A001AA'),
            ])->label($label . Html::tag('span', '*', ['class' => 'text-secondary ms-1']), ['class' => 'form-label fs-8 text-light-emphasis']) ?>
    </div>
    <div class="col-lg-4 col-sm-7">
        <div class="d-flex">
            <div class="w-25 me-2">
                <?php $label = Yii::t('policy', 'Texnik pasport seriyasi va raqami'); ?>
                <?= $form->field($model, 'tech_pass_series', ['options' => ['class' => 'form-group']])->textInput([
                    'maxlength' => 3,
                    'autocomplete' => 'off',
                    'class' => 'form-control text-black on-change-vehicle mask-tech-series',
                    'oninput' => 'this.value = this.value.toUpperCase()',
                    'placeholder' => Yii::t('policy', 'AAG'),
                ])->label($label . Html::tag('span', '*', ['class' => 'text-secondary ms-1']), ['class' => 'form-label fs-8 text-light-emphasis text-nowrap']) ?>
            </div>
            <div class="w-75">
                <?php $label = $model->getAttributeLabel('tech_pass_number'); ?>
                <?= $form->field($model, 'tech_pass_number', ['options' => ['class' => 'form-group']])->textInput([
                    'maxlength' => 7,
                    'autocomplete' => 'off',
                    'class' => 'form-control text-black on-change-vehicle',
                    'placeholder' => Yii::t('policy', '0000000'),
                    'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)',
                ])->label('x' . Html::tag('span', '*', ['class' => 'text-secondary ms-1']), ['class' => 'form-label fs-8 text-light-emphasis invisible']) ?>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-10 col-sm-9 col-8">
        <?php $label = $model->getAttributeLabel('driver_limit_id'); ?>
        <?= $form->field($model, "driver_limit_id", ['options' => ['class' => 'form-group ']])->dropDownList($model->_getDriverLimitList(), [
            'multiple' => false,
            'maximumSelectionLength' => 1,
            'class' => 'form-select text-black change-driver_limit get-calc-ajax',
        ])->label($label . Html::tag('span', '*', ['class' => 'text-secondary ms-1']), ['class' => 'form-label fs-8 text-light-emphasis text-nowrap']) ?>
    </div>
    <div class="col-md-2 col-sm-3 col-4">
        <div class="d-flex align-items-start h-72px cursor-responsive-calculate-js <?= (!empty($result['osgo']['prem'])) ? 'cursor-not-allowed' : '' ?>">
            <button type="submit"
                    class="btn btn-primary primary-radius transition calculate-result-js scrollButton-js fs-7 fw-bold mt-auto py-2 w-100Mb <?= ($isShow) ? 'disabled' : '' ?>">
                <?= Yii::t('frontend', 'Расчет') ?>
            </button>
        </div>
    </div>
</div>
<?php ActiveForm::end(); ?>

<?php if (!empty($companies)): ?>
    <!-- Hide Block -->
    <div class="container-mini mx-auto d-flex align-items-sm-start align-items-center flex-column pt-3 row-gap-3 border-top-dashed <?= $isShow ? '' : 'd-none' ?>">T
        <h4 class="fs-5 fw-semibold text-block text-sm-start text-center mt-3"><?= Yii::t('policy','Результаты'); ?></h4>
        <?php foreach ($companies as $company): ?>
            <div class="d-flex calc-result justify-content-sm-between justify-content-center flex-wrap align-items-center primary-radius bg-white row-gap-2 column-gap-3 w-100">
                <div class="calc-result-img align-content-center">
                    <img class="w-100" src="<?= $company->logo ?>" alt="">
                </div>
                <div class="d-flex align-items-center">
                    <p class="text-light-emphasis"><?= Yii::t('frontend', '1 yil') ?></p>
                    <h5 class="fw-semibold fs-7 text-black ms-4 me-3"><?= Yii::t('frontend', 'UZS') ?> <?= isset($result['osgo']['prem']) ? number_format($result['osgo']['prem']) : '' ?></h5>
                    <a href="<?= Url::to(['/policy/osgo/form', 'cid' => $company->id]) ?>" class="btn btn-primary primary-radius fw-semibold text-white fs-8 ms-3" data-pjax="0"><?= Yii::t('frontend', 'Купить') ?></a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="container-mini mx-auto d-flex align-items-sm-start align-items-center flex-column pt-3 row-gap-3 border-top-dashed">
        <div class="d-flex calc-result justify-content-sm-between justify-content-center flex-wrap align-items-center primary-radius bg-white row-gap-2 column-gap-3 w-100">
            <h5 class="fw-semibold fs-7 text-yellow ms-4 me-3"><?= Yii::t('frontend', 'Berilgan parametrlarga mos kompaniya topilmadi!') ?></h5>
        </div>
    </div>
<?php endif; ?>
<?php
$progressValue = 0;
$JS = <<<JS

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
   
    $(document).delegate('.get-calc-ajax','change',  function(e) {
        $(".activate").trigger('click')
    })
    
JS;

$this->registerJs($JS, View::POS_END);

?>
