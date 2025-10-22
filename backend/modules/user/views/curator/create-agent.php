<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\modules\user\models\SignupForm */
/* @var $existingCards array */

$this->title = 'Agent qo\'shish';
$this->params['breadcrumbs'][] = ['label' => 'Mening Agentlarim', 'url' => ['my-agents']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="create-agent">

    <?= $this->render('_form-agent', [
        'model' => $model,
        'existingCards' => $existingCards ?? [],
        'existingUserProducts' => [], // ⭐ QOSHILDI (bo'sh array create uchun)
    ]) ?>

</div>