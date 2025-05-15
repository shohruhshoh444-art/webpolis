<?php

use backend\models\post\PostCategories;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $model \backend\models\post\PostCategories */
/* @var $modelItems \backend\models\post\Posts */
/* @var $item \backend\models\post\Posts */

$modelItems = $model->getActivePosts()->orderBy(['weight' => SORT_ASC, 'title' => SORT_ASC])->limit(PostCategories::ACTIVE_CHILD_LIMIT_INFORMER)->all();
?>
<?php if (!empty($modelItems)): ?>
    <!--==================== MAIN BOTTOM ====================-->
    <section class="mainBottom py-5" style="background-color: #F3F6FF;">
        <div class="container">
            <div class="row">
                <?php foreach ($modelItems as $item): ?>
                    <div class="col-12 col-lg-4 col-md-6">
                        <div class="px-3 py-4 d-flex align-items-stretch h-100">
                            <div class="row">
                                <div class="col-2">
                                    <div class="bg-primary rounded-2 d-flex align-items-center justify-content-center px-3 py-2">
                                        <img src="<?= $item->image; ?>" alt="<?= $item->title; ?>">
                                    </div>
                                </div>
                                <div class="col-10">
                                    <div class="d-flex flex-column row-gap-3 h-100">
                                        <h4 class="fs-4 fw-bold text-black"><?= $item->title; ?></h4>
                                        <p class="text-gray fs-7"><?= $item->summary; ?></p>
                                        <a <?= ($item->slug == 'informer-3') ? 'data-bs-toggle="modal" data-bs-target="#exampleModalServices" href="#" ' : 'href=' . Url::to([$item->slug]); ?>
                                                class="text-primary mt-auto fs-7 d-flex align-items-center column-gap-2"><?= Yii::t('frontend', 'Ko\'proq') ?>
                                            <i class="bx bx-right-arrow-alt"></i></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>