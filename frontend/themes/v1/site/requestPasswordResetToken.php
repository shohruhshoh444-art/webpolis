<?php
/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \frontend\models\PasswordResetRequestForm */

use yii\helpers\Html;
use yii\bootstrap\ActiveForm;

$this->title = Yii::t('frontend', 'Parolni almashtirish');
$this->params['breadcrumbs'][] = $this->title;
?>

<?php

$css = <<<CSS
.pass-toggle {
    position: absolute;
    top: 50%;
    right: 12px;
    transform: translateY(-50%);
    cursor: pointer;
    font-size: 1.2rem;
    color: #6c757d;
    transition: color 0.2s;
}
.pass-toggle:hover {
    color: #b63734;
}
CSS;
$this->registerCss($css);
?>

<div class="customer-signup deals text-center">
    <div class="card border-0 mx-auto shadow-lg rounded-4" style="width: 500px;max-width: 100%;">
        <div class="card-body p-4">
            <h3 class="title mb-4"><?= Html::encode($this->title) ?></h3>

            <?php $form = ActiveForm::begin([
                'id' => 'change-password-form',
                'options' => ['enctype' => 'multipart/form-data']
            ]); ?>

            <div class="row align-items-center justify-content-center">
                <div class="col-lg-10 col-sm-12">

                    <div class="my-3 position-relative">
                        <?= $form->field($model, 'old_password')->passwordInput([
                            'placeholder' => Yii::t('frontend', 'Eski parol'),
                            'class' => 'form-control form-control-lg rounded-3',
                            'id' => 'old_password'
                        ])->label(false) ?>
                        <i class="bx bx-show pass-toggle" id="toggle-old-password"></i>
                    </div>

                    <div class="my-3 position-relative">
                        <?= $form->field($model, 'new_password')->passwordInput([
                            'placeholder' => Yii::t('frontend', 'Yangi parol'),
                            'class' => 'form-control form-control-lg rounded-3',
                            'id' => 'new_password'
                        ])->label(false) ?>
                        <i class="bx bx-show pass-toggle" id="toggle-new-password"></i>
                    </div>

                    <div class="my-3 position-relative">
                        <?= $form->field($model, 'confirm_password')->passwordInput([
                            'placeholder' => Yii::t('frontend', 'Yangi parolni tasdiqlang'),
                            'class' => 'form-control form-control-lg rounded-3',
                            'id' => 'confirm_password'
                        ])->label(false) ?>
                        <i class="bx bx-show pass-toggle" id="toggle-confirm-password"></i>
                    </div>

                </div>
            </div>

            <div class="row">
                <div class="form-group col-md-12 my-3">
                    <?= Html::submitButton(Yii::t('frontend', 'Saqlash'), [
                        'class' => 'btn btn-lg w-100 text-white fw-semibold rounded-3',
                        'style' => 'background-color: rgba(182,55,52,1); border-color: rgba(182,55,52,1)',
                        'name' => 'change-password-button'
                    ]) ?>
                </div>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>

<?php
$this->registerJs(<<<JS
$('#toggle-old-password').on('click', function() {
    const input = $('#old_password');
    const type = input.attr('type') === 'password' ? 'text' : 'password';
    input.attr('type', type);
    $(this).toggleClass('bx-show bx-hide');
});
$('#toggle-new-password').on('click', function() {
    const input = $('#new_password');
    const type = input.attr('type') === 'password' ? 'text' : 'password';
    input.attr('type', type);
    $(this).toggleClass('bx-show bx-hide');
});
$('#toggle-confirm-password').on('click', function() {
    const input = $('#confirm_password');
    const type = input.attr('type') === 'password' ? 'text' : 'password';
    input.attr('type', type);
    $(this).toggleClass('bx-show bx-hide');
});
JS);
?>

