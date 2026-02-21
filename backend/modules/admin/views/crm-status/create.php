<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use common\models\crm\CrmStatus;

/* @var $this yii\web\View */
/* @var $model common\models\crm\CrmStatus */
/* @var $form yii\widgets\ActiveForm */

$this->title = $model->isNewRecord ? 'Yaratish' : 'O\'zgartirish: ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => 'CRM Statuslar', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="crm-status-form box box-primary">
    <?php $form = ActiveForm::begin(); ?>
    <div class="box-body table-responsive">

        <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>

        <?= $form->field($model, 'type')->dropDownList(CrmStatus::getTypesArray(), ['prompt' => 'Tanlang']) ?>

        <?= $form->field($model, 'status')->checkbox() ?>

    </div>
    <div class="box-footer">
        <?= Html::submitButton('Saqlash', ['class' => 'btn btn-success btn-flat']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>
