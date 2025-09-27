<?php

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \common\models\LoginForm */

use backend\modules\policy\models\Company;
use yii\helpers\Html;
use yii\bootstrap\ActiveForm;

$this->title = 'Tizimga kirish';
$this->params['breadcrumbs'][] = $this->title;
$companies = Company::find()->where(['status' => 1])->all();

?>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">

<div class="container-full">
    <div class="left-section">
        <img src="<?= Yii::$app->params['frontendUrl'] . '/themes/v1/img/logo.png' ?>" alt="Main Logo">
    </div>

    <div class="right-section">
        <div class="login-box">
            <h2><?= Html::encode($this->title) ?></h2>

            <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>

            <?= $form->field($model, 'username')->textInput([
                'autofocus' => true,
                'placeholder' => 'Telefon kiriting...',
                'class' => 'form-control'
            ])->label(false) ?>

            <?= $form->field($model, 'password')->passwordInput([
                'placeholder' => 'Parol kiriting...',
                'class' => 'form-control'
            ])->label(false) ?>

            <div class="form-check mb-3" style="padding-left: 0">
                <?= $form->field($model, 'rememberMe')->checkbox() ?>
            </div>

            <div style="color:#999;margin:1em 0">
                <?= Yii::t('backend', 'If you forgot your password you can {resetLink}.', [
                    'resetLink' => Html::a(Yii::t('backend', 'reset it'), ['site/request-password-reset-sms']),
                ]) ?>
            </div>

            <div class="form-group d-grid">
                <?= Html::submitButton('Kirish', ['class' => 'btn btn-secondary btn-block', 'name' => 'login-button']) ?>
            </div>

            <?php ActiveForm::end(); ?>

            <div class="social-links">
                <a href="https://t.me/+Bb1AbILVmmM0Yzgy" target="_blank" class="text-primary"><?= Yii::t('frontend', 'Telegram') ?></a>
                <a href="https://www.instagram.com/webpolis.uz" target="_blank" class="text-danger"><?= Yii::t('frontend', 'Instagram') ?></a>
                <a href="tel:+998781200007" class="text-success">+998 (78) 120-00-07</a>
            </div>
            <div class="company-logos d-none">
                <div id="companyCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="2000">
                    <div class="carousel-inner">
                        <?php
                        $chunks = array_chunk($companies, 2);
                        $active = true;
                        ?>
                        <?php foreach ($chunks as $chunk): ?>
                            <div class="carousel-item <?= $active ? 'active' : '' ?>">
                                <div class="logo-group">
                                    <?php foreach ($chunk as $company): ?>
                                        <?php if ($company->logo): ?>
                                            <img src="<?= Yii::$app->params['frontendUrl'] . $company->logo ?>" alt="Company Logo">
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php $active = false; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
