<?php

use yii\helpers\Html;
use yii\bootstrap\ActiveForm;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \common\models\LoginForm */


$this->title = Yii::t('frontend', 'Вход');
$this->params['breadcrumbs'][] = $this->title;
$this->params['customer'] = true;
$this->params['container_class'] = 'page-si';
?>
<div class="customer-login deals text-center">
    <div class="card border-0 mx-auto" style="width: 500px;max-width: 100%;">
        <div class="card-body">
            <h3 class="title"><?= Html::encode($this->title) ?></h3>
            <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>
            <div class="row align-items-center justify-content-center">
                <div class="col-lg-10 col-sm-12">
                    <div class="my-3">
                        <?php $label = $model->getAttributeLabel('username'); ?>
                        <?= $form->field($model, 'username', ['options' => ['class' => 'form-group myInput'], 'labelOptions' => ['class' => 'form-label fs-base']])->textInput(['autofocus' => true, 'placeholder' => $label, 'class' => 'form-control mask-phone'])->label(false) ?>
                    </div>
                    <div class="my-3">
                        <?php $label = $model->getAttributeLabel('password'); ?>
                        <?= $form->field($model, 'password', ['options' => ['class' => 'form-group myInput'], 'labelOptions' => ['class' => 'form-label fs-base']])->passwordInput(['placeholder' => $label])->label(false) ?>
                    </div>
                    <div class="mt-4 my-2">
                        <?= $form->field($model, 'rememberMe')->checkbox(['template' => '<label class="checkbox primary-check-input d-flex align-items-center justify-content-center gap-1">{input}<i></i>{labelTitle}</label>', 'style' => 'accent-color: var(--primary-red);']) ?>
                    </div>
                    <p><?= Html::a(Yii::t('frontend', 'Забыли пароль?'), ['site/request-password-reset-sms'], ['class' => 'text-danger']) ?></p>
                    <br>

                    <div class="form-group">
                        <?= Html::submitButton(Yii::t('frontend', 'Войти'), ['class' => 'btn text-white', 'name' => 'login-button','style'=>'background-color:  rgba(182, 55, 52, 1);border-color: rgba(182, 55, 52, 1)']) ?>
                    </div>
                </div>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
