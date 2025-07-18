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

// Modern CSS
$css = <<<CSS
:root {
    --primary-color: rgba(182, 55, 52, 1);
    --secondary-color: #165AB7;
    --success-color: #28a745;
    --warning-color: #ffc107;
    --info-color: #17a2b8;
    --light-bg: #f8f9fa;
    --card-shadow: 0 2px 10px rgba(0,0,0,0.1);
    --border-radius: 12px;
    --transition: all 0.3s ease;
}

.contests-header {
    background:  var(--primary-red);
    color: white;
    padding: 2rem;
    border-radius: var(--border-radius);
    margin-bottom: 2rem;
    box-shadow: var(--card-shadow);
}

.contests-header h1 {
    margin: 0;
    font-weight: 700;
    font-size: 2rem;
}

.contests-header p {
    margin: 0.5rem 0 0;
    opacity: 0.9;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    text-align: center;
    transition: var(--transition);
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--primary-red);
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    color: white;
    font-size: 1.5rem;
}

.stat-value {
    font-size: 2rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: #6c757d;
    font-size: 0.9rem;
    font-weight: 500;
}

.contests-container {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    overflow: hidden;
}

.contests-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
    padding: 2rem;
}

.contest-card {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    overflow: hidden;
    transition: var(--transition);
    border: 1px solid #e9ecef;
}

.contest-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.contest-header {
    padding: 1.5rem;
    border-bottom: 1px solid #f1f3f4;
    position: relative;
}

.contest-image {
    width: 100%;
    height: 200px;
    object-fit: cover;
    border-radius: 8px 8px 0 0;
    margin-bottom: 1rem;
}

.contest-title {
    font-size: 1.1rem;
    font-weight: 600;
    color: #2c3e50;
    margin: 0 0 0.5rem;
    line-height: 1.4;
}

.contest-date {
    color: #6c757d;
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.contest-status {
    position: absolute;
    top: 1rem;
    right: 1rem;
}

.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge-coming {
    background: var(--warning-color);
    color: #000;
}

.badge-active {
    background: var(--success-color);
    color: white;
}

.badge-finished {
    background: #6c757d;
    color: white;
}

.contest-body {
    padding: 1.5rem;
}

.contest-summary {
    color: #555;
    font-size: 0.9rem;
    line-height: 1.5;
    margin-bottom: 1rem;
}

.contest-winners {
    margin-bottom: 1rem;
}
.contest-header.with-image {
    padding-top: 1rem;
}

.contest-header.without-image {
    padding-top: 1.5rem;
}
.winners-title {
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--primary-color);
    margin-bottom: 0.75rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.winners-list {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.winner-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.5rem 0.75rem;
    background: #f8f9fa;
    border-radius: 8px;
    font-size: 0.85rem;
}

.winner-name {
    color: #2c3e50;
    font-weight: 500;
}

.winner-date {
    color: #6c757d;
    font-size: 0.75rem;
}

.no-winners {
    color: #adb5bd;
    font-style: italic;
    font-size: 0.85rem;
    text-align: center;
    padding: 0.75rem;
    background: #f8f9fa;
    border-radius: 8px;
}

.contest-prize {
    background: linear-gradient(135deg, rgba(22, 90, 183, 0.1), rgba(182, 55, 52, 0.1));
    padding: 0.75rem;
    border-radius: 8px;
    border-left: 4px solid var(--secondary-color);
    margin-top: 1rem;
}

.prize-label {
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--secondary-color);
    margin-bottom: 0.25rem;
}

.prize-text {
    font-size: 0.85rem;
    color: #555;
    line-height: 1.4;
}

.contests-empty {
    text-align: center;
    padding: 4rem 2rem;
    color: #6c757d;
}

.contests-empty-icon {
    font-size: 4rem;
    color: #dee2e6;
    margin-bottom: 1rem;
}

.back-button {
    background:  var(--primary-red);
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 50px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: var(--transition);
    font-weight: 500;
    margin-bottom: 2rem;
}

.back-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(22, 90, 183, 0.3);
    color: white;
    text-decoration: none;
}

/* Status-specific stat icons */
.stat-total { background:  var(--primary-red); }
.stat-active { background: var(--primary-red); }
.stat-finished {background: var(--primary-red); }
.stat-coming { background: var(--primary-red);}

@media (max-width: 768px) {
    .contests-header {
        padding: 1.5rem;
        margin: 1rem 0;
    }
    .contest-image {
        height: 150px;
    }
    .contests-header h1 {
        font-size: 1.5rem;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
    }
    
    .stat-card {
        padding: 1.25rem;
    }
    
    .stat-value {
        font-size: 1.5rem;
    }
    
    .contests-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
        padding: 1.5rem;
    }
    
    .contest-header {
        padding: 1.25rem;
    }
    
    .contest-body {
        padding: 1.25rem;
    }
    
    .contest-title {
        font-size: 1rem;
        margin-bottom: 0.75rem;
    }
    
    .contest-status {
        position: static;
        margin-top: 0.75rem;
    }
    
    .winner-item {
        flex-direction: column;
        gap: 0.25rem;
        text-align: center;
    }
}
CSS;

