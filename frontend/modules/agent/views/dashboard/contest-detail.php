<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $contest array */

$this->title = $contest['title'];
$this->params['breadcrumbs'][] = ['label' => Yii::t('frontend', 'Konkurslar'), 'url' => ['contests']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="contest-detail">
    <a href="<?= Url::to(['contests']) ?>" class="back-button">
        <i class="bx bx-arrow-back"></i>
        <?= Yii::t('frontend', 'Konkurslar ro\'yxatiga qaytish') ?>
    </a>

    <!-- Header -->
    <div class="contests-header">
        <h1>
            <i class="bx bx-award me-3"></i>
            <?= Html::encode($this->title) ?>
        </h1>
        <p><?= Yii::t('frontend', 'Konkursga joylangan sovrinlar va ularning g\'olib(lar)i haqida ma\'lumot') ?></p>
    </div>

    <!-- Contest Info -->
    <div class="contest-header">
        <div class="contest-meta">
            <div class="meta-item">

                <i class="bx bx-calendar"></i>
                <?php if (!empty($contest['published_date'])): ?>
                    <?= date('d.m.Y', strtotime($contest['published_date'])) ?>
                    <?php if (!empty($contest['end_date'])): ?>
                        - <?= date('d.m.Y', strtotime($contest['end_date'])) ?>
                    <?php endif; ?>
                <?php else: ?>
                    <?= date('d.m.Y', $contest['created_at']) ?>
                <?php endif; ?>
            </div>

            <?php if (!empty($contest['post_files'])): ?>
                <div class="meta-item">
                    <i class="bx bx-award"></i>
                    <?= count($contest['post_files']) ?> <?= Yii::t('frontend', 'ta sovrin') ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($contest['winners_count'])): ?>
                <div class="meta-item">
                    <i class="bx bx-trophy"></i>
                    <?= $contest['winners_count'] ?> <?= Yii::t('frontend', 'ta g\'olib') ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Asosiy rasm -->
        <?php if (!empty($contest['main_image'])): ?>
            <a class="image-item main-image-section example-image-link"
               href="<?= $contest['main_image'] ?>"
               data-lightbox="main-image"
               data-title="Click the right half of the image to move forward.">
                <img class="example-image"
                     src="<?= $contest['main_image'] ?>"
                     alt="<?= Html::encode($contest['title']) ?>">
                <div class="image-label">
                    <?= $contest['title'] ?>
                </div>
            </a>
        <?php endif; ?>

        <?php if (!empty($contest['body'])): ?>
            <div class="contest-body">
                <?= $contest['body'] ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Images Gallery -->
    <?php if (!empty($contest['post_files'])): ?>
        <div class="images-section">
            <h2 class="section-title">
                <i class="bx bx-photo-album"></i>
                <?= Yii::t('frontend', 'Konkurs sovrinlari') ?>
                (<?= count($contest['post_files']) ?> <?= Yii::t('frontend', 'ta') ?>)
            </h2>

            <div class="text-center">
                <div class="row g-3">
                    <?php foreach ($contest['post_files'] as $index => $image): ?>
                        <div class="col-2">
                            <a class="image-item example-image-link"
                               href="<?= $image['path'] ?>"
                               data-lightbox="example-set"
                               data-title="Click the right half of the image to move forward.">
                                <img class="prize-images"
                                     src="<?= $image['path'] ?>"
                                     alt="<?= Html::encode($image['name']) ?>">
                                <div class="image-label">
                                    <?= $image['position'] ?> <?= Yii::t('frontend', '- chi o\'rin') ?>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Winners -->
    <div class="winners-section">
        <h2 class="winners-title">
            <i class="bx bx-crown"></i>
            <?= Yii::t('frontend', 'G\'oliblar') ?> (<?= $contest['winners_count'] ?>)
        </h2>
        <?php if (!empty($contest['winners'])): ?>
            <div class="row py-2">
                <div class="col-1 border-end">
                    <?= Yii::t('frontend', 'O\'rin') ?>
                </div>
                <div class="col-3 border-end">
                    <?= Yii::t('frontend', 'Ism sharif') ?>
                </div>
                <div class="col-3 border-end">
                    <?= Yii::t('frontend', 'Sovrin') ?>
                </div>
                <div class="col-3">
                    <?= Yii::t('frontend', 'Sovrin yutib olingan kun') ?>
                </div>
            </div>
            <?php foreach ($contest['winners'] as $winner): ?>

                <div class="row winner-item py-2">
                    <!-- O'rin raqami -->
                    <div class="col-1 border-end">
                        <div class="winner-position">
                            <?= $winner['position'] ?: '?' ?>
                        </div>
                    </div>

                    <!-- G'olib ma'lumotlari -->
                    <div class="col-3 border-end winner-info">
                        <h4><?= Html::encode($winner['name']) ?></h4>
                    </div>

                    <!-- Sovrin rasmi -->
                    <div class="col-3 border-end winner-prize">
                        <?php if (!empty($winner['prize_image'])): ?>
                            <a class="example-image-link"
                               href="<?= $winner['prize_image'] ?>"
                               data-lightbox="user-prize"
                               data-title="Click the right half of the image to move forward.">
                                <img class="example-image"
                                     src="<?= $winner['prize_image'] ?>"
                                     alt="<?= Html::encode($winner['position']) ?>">
                            </a>
                        <?php else: ?>
                            <div class="no-prize-image">
                                <?= Yii::t('frontend', 'Sovrin rasmi yo\'q') ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Sana -->
                    <div class="col-3 winner-date">
                        <?= date('d.m.Y', $winner['created_at']) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-winners">
                <i class="bx bx-info-circle" style="font-size: 48px; margin-bottom: 16px; display: block;"></i>
                <h3><?= Yii::t('frontend', 'Hozircha g\'oliblar yo\'q') ?></h3>
                <p><?= Yii::t('frontend', 'G\'oliblar e\'lon qilinganida shu yerda ko\'rinadi') ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>