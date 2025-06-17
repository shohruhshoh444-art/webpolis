<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\models\rent\Rent */

$this->title = Yii::t('backend', 'Create Rent');
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Rents'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="rent-create">

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
