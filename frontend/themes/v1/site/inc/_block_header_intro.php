<?php

use backend\models\sliders\SliderItems;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model \backend\modules\policy\models\CheckPolicy */
/* @var $form yii\widgets\ActiveForm */
/* @var $slider \backend\models\sliders\Sliders */
/* @var $sliderItems \backend\models\sliders\SliderItems */
/* @var $sliderItem \backend\models\sliders\SliderItems */

?>
<!--====================| INTRO |====================-->
<section class="intro-section py-5 bg-secondary">
    <div class="container">
        <div class="row py-md-5 py-sm-4 py-3 row-gap-4">
            <?php $sliderItems = $slider->getSliderActiveItems()->limit(SliderItems::LIMIT_SLIDER_ITEMS)->all(); ?>
            <?php if (!empty($sliderItems)): ?>
                <?php foreach ($sliderItems as $index => $sliderItem): ?>
                    <div class="col-12 col-lg-6">
                        <div class="d-flex flex-column justify-content-center align-items-center align-items-lg-start h-100">
                            <h4 class="display-5 text-white fw-bold mb-4 text-center text-lg-start">
                                <?= strip_tags($sliderItem->title); ?>
                            </h4>
                            <div class="fs-7 text-white opacity-7 fw-normal text-center text-lg-start mb-md-5 mb-4">
                                <?= $sliderItem->description ?>
                            </div>
                            <button class="btn btn-primary px-4 py-2 text-center text-lg-start buyPolicy" id="buyPolicy">
                                <?= Yii::t('frontend', 'Купить полис') ?>
                            </button>
                        </div>
                    </div>
                    <div class="col-12 col-lg-6">
                        <div class="d-flex">
                            <img src="<?= $sliderItem->image ?>" alt="<?= $sliderItem->title ?>" class="w-100">
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>