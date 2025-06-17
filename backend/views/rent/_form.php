<?php

use common\components\Utils;
use common\models\User;
use kartik\select2\Select2;
use yii\helpers\Html;
use kartik\date\DatePicker;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model backend\models\rent\Rent */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="rent-form">
    <?php $form = ActiveForm::begin(); ?>

    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'item_name')->textInput(['maxlength' => true]) ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'item_price')->textInput() ?>
        </div>

        <div class="col-md-6">
            <?= $form->field($model, 'given_date')->widget(DatePicker::className(), [
                'options' => ['placeholder' => Yii::t('backend', 'Enter start date')],
                'pluginOptions' => [
                    'autohide' => true,
                    'format' => 'yyyy-mm-dd'
                ]
            ]) ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'due_date')->widget(DatePicker::className(), [
                'options' => ['placeholder' => Yii::t('backend', 'Enter end date')],
                'pluginOptions' => [
                    'autohide' => true,
                    'format' => 'yyyy-mm-dd'
                ]
            ]) ?>
        </div>

        <div class="col-md-12">
            <?= $form->field($model, 'to_user_id')->widget(Select2::className(), [
                'data' => array_column(User::agentsListToOptions(), 'label', 'value'),
                'options' => ['placeholder' => Yii::t('backend', 'Select agent')],
                'pluginOptions' => [
                    'allowClear' => true,
                ]
            ]) ?>
        </div>

        <div class="col-12 text-start mt-3">
            <?= Html::submitButton(Yii::t('backend', 'Save'), ['class' => 'btn btn-danger']) ?>
        </div>
    </div>

    <?php ActiveForm::end(); ?>
</div>
