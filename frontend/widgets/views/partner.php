<?php

use backend\models\post\Posts;
use yii\helpers\Url;


/**
 * @var array $items
 * @var boolean $isHide
 * @var boolean $isMain
 */
?>
<div class="container-mini primary-radius border-dashed border-1 p-3 mx-auto <?= $isHide ? 'd-none' : '' ?>">
    <h4 class="text-black pb-3 border-bottom-dashed text-center mb-3 w-100">
        <?= Yii::t('policy','Наши страховые партнеры'); ?>
    </h4>
    <div class="swiper partnersSwiper">
        <div class="swiper-wrapper">
            <?php foreach ($items as $item): ?>
                <div class="swiper-slide">
                    <div class="d-flex align-items-center justify-content-center border-end-dashed h-100">
                        <img src="<?= $item->image ?>" class="company-logo-w" alt="">
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php if ($isMain): ?>
        <div class="d-flex justify-content-center align-items-center pt-3 mt-3 border-top-dashed w-100">
            <div class="me-2">
                <img src="<?= '/themes/v2/assets/images/svg/green-umbrella.svg' ?>" alt="">
            </div>
            <a href="<?= Url::to(['/page/view/how_partner']) ?>" class="text-primary fw-semibold fs-8 d-flex align-items-center">
                <?= Yii::t('frontend v2','Как стать партнером'); ?>
                <img class="ms-1" src="<?= '/themes/v2/assets/images/svg/arrow-right-green.svg' ?>" alt=""></a>
        </div>
    <?php endif; ?>
</div>
