<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model common\models\crm\CrmStatus */

$this->title = 'CRM Status qo`shish';
$this->params['breadcrumbs'][] = ['label' => 'CRM Statuslar', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-status-create">
    <?= $this->render('_form', ['model' => $model]) ?>
</div>
