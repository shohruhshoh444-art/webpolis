<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\models\ads\Ads */

$this->title = Yii::t('backend', 'Update Ads: {name}', [
    'name' => $model->title,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Ads'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->title, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = Yii::t('backend', 'Update');
?>
<div class="ads-update">


    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
