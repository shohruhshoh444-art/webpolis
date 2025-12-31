<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var backend\modules\policy\models\ProductCoinConfig $model */

$this->title = 'Update Coin Configuration: ' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Coin Configurations', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="product-coin-config-update">


    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
