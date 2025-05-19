<?php

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \common\models\LoginForm */

use yii\helpers\Html;
use yii\bootstrap\ActiveForm;

$this->title = 'Tizimga kirish';
$this->params['breadcrumbs'][] = $this->title;

?>

<div class="container-full">
    <div class="left-section">
        <img src="<?=Yii::getAlias('/themes/v1/img/image.png')?>" alt="">
    </div>
    <div class="right-section">
        <div class="login-box">
            <h2><?= Html::encode($this->title) ?></h2>

            <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>

                <?= $form->field($model, 'username')->textInput([
                    'autofocus' => true,
                    'placeholder' => 'Email kiriting...',
                    'class' => 'form-control'
                ])->label(false) ?><br>

                <?= $form->field($model, 'password')->passwordInput([
                    'placeholder' => 'Parol kiriting...',
                    'class' => 'form-control'
                ])->label(false) ?>

                <div class="form-check mb-3" style="padding-left: 0">
                    <?= $form->field($model, 'rememberMe')->checkbox() ?>
                </div>

                <div class="form-group d-grid">
                    <?= Html::submitButton('Kirish', ['class' => 'btn btn-secondary btn-block', 'name' => 'login-button']) ?>
                </div>

            <?php ActiveForm::end(); ?>

            <div class="social-links">
                <a href="#" class="text-primary"><?=Yii::t('frontend','Telegram')?></a>
                <a href="#" class="text-danger"><?=Yii::t('frontend','Instagram')?></a>
                <a href="tel:+998999999999" class="text-success">+998 (99) 999-99-99</a>
            </div>
        </div>
    </div>
</div>
