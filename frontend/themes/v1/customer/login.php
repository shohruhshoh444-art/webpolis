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
                    <div class="my-3 position-relative">
                        <?= $form->field($model, 'password')->passwordInput([
                            'placeholder' => $model->getAttributeLabel('password'),
                            'class' => 'form-control form-control-lg rounded-3 pe-5',
                            'id' => 'password-input'
                        ])->label(false) ?>

                        <span class="password-toggle" id="toggle-password">
        <!-- EYE ICON -->
        <svg id="eye-open" width="22" height="22" viewBox="0 0 24 24" fill="none">
            <path d="M1 12C1 12 5 5 12 5C19 5 23 12 23 12C23 12 19 19 12 19C5 19 1 12 1 12Z"
                  stroke="#9CA3AF" stroke-width="2"/>
            <circle cx="12" cy="12" r="3"
                    stroke="#9CA3AF" stroke-width="2"/>
        </svg>

                            <!-- EYE OFF ICON -->
        <svg id="eye-closed" width="22" height="22" viewBox="0 0 24 24" fill="none" style="display:none">
            <path d="M3 3L21 21" stroke="#9CA3AF" stroke-width="2"/>
            <path d="M1 12C1 12 5 5 12 5C15 5 17.5 6.3 19.4 8"
                  stroke="#9CA3AF" stroke-width="2"/>
            <path d="M23 12C23 12 19 19 12 19C9 19 6.5 17.7 4.6 16"
                  stroke="#9CA3AF" stroke-width="2"/>
        </svg>
    </span>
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
<style>
    .password-toggle {
        position: absolute;
        top: 50%;
        right: 16px;
        transform: translateY(-50%);
        cursor: pointer;
        display: flex;
        align-items: center;
    }
    .password-toggle svg:hover path,
    .password-toggle svg:hover circle {
        stroke: #6B7280;
    }
</style>


<script>
    document.addEventListener('DOMContentLoaded', function () {

        /* ONLY NUMBERS */
        const numberInput = document.querySelector('.only-numbers');
        if (numberInput) {
            numberInput.addEventListener('input', function () {
                this.value = this.value.replace(/[^0-9]/g, '').slice(0, 12);
            });
        }

        /* PASSWORD TOGGLE */
        const toggle = document.getElementById('toggle-password');
        const passwordInput = document.getElementById('password-input');
        const eyeOpen = document.getElementById('eye-open');
        const eyeClosed = document.getElementById('eye-closed');

        if (toggle && passwordInput) {
            toggle.addEventListener('click', function () {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                eyeOpen.style.display = isHidden ? 'none' : 'block';
                eyeClosed.style.display = isHidden ? 'block' : 'none';
            });
        }

    });
</script>



