<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $wins backend\models\post\ContestWinner[] */
/* @var $stats array */

$this->title = Yii::t('frontend', 'Mening sovrinlarim');
$this->params['breadcrumbs'][] = $this->title;

// Modern CSS
$css = <<<CSS
:root {
    --primary-color: #dc3545;
    --success-color: #28a745;
    --warning-color: #ffc107;
    --info-color: #17a2b8;
    --light-bg: #f8f9fa;
    --card-shadow: 0 2px 10px rgba(0,0,0,0.1);
    --border-radius: 12px;
    --transition: all 0.3s ease;
}

.prizes-header {
    background:  var(--primary-red);
    color: white;
    padding: 2rem;
    border-radius: var(--border-radius);
    margin-bottom: 2rem;
    box-shadow: var(--card-shadow);
}

.prizes-header h1 {
    margin: 0;
    font-weight: 700;
    font-size: 2rem;
}

.prizes-header p {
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
    background: var(--primary-color);
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.stat-icon {
    width: 60px;
    height: 60px;
    background: var(--primary-red);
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

.prizes-container {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    overflow: hidden;
}

.prizes-list {
    padding: 0;
    margin: 0;
    list-style: none;
}

.prize-item {
    display: flex;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid #e9ecef;
    transition: var(--transition);
    position: relative;
}

.prize-item:last-child {
    border-bottom: none;
}

.prize-item:hover {
    background: #f8f9fa;
    transform: translateX(5px);
}

.prize-icon {
    width: 60px;
    height: 60px;
    background: #165AB7 !important;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1.5rem;
    color: white;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.prize-content {
    flex: 1;
}

.prize-title {
    /*font-size: 1.1rem;*/
    font-weight: 600;
    color: #2c3e50;
    margin: 0 0 0.5rem;
}

.prize-description {
    color: #6c757d;
    margin: 0 0 0.5rem;
    line-height: 1.4;
}

.prize-date {
    color: #adb5bd;
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.prize-badge {
    background: #165AB7 !important;
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    margin-left: 1rem;
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    color: #6c757d;
}

.empty-icon {
    font-size: 4rem;
    color: #dee2e6;
    margin-bottom: 1rem;
}

.back-button {
    background: var(--primary-red);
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
    box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
    color: white;
    text-decoration: none;
}

.contest-link {
    color: var(--primary-color);
    text-decoration: none;
    font-weight: 500;
    transition: var(--transition);
}

.contest-link:hover {
    color: #c82333;
    text-decoration: underline;
}

@media (max-width: 768px) {
    .prizes-header {
        padding: 1.5rem;
        margin: 1rem 0;
    }
    
    .prizes-header h1 {
        font-size: 1.5rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .stat-card {
        padding: 1.25rem;
    }
    
    .stat-value {
        font-size: 1.5rem;
    }
    
    .prize-item {
        padding: 1rem;
        flex-direction: column;
        text-align: center;
    }
    
    .prize-icon {
        margin-right: 0;
        margin-bottom: 1rem;
    }
    
    .prize-badge {
        margin-left: 0;
        margin-top: 0.5rem;
    }
}
CSS;

$this->registerCss($css);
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
            <?= Html::encode($this->title) ?>
        </h1>
        <p><?= Yii::t('frontend', 'Sizning g\'olib bo\'lgan konkurslaringiz va sovrinlaringiz') ?></p>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bx bx-trophy"></i>
            </div>
            <div class="stat-value"><?= $stats['total_wins'] ?></div>
            <div class="stat-label"><?= Yii::t('frontend', 'Jami sovrinlar') ?></div>
        </div>

    </div>

    <!-- Prizes List -->
    <div class="prizes-container">
        <?php if (!empty($wins)): ?>
            <ul class="prizes-list">
                <?php foreach ($wins as $win): ?>
                    <li class="prize-item">
                        <div class="prize-icon">
                            <i class="bx bx-award"></i>
                        </div>

                        <div class="prize-content">
                            <h3 class="prize-title">
                                <?php if ($win->post): ?>
                                    <div class="text-danger"><?= Html::encode($win->post->title) ?></div>
                                <?php else: ?>
                                    <?= Yii::t('frontend', 'Konkurs') ?>
                                <?php endif; ?>
                            </h3>
                            <h6 class="prize-body">
                                <?php if ($win->post): ?>
                                    <div  class="text-light-emphasis"><?= $win->post->body ?></div>
                                <?php else: ?>
                                    <?= Yii::t('frontend', 'Konkurs') ?>
                                <?php endif; ?>
                            </h6>

                            <?php if (!empty($win->prize_text)): ?>
                                <p class="prize-description fw-bold" style="color:#165AB7 !important;">
                                    <i class="bx bx-gift me-1"></i>
                                    <?= Html::encode($win->prize_text) ?>
                                </p>
                            <?php endif; ?>

                            <div class="prize-date">
                                <i class="bx bx-calendar"></i>
                                <?= Yii::t('frontend', 'G\'olib e\'lon qilingan') ?>:
                                <?= date('d.m.Y H:i', $win->created_at) ?>

                                <?php if ($win->createdBy): ?>
                                    <span class="prize-author">
                                        <i class="bx bx-user ms-3"></i>
                                        <?= Yii::t('frontend', 'Kim tomondan g\'oliblik e\'lon qilingan') ?>:
                                        <?php
                                        // ✅ SIMPLE: Administrator check
                                        $createdByUser = $win->createdBy;
                                        $firstName = strtolower($createdByUser->first_name ?? '');
                                        $username = strtolower($createdByUser->username ?? '');

                                        if ($firstName === 'administrator' || $username === 'administrator' || $username === 'admin') {
                                            echo 'Administrator';
                                        } else {
                                            $fullName = trim($createdByUser->first_name . ' ' . $createdByUser->last_name);
                                            echo Html::encode($fullName ?: $createdByUser->username ?: 'Moderator');
                                        }
                                        ?>
                                    </span>
                                <?php endif; ?>

                            </div>
                        </div>

                        <div class="prize-badge">
                            <?= Yii::t('frontend', 'G\'olib') ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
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