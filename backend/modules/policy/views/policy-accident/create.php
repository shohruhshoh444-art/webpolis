<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyAccident */

$this->title = Yii::t('policy', 'Create Policy Accident');
$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Policy Accidents'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="policy-accident-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
