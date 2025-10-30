<?php

use yii\helpers\Html;
use yii\captcha\Captcha;
use yii\bootstrap\Modal;
use kartik\file\FileInput;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\MaskedInput;
use yii\bootstrap\ActiveForm;

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \frontend\models\SignupForm */
/* @var $offerText string */

$this->title = Yii::t('frontend', 'Зарегистрироваться');
$this->params['breadcrumbs'][] = $this->title;
$this->params['customer'] = true;
$this->params['container_class'] = 'page-si page-su';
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
            <?php $form = ActiveForm::begin(['id' => 'form-signup', 'options' => ['enctype' => 'multipart/form-data']]); ?>

            <div class="row align-items-center justify-content-center">
                <div class="col-lg-10 col-sm-12">
                    <div class="my-3">
                        <?php $label = $model->getAttributeLabel('full_name'); ?>
                        <?= $form->field($model, 'full_name')->textInput([
                            'placeholder' => Yii::t('frontend', 'Full name'),
                            'class' => 'form-control form-control-lg rounded-3',
                            'onInput' => '$(this).val($(this).val().toUpperCase())'
                        ])->label(false) ?>
                    </div>
                    <div class="my-3">
                        <?php $label = $model->getAttributeLabel('phone'); ?>
                        <?= $form->field($model, 'phone')->widget(MaskedInput::className(), [
                            'mask' => '+\\9\\98 99-999-9999'
                        ])->textInput([
                            'placeholder' => $label,
                            'class' => 'form-control form-control-lg rounded-3'
                        ])->label(false) ?>
                    </div>
                    <div class="my-3 position-relative">
                        <?php $label = $model->getAttributeLabel('password'); ?>
                        <?= $form->field($model, 'password')->passwordInput([
                            'placeholder' => $label,
                            'class' => 'form-control form-control-lg rounded-3',
                            'id' => 'password'
                        ])->label(false) ?>
                        <i class="bx bx-show pass-toggle" id="toggle-password"></i>
                    </div>
                    <div class="my-3 position-relative">
                        <?php $label = $model->getAttributeLabel('password_repeat'); ?>
                        <?= $form->field($model, 'password_repeat')->passwordInput([
                            'placeholder' => $label,
                            'class' => 'form-control form-control-lg rounded-3',
                            'id' => 'password_repeat'
                        ])->label(false) ?>
                        <i class="bx bx-show pass-toggle" id="toggle-password-repeat"></i>
                    </div>
                    <div class="my-3 text-start">
                        <?php
                        $label = $model->getAttributeLabel('offer');
                        $offer_link = Url::to(['/rule/offer']);
                        $offer_label = Yii::t('policy', '«Пользовательского соглашения»');
                        $offer_label = '<a href="' . $offer_link . '" target="_blank" class="text-decoration-underline fw-semibold primary-color-text">' . $offer_label . '</a>';
                        $label_complate = Yii::t('policy', '{label} {link}', ['label' => $label, 'link' => $offer_label]);
                        echo $form->field($model, 'offer')->checkbox([
                            'label' => $label_complate,
                            'class' => 'form-check-input me-2',
                        ])->label($label_complate, ['class' => 'form-check-label']);
                        ?>
                    </div>
                    <div class="my-3">
                        <?php $label = $model->getAttributeLabel('verify_code'); ?>
                        <?= $form->field($model, 'verify_code')->widget(Captcha::className(), [
                            'template' => '
                                <div class="row align-items-center">
                                    <div class="col-6">{input}</div>
                                    <div class="col-4">{image}</div>
                                    <div class="col-2 text-start">
                                        <button type="button" id="captcha_refresh" class="btn btn-outline-secondary btn-sm">
                                            <i class="bx bx-refresh"></i>
                                        </button>
                                    </div>
                                </div>',
                            'imageOptions' => ['id' => 'captcha_image', 'class' => 'img-fluid rounded'],
                        ])->label($label, ['class' => 'form-label text-secondary mb-2 text-start d-block']) ?>
                        <?php
                        $this->registerJs("$('#captcha_refresh').on('click', function(e){
                            e.preventDefault();
                            $('#captcha_image').yiiCaptcha('refresh');
                        })");
                        ?>
                    </div>

                </div>
            </div>
            <div class="row">
                <div class="form-group col-md-12 my-3">
                    <?= Html::submitButton(Yii::t('frontend', 'Зарегистрироваться'), [
                        'class' => 'btn btn-lg w-100 text-white fw-semibold rounded-3',
                        'style' => 'background-color: rgba(182,55,52,1); border-color: rgba(182,55,52,1)',
                        'name' => 'signup-button'
                    ]) ?>
                </div>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>

<?php
$js = <<<JS
$('#toggle-password').on('click', function() {
    let input = $('#password');
    let type = input.attr('type') === 'password' ? 'text' : 'password';
    input.attr('type', type);
    $(this).toggleClass('bx-show bx-hide');
});
$('#toggle-password-repeat').on('click', function() {
    let input = $('#password_repeat');
    let type = input.attr('type') === 'password' ? 'text' : 'password';
    input.attr('type', type);
    $(this).toggleClass('bx-show bx-hide');
});

$(document).on('input', '#signupform-full_name', function() {
    let currentValue = $(this).val();
    let cleanedValue = currentValue.replace(/[^a-zA-Zа-яА-Я ]/g,'');
    $(this).val(cleanedValue.toUpperCase());
});
JS;
$this->registerJs($js, View::POS_END);
?>
