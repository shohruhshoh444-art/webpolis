<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyAccident */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="policy-accident-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'start_date')->textInput() ?>

    <?= $form->field($model, 'end_date')->textInput() ?>

    <?= $form->field($model, 'policy_series')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'policy_number')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'prem_id')->textInput() ?>

    <?= $form->field($model, 'amount_uzs')->textInput() ?>

    <?= $form->field($model, 'amount_usd')->textInput() ?>

    <?= $form->field($model, 'region_id')->textInput() ?>

    <?= $form->field($model, 'district')->textInput() ?>

    <?= $form->field($model, 'app_first_name')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'app_last_name')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'app_middle_name')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'app_birthday')->textInput() ?>

    <?= $form->field($model, 'app_pinfl')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'app_pass_sery')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'app_pass_num')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'app_pass_issued_by')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'app_pass_issue_date')->textInput() ?>

    <?= $form->field($model, 'app_phone')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'app_email')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'app_address')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'app_gender')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'source')->textInput() ?>

    <?= $form->field($model, 'bot_user_id')->textInput() ?>

    <?= $form->field($model, 'ins_anketa_id')->textInput() ?>

    <?= $form->field($model, 'ins_agent_id')->textInput() ?>

    <?= $form->field($model, 'ins_policy_id')->textInput() ?>

    <?= $form->field($model, 'uuid_ins')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'ins_log')->textarea(['rows' => 6]) ?>

    <?= $form->field($model, 'status')->textInput() ?>

    <?= $form->field($model, 'created_by')->textInput() ?>

    <?= $form->field($model, 'updated_by')->textInput() ?>

    <?= $form->field($model, 'created_at')->textInput() ?>

    <?= $form->field($model, 'updated_at')->textInput() ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('policy', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