$paginationCss = <<<CSS
/* =============== PAGINATION STYLES =============== */
.pagination-container {
    display: flex;
    justify-content: center;
    margin: 3rem 0 2rem;
    padding: 0 2rem;
}

.pagination {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    list-style: none;
    padding: 0;
    margin: 0;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    padding: 1rem 1.5rem;
}

.pagination li {
    display: flex;
    align-items: center;
}

.pagination a,
.pagination span {
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 40px;
    height: 40px;
    padding: 0 12px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    font-size: 14px;
    transition: all 0.3s ease;
    border: 1px solid transparent;
}

/* Normal links */
.pagination a {
    color: #6c757d;
    background: #f8f9fa;
    border-color: #e9ecef;
}

.pagination a:hover {
    color: white;
    background: rgba(182, 55, 52, 0.8);
    border-color: rgba(182, 55, 52, 0.8);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(182, 55, 52, 0.3);
}

/* Active page */
.pagination .active span {
    color: white;
    background: rgba(182, 55, 52, 1);
    border-color: rgba(182, 55, 52, 1);
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(182, 55, 52, 0.3);
}

/* Disabled links */
.pagination .disabled span {
    color: #adb5bd;
    background: #f8f9fa;
    border-color: #e9ecef;
    cursor: not-allowed;
    opacity: 0.6;
}

/* First/Last/Prev/Next buttons */
.pagination .first a,
.pagination .last a,
.pagination .prev a,
.pagination .next a {
    font-weight: 600;
    padding: 0 16px;
}

.pagination .first a::before {
    content: "<<";
    margin-right: 0.5rem;
}

.pagination .last a::after {
    content: ">>";
    margin-left: 0.5rem;
}

.pagination .prev a::before {
    content: "<";
    margin-right: 0.5rem;
}

.pagination .next a::after {
    content: ">";
    margin-left: 0.5rem;
}

/* Ellipsis */
.pagination .ellipsis span {
    color: #6c757d;
    background: transparent;
    border: none;
    cursor: default;
    font-weight: 600;
}

/* Page info */
.pagination-info {
    text-align: center;
    color: #6c757d;
    font-size: 14px;
    margin-top: 1rem;
}

/* Mobile responsive */
@media (max-width: 768px) {
    .pagination-container {
        margin: 2rem 0 1rem;
        padding: 0 1rem;
    }
    
    .pagination {
        gap: 0.25rem;
        padding: 0.75rem 1rem;
    }
    
    .pagination a,
    .pagination span {
        min-width: 35px;
        height: 35px;
        padding: 0 8px;
        font-size: 13px;
    }
    
    .pagination .first a,
    .pagination .last a,
    .pagination .prev a,
    .pagination .next a {
        padding: 0 10px;
    }
    
    /* Hide first/last on mobile */
    .pagination .first,
    .pagination .last {
        display: none;
    }
}

/* =============== ALTERNATIVE SIMPLE STYLE =============== */
.pagination-simple {
    display: flex;
    justify-content: center;
    gap: 0.5rem;
    margin: 2rem 0;
}

.pagination-simple a,
.pagination-simple span {
    padding: 8px 16px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.2s ease;
}

.pagination-simple a {
    color: #495057;
    background: #e9ecef;
}

.pagination-simple a:hover {
    background: rgba(182, 55, 52, 1);
    color: white;
}

.pagination-simple .active span {
    background: rgba(182, 55, 52, 1);
    color: white;
}

.pagination-simple .disabled span {
    color: #adb5bd;
    background: #f8f9fa;
}
CSS;

$this->registerCss($paginationCss);

$this->registerCss($css);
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
    <div class="contests-container">
        <?php if (!empty($allContests)): ?>
            <div class="contests-grid">
                <?php foreach ($allContests as $contest): ?>
                    <div class="contest-card">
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

<!--                             Prize Text -->
<!--                            --><?php //if (!empty($contest['winners']) && !empty($contest['winners'][0]['prize_text'])): ?>
<!--                                <div class="contest-prize">-->
<!--                                    <div class="prize-label">-->
<!--                                        <i class="bx bx-gift me-1"></i>-->
<!--                                        --><?php //= Yii::t('frontend', 'Sovrin') ?><!--:-->
<!--                                    </div>-->
<!--                                    <div class="prize-text">-->
<!--                                        --><?php //= Html::encode(mb_substr($contest['winners'][0]['prize_text'], 0, 100)) ?>
<!--                                        --><?php //= mb_strlen($contest['winners'][0]['prize_text']) > 100 ? '...' : '' ?>
<!--                                    </div>-->
<!--                                </div>-->
<!--                            --><?php //endif; ?>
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
        <!-- ✅ PAGINATION INFO (Faqat pagination bor bo'lsa) -->
        <div class="pagination-info">
            <?php
            $count = $dataProvider->getCount();
            $totalCount = $dataProvider->getTotalCount();
            $begin = $dataProvider->pagination->getPage() * $dataProvider->pagination->pageSize + 1;
            $end = $begin + $count - 1;
            ?>
            <?= Yii::t('frontend', '{begin}-{end} / {total} ta konkurs ko\'rsatilmoqda', [
                'begin' => $begin,
                'end' => $end,
                'total' => $totalCount
            ]) ?>
        </div>
        <?php endif; ?>
