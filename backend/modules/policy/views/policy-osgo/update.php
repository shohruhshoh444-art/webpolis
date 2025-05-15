<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyOsgo */

$this->title = Yii::t('policy', 'Update Policy Osgo: {name}', [
    'name' => $model->id,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Policy Osgos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = Yii::t('policy', 'Update');
?>
<div class="policy-osgo-update">

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
