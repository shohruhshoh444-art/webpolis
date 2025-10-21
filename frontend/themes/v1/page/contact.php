<?php

use yii\helpers\Html;
use yii\captcha\Captcha;
use yii\bootstrap\ActiveForm;

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $modelForm \frontend\models\ContactForm */
/* @var $model \backend\models\page\Pages */
/* @var $logo string */

$this->title = $model->name;
$this->params['breadcrumbs'][] = $this->title;

$this->params['meta_type'] = 'page';
$this->params['meta_url'] = Yii::$app->request->hostInfo . '/page/' . $model->url;
$this->params['meta_image'] = $logo;
if ($model->meta_keywords)
    $this->params['meta_keywords'] = $model->meta_keywords;
if ($model->meta_description)
    $this->params['meta_description'] = $model->meta_description;

$this->params['body_class'] = 'static-page';
$this->params['container_class'] = 'about-page';

?>

<?php
$this->registerCss('
.required label:after,
label.required:after {
    content: "*";
    display: inline-block;
    padding-left: 4px;
    color: red;
    font-weight: 700;
}')
?>

<div class="row">
    <div class="col-sm-12 mb-3">
        <div class="contact-text">
            <?= $model->body ?>
            <div class="add-comment my-2">
                <?php $form = ActiveForm::begin(['id' => 'contact-form', 'options' => ['class' => 'row']]); ?>
                <div class="col-lg-6 col-12">
                    <?php $label = $modelForm->getAttributeLabel('name'); ?>
                    <?= $form->field($modelForm, 'name', ['options' => ['class' => 'form-group mb-3']])->textInput([
                        'minlength' => 3,
                        'autocomplete' => 'off',
                        'class' => 'form-control border-primary w-100 my-0 br-4 px-3 latin_letters_no_number',
                        'placeholder' => $label,
                    ])->label(false) ?>
                </div>
                <div class="col-lg-6 col-12">
                    <?php $label = $modelForm->getAttributeLabel('phone'); ?>
                    <?= $form->field($modelForm, 'phone', ['options' => ['class' => 'form-group mb-3']])->textInput([
                        'type' => 'tel',
                        'class' => 'form-control border-primary w-100 my-0 br-4 px-3 mask-phone ',
                        'placeholder' => Yii::t('frontend', '+998XX-XXX-XX-XX'),
                    ])->label(false) ?>
                </div>
                <div class="col-lg-6 col-12">
                    <?php $label = $modelForm->getAttributeLabel('email'); ?>
                    <?= $form->field($modelForm, 'email', ['options' => ['class' => 'form-group mb-3']])->textInput([
                        'type' => 'email',
                        'maxlength' => 64,
                        'minlength' => 4,
                        'class' => 'form-control border-primary w-100 my-0 br-4 px-3',
                        'placeholder' => $label
                    ])->label(false) ?>
                </div>
                <div class="col-lg-6 col-12">
                    <?php $label = $modelForm->getAttributeLabel('subject'); ?>
                    <?= $form->field($modelForm, 'subject', ['options' => ['class' => 'form-group mb-3']])->textInput([
                        'class' => 'form-control border-primary w-100 my-0 br-4 px-3',
                        'placeholder' => $label
                    ])->label(false) ?>
                </div>
                <div class="col-12">
                    <?php $label = $modelForm->getAttributeLabel('body'); ?>
                    <?= $form->field($modelForm, 'body', ['options' => ['class' => 'form-group mb-3']])->textarea([
                        'rows' => 6,
                        'class' => 'form-control border-primary w-100 my-0 br-4 px-3',
                        'placeholder' => $label
                    ])->label(false) ?>
                </div>
                <div class="col-12">
                    <?php $label = $modelForm->getAttributeLabel('verifyCode'); ?>
                    <?= $form->field($modelForm, 'verifyCode', ['options' => ['class' => 'form-group mb-3']])->widget(Captcha::className(), [
                        'template' => '
                            <div class="row align-items-center">
                                <div class="col-md-4 col-12">{input}</div>
                                <div class="col-md-6 col-12">{image}
                                    <button type="button" id="captcha_refresh" class="btn btn-primary ms-3"><i class="bx bx-revision"></i></button>
                            </div>
                            </div>',
                        'imageOptions' => ['id' => 'captcha_image', 'style' => 'height:42px;', 'class' => ' rounded-3'],
                        'options' => ['class' => 'form-control border-primary w-100 my-0 br-4 px-3', 'placeholder' => $label]
                    ])->label(false) ?>
                    <?php $this->registerJs("jQuery('#captcha_refresh').on('click', function(e){
                    e.preventDefault(); jQuery('#captcha_image').yiiCaptcha('refresh'); })") ?>
                </div>
                <div class="form-group">
                    <?= Html::submitButton(Yii::t('frontend', 'Отправить сообщение'), ['class' => 'btn btn-primary', 'name' => 'contact-button']) ?>
                </div>
                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
</div>
