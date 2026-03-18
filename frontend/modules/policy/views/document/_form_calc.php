<?php

use backend\modules\handbook\models\HandbookDocType;
use backend\modules\policy\models\PolicyAccident;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model PolicyAccident */
/* @var $companies backend\modules\policy\models\Company[] */
/* @var $result array */
/* @var $tariffs array */
?>

<?php $form = ActiveForm::begin([
    'id' => 'document-calc-form',
    'options' => [
        'data-pjax' => true,
        'class' => 'row g-4',
    ]
]); ?>

<div class="col-12">
    <div class="bg-white rounded-4 shadow-sm p-4 border-top border-4 border-danger">
        <div class="row g-3">
            <!-- Number of Persons -->
            <div class="col-md-4">
                <?= $form->field($model, '_persons_count')->dropDownList(
                    array_combine(range(1, 1), range(1, 1)),
                    [
                        'class' => 'form-select py-3 fs-6 rounded-3 border-2',
                    ]
                )->label(Yii::t('policy', 'Sug\'urtalanganlar soni'), [
                    'class' => 'form-label fw-bold text-dark mb-2'
                ]) ?>
            </div>

            <!-- Coverage Sum (Sum Insured) -->
            <div class="col-md-4">
                <?= $form->field($model, 'amount_otv_uzs')->textInput([
                    'type' => 'number',
                    'class' => 'form-control py-3 fs-6 rounded-3 border-2',
                    'placeholder' => Yii::t('policy', 'Summani kiriting (masalan: 1000000)')
                ])->label(Yii::t('policy', 'Sug\'urta summasi (Qoplama)'), [
                    'class' => 'form-label fw-bold text-dark mb-2'
                ]) ?>
            </div>

            <!-- Calculate Button -->
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" 
                        class="btn btn-danger w-100 py-3 fs-6 fw-bold rounded-3 shadow-sm calculate-btn-document <?= !empty($result) ? 'disabled' : '' ?>">
                    <i class="bi bi-calculator me-2"></i><?= Yii::t('policy', 'Ҳисоблаш') ?>
                </button>
            </div>
        </div>

        <!-- Document Types -->
<!--        <div class="row mt-4">-->
<!--            <div class="col-12">-->
<!--                <h6 class="fw-bold text-muted mb-3 small text-uppercase letter-spacing-1">-->
<!--                    <i class="bi bi-file-earmark-text me-2"></i>--><?php //= Yii::t('policy', 'Sug\'urtalanadigan hujjatlar turi') ?>
<!--                </h6>-->
<!--                <div class="doc-type-selection bg-light p-3 rounded-3">-->
<!--                    --><?php //= $form->field($model, 'doc_type')->checkboxList($model->getDocTypeList(), [
//                        'class' => 'd-flex flex-wrap gap-4',
//                        'item' => function ($index, $label, $name, $checked, $value) {
//                            $checked = $checked ? 'checked' : '';
//                            return "<div class='form-check'>
//                                <input class='form-check-input' type='checkbox' {$checked} name='{$name}' value='{$value}' id='doc_type_{$value}' style='transform: scale(1.2);'>
//                                <label class='form-check-label ms-2 fw-medium' for='doc_type_{$value}'>{$label}</label>
//                            </div>";
//                        }
//                    ])->label(false) ?>
<!--                </div>-->
<!--            </div>-->
<!--        </div>-->

        <!-- Available Sums Display -->
        <div class="row mt-4 pt-3 border-top border-light">
            <div class="col-12">
                <h6 class="fw-bold text-muted mb-3 small text-uppercase letter-spacing-1">
                    <i class="bi bi-shield-check me-2"></i><?= Yii::t('policy', 'Tavsiya etilgan sug\'urta summalari') ?>
                </h6>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (!empty($tariffs)): ?>
                        <?php 
                        foreach ($tariffs as $t): 
                        ?>
                            <a href="#" class="badge bg-white text-dark border p-2 text-decoration-none apply-suggestion-doc shadow-xs" 
                               data-sum="<?= !empty($t['liability_min']) ? (int)$t['liability_min'] : (int)$t['insurance_otv'] ?>"
                               style="transition: all 0.2s ease; min-width: 100px; text-align: center;">
                                <?= number_format(!empty($t['liability_min']) ? (int)$t['liability_min'] : (int)$t['insurance_otv'], 0, '.', ' ') ?> 
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="text-muted small"><?= Yii::t('policy', 'Tariflar yuklanmadi') ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php ActiveForm::end(); ?>

<?php
$js = <<<JS
$(document).ready(function() {
    // Re-enable calculate button when inputs change
    $(document).off('input', '#document-calc-form input, #document-calc-form select').on('input', '#document-calc-form input, #document-calc-form select', function(){
        $('.calculate-btn-document').removeClass('disabled');
    });

    // Handle suggestion click
    $(document).off('click', '.apply-suggestion-doc').on('click', '.apply-suggestion-doc', function(e){
        e.preventDefault();
        let sum = $(this).attr('data-sum');
        let input = $('#policyaccident-amount_otv_uzs');
        if(input.length && sum){
            input.val(sum);
            $('#document-calc-form').submit();
        }
    });
});
JS;
$this->registerJs($js);
?>

