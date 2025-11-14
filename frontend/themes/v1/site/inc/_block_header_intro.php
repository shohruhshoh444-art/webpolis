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
<div class="header-bg d-none">
    <div class="container-lg position-relative container-fluid d-xl-flex justify-content-center" id="menu-icon">
        <div id="carouselExampleSlidesOnly" class="carousel slide" data-bs-ride="carousel">
            <div class="carousel-indicators d-flex align-items-center">
                <button type="button" data-bs-target="#carouselExampleSlidesOnly" data-bs-slide-to="0"
                        class="active" aria-current="true" aria-label="Slide 1"></button>
                <button type="button" data-bs-target="#carouselExampleSlidesOnly" data-bs-slide-to="1"
                        aria-label="Slide 2"></button>
                <button type="button" data-bs-target="#carouselExampleSlidesOnly" data-bs-slide-to="2"
                        aria-label="Slide 3"></button>
            </div>
            <div class="carousel-inner">
                <?php $sliderItems = $slider->getSliderActiveItems()->limit(SliderItems::LIMIT_SLIDER_ITEMS)->all(); ?>
                <?php if (!empty($sliderItems)): ?>
                    <?php foreach ($sliderItems as $index => $sliderItem): ?>
                        <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                            <div class="row">
                                <div class="col-xl-5 col-lg-4 col-md-5 col-12">
                                    <div class="">
                                        <div class="header-text-in d-flex align-items-center align-items-md-start">
                                            <p class="header-title fw-bold text-center text-md-start">
                                                <?= strip_tags($sliderItem->title); ?>
                                            </p>
                                            <h6 class="header-title fw-bold text-center text-md-start description">
                                                <?= $sliderItem->description ?>
                                            </h6>
                                            <p class="header-description fw-medium text-center text-md-start mb-3 mb-md-0">
                                                <?= $sliderItem->subtitle ?>
                                            </p>
                                            <button class="border-0 fw-medium" style="width: 170px;">
                                                <?= Yii::t('frontend', 'Sotib olish') ?>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-xl-7 col-lg-8 col-md-7 col-12 d-none d-md-block">
                                    <div class="image ms-3">
                                        <img src="<?= $sliderItem->image ?>" alt="" draggable="false">
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
      </div>
    </div>
</div>