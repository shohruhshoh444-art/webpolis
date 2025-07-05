<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $models \backend\models\parts\HtmlParts */

?>
    <section class="reference">
        <div class="container-lg container-fluid d-flex align-items-center justify-content-center">
            <div class="reference-in position-relative">

                <div class="header-text-in ">
                    <h6 class="header-title fw-bold text-center "><?= Yii::t('frontend', 'Video Materiallar') ?></h6>
                </div>

                <div class="value__accordion">

                    <div class="row gap-2">
                        <?php foreach ($models as $post): ?>
                            <div class="col-xl-4 col-lg-4 col-md-6 col-sm-12 mb-4">
                                <div class="card video-card h-100 shadow-sm">
                                    <!-- Video Player -->
                                    <div class="video-wrapper">
                                        <video
                                                class="card-img-top video"
                                                controls
                                                preload="metadata"
                                                poster="<?= !empty($post->thumbnail) ? Html::encode($post->thumbnail) : '' ?>"
                                                style="width: 100%; height: 200px; object-fit: cover;">
                                            <source src="<?= Html::encode($post->video_url) ?>" type="video/mp4">
                                            <source src="<?= Html::encode($post->video_url) ?>" type="video/webm">
                                            <source src="<?= Html::encode($post->video_url) ?>" type="video/ogg">
                                            <?=Yii::t('backend','Sizning brauzeringiz video tegini qo\'llab-quvvatlamaydi.')?>
                                            <a href="<?= Html::encode($post->video_url) ?>" target="_blank">
                                                <?=Yii::t('backend','Videoni yuklab olish')?>
                                            </a>
                                        </video>
                                    </div>

                                    <div class="card-body d-flex flex-column">
                                        <!-- Title -->
                                        <?php if (!empty($post->title)): ?>
                                            <h5 class="card-title video-title">
                                                <?= Html::encode($post->title) ?>
                                            </h5>
                                        <?php endif; ?>

                                        <!-- Description -->
                                        <?php if (!empty($post->description)): ?>
                                            <p class="card-text description-text flex-grow-1">
                                                <?= Html::encode(mb_substr($post->description, 0, 120)) ?>
                                                <?php if (mb_strlen($post->description) > 120): ?>
                                                    <span class="text-muted">...</span>
                                                    <button class="btn btn-link btn-sm p-0 read-more-btn"
                                                            data-full-text="<?= Html::encode($post->description) ?>"
                                                            data-short-text="<?= Html::encode(mb_substr($post->description, 0, 120)) ?>">
                                                        <small><?=Yii::t('backend','Ko\'proq o\'qish')?></small>
                                                    </button>
                                                <?php endif; ?>
                                            </p>
                                        <?php endif; ?>

                                        <!-- Video Info -->
                                        <div class="video-info mb-2">
                                            <?php if (!empty($post->duration)): ?>
                                                <span class="badge badge-secondary mr-2">
                                    <i class="fas fa-clock mr-1"></i>
                                    <?= Html::encode($post->duration) ?>
                                </span>
                                            <?php endif; ?>

                                            <?php if (!empty($post->views_count)): ?>
                                                <span class="badge badge-info mr-2">
                                    <i class="fas fa-eye mr-1"></i>
                                    <?= number_format($post->views_count) ?> <?=Yii::t('backend','ko\'rishlar')?>
                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="card-footer bg-light border-top-0">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar-alt mr-1"></i>
                                                <?= Yii::$app->formatter->asDatetime($post->created_at) ?>
                                            </small>

                                            <div class="btn-group">
                                                <button class="btn btn-sm btn-outline-success fullscreen-btn"
                                                        data-video-url="<?= Html::encode($post->video_url) ?>"
                                                        title="To'liq ekranda ko'rish">
                                                    <i class="fas fa-expand"></i>
                                                </button>

                                                <a href="<?= Html::encode($post->video_url) ?>"
                                                   download
                                                   class="btn btn-sm btn-outline-primary"
                                                   title="Videoni yuklab olish">
                                                    <i class="fas fa-download"></i>
                                                </a>

                                                <button class="btn btn-sm btn-outline-info share-btn"
                                                        data-video-url="<?= Html::encode($post->video_url) ?>"
                                                        title="Ulashish">
                                                    <i class="fas fa-share-alt"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>
    </section>
