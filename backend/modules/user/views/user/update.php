<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\User */
/* @var $products \backend\models\insurance\InsuranceProduct */
/* @var $modelItems \backend\modules\user\models\UserProduct */
/* @var $companies \backend\modules\policy\models\Company */
/* @var $oldData array */
/* @var $existingCards array */ // BU QATORNI QO'SHING

$this->title = Yii::t('model', 'Sotuvchini yangilash: {name}', [
    'name' => $model->first_name,
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('views', 'Sotuvchi qo`shish'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = Yii::t('model', 'Yangilash');
?>
<div class="user-update">

    <?= $this->render('_form', [
        'model' => $model,
        'products' => $products,
        'modelItems' => $modelItems,
        'companies' => $companies,
        'oldData' => $oldData,
        'existingCards' => $existingCards, // BU QATORNI QO'SHING
    ]) ?>

</div>
