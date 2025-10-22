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
    <!--==================== HOW WORK | ====================-->
    <section class="how-work py-5">
        <div class="container">
            <h4 class="text-center text-secondary fs-1 fw-bold"><?= $model->name; ?></h4>
            <div class="d-flex justify-content-center">
                <div class="text-center text-secondary fw-normal fs-7 mt-3" style="max-width: 576px; width: 100%;">
                    <?= $model->description ?>
                </div>
            </div>
            <div class="row pt-5 row-gap-3 justify-content-center">
                <?php foreach ($modelItems as $item): ?>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                        <div class="d-flex flex-column align-items-center position-relative">
                            <div class="d-flex justify-content-center align-items-center z-index-5">
                                <img src=" <?= $item->image; ?>" alt="<?= $item->title; ?>">
                            </div>
                            <h5 class="fs-4 text-secondary fw-bold text-center mt-4 mb-3"><?= $item->title; ?></h5>
                            <div class="fs-7 text-secondary fw-normal text-center"><?= $item->summary ?></div>
                            <?php
                            // Find the record with the highest ID
                            $latestRecord = $model->getActivePosts()
                                ->orderBy(['id' => SORT_DESC])
                                ->one();

                            if ($latestRecord) {
                                $latestId = $latestRecord->id;
                            } else {
                                echo "No records found.";
                            }
                            $latestId = $latestRecord->id;
                            ?>
                            <?php if (!($item->id === $latestId)) : ?>
                                <div class="d-lg-block d-none position-absolute z-index-1 line-position">
                                    <img src="/themes/v1/assets/images/svg/line.svg" alt="Line">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="d-flex mt-4">
                <div class="video__content w-100">
                    <video id="video-file" muted
                           style="width: 100% !important; max-height: 679px; height: 100%;background: #edf3fa;"
                           poster="/themes/v1/assets/images/poster.png">
                        <source src="https://cdn.plyr.io/static/demo/View_From_A_Blue_Moon_Trailer-1080p.mp4"
                                type="video/mp4">
                    </video>
                    <button class="button button--flex border-none outline-none video__button" id="video-button">
                        <i class="bx bx-play video__button-icon" id="video-icon"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>