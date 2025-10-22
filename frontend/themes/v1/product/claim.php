<?php

use yii\helpers\Html;
use yii\captcha\Captcha;
use yii\bootstrap\ActiveForm;

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $modelForm \backend\models\review\Contact */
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

<?php
$path = 'styles/product.css';
$v = '?v=0.0.1';
$file_path = Yii::getAlias('@webroot/themes/v1/'.$path);
if (file_exists($file_path)) {
    $v = '?v=' . filemtime($file_path);
}
$path .=$v;
$this->registerCssFile("@web/themes/v1/{$path}", [
    'depends' => [\frontend\assets\V1Asset::className()],
], 'css-dd-theme-product');

?>
<div class="row">
    <div class="col-sm-12 col-md-12 mb-3">
        <div class="contact-text mt-2">
            <?= $model->body ?>
            <div class="add-comment mt-3">
                <?php $form = ActiveForm::begin(['id' => 'claim-form', 'options' => ['class' => 'row']]); ?>

                <div class="col-sm-12">
                    <?= $form->field($modelForm, 'full_name') ?>
                </div>

                <div class="col-sm-6">
                    <?= $form->field($modelForm, 'phone') ?>
                </div>
                <div class="col-sm-6">
                    <?= $form->field($modelForm, 'email') ?>
                </div>
                <div class="col-sm-6">
                    <?= $form->field($modelForm, 'policy_series')->textInput() ?>
                </div>
                <div class="col-sm-6">
                    <?= $form->field($modelForm, 'policy_number') ?>
                </div>

                <div class="col-sm-12">
                    <?= $form->field($modelForm, 'message')->textarea(['rows' => 6]) ?>
                </div>
                <div class="col-sm-12 captcha-block">
                    <?= $form->field($modelForm, 'verifyCode')->widget(Captcha::className(), [
                        'template' => '<div class="row"><div class="col-md-6">{input}</div></div>{image}<button type="button" id="captcha_refresh" class="btn btn-default"><i class="glyphicon glyphicon-refresh"></i></button>',
                        'imageOptions' => ['id' => 'captcha_image']
                    ]) ?>
                    <?php $this->registerJs("jQuery('#captcha_refresh').on('click', function(e){
                    e.preventDefault(); jQuery('#captcha_image').yiiCaptcha('refresh'); })") ?>
                </div>
                <div class="form-group">
                    <?= Html::submitButton(Yii::t('frontend', 'Отправить сообщение'), ['class' => 'btn btn-primary-buy mt-2', 'name' => 'contact-button']) ?>
                </div>
                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
</div>
