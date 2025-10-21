<?php

/* @var $this yii\web\View */
/* @var $logo yii\web\View */
/* @var $message array */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \frontend\models\ContactForm */
/* @var $modelPage \backend\models\page\Pages */

use common\widgets\CustomAlert;
use yii\helpers\Html;
use yii\bootstrap\ActiveForm;
use yii\captcha\Captcha;
use yii\widgets\Pjax;

$this->title = Yii::t('frontend','Связаться с нами');
$this->params['breadcrumbs'][] = $this->title;

?>
<?php if (empty($ajax)):?>
        <div class="homepage-contact__row">
<?php endif;?>

            <?php if (!empty($message)):?>
                <?php
                $type = $message['type']; $swall_message = $message['message'];

                ?>
            <?php endif;?>
            <?php $form = ActiveForm::begin([
                'action' => '/site/feedback',
                'id' => 'contact-form',
                'options' => [
                    'data' => ['pjax' => true],
                    'class' => 'v-form homepage-contact__form',
                    'novalidate' => 'novalidate',
                ]]); ?>
    <div class="row">
        <div class="homepage-contact__col-flex pt-3 pb-0 col-md-12 col-12">
            <?= $form->field($model, 'full_name', ['options' => ['class' => 'form-group']])->textInput([
                'minlength' => 3,
                'autocomplete' => 'off',
                'class' => 'form-control border-primary w-100 my-0 br-4 px-3 latin_letters_no_number',
                'placeholder' => Yii::t('frontend', 'Ф.И.О.'),
            ]) ?>

        </div>

        <div class="pt-md-3 pt-0 col-md-12 col-12">

            <?= $form->field($model, 'phone', ['options' => ['class' => 'form-group']])->textInput([
                'type' => 'tel',
                'maxlength' => true,
                'class' => 'mask-phone field--mask form-control border-primary w-100 my-0 br-4 px-3',
                'placeholder' => Yii::t('frontend', '+998XX-XXX-XX-XX'),
            ]) ?>
        </div>

        <div class="pt-md-3 pt-0 col-md-12 col-12">

            <?= $form->field($model, 'message', ['options' => ['class' => 'form-group']])->textarea([
                'row' => 5,
                'maxlength' => true,
                'class' => 'form-control border-primary w-100 my-0 br-4 px-3',
                'placeholder' => Yii::t('frontend', 'Комментарий'),
            ]) ?>
        </div>

    </div>
    <div class="d-flex justify-end align-center">
        <?= Html::submitButton(Yii::t('frontend','Отправить'), ['class' => 'btn btn-primary cursor-pointer mt-2', 'name' => 'contact-sb-button']) ?>
    </div>

            <?php ActiveForm::end(); ?>
            <?= CustomAlert::widget() ?>
<?php
$JS=<<<JS

    $(document).ready(function () {
        swal({
          title: "{$swall_message}",
          text: "",
          icon: "{$type}",
          timer: 70000,
        });
    })
JS;
$this->registerJs($JS);
?>
<?php if (!empty($ajax)):?>
        </div>
<?php endif;?>