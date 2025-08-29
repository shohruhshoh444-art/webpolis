<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\MessageTemplate */

$this->title = Yii::t('app', 'Update Message Template: {name}', [
    'name' => $model->title,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Message Templates'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->title, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Update');
?>
<div class="message-template-update">

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>

