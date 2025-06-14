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

    <?= $form->field($model, 'item_name')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'item_price')->textInput() ?>

    <?= $form->field($model, 'due_date')->widget(DatePicker::className(), [
        'options' => ['placeholder' => Yii::t('backend', 'Enter end date')],
        'pluginOptions' => [
            'autohide' => true
        ]
    ]) ?>

    <?= $form->field($model, 'given_date')->widget(DatePicker::className(), [
        'options' => ['placeholder' => Yii::t('backend', 'Enter end date')],
        'pluginOptions' => [
            'autohide' => true
        ]
    ]) ?>
    <?php 
        Utils::printAsError(User::getAgentList())
    ?>

    <?= $form->field($model, 'to_user_id')->widget(Select2::className(), [
        'data' => array_column(User::agentsListToOptions(), 'label', 'value'),
        'options' => ['placeholder'=> Yii::t('backend','Select agent')],
        'pluginOptions' => [
            'allowClear' => true
        ]
    ]) ?>

    <?= $form->field($model, 'from_user_id')->textInput() ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('backend', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
