<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\modules\user\models\SignupForm */
/* @var $existingCards array */

$this->title = Yii::t('model', 'Kuratorni yangilash: {name}', [
    'name' => $model->first_name . ' ' . $model->last_name,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('menu_items', 'Kuratorlar'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->first_name . ' ' . $model->last_name, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = Yii::t('model', 'Yangilash');
?>
<div class="curator-update">

    <?= $this->render('_form', [
        'model' => $model,
        'existingCards' => $existingCards ?? [],
    ]) ?>

</div>