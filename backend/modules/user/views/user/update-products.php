<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use wbraganca\dynamicform\DynamicFormWidget;


/* @var $this yii\web\View */
/* @var $user common\models\User */
/* @var $modelsUserProduct backend\modules\user\models\UserProduct */
/* @var $form yii\widgets\ActiveForm */

$js = <<<JS
    $('.dynamicform_wrapper').on('afterInsert', function(e, item) {
        $(item).find('input[name$="[id]"]').val('');
        $(item).find('.card-header h6').text('Product (New)');
    });
JS;

$this->registerJs($js);
?>

<div class="user-form">
    <div class="container-fluid">
        <?php $form = ActiveForm::begin(['id' => 'dynamic-form']); ?>

        <div id="dynamicform_wrapper">
            <?php DynamicFormWidget::begin([
                'widgetContainer' => 'dynamicform_wrapper',
                'widgetBody' => '.container-items',
                'widgetItem' => '.item',
                'min' => 1,
                'insertButton' => '.add-item',
                'deleteButton' => '.remove-item',
                'model' => $modelsUserProduct[0],
                'formId' => 'dynamic-form',
                'formFields' => [
                    'id',
                    'product_id',
                    'company_id',
                    'region_id',
                    'agent_percent',
                ],
            ]); ?>

            <div class="container-items">
                <?php foreach ($modelsUserProduct as $i => $modelUserProduct): ?>
                    <div class="item mb-4">
                        <div class="card border-left-primary">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <?= Yii::t('backend', 'Product') ?>
                                    <?php if (!$modelUserProduct->isNewRecord): ?>
                                        (ID: <?= $modelUserProduct->id ?>)
                                    <?php else: ?>
                                        (New) [Index: <?= $i ?>]
                                    <?php endif; ?>
                                </h6>
                                <button type="button" class="remove-item btn btn-danger btn-sm">
                                    <i class="fas fa-minus"></i>
                                </button>
                            </div>
                            <div class="card-body">
                                <?php
                                echo Html::activeHiddenInput($modelUserProduct, "[{$i}]id");
                                ?>


                                <div class="row g-3">
                                    <div class="col-md-6 col-lg-3">
                                        <div class="form-group">
                                            <label class="form-label fw-semibold">
                                                <?= Yii::t('backend', 'Product') ?>
                                            </label>
                                            <?= $form->field($modelUserProduct, "[{$i}]product_id", [
                                                'template' => '{input}{error}',
                                                'options' => ['class' => '']
                                            ])->dropDownList($products, [
                                                'prompt' => Yii::t('backend', 'Select Product'),
                                                'class' => 'form-select form-select-sm'
                                            ]) ?>
                                        </div>
                                    </div>

                                    <div class="col-md-6 col-lg-3">
                                        <div class="form-group">
                                            <label class="form-label fw-semibold">
                                                <?= Yii::t('backend', 'Company') ?>
                                            </label>
                                            <?= $form->field($modelUserProduct, "[{$i}]company_id", [
                                                'template' => '{input}{error}',
                                                'options' => ['class' => '']
                                            ])->dropDownList($companies, [
                                                'prompt' => Yii::t('backend', 'All companies'),
                                                'class' => 'form-select form-select-sm'
                                            ]) ?>
                                        </div>
                                    </div>

                                    <div class="col-md-6 col-lg-3">
                                        <div class="form-group">
                                            <label class="form-label fw-semibold">
                                                <?= Yii::t('backend', 'Region') ?>
                                            </label>
                                            <?= $form->field($modelUserProduct, "[{$i}]region_id", [
                                                'template' => '{input}{error}',
                                                'options' => ['class' => '']
                                            ])->dropDownList($regions, [
                                                'prompt' => Yii::t('backend', 'All regions'),
                                                'class' => 'form-select form-select-sm'
                                            ]) ?>
                                        </div>
                                    </div>

                                    <div class="col-md-6 col-lg-3">
                                        <div class="form-group">
                                            <label class="form-label fw-semibold">
                                                <?= Yii::t('backend', 'Agent Percentage') ?>
                                            </label>
                                            <?= $form->field($modelUserProduct, "[{$i}]agent_percent", [
                                                'template' => '{input}{error}',
                                                'options' => ['class' => '']
                                            ])->textInput([
                                                'maxlength' => true,
                                                'class' => 'form-control form-control-sm',
                                                'placeholder' => 'Enter percentage'
                                            ]) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-secondary add-item">
                <i class="fas fa-plus me-2"></i>
                <?= Yii::t('backend', 'Add Another Product') ?>
            </button>

            <?php DynamicFormWidget::end(); ?>
        </div>

        <div class="mt-4 pt-3 border-top">
            <div class="d-flex justify-content-between">
                <?= Html::submitButton($user->isNewRecord ? 'Create' : 'Update', [
                    'class' => 'btn btn-primary',
                    'id' => 'submit-btn'
                ]) ?>
            </div>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
