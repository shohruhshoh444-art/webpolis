<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\modules\user\models\SignupForm */
/* @var $existingCards array */

$this->title = 'Agent yangilash: ' . $model->first_name . ' ' . $model->last_name;
$this->params['breadcrumbs'][] = ['label' => 'Mening Agentlarim', 'url' => ['my-agents']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view-agent', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Yangilash';
?>
<div class="update-agent">

    <?= $this->render('_form-agent', [
        'model' => $model,
        'existingCards' => $existingCards,
        'existingUserProducts' => $existingUserProducts ?? [], // ⭐ QOSHILDI
    ]) ?>

</div>