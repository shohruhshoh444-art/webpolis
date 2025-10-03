<?php

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \common\models\LoginForm */

use yii\helpers\Html;
use yii\bootstrap\ActiveForm;

$this->title = Yii::t('backend', 'Parolni tiklashni so‘rash');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="site-request-password-reset d-flex justify-content-center align-items-center" >
    <div class="card shadow-lg border-0 rounded-4" style="max-width: 500px; width: 100%;">
        <div class="card-header bg-danger text-white text-center rounded-top-4">
            <h5 class="mb-0"><?= Yii::t('backend', 'Parolni tiklashni so‘rash') ?></h5>
        </div>
        <div class="card-body p-4">
            <p class="text-muted text-center mb-4">
                <?= Yii::t('backend', 'Telefon raqamingizni kiriting. Sizga kod yuboriladi.') ?>
            </p>

            <?php $form = ActiveForm::begin(['id' => 'request-password-reset-form']); ?>
            <div class="mb-3">
                <?php $label = $model->getAttributeLabel('phone'); ?>
                <?= $form->field($model, 'phone')->textInput([
                    'autofocus' => true,
                    'placeholder' => $label,
                    'class' => 'form-control form-control-lg rounded-3 border-danger'
                ])->hint('<small class="text-blue">'.Yii::t('backend', 'Misol uchun: 998901234567').'</small>')->label(false) ?>
            </div>
            <div class="form-group text-center mt-4">
                <?= Html::submitButton(Yii::t('backend', 'Send'), [
                    'class' => 'btn btn-danger btn-lg w-100 fw-semibold rounded-3 shadow'
                ]) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
