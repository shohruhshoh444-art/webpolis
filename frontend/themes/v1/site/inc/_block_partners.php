<?php

use backend\models\post\PostCategories;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $model \backend\models\post\PostCategories */
/* @var $modelItems \backend\models\post\Posts */
/* @var $item \backend\models\post\Posts */

$modelItems = $model->getActivePosts()->orderBy(['weight' => SORT_ASC, 'title' => SORT_ASC])->limit(PostCategories::ACTIVE_CHILD_LIMIT)->all();
?>
<?php if (!empty($modelItems)): ?>
    <!--==================== PARTNERS | Shohrux ====================-->
    <section style="background-color: #F3F6FF;" class="py-lg-5 py-4">
        <div class="container">
            <h4 class="text-black fw-bold fs-3 text-center mb-5"><?= $model->name; ?> </h4>
            <div class="swiper partnerSwiper">
                <div class="swiper-wrapper">
                    <?php foreach ($modelItems as $item): ?>
                        <div class="swiper-slide">
                            <div class="d-flex align-items-center justify-content-center" style="height: 70px">
                                <div class="d-flex justify-content-center align-items-center w-100 h-100">
                                    <img class="object-fit-contain" width="250" height="50" src="<?= $item->image; ?>" alt="<?= $item->title; ?>">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
    </section>
<?php endif; ?>