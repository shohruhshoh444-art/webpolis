<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyOsgo */

$this->title = Yii::t('policy', 'Create Policy Osgo');
$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Policy Osgos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="policy-osgo-create">

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