<!-- Company Cards -->
<div class="row g-4 mt-2">
    <?php 
    $anySupported = false;
    if (!empty($companies) && !empty($result)) {
        foreach ($companies as $company) {
            if (isset($result[$company->id]['supported']) && $result[$company->id]['supported'] === true) {
                $anySupported = true;
                break;
            }
        }
    }
    ?>

    <?php if ($anySupported): ?>
        <?php foreach ($companies as $company): ?>
            <?php if (isset($result[$company->id]['supported']) && $result[$company->id]['supported'] === true): ?>
                <div class="col-12 col-lg-6">
                    <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden" 
                         style="transition: transform 0.3s ease, box-shadow 0.3s ease;" 
                         onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 24px rgba(220,53,69,0.15)';" 
                         onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='';">
                        <div class="card-body p-4 d-flex flex-column">
                            <!-- Company Logo -->
                            <div class="text-center mb-4 p-3 bg-light rounded-3">
                                <img src="<?= $company->logo ?>" 
                                     alt="<?= $company->name ?>" 
                                     class="img-fluid" 
                                     style="max-height: 60px; object-fit: contain;">
                            </div>
                            
                            <!-- Company Name -->
                            <h5 class="text-center fw-bold mb-3"><?= $company->name ?></h5>
                            
                            <!-- Premium Amount -->
                            <div class="text-center mb-3">
                                <div class="text-muted small mb-1">
                                    <?= Yii::t('policy', 'Sug\'urta mukofoti') ?>
                                </div>
                                <div class="fs-4 fw-bold text-danger">
                                    <?= number_format($result[$company->id]['prem'], 0, '.', ' ') ?> 
                                    <span class="fs-6"><?= Yii::t('policy', 'сўм') ?></span>
                                </div>
                            </div>
                            
                            <!-- Insurance Sum -->
                            <div class="text-center mb-4 flex-grow-1">
                                <div class="text-muted small mb-1">
                                    <?= Yii::t('policy', 'Sug\'urta summasi') ?>
                                </div>
                                <div class="fs-5 fw-bold text-dark">
                                    <?= number_format($result[$company->id]['sum'], 0, '.', ' ') ?> 
                                    <span class="fs-6"><?= Yii::t('policy', 'сўм') ?></span>
                                </div>
                            </div>
                            
                            <!-- Buy Button -->
                            <a href="<?= Url::to(['/policy/document/form', 'cid' => $company->id]) ?>"
                               class="btn btn-danger w-100 py-3 fw-bold rounded-3 shadow-sm" 
                               data-pjax="0">
                                <i class="bi bi-cart-check me-2"></i><?= Yii::t('policy', 'Sоtib оlish') ?>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php elseif (isset($result)): ?>
        <div class="col-12">
            <div class="alert alert-warning border-0 rounded-4 shadow-sm text-center py-5">
                <i class="bi bi-info-circle fs-1 text-warning mb-3 d-block"></i>
                <h4 class="fw-bold mb-2">
                    <?= Yii::t('policy', 'Bu summa bilan sug\'urta sotib olib bo\'lmaydi') ?>
                </h4>
                <div class="text-muted mb-3">
                    <?php 
                    $globalMin = null;
                    $globalMax = 0;
                    if (!empty($tariffs)) {
                        foreach ($tariffs as $t) {
                            $tMin = (int)($t['liability_min'] ?? $t['insurance_otv']);
                            $tMax = (int)($t['liability_max'] ?? $t['insurance_otv']);
                            if ($globalMin === null || $tMin < $globalMin) $globalMin = $tMin;
                            if ($tMax > $globalMax) $globalMax = $tMax;
                        }
                    }
                    $entered = (int)$model->amount_otv_uzs;

                    if ($globalMin !== null && $entered < $globalMin): 
                    ?>
                        <?= Yii::t('policy', 'Barcha kompaniyalar uchun minimal sug\'urta summasi {min_sum} so\'m. Iltimos, kattaroq summa kiriting.', [
                            'min_sum' => '<span class="fw-bold text-dark">' . number_format($globalMin, 0, '.', ' ') . '</span>'
                        ]) ?>
                    <?php elseif ($globalMax > 0 && $entered > $globalMax): ?>
                        <?= Yii::t('policy', 'Barcha kompaniyalar uchun maksimal sug\'urta summasi {max_sum} so\'m. Iltimos, kichikroq summa kiriting.', [
                            'max_sum' => '<span class="fw-bold text-dark">' . number_format($globalMax, 0, '.', ' ') . '</span>'
                        ]) ?>
                    <?php else: ?>
                        <?= Yii::t('policy', 'Afsuski, barcha kompaniyalar uchun ham bu summa mavjud emas. Iltimos, tavsiya etilgan summalardan birini tanlang.') ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>