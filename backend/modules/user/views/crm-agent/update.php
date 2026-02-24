<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\modules\user\models\SignupForm */
/* @var $user common\models\User */

$this->title = 'CRM Agent tahrirlash: ' . $user->getFullName();
$this->params['breadcrumbs'][] = ['label' => 'CRM Agentlar', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $user->getFullName(), 'url' => ['view', 'id' => $user->id]];
$this->params['breadcrumbs'][] = 'Tahrirlash';
?>
<div class="crm-agent-update">
    <?= $this->render('_form', ['model' => $model]) ?>
</div>
