<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\modules\user\models\SignupForm */

$this->title = 'CRM Agent qo`shish';
$this->params['breadcrumbs'][] = ['label' => 'CRM Agentlar', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-agent-create">
    <?= $this->render('_form', ['model' => $model]) ?>
</div>
