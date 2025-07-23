<?php
use yii\widgets\LinkPager;
use backend\models\post\ContestWinner;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $allContests array */
/* @var $contestStats array */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('frontend', 'Konkurslar');
$this->params['breadcrumbs'][] = $this->title;

?>

<div class="container-fluid">
    <!-- Back Button -->
    <a href="<?= Url::to(['index']) ?>" class="back-button">
        <i class="bx bx-arrow-back"></i>
        <?= Yii::t('frontend', 'Dashboard\'ga qaytish') ?>
    </a>

    <!-- Header -->
    <div class="contests-header">
        <h1>
            <i class="bx bx-award me-3"></i>
            <?= Html::encode($this->title) ?>
        </h1>
        <p><?= Yii::t('frontend', 'Barcha konkurslar va ularning g\'olib(lar)i haqida ma\'lumot') ?></p>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-total">
                <i class="bx bx-trophy"></i>
            </div>
            <div class="stat-value"><?= $contestStats['total_contests'] ?></div>
            <div class="stat-label"><?= Yii::t('frontend', 'Jami konkurslar') ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-active">
                <i class="bx bx-play-circle"></i>
            </div>
            <div class="stat-value"><?= $contestStats['active_contests'] ?></div>
            <div class="stat-label"><?= Yii::t('frontend', 'Faol konkurslar') ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-finished">
                <i class="bx bx-check-circle"></i>
            </div>
            <div class="stat-value"><?= $contestStats['finished_contests'] ?></div>
            <div class="stat-label"><?= Yii::t('frontend', 'Tugagan konkurslar') ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-coming">
                <i class="bx bx-time-five"></i>
            </div>
            <div class="stat-value"><?= $contestStats['coming_contests'] ?></div>
            <div class="stat-label"><?= Yii::t('frontend', 'Tez orada') ?></div>
        </div>
    </div>

    <!-- Contests -->
    <div class="contests-container container">
        <?php if (!empty($allContests)): ?>
            <div class="contests-grid row gap-3">
                <?php foreach ($allContests as $contest): ?>
                    <div class="contest-card col-md-4 col-sm-6">
                        <!-- Contest Image -->
                        <?php if (!empty($contest['image'])): ?>
                            <img src="<?= $contest['image'] ?>" alt="<?= Html::encode($contest['title']) ?>" class="contest-image">
                        <?php endif; ?>
                        <div class="contest-header">
                            <h3 class="contest-title"><?= Html::encode($contest['title']) ?></h3>
                            <div class="contest-date">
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
                            <div class="contest-status">
                                <span class="status-badge <?= ContestWinner::getStatusBadgeClass($contest['status']) ?>">
                                    <?= Html::encode($contest['status_text']) ?>
                                </span>
                            </div>
                        </div>

                        <!-- Contest Body -->
                        <div class="contest-body">
                            <!-- Summary -->
                            <?php if (!empty($contest['body'])): ?>
                                <div class="contest-summary">
                                    <?= mb_substr($contest['body'], 0, 120) ?>
                                    <?= mb_strlen($contest['body']) > 120 ? '...' : '' ?>
                                </div>
                            <?php endif; ?>

                            <!-- Winners -->
                            <div class="contest-winners">
                                <div class="winners-title">
                                    <i class="bx bx-crown"></i>
                                    <?= Yii::t('frontend', 'G\'olib(lar)') ?>
                                    <?php if ($contest['winners_count'] > 0): ?>
                                        <span class="badge bg-primary rounded-pill"><?= $contest['winners_count'] ?></span>
                                    <?php endif; ?>
                                </div>

                                <?php if (!empty($contest['winners'])): ?>
                                    <div class="winners-list">
                                        <?php foreach (array_slice($contest['winners'], 0, 3) as $winner): ?>
                                            <div class="winner-item">
                                                <div class="winner-name">
                                                    <i class="bx bx-user me-1"></i>
                                                    <?= Html::encode(trim($winner['name'])) ?>
                                                </div>
                                                <div class="winner-date">
                                                    <?= date('d.m.Y', $winner['created_at']) ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>

                                        <?php if ($contest['winners_count'] > 3): ?>
                                            <div class="winner-item">
                                                <div class="winner-name text-muted">
                                                    <i class="bx bx-dots-horizontal-rounded me-1"></i>
                                                    <?= Yii::t('frontend', 'va yana') ?>  <?= $contest['winners_count'] - 3 ?>  <?= Yii::t('frontend', 'ta g\'olib') ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="no-winners">
                                        <i class="bx bx-info-circle me-1"></i>
                                        <?= Yii::t('frontend', 'Hozircha g\'olib(lar) yo\'q') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div class="contests-empty">
                <div class="contests-empty-icon">
                    <i class="bx bx-trophy"></i>
                </div>
                <h3><?= Yii::t('frontend', 'Hozircha konkurslar yo\'q') ?></h3>
                <p><?= Yii::t('frontend', 'Konkurslar e\'lon qilinganida shu yerda ko\'rinadi') ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>
    <?php if ($dataProvider->totalCount > $dataProvider->pagination->pageSize): ?>
    <div class="pagination-container w-100">
        <?= LinkPager::widget([
            'pagination' => $dataProvider->pagination,
            'options' => [
                'class' => 'pagination',
            ],
            'linkOptions' => [
                'class' => 'page-link',
            ],
            'activePageCssClass' => 'active',
            'disabledPageCssClass' => 'disabled',
            'firstPageLabel' => Yii::t('frontend', 'Birinchi'),
            'lastPageLabel' => Yii::t('frontend', 'Oxirgi'),
            'prevPageLabel' => Yii::t('frontend', 'Avvalgi'),
            'nextPageLabel' => Yii::t('frontend', 'Keyingi'),
            'maxButtonCount' => 5,
            'hideOnSinglePage' => true, // ✅ MUHIM: Bitta sahifa bo'lsa yashirish
            'registerLinkTags' => true,
        ]) ?>
    </div>
        <?php endif; ?>
