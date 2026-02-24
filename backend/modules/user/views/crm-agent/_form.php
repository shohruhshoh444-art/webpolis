<?php

use kartik\daterange\DateRangePicker;
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use backend\modules\handbook\models\HandbookFondRegion;
use kartik\depdrop\DepDrop;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model backend\modules\user\models\SignupForm */
?>
<div class="crm-agent-form box box-body">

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
        <div class="col-md-6">
            <?= $form->field($model, 'password')->passwordInput(['maxlength' => true]); ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'password_repeat')->passwordInput(['maxlength' => true]); ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'birth_date')->widget(DateRangePicker::class, [
                'options' => ['placeholder' => 'ex: 31.12.1990', 'class' => 'form-control', 'id' => 'crm-agent-birth_date'],
                'pluginOptions' => [
                    'singleDatePicker' => true,
                    'showDropdowns' => true,
                    'autoApply' => true,
                    'locale' => ['format' => 'DD.MM.YYYY', 'applyLabel' => 'Tanlash', 'cancelLabel' => 'Bekor qilish'],
                    'minDate' => '01/01/1940',
                    'maxDate' => date('m/d/Y'),
                ],
                'presetDropdown' => false,
                'convertFormat' => false,
            ]) ?>
        </div>
        <div class="col-md-2">
            <?= $form->field($model, 'pass_series')->textInput([
                'maxlength' => 2, 'placeholder' => 'AA', 'class' => 'form-control text-uppercase',
                'style' => 'text-transform:uppercase;'
            ])->label('Passport seriyasi') ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'pass_number')->textInput([
                'maxlength' => 7, 'placeholder' => '1234567', 'pattern' => '[0-9]{7}', 'class' => 'form-control'
            ])->label('Passport raqami') ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'region_id')->dropDownList(
                HandbookFondRegion::_getItemsListByInsParam(),
                ['class' => 'form-control', 'prompt' => 'Viloyat tanlang', 'id' => 'crm-agent-region_id']
            ) ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'district_id')->widget(DepDrop::className(), [
                'data' => HandbookFondRegion::_getItemsListByInsParam('all'),
                'type' => DepDrop::TYPE_DEFAULT,
                'options' => ['id' => 'crm-agent-district_id', 'class' => 'form-control'],
                'pluginOptions' => [
                    'depends' => ['crm-agent-region_id'],
                    'url' => Url::to(['crm-agent/get-handbook-district']),
                    'placeholder' => 'Tuman tanlang',
                ]
            ]) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'phone')->textInput([
                'type' => 'tel', 'maxlength' => true,
                'class' => 'form-control mask-phone',
                'placeholder' => '+998XX-XXX-XX-XX',
            ])->label('Telefon raqami') ?>
            <small class="text-info"><i class="fa fa-info-circle"></i> Login sifatida ishlatiladi</small>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'address')->textarea(['rows' => 3]) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'status')->dropDownList($model->getStatusArray()) ?>
        </div>
    </div>

    <div class="form-group mt-3">
        <?= Html::submitButton(Yii::t('model', 'Save'), ['class' => 'btn btn-danger']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>
