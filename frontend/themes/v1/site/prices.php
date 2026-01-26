<?php

use yii\helpers\Html;

/** @var yii\web\View $this */

$this->title = Yii::t('frontend', 'Sug\'urta narxlari');

$imageName = _lang() === 'ru' ? 'policy_price_ru.jpg' : 'policy-price.png';
$imageSrc = "/themes/v1/images/$imageName";

?>
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-12 text-center">
                <?= Html::img($imageSrc, [
                    'class' => 'img-fluid shadow-sm rounded',
                    'alt' => $this->title,
                    'style' => 'max-width: 100%; height: auto;'
                ]) ?>
            </div>
        </div>
    </div>