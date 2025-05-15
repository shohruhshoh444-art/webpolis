<?php

use backend\modules\policy\models\Company;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model common\models\User */
/* @var $form yii\widgets\ActiveForm */
/* @var $products \backend\models\insurance\InsuranceProduct */
/* @var $product \backend\models\insurance\InsuranceProduct */
/* @var $modelItems \backend\modules\user\models\UserProduct */
/* @var $companies \backend\modules\policy\models\Company */
/* @var $company \backend\modules\policy\models\Company */
/* @var $oldData array */
?>

<div class="user-form  box box-body">

    <?php $form = ActiveForm::begin(); ?>

    <div class="row">
        <div class="col-md-4">
            <?= $form->field($model, 'first_name')->textInput(['maxlength' => true]); ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'last_name')->textInput(['maxlength' => true]); ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'middle_name')->textInput(['maxlength' => true]); ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <?= $form->field($model, 'password')->passwordInput(['maxlength' => true]); ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'password_repeat')->passwordInput(['maxlength' => true]); ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <?php $label = $model->getAttributeLabel('phone'); ?>
            <?= $form->field($model, 'phone', ['options' => ['class' => 'form-group']])->textInput([
                'type' => 'tel',
                'maxlength' => true,
                'class' => 'field__input field--mask form-control mask-phone',
                'placeholder' => Yii::t('policy', '+998XX-XXX-XX-XX'),
            ])->label($label) ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'status')->dropDownList($model->getStatusArray()) ?>
        </div>
    </div>
    <?php if (!empty($products) && !empty($modelItems)):?>
        <div class="user-product-form  box box-body mt-4">
            <?php foreach ($products as $key => $product):?>
                <?php if (!empty($modelItems[$key])):?>
                    <div class="row mt-2">
                        <div class="col-md-2">
                            <?= $product->subtitle; ?>
                            <span>
                            <?= Html::activeHiddenInput($modelItems[$key], "[{$product->id}]user_id"); ?>
                            <?= Html::activeHiddenInput($modelItems[$key], "[{$product->id}]product_id"); ?>
                            </span>
                        </div>
                        <?php foreach ($companies as $key_c => $company):?>
                            <?php if ($key < 4):?>
                                <div class="col-md-2">
                                    <?php $label = $modelItems[$key]->getAttributeLabel('agent_percent'); ?>
                                    <?php $label .= ' - '.$company->name; ?> <!--TODO CHECK OLD DATA WHEN UPDATE-->
                                    <?php
                                    if ( isset($oldData[$product->id][$company->id]) ) {
                                        $modelItems[$key]->agent_percent = $oldData[$product->id][$company->id];
                                    } else{
                                        $modelItems[$key]->agent_percent = null;
                                    }
                                    ?>
                                    <?= $form->field($modelItems[$key], "[{$product->id}][{$company->id}]agent_percent")
                                        ->textInput(['maxlength' => true])
                                        ->label($label)
                                    ?>
                                </div>
                            <?php elseif ($key > 3 && $company->id == Company::COMPANY_KS):?>
                                <div class="col-md-2">
                                    <?php $label = $modelItems[$key]->getAttributeLabel('agent_percent'); ?>
                                    <?php $label .= ' - '.$company->name; ?>
                                    <?php $modelItems[$key]->agent_percent = !empty($oldData[$product->id][$company->id]) ? $oldData[$product->id][$company->id] : $modelItems[$key]->agent_percent; ?>
                                    <?= $form->field($modelItems[$key], "[{$product->id}][{$company->id}]agent_percent")
                                        ->textInput(['maxlength' => true])
                                        ->label($label)
                                    ?>
                                </div>
                            <?php endif;?>
                        <?php endforeach;?>
                        <div class="col-md-12">
                            <hr class="my-2">
                        </div>
                    </div>
                    <div class="clearfix"></div>
                <?php endif;?>
            <?php endforeach;?>
        </div>
    <?php endif;?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('model', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
