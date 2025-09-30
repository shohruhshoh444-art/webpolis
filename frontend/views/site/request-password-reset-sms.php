<?php

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \common\models\LoginForm */

use yii\helpers\Html;
use yii\bootstrap\ActiveForm;

$this->title = Yii::t('backend', 'Parolni tiklashni so‘rash');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="site-request-password-reset d-flex justify-content-center align-items-center">
    <div class="card shadow-lg border-0 rounded-4" style="max-width: 500px; width: 100%;">
        <div class="card-header bg-danger text-white text-center rounded-top-4">
            <h5 class="mb-0"><?= Yii::t('backend', 'Parolni tiklashni so‘rash') ?></h5>
        </div>
        <div class="card-body p-4">
            <p class="text-muted text-center mb-4">
                <?= Yii::t('backend', 'Telefon raqamingizni kiriting. Sizga kod yuboriladi.') ?>
            </p>

            <?php $form = ActiveForm::begin(['id' => 'request-password-reset-form']); ?>

            <?= $form->field($model, 'phone')->textInput([
                'autofocus' => true,
                'class' => 'form-control border-danger rounded-pill'
            ])->hint('<small class="text-danger">'.Yii::t('backend', 'Misol uchun 9981234545').'</small>') ?>

            <div class="form-group text-center mt-4">
                <?= Html::submitButton(Yii::t('backend', 'Send'), [
                    'class' => 'btn btn-danger px-5 py-2 rounded-pill shadow'
                ]) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
