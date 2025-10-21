<?php

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \common\models\LoginForm */

use yii\helpers\Html;
use yii\bootstrap\ActiveForm;

$this->title = Yii::t('backend', 'Request password reset');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="site-request-password-reset">

    <p><?= Yii::t('backend', 'Please fill out your phone number. A code will be sent to you.') ?></p>

    <div class="row mt-3">
        <div class="col-lg-5">
            <?php $form = ActiveForm::begin(['id' => 'request-password-reset-form']); ?>

            <?= $form->field($model, 'phone')->textInput(['autofocus' => true])->hint(Yii::t('backend', 'For example 9981234545')) ?>

            <div class="form-group">
                <?= Html::submitButton(Yii::t('backend', 'Send'), ['class' => 'btn btn-primary']) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
