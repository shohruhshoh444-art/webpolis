<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\modules\user\models\SignupForm */
/* @var $existingCards array */

$this->title = Yii::t('views', 'Kurator qo`shish');
$this->params['breadcrumbs'][] = ['label' => Yii::t('menu_items', 'Kuratorlar'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="curator-create">

    <?= $this->render('_form', [
        'model' => $model,
        'existingCards' => $existingCards ?? [],
    ]) ?>

</div>