<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var backend\modules\policy\models\ProductCoinConfig $model */

$this->title = 'Create Coin Configuration';
$this->params['breadcrumbs'][] = ['label' => 'Coin Configurations', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="product-coin-config-create">


    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
