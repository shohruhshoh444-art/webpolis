<?php

use yii\helpers\Html;
use yii\captcha\Captcha;
use yii\bootstrap\Modal;
use kartik\file\FileInput;
use yii\helpers\Url;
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
<div class="customer-signup deals text-center">
    <div class="card border-0 mx-auto" style="width: 500px;max-width: 100%;">
        <div class="card-body">
            <h3 class="title"><?= Html::encode($this->title) ?></h3>
            <?php $form = ActiveForm::begin(['id' => 'form-signup', 'options' => ['enctype' => 'multipart/form-data']]); ?>
            <div class="row align-items-center justify-content-center">
                <div class="col-lg-10 col-sm-12">
                    <div class="my-3">
                        <?php $label = $model->getAttributeLabel('phone'); ?>
                        <?= $form->field($model, 'phone')->widget(MaskedInput::className(),
                            ['mask' => '+\\9\\9899-999-9999'])->textInput(['placeholder' => $label])->label(false) ?>
                    </div>
                    <div class="my-3">
                        <?php $label = $model->getAttributeLabel('password'); ?>
                        <?= $form->field($model, 'password')->passwordInput(['placeholder' => $label])->label(false) ?>
                    </div>
                    <div class="my-3">
                        <?php $label = $model->getAttributeLabel('password_repeat'); ?>
                        <?= $form->field($model, 'password_repeat')->passwordInput(['placeholder' => $label])->label(false) ?>
                    </div>

                    <div class="my-3">
                        <?php
                        $label = $model->getAttributeLabel('offer');
                        $lang = _lang();
                        $offer_link = "https://lex.uz/ru/docs/-6842643";
                        $offer_label = Yii::t('policy', '«Пользовательского соглашения»');
                        $offer_label = '<a href="' . $offer_link . '" data-pjax="0" class="offer primary-color-text" type="button" data-toggle="" data-target="#offerModal" target="_blank"><i>' . $offer_label . '</i></a>';
                        $label_complate = Yii::t('policy', '{label} {link}', ['label' => $label, 'link' => $offer_label]);
                        $template = '{input} {error}{hint}';
                        echo $form->field($model, 'offer', [
                            'template' => $template
                        ])->checkbox([
                            'label' => $label_complate,
                            'class' => 'on-change-insurer primary-accent-color primary-check-input form-check-input',
                        ])->label($label_complate);
                        ?>

                    </div>
                    <?php $label = $model->getAttributeLabel('verify_code'); ?>
                    <?= $form->field($model, 'verify_code', ['labelOptions' => ['class' => 'form-label fs-base']])->widget(Captcha::className(), [
                        'template' => '
                    <div class="row align-items-center justify-content-center">
                        <div class="col px-1">{input}</div>
                        <div class="col px-1">{image}</div>
                        <div class="col px-1">
                        <div class="d-flex align-items-center justify-content-start">
                            <button type="button" id="captcha_refresh" class="text-start btn btn-primary mx-2">
                                <i class="bx bx-refresh bx-sm"></i>
                            </button>
                        </div>
                        </div>
                    </div>',
                        'imageOptions' => ['id' => 'captcha_image'],
                    ]) ?>
                    <?php $this->registerJs("jQuery('#captcha_refresh').on('click', function(e){
                    e.preventDefault(); jQuery('#captcha_image').yiiCaptcha('refresh'); })")
                    ?>
                </div>
            </div>
            <div class="row">
                <div class="form-group col-md-12 my-3">
                    <?= Html::submitButton(Yii::t('frontend', 'Зарегистрироваться'), ['class' => 'btn btn-primary pull-right', 'name' => 'signup-button']) ?>
                </div>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
