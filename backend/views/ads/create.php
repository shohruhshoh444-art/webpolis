<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\models\ads\Ads */

$this->title = Yii::t('backend', 'Create Ads');
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Ads'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="ads-create">

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
