<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var backend\modules\policy\models\ProductCoinConfig $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="product-coin-config-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'product_id')->dropDownList(
        \yii\helpers\ArrayHelper::map(
            \backend\models\insurance\InsuranceProduct::find()->all(),
            'id',
            'title'
        ),
        ['prompt' => 'Select Product']
    ) ?>

    <?= $form->field($model, 'company_id')->dropDownList(
        \yii\helpers\ArrayHelper::map(
            \backend\modules\policy\models\Company::find()->all(),
            'id',
            'name'
        ),
        ['prompt' => 'Global (All Companies)']
    )->hint('Leave empty for global configuration (applies to all companies)') ?>

    <?= $form->field($model, 'vehicle_type_id') ?>
    <?= $form->field($model, 'region_id')->dropDownList(
        \yii\helpers\ArrayHelper::map(
            \backend\modules\handbook\models\HandbookFondRegion::find()->all(),
            'id',
            'name_uz'
        ),
        ['prompt' => 'Global (All Regions)']
    )->hint('Leave empty for global configuration (applies to all regions)') ?>

    <?= $form->field($model, 'period_id')->dropDownList(
        \backend\modules\policy\models\ProductCoinConfig::getPeriodList(),
        ['prompt' => 'Global (All Periods)']
    )->hint('Leave empty for global configuration (applies to all periods)') ?>

    <?= $form->field($model, 'tariff_id')->textInput([
        'type' => 'number',
        'placeholder' => 'Enter tariff ID'
    ])->hint('Leave empty for global configuration (applies to all tariffs)') ?>

    <?= $form->field($model, 'coin_amount')->textInput([
        'type' => 'number',
        'min' => 0,
        'placeholder' => 'Enter coin amount'
    ])->hint('Number of coins to award for this product sale') ?>

    <?= $form->field($model, 'is_active')->checkbox() ?>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
        <?= Html::a('Cancel', ['index'], ['class' => 'btn btn-default']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
