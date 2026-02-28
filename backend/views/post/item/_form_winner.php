<?php

use backend\models\post\PostCategories;
use backend\models\post\Posts;
use backend\modules\handbook\models\HandbookFondRegion;
use kartik\file\FileInput;
use kartik\select2\Select2;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\JsExpression;
use yii\widgets\ActiveForm;
use rmrevin\yii\fontawesome\FA;
use mihaildev\elfinder\ElFinder;
use mihaildev\ckeditor\CKEditor;
use mihaildev\elfinder\InputFile;

/* @var $this yii\web\View */
/* @var $model \backend\models\post\ContestWinner */
/* @var $modelCategory backend\models\post\PostCategories */
/* @var $form yii\widgets\ActiveForm */

?>

<div class="posts-form box-body">

    <?php $form = ActiveForm::begin([
        'id' => 'winners-form',
        'options' => ['data-pjax' => false]
    ]); ?>

    <div class="row">
        <div class="col-lg-4 col-md-6 col-sm-12">

            <!-- ✅ AGENTS SELECT - ActiveForm Field -->
            <?php $label = $model->getAttributeLabel('user_id'); ?>
            <?php $prompt = Yii::t('views', "{label}ni tanlang", ['label' => $label]) . ' ...'; ?>
            <?php $url = \yii\helpers\Url::to(['/post/contest-agents-list', 'id' => $modelPost->id]); ?>
            <?= $form->field($model, 'user_id')->widget(Select2::classname(), [
                'data' => $data = $model->user_id && $model->user ? [$model->user_id => $model->user->username] : [],
                'options' => ['placeholder' => $prompt],
                'pluginOptions' => [
                    'allowClear' => true,
                    'language' => [
                        'errorLoading' => new JsExpression("function () { return 'Waiting for results...'; }"),
                    ],
                    'ajax' => [
                        'url' => $url,
                        'dataType' => 'json',
                        'type' => 'GET',   // aynan GET ekanligi muhim
                        'data' => new JsExpression('function(params) { return {q:params.term}; }')
                    ],
                    'escapeMarkup' => new JsExpression('function (markup) { return markup; }'),
                    'templateResult' => new JsExpression('function(user_id) { return user_id.text; }'),
                    'templateSelection' => new JsExpression('function (user_id) { return user_id.text; }'),
                ],
                'pluginEvents' => [
                    "select2:select" => "function(e) { if(e.params.data.rank) $('#contestwinner-weight').val(e.params.data.rank); }",
                    "select2:clear" => "function() { $('#contestwinner-weight').val(''); }"
                ],
            ]); ?>

        </div>
        <div class="col-lg-4 col-md-6 col-sm-12">
            <!-- ✅ G'olib  o'rni - ActiveForm Field -->
            <?php echo $form->field($model, 'weight')->textInput(['maxlength' => true, 'readonly' => true]) ?>

        </div>
        <div class="clearfix"></div>
    </div>
    <div class="row">
        <div class="col-lg-8 col-md-8 col-sm-12">
            <!-- ✅ SOVRIN TAVSIFI - ActiveForm Field -->
            <?php $label = $model->getAttributeLabel('prize_text'); ?>
            <?php $prompt = Yii::t('views', "{label}ni kirting", ['label' => $label]) . ' ...'; ?>
            <?= $form->field($model, 'prize_text')->textarea([
                'rows' => 4,
                'placeholder' => Yii::t('views', 'Masalan: 100,000 so\'m pul mukofoti, sertifikat, qo\'shimcha imtiyozlar va boshqa tafsilotlar...'),
                'style' => 'resize: vertical; min-height: 120px;'
            ])->label($prompt) ?>
        </div>
    </div>


    <div class="form-group">
        <?= Html::submitButton($model->isNewRecord ? Yii::t('views', 'Save') : Yii::t('views', 'Update'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>