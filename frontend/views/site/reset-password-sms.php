<?php

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \backend\models\ResetPasswordForm */

use yii\helpers\Html;
use yii\bootstrap\ActiveForm;

$this->title = Yii::t('backend', 'Reset password');
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="site-reset-password d-flex justify-content-center align-items-center">
    <div class="card shadow-lg border-0 rounded-4" style="max-width: 500px; width: 100%;">
        <div class="card-header bg-danger text-white text-center rounded-top-4">
            <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
        </div>
        <div class="card-body p-4">
            <p class="text-muted text-center mb-4">
                <?= Yii::t('backend', 'Please choose your new password:') ?>
            </p>

            <?php $form = ActiveForm::begin(['id' => 'reset-password-form']); ?>
            <?= $form->field($model, 'phone')->hiddenInput()->label(false) ?>
            <div class="mb-3">
                <?= $form->field($model, 'otp')->textInput([
                    'autofocus' => true,
                    'placeholder' => Yii::t('backend', 'Tasdiqlash kodi'),
                    'class' => 'form-control form-control-lg border-danger rounded-3'
                ])->label(false) ?>
            </div>
            <div class="mb-3">
                <?= $form->field($model, 'password')->passwordInput([
                    'placeholder' => Yii::t('backend', 'Yangi parol'),
                    'class' => 'form-control form-control-lg border-danger rounded-3'
                ])->label(false) ?>
            </div>
            <div class="mb-3">
                <?= $form->field($model, 'retypePassword')->passwordInput([
                    'placeholder' => Yii::t('backend', 'Parolni qayta kiriting'),
                    'class' => 'form-control form-control-lg border-danger rounded-3'
                ])->label(false) ?>
            </div>
            <div class="form-group text-center mt-4">
                <?= Html::submitButton(Yii::t('policy', 'Apply'), [
                    'class' => 'btn btn-danger btn-lg w-100 fw-semibold rounded-3 shadow'
                ]) ?>
            </div>

            <?php ActiveForm::end(); ?>

        </div>
    </div>
</div>
