<?php

use yii\helpers\Html;
use yii\helpers\Url;

/**
 * This is the model class for table "posts".
 *
 * * @property int $id
 * * @property string $title
 * * @property string $summary
 */

/* @var $this yii\web\View */
/* @var $model \backend\models\post\Posts */

?>
<div class="value__accordion-item mb-4 pe-lg-5 ps-lg-5 p-4">
    <header class="value__accordion-header d-flex align-items-center justify-content-between">
        <h3 class="value__accordion-title fw-bold">
            <?= $model->title; ?>
        </h3>
        <div class="value__accordion-arrow ms-3">
            <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/arrow-up.svg" alt="">
        </div>
    </header>

    <div class="value__accordion-content">
        <p class="value__accordion-description fw-normal pt-3">
            <?= $model->summary; ?>
        </p>
    </div>
</div>
