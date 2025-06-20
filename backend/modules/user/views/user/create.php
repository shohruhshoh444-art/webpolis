<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\User */
/* @var $products \backend\models\insurance\InsuranceProduct */
/* @var $modelItems \backend\modules\user\models\UserProduct */
/* @var $companies \backend\modules\policy\models\Company */
/* @var $oldData array */
/* @var $existingCards array */ // BU QATORNI QO'SHISH KERAK

$this->title = Yii::t('views', 'Sotuvchi qo`shish');
$this->params['breadcrumbs'][] = ['label' => Yii::t('menu_items', 'Sotuvchlar'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="user-create">

    <?= $this->render('_form', [
        'model' => $model,
        'products' => $products,
        'modelItems' => $modelItems,
        'companies' => $companies,
        'oldData' => $oldData,
        'existingCards' => $existingCards ?? [], // BU QATORNI QO'SHISH KERAK
    ]) ?>

</div>