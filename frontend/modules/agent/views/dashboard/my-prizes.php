<?php

use backend\models\post\ContestWinner;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $wins backend\models\post\ContestWinner[] */
/* @var $stats array */

$this->title = Yii::t('frontend', 'Mening sovrinlarim');
$title = Yii::t('frontend', 'Mening sovrinlarim - {count} ta', ['count' => $stats['total_wins']]);
$this->params['breadcrumbs'][] = $this->title;

?>

<div class="container-fluid">
    <!-- Back Button -->
    <a href="<?= Url::to(['index']) ?>" class="back-button">
        <i class="bx bx-arrow-back"></i>
        <?= Yii::t('frontend', 'Dashboard\'ga qaytish') ?>
    </a>

    <!-- Header -->
    <div class="prizes-header">
        <h1>
            <i class="bx bx-trophy me-3"></i>
            <?= Html::encode($title) ?>
        </h1>
        <p><?= Yii::t('frontend', 'Sizning g\'olib bo\'lgan konkurslaringiz va sovrinlaringiz') ?></p>
    </div>

    <!-- Prizes List -->
    <div class="contests-container container">
        <?php if (!empty($wins)): ?>
            <div class="contests-grid row gap-3">
                <?php foreach ($wins as $win): ?>
                    <div class="contest-card col-md-4 col-sm-6">
                        <!-- Contest Image -->
                        <?php if ($win->contestImageWin): ?>
                            <img src="<?= $win->contestImageWin->path ?>" alt="<?= Html::encode($win->contestImageWin->name) ?>" class="contest-image image image-responsive">
                        <?php endif; ?>

                        <div class="contest-header">
                            <h3 class="contest-title mt-2"><?= Html::encode($win->post->title) ?></h3>
                            <div class="contest-date ">
                                <i class="bx bx-calendar"></i>
                                <?php if (!empty($win->post->published_date)): ?>
                                    <?= date('d.m.Y', strtotime($win->post->published_date)) ?>
                                    <?php if (!empty($win->post->end_date)): ?>
                                        - <?= date('d.m.Y', strtotime($win->post->end_date)) ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?= date('d.m.Y', $win->post->created_at) ?>
                                <?php endif; ?>
                            </div>
                            <div class="contest-status">
                                <span class="status-badge <?= ContestWinner::getStatusBadgeClass($win->post->status) ?>">
                                    <?= $win->post->getStatusName() ?>
                                </span>
                            </div>
                        </div>

                        <!-- Contest Body -->
                        <div class="contest-body">
                            <!-- Summary -->
                            <?php if (!empty($win->post->body)): ?>
                                <div class="contest-summary">
                                    <?= mb_substr($win->post->body, 0, 120) ?>
                                    <?= mb_strlen($win->post->body) > 120 ? '...' : '' ?>
                                </div>
                            <?php endif; ?>
                        <div class="prize-badge">
                            <?= Yii::t('frontend', 'G\'olib') ?>
                        </div>
                    </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="bx bx-trophy"></i>
                </div>
                <h3><?= Yii::t('frontend', 'Hozircha sovrinlaringiz yo\'q') ?></h3>
                <p><?= Yii::t('frontend', 'Konkurslardan g\'olib chiqganingizda sovrinlaringiz shu yerda ko\'rinadi') ?></p>
                <a href="<?= Url::to(['index']) ?>" class="back-button mt-3">
                    <i class="bx bx-home"></i>
                    <?= Yii::t('frontend', 'Dashboard\'ga qaytish') ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>