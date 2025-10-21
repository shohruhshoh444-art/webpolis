<?php

use backend\models\post\PostCategories;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $model \backend\models\post\PostCategories */
/* @var $modelItems \backend\models\post\Posts */
/* @var $modelSteps \backend\models\post\PostCategories */
/* @var $modelStepsItems \backend\models\post\Posts */
/* @var $item \backend\models\post\Posts */

$modelItems = $model->getActivePosts()->orderBy(['weight' => SORT_ASC, 'title' => SORT_ASC])->limit(PostCategories::ACTIVE_CHILD_OUR_COMPETENCIES)->all();
$modelStepsItems = $modelSteps->getActivePosts()->orderBy(['weight' => SORT_ASC, 'title' => SORT_ASC])->limit(PostCategories::ACTIVE_CHILD_LIMIT)->all();
?>
<?php if (!empty($modelItems)): ?>
    <!--====================| ORDERS |====================-->
    <section class="order-section py-5">
        <div class="container">
            <div class="d-flex rounded-3 bg-secondary p-5">
                <div class="row row-gap-4 justify-content-xl-between justify-content-lg-center">
                    <div class="col-12 col-xl-5 col-lg-12">
                        <div class="d-flex flex-column align-items-xl-start align-items-center row-gap-xl-4 row-gap-3 ps-xl-5 ms-lg-auto mx-auto"  style="width: fit-content;">
                            <h6 class="fs-1 text-white fw-bold text-xl-start text-center">
                                <?= $model->name; ?>
                            </h6>
                            <?php if (!empty($model->description)) : ?>
                                <div>
                                    <?= $model->description; ?>
                                </div>
                            <?php endif; ?>
                            <a class="btn w-max-content btn-primary py-2 px-4" href="<?= $model->url ?>">
                                <?= Yii::t('frontend', 'Позвони сейчас') ?>
                            </a>
                        </div>
                    </div>
<!--                    <div class="col-xl-1 d-none d-xl-block"></div>-->
                    <div class="col-12 col-xl-7 col-lg-12">
                        <div class="d-flex flex-column row-gap-2 ms-lg-auto mx-auto" style="width: fit-content;">
                            <?php foreach ($modelStepsItems as $key => $item): ?>
                                <div class="fs-6 text-gray fw-normal d-flex flex-wrap flex-lg-row flex-column align-items-start justify-content-start justify-content-lg-start text-start text-lg-start">
                                    <img class="me-2 d-none d-lg-flex" src="/themes/v1/assets/images/svg/check.svg"
                                         alt="">
                                    <strong class="text-secondary-emphasis"><?= $item->title; ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>