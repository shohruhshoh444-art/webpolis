<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\search\PolicyOsgoSearch */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="policy-osgo-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id') ?>

    <?= $form->field($model, 'start_date') ?>

    <?= $form->field($model, 'end_date') ?>

    <?= $form->field($model, 'policy_series') ?>

    <?= $form->field($model, 'policy_number') ?>

    <?php // echo $form->field($model, 'amount_uzs') ?>

    <?php // echo $form->field($model, 'amount_usd') ?>

    <?php // echo $form->field($model, 'region_id') ?>

    <?php // echo $form->field($model, 'period_id') ?>

    <?php // echo $form->field($model, 'driver_limit_id') ?>

    <?php // echo $form->field($model, 'discount_id') ?>

    <?php // echo $form->field($model, 'citizenship_id') ?>

    <?php // echo $form->field($model, 'owner_orgname') ?>

    <?php // echo $form->field($model, 'owner_first_name') ?>

    <?php // echo $form->field($model, 'owner_last_name') ?>

    <?php // echo $form->field($model, 'owner_middle_name') ?>

    <?php // echo $form->field($model, 'owner_birthday') ?>

    <?php // echo $form->field($model, 'owner_pinfl') ?>

    <?php // echo $form->field($model, 'owner_inn') ?>

    <?php // echo $form->field($model, 'owner_pass_sery') ?>

    <?php // echo $form->field($model, 'owner_pass_num') ?>

    <?php // echo $form->field($model, 'owner_pass_issued_by') ?>

    <?php // echo $form->field($model, 'owner_pass_issue_date') ?>

    <?php // echo $form->field($model, 'owner_region') ?>

    <?php // echo $form->field($model, 'owner_district') ?>

    <?php // echo $form->field($model, 'owner_is_driver')->checkbox() ?>

    <?php // echo $form->field($model, 'owner_is_applicant')->checkbox() ?>

    <?php // echo $form->field($model, 'owner_is_pensioner') ?>

    <?php // echo $form->field($model, 'owner_fy') ?>

    <?php // echo $form->field($model, 'app_first_name') ?>

    <?php // echo $form->field($model, 'app_last_name') ?>

    <?php // echo $form->field($model, 'app_middle_name') ?>

    <?php // echo $form->field($model, 'app_birthday') ?>

    <?php // echo $form->field($model, 'app_pinfl') ?>

    <?php // echo $form->field($model, 'app_pass_sery') ?>

    <?php // echo $form->field($model, 'app_pass_num') ?>

    <?php // echo $form->field($model, 'app_pass_issued_by') ?>

    <?php // echo $form->field($model, 'app_pass_issue_date') ?>

    <?php // echo $form->field($model, 'app_phone') ?>

    <?php // echo $form->field($model, 'app_email') ?>

    <?php // echo $form->field($model, 'app_region') ?>

    <?php // echo $form->field($model, 'app_district') ?>

    <?php // echo $form->field($model, 'app_address') ?>

    <?php // echo $form->field($model, 'app_gender') ?>

    <?php // echo $form->field($model, 'legal_type') ?>

    <?php // echo $form->field($model, 'vehicle_gov_number') ?>

    <?php // echo $form->field($model, 'tech_pass_series') ?>

    <?php // echo $form->field($model, 'tech_pass_number') ?>

    <?php // echo $form->field($model, 'tech_pass_issue_date') ?>

    <?php // echo $form->field($model, 'vehicle_model_name') ?>

    <?php // echo $form->field($model, 'vehicle_marka_id') ?>

    <?php // echo $form->field($model, 'vehicle_model_id') ?>

    <?php // echo $form->field($model, 'vehicle_type_id') ?>

    <?php // echo $form->field($model, 'vehicle_issue_year') ?>

    <?php // echo $form->field($model, 'vehicle_body_number') ?>

    <?php // echo $form->field($model, 'vehicle_engine_number') ?>

    <?php // echo $form->field($model, 'source') ?>

    <?php // echo $form->field($model, 'ins_anketa_id') ?>

    <?php // echo $form->field($model, 'ins_policy_id') ?>

    <?php // echo $form->field($model, 'uuid_fond') ?>

    <?php // echo $form->field($model, 'ins_log') ?>

    <?php // echo $form->field($model, 'status') ?>

    <?php // echo $form->field($model, 'created_by') ?>

    <?php // echo $form->field($model, 'updated_by') ?>

    <?php // echo $form->field($model, 'created_at') ?>

    <?php // echo $form->field($model, 'updated_at') ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('policy', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton(Yii::t('policy', 'Reset'), ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
