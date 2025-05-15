<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\Company */

$this->title = Yii::t('policy', 'Create Company');
$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Companies'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="company-create box box-success">


    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
