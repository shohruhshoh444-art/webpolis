<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyOsgo */

$this->title = Yii::t('policy', 'Create Minikasko Policy');
$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Minikasko polislari'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="policy-minikasko-create">

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
