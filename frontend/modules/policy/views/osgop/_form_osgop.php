<?php

use backend\modules\policy\models\PolicyOsgo;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

/* @var $model \backend\modules\policy\models\PolicyOsgo */
/* @var $companies \backend\modules\policy\models\Company */
/* @var $result array */

?>

<?php $form = ActiveForm::begin([
    'id' => 'policy-osgo-form',
    'options' => [
        'data-pjax' => true,
        'enableAjaxValidation' => true,
        'class' => 'row g-4',
    ]
]); ?>

<?= Html::hiddenInput('type', 'osgop') ?>

<div class="col-12">
    <div class="bg-white rounded-4 shadow-sm p-4">
        <div class="row g-3">
            <div class="col-lg-3 col-md-6">
                <?= $form->field($model, 'vehicle_gov_number')->textInput([
                    'type' => 'text',
                    'minlength' => PolicyOsgo::VEHICLE_GOV_NUMBER_LENGTH_MIN,
                    'maxlength' => PolicyOsgo::VEHICLE_GOV_NUMBER_LENGTH_MAX,
                    'autocomplete' => 'off',
                    'class' => 'form-control form__anketa latin_letters_and_number on-change-vehicle py-3 fs-6 rounded-3 border-2',
                    'oninput' => 'this.value = this.value.toUpperCase()',
                    'placeholder' => Yii::t('policy', '01A001AA'),
                ])->label($model->getAttributeLabel('vehicle_gov_number'), [
                    'class' => 'form-label fw-bold text-dark mb-2'
                ]) ?>
            </div>

            <div class="col-lg-3 col-md-4 col-5">
                <?= $form->field($model, 'tech_pass_series')->textInput([
                    'maxlength' => 3,
                    'autocomplete' => 'off',
                    'class' => 'form-control form__anketa latin_letters_no_number on-change-vehicle py-3 fs-6 rounded-3 border-2 auto-next',
                    'oninput' => 'this.value = this.value.toUpperCase()',
                    'placeholder' => Yii::t('policy', 'AAF'),
                    'data-next' => 'policyosgo-tech_pass_number'
                ])->label(Yii::t('policy', 'Texnik pasport seriyasi'), [
                    'class' => 'form-label fw-bold text-dark mb-2 text-nowrap'
                ]) ?>
            </div>

            <div class="col-lg-3 col-md-8 col-7">
                <?= $form->field($model, 'tech_pass_number')->textInput([
                    'maxlength' => 7,
                    'autocomplete' => 'off',
                    'class' => 'form-control form__anketa only_number on-change-vehicle py-3 fs-6 rounded-3 border-2',
                    'placeholder' => Yii::t('policy', '0000000'),
                    'onkeypress' => 'return (event.charCode >= 48 && event.charCode <= 57)',
                ])->label(Yii::t('policy', 'Texnik pasport raqami'), [
                    'class' => 'form-label fw-bold text-dark mb-2'
                ]) ?>
            </div>

            <div class="col-lg-3 col-md-6">
                <?= $form->field($model, 'kafolat_vehicle_type_id')->dropDownList(
                    PolicyOsgo::getVehicleTypesKafolat(),
                    [
                        'class' => 'form-select on-change-vehicle py-3 fs-6 rounded-3 border-2',
                    ]
                )->label(Yii::t('policy', 'Транспорт тури (Kafolat)'), [
                    'class' => 'form-label fw-bold text-dark mb-2'
                ]) ?>
            </div>

            <div class="col-lg-3 col-md-6 col-12 mx-auto d-flex align-items-end">
                <button type="submit"
                        class="btn btn-danger w-100 py-3 fs-6 fw-bold rounded-3 shadow-sm calculate-btn-osgop <?= !empty($result['osgop']['prem']) ? 'disabled' : '' ?>">
                    <i class="bi bi-calculator me-2"></i><?= Yii::t('frontend', 'Расчет') ?>
                </button>
            </div>
        </div>
    </div>
</div>

<?php ActiveForm::end(); ?>

<?php
$js = <<<JS
// Auto-next functionality
document.querySelectorAll('.auto-next').forEach(function(input){
    input.addEventListener('input', function(){
        let max = this.getAttribute('maxlength');
        let nextId = this.dataset.next;
        if(this.value.length >= max && nextId){
            let next = document.getElementById(nextId);
            if(next){ next.focus(); }
        }
    });
});

// Re-enable calculate button when inputs change
document.querySelectorAll('.on-change-vehicle').forEach(function(input){
    input.addEventListener('input', function(){
        let calculateBtn = document.querySelector('.calculate-btn-osgop');
        if(calculateBtn){
            calculateBtn.classList.remove('disabled');
        }
    });
});
JS;
$this->registerJs($js);
?>

<div class="row g-4 mt-2">
    <?php if (!empty($companies) && (!empty($result['osgop']['prem']))): ?>
        <?php foreach ($companies as $key => $company): ?>
            <div class="col-12 col-lg-3 col-md-6">
                <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden transition" style="transition: transform 0.3s ease, box-shadow 0.3s ease;" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 24px rgba(0,0,0,0.12)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='';">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="text-center mb-4 p-3 bg-light rounded-3">
                            <img src="<?= $company->logo ?>" alt="<?= $company->name ?>" class="img-fluid" style="max-height: 60px; object-fit: contain;">
                        </div>
                        <?php 
                        $prem = 0;
                        if ($company->id == \backend\modules\policy\models\Company::COMPANY_KAFOLAT && !empty($result['osgop_kafolat']['prem'])) {
                            $prem = $result['osgop_kafolat']['prem'];
                        } elseif (!empty($result['osgop']['prem'])) {
                            $prem = $result['osgop']['prem'];
                        }
                        if ($prem > 0): ?>
                            <div class="text-center mb-4 flex-grow-1">
                                <div class="text-muted small mb-1"><?= Yii::t('policy', 'Полис нархи') ?></div>
                                <div class="fs-4 fw-bold text-danger"><?= number_format($prem) ?> <span class="fs-6"><?= Yii::t('policy', 'сўм') ?></span></div>
                            </div>
                            <a href="<?= Url::to(['/policy/osgop/form', 'cid' => $company->id]) ?>"
                               class="btn btn-danger w-100 py-3 fw-bold rounded-3 shadow-sm"
                               data-pjax="0">
                                <i class="bi bi-cart-check me-2"></i><?= Yii::t('frontend', 'Купить') ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php elseif (isset($result['osgop']['prem'])): ?>
        <div class="col-12">
            <div class="alert alert-warning border-0 rounded-4 shadow-sm text-center py-5">
                <i class="bi bi-exclamation-triangle fs-1 text-warning mb-3 d-block"></i>
                <h4 class="fw-bold mb-2"><?= Yii::t('policy', 'Mavjud sug`urta kompaniyasi topilmadi!') ?></h4>
                <p class="text-muted mb-0"><?= Yii::t('policy', 'Iltimos, keyinroq qayta urinib ko\'ring') ?></p>
            </div>
        </div>
    <?php endif; ?>
</div>
