<?php

use backend\modules\user\models\UserFiles;
use common\models\User;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var User $model */
/** @var UserFiles[] $files */

$this->title = Yii::t('backend', 'Foydalanuvchi fayllari: ') . $model->username;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Foydalanuvchilar'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="user-files-container">
    <!-- Header Section -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="card-title mb-1 text-primary">
                        <i class="fas fa-folder-open me-2"></i>
                        <?= Html::encode($model->username) ?>
                    </h2>
                    <p class="text-muted mb-0">
                        <small><?= Yii::t('backend', 'Jami fayllar soni: ') . count($files) ?></small>
                    </p>
                </div>
                <div>
                    <?= Html::a(
                        '<i class="fas fa-plus me-2"></i>' . Yii::t('backend', 'Yangi fayl qo\'shish'),
                        ['/user/user/file', 'id' => $model->id],
                        ['class' => 'btn btn-danger btn-lg shadow-sm']
                    ) ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($files)): ?>
        <!-- Empty State -->
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <div class="mb-4">
                    <i class="fas fa-folder-open fa-4x text-muted"></i>
                </div>
                <h4 class="text-muted mb-3"><?= Yii::t('backend', 'Hech qanday fayl topilmadi') ?></h4>
                <p class="text-muted mb-4"><?= Yii::t('backend', 'Bu foydalanuvchi hali hech qanday fayl yuklamagan.') ?></p>
                <?= Html::a(
                    '<i class="fas fa-plus me-2"></i>' . Yii::t('backend', 'Birinchi faylni qo\'shish'),
                    ['/user/user/file', 'id' => $model->id],
                    ['class' => 'btn btn-primary btn-lg']
                ) ?>
            </div>
        </div>
    <?php else: ?>
        <!-- Files Grid -->
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">
                    <i class="fas fa-list me-2"></i>
                    <?= Yii::t('backend', 'Fayllar ro\'yxati') ?>
                </h5>
            </div>
            <div class="card-body p-0">
                <?= GridView::widget([
                    'dataProvider' => new \yii\data\ArrayDataProvider([
                        'allModels' => $files,
                        'pagination' => false,
                    ]),
                    'tableOptions' => ['class' => 'table table-hover table-striped mb-0'],
                    'headerRowOptions' => ['class' => 'table-dark'],
                    'rowOptions' => function ($model, $key, $index, $grid) {
                        return ['class' => 'align-middle'];
                    },
                    'columns' => [
                        [
                            'attribute' => 'file_name',
                            'label' => Yii::t('backend', 'Fayl nomi'),
                            'format' => 'raw',
                            'value' => function ($file) {
                                $extension = strtolower(pathinfo($file->file_name, PATHINFO_EXTENSION));
                                $icon = 'fa-file';

                                return '<i class="fas ' . $icon . ' me-2"></i>' . Html::encode($file->file_name);
                            }
                        ],
                        [
                            'label' => Yii::t('backend', 'Amallar'),
                            'format' => 'raw',
                            'headerOptions' => ['class' => 'text-center', 'style' => 'width: 200px'],
                            'contentOptions' => ['class' => 'text-center'],
                            'value' => function ($file) {
                                $buttons = [];

                                $buttons[] = Html::a(
                                    '<i class="fas fa-eye me-1"></i>' . Yii::t('backend', 'Ko\'rish'),
                                    Yii::getAlias('@web/' . ltrim($file->file_path, '/')),
                                    [
                                        'class' => 'btn btn-outline-primary btn-sm me-1',
                                        'target' => '_blank',
                                        'title' => Yii::t('backend', 'Faylni ochish'),
                                        'data-bs-toggle' => 'tooltip'
                                    ]
                                );

                                $buttons[] = Html::a(
                                    '<i class="fas fa-trash me-1"></i>' . Yii::t('backend', 'O\'chirish'),
                                    ['user/delete-file', 'id' => $file->id],
                                    [
                                        'class' => 'btn btn-outline-danger btn-sm',
                                        'data-method' => 'post',
                                        'data-confirm' => Yii::t('backend', 'Ushbu faylni o\'chirishni istaysizmi?'),
                                        'title' => Yii::t('backend', 'Faylni o\'chirish'),
                                        'data-bs-toggle' => 'tooltip'
                                    ]
                                );

                                return implode(' ', $buttons);
                            }
                        ],
                    ],
                ]); ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.user-files-container .card {
    border: none;
    border-radius: 10px;
}

.user-files-container .btn {
    border-radius: 6px;
    transition: all 0.2s ease;
}

.user-files-container .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.user-files-container .table td {
    vertical-align: middle;
    padding: 12px 15px;
}

.user-files-container .table th {
    font-weight: 600;
    border-bottom: 2px solid #dee2e6;
}

.user-files-container .card-header {
    border-bottom: 1px solid #e9ecef;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>