<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\crm\CrmStatus */

$this->title = 'Status tahrirlash: ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => 'CRM Statuslar', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Tahrirlash';
?>
<div class="crm-status-update">
    <?= $this->render('_form', ['model' => $model]) ?>
</div>
