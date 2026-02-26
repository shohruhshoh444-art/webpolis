<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use common\models\crm\CrmStatus;

/* @var $this yii\web\View */
/* @var $model common\models\crm\CrmStatus */
?>
<div class="crm-status-form box box-body">
    <?php $form = ActiveForm::begin(); ?>

    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>
        </div>
        <div class="col-md-3">
            <?= $form->field($model, 'type')->dropDownList(CrmStatus::getTypeOptions()) ?>
        </div>
        <div class="col-md-3">
            <?= $form->field($model, 'status')->dropDownList([1 => 'Yoqilgan', 0 => "O'chirilgan"]) ?>
        </div>
    </div>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('model', 'Save'), ['class' => 'btn btn-success']) ?>
        <?= Html::a('Bekor qilish', ['index'], ['class' => 'btn btn-default']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>
