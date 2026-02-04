<?php

use yii\helpers\Html;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyAccident */
/* @var $companies backend\modules\policy\models\Company[] */
/* @var $result array|null */
/* @var $tariffs array */

$this->title = Yii::t('policy', 'Sportchilarni sug‘urta qilish');
?>

<div class="policy-sport-calculate py-5">
    <div class="container">

        <?php Pjax::begin(['id' => 'pjax-sport-calc', 'enablePushState' => false, 'timeout' => 5000]); ?>
            <?= $this->render('_form_calc', [
                'model' => $model,
                'companies' => $companies,
                'result' => $result,
                'tariffs' => $tariffs,
            ]) ?>
        <?php Pjax::end(); ?>
    </div>
</div>
