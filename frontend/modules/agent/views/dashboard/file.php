<?php

use backend\modules\user\models\UserFiles;
use yii\helpers\Html;
use yii\data\ActiveDataProvider;

$this->title = Yii::t('frontend', 'Mening fayllarim');
$this->params['breadcrumbs'][] = $this->title;

$userId = Yii::$app->user->id;

$dataProvider = new ActiveDataProvider([
    'query' => UserFiles::find()->where(['user_id' => $userId]),
    'pagination' => ['pageSize' => 20],
]);

$baseDownloadUrl = Yii::getAlias('@web');

?>

<style>
    .file-icon {
        background: #ffc107;
        width: 48px;
        height: 48px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 20px;
    }
</style>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <h3 class="mb-4"><?= Html::encode($this->title) ?></h3>
        </div>
    </div>

    <?php if (count($dataProvider->getModels()) > 0): ?>
        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <?php foreach ($dataProvider->getModels() as $index => $model): ?>
                            <?php
                            $downloadUrl = $baseDownloadUrl . $model->file_path;
                            ?>
                            <div class="d-flex align-items-center p-3 <?= $index > 0 ? 'border-top' : '' ?>">
                                <div class="file-icon me-3">
                                    📎
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 fw-medium"><?= Html::encode($model->file_name) ?></h6>
                                </div>
                                <div class="d-flex gap-2">
                                    <?= Html::a(
                                        Yii::t('frontend', 'Скачать'),
                                        $downloadUrl,
                                        ['class' => 'btn btn-danger btn-sm','download' => true]
                                    ) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-12">
                <div class="text-center py-5">
                    <div class="mb-3" style="font-size: 4rem; opacity: 0.7;">📁</div>
                    <p class="text-muted fs-5"><?= Yii::t('frontend', 'Hozircha fayllar mavjud emas') ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (count($dataProvider->getModels()) > 0): ?>
        <div class="row mt-4">
            <div class="col-12 d-flex justify-content-center">
                <?= \yii\widgets\LinkPager::widget([
                    'pagination' => $dataProvider->pagination,
                    'options' => ['class' => 'pagination'],
                    'linkOptions' => ['class' => 'page-link'],
                    'pageCssClass' => 'page-item',
                    'prevPageCssClass' => 'page-item',
                    'nextPageCssClass' => 'page-item',
                    'activePageCssClass' => 'page-item active',
                    'disabledPageCssClass' => 'page-item disabled',
                ]) ?>
            </div>
        </div>
    <?php endif; ?>
</div>