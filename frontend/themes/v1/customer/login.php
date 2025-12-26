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
    <div class="card border-0 mx-auto shadow-lg rounded-4" style="width: 500px;max-width: 100%;">
        <div class="card-body p-4">
            <h3 class="title mb-4"><?= Html::encode($this->title) ?></h3>
            <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>
            <div class="row align-items-center justify-content-center">
                <div class="col-lg-10 col-sm-12">
                    <div class="my-3">
                        <?php $label = $model->getAttributeLabel('username'); ?>
                        <?= $form->field($model, 'username', [
                            'options' => ['class' => 'form-group myInput'],
                        ])->textInput([
                            'placeholder' => $label,
                            'class' => 'form-control form-control-lg rounded-3 only-numbers',
                            'maxlength' => 12,
                        ])->label(false) ?>
                    </div>
                    <div class="my-3">
                        <?php $label = $model->getAttributeLabel('password'); ?>
                        <?= $form->field($model, 'password', [
                            'options' => ['class' => 'form-group myInput'],
                        ])->passwordInput([
                            'placeholder' => $label,
                            'class' => 'form-control form-control-lg rounded-3'
                        ])->label(false) ?>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3 mb-4">
                        <?= $form->field($model, 'rememberMe')->checkbox([
                            'template' => '<label class="checkbox primary-check-input d-flex align-items-center gap-2 m-0">{input}<i></i>{labelTitle}</label>',
                            'style' => 'accent-color: var(--primary-red);',
                        ]) ?>
                        <?= Html::a(Yii::t('frontend', 'Забыли пароль?'), ['site/request-password-reset-sms'], ['class' => 'text-danger small fw-semibold']) ?>
                    </div>
                    <div class="form-group mb-3">
                        <?= Html::submitButton(Yii::t('frontend', 'Войти'), [
                            'class' => 'btn btn-lg w-100 text-white fw-semibold rounded-3',
                            'name' => 'login-button',
                            'style' => 'background-color: rgba(182, 55, 52, 1); border-color: rgba(182, 55, 52, 1)'
                        ]) ?>
                    </div>
<!--                    <p class="mt-3 mb-0">-->
<!--                        --><?php //= Html::a(Yii::t('frontend', 'Зарегистрироваться?'), ['/customer/signup'], [
//                            'class' => 'btn btn-outline-primary btn-lg w-100 fw-semibold rounded-3'
//                        ]) ?>
<!--                    </p>-->

                </div>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        let input = document.querySelector('.only-numbers');
        input.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 12);
        });
    });

</script>
