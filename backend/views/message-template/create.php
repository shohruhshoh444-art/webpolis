<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\MessageTemplate */

$this->title = Yii::t('app', 'Create Message Template');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Message Templates'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="message-template-create">

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>

