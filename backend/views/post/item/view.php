<?php

use backend\models\post\ContestWinner;
use backend\models\post\PostCategories;
use backend\models\post\PostFile;
use backend\models\post\Posts;
use common\models\User;
use yii\bootstrap\BootstrapAsset;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\DetailView;
use backend\modules\admin\components\Helper;
use yii\web\JqueryAsset;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $model backend\models\post\Posts */
/* @var $winners backend\models\post\ContestWinner[] */
/* @var $winnerModel backend\models\post\ContestWinner|null */
/* @var $dataProvider \yii\data\ActiveDataProvider */

// jQuery va Select2 assets
JqueryAsset::register($this);
BootstrapAsset::register($this); // ← ✅ BOOTSTRAP JS QO'SHILDI!
$this->registerCssFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css');
$this->registerJsFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', [
    'depends' => [JqueryAsset::class]
]);

$this->title = $model->title;
if (Helper::checkRoute('index')) {
    $this->params['breadcrumbs'][] = ['label' => Yii::t('views', 'Post Categories'), 'url' => ['index']];
}
$this->params['breadcrumbs'][] = ['label' => $model->category->name, 'url' => ['view', 'id' => $model->category_id]];
$this->params['breadcrumbs'][] = $this->title;

$visible_field_in_types = Posts::_getVisibilityFields();
$category_key = PostCategories::getKeyTypeArray($model->category->key);

?>

<div class="posts-view box box-info">
    <div class="box-body">

        <p class="btn-group">
            <?php
            if (Helper::checkRoute('update-item'))
                echo Html::a(Yii::t('views', 'Update'), ['update-item', 'id' => $model->id], ['class' => 'btn btn-primary']);
            if (Helper::checkRoute('delete-item'))
                echo Html::a(Yii::t('views', 'Delete'), ['delete-item', 'id' => $model->id], [
                    'class' => 'btn btn-danger',
                    'data' => [
                        'confirm' => Yii::t('views', 'Are you sure you want to delete this item?'),
                        'method' => 'post',
                    ],
                ]);
            ?>
        </p>

        <div class="row">
            <div class="col-md-10 col-lg-8">
                <?= DetailView::widget([
                    'model' => $model,
                    'attributes' => [
                        'id',
                        [
                            'attribute' => 'category_id',
                            'format' => 'raw',
                            'value' => !empty($model->category->name) ? $model->category->name : $model->category_id,
                        ],
                        'title',
                        [
                            'label' => 'Viloyatlar',
                            'format' => 'html',
                            'value' => function ($model) {
                                    $regions = $model->regionsList;
                                    return !empty($regions) ? implode(', ', $regions) : '-';
                                }
                        ],

                        [
                            'attribute' => 'slug',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['slug']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'work_position',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['work_position']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'address',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['address']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'work_phone',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['work_phone']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'work_days',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['work_days']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'work_time',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['work_time']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'latitude',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['latitude']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'longitude',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['longitude']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'image',
                            'format' => 'raw',
                            'value' => Html::img($model->image, ['alt' => 'post', 'width' => 250]),
                            'visible' => (in_array($category_key, $visible_field_in_types['image']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'file',
                            'format' => 'raw',
                            'value' => Html::a($model->file, $model->file, ['target' => '_blank']),
                            'visible' => (in_array($category_key, $visible_field_in_types['file']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'summary',
                            'format' => 'ntext',
                            'visible' => (in_array($category_key, $visible_field_in_types['summary']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'body',
                            'format' => 'html', // ✅ HTML taglarni render qiladi
                            'visible' => (in_array($category_key, $visible_field_in_types['body']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'label' => 'Qo\'shilgan sovrinlar',
                            'format' => 'raw',
                            'value' => function ($model) {
                                    // ✅ FAQAT BU QATORNI O'ZGARTIRISH:
                                    $postFiles = $model->getPostFiles()->orderBy(['position' => SORT_ASC])->all();
                                    if (empty($postFiles)) {
                                        return '<span class="text-muted">' . Yii::t('views', 'Rasmlar yuklanmagan') . '</span>';
                                    }

                                    $html = '<div style="display: flex; flex-wrap: wrap; gap: 10px;">';
                                    foreach ($postFiles as $file) {
                                        $html .= '<div>';
                                        $html .= Html::img($file->path, [
                                            'alt' => $file->name,
                                            'style' => 'width: 80px; height: 80px; object-fit: contain; border-radius: 4px; cursor: pointer;',
                                            'title' => $file->name,
                                            'onclick' => "window.open('{$file->path}', '_blank')"
                                        ]);
                                        $html .= '</div>';
                                    }
                                    $html .= '</div>';
                                    $html .= '<small class="text-muted">' . Yii::t("backend", "Jami:") . count($model->postFiles) . ' ' . Yii::t("backend", "ta sovrin") . ' </small>';

                                    return $html;
                                },
                            'visible' => !empty($model->postFiles)
                        ],

                        [
                            'attribute' => 'meta_title',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['meta_title']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'meta_keywords',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['meta_title']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'meta_description',
                            'format' => 'ntext',
                            'visible' => (in_array($category_key, $visible_field_in_types['meta_title']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'weight',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['weight']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'status',
                            'format' => 'raw',
                            'value' => $model->getStatusName(),
                            'visible' => (in_array($category_key, $visible_field_in_types['status']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'created_at',
                            'format' => 'datetime',
                            'visible' => (in_array($category_key, $visible_field_in_types['created_at']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'updated_at',
                            'format' => 'datetime',
                            'visible' => (in_array($category_key, $visible_field_in_types['updated_at']) || Yii::$app->user->can('administrator')),
                        ],
                    ],
                ]) ?>
            </div>
        </div>

    </div>
</div>

<?php if (!empty($model->category) && $model->category->key === 'konkurs'): ?>
    <!-- ✅ KONKURS G'OLIBLARI BO'LIMI -->
    <div class="box box-warning">
        <div class="box-header with-border">
            <h3 class="box-title">
                <i class="fa fa-trophy"></i> <?= Yii::t('frontend', 'Konkurs g\'oliblari') ?>
            </h3>
        </div>

        <div class="box-body">
            <div id="winners-messages"></div>

            <div class="row">
                <div class="row">
                    <div class="col-auto">

                        <?php
                        if (Helper::checkRoute('create-winner'))
                            echo Html::a('<i class="fa fa-trophy"></i> ' . Yii::t('frontend', 'G\'olib belgilash'), ['create-winner', 'id' => $model->id], ['class' => 'btn btn-success']);
                        ?>

                        <?php
                        if (Helper::checkRoute('auto-assign-winners'))
                            echo Html::a('<i class="fa fa-magic"></i> ' . Yii::t('frontend', 'Avtomatik G\'olib Belgilash'), ['auto-assign-winners', 'id' => $model->id], [
                                'class' => 'btn btn-warning',
                                'data' => [
                                    'confirm' => Yii::t('views', 'Haqiqatan ham barcha g\'oliblarni avtomatik tarzda belgilamoqchimisiz?'),
                                    'method' => 'post',
                                ],
                            ]);
                        ?>

                    </div>
                    <div class="col-auto">
                        <div class="well well-sm">
                            <?= Html::a(
                                '<i class="fa fa-arrow-left"></i> ' . Yii::t('frontend', 'Konkurslar ro\'yxatiga qaytish'),
                                ['view', 'id' => $model->category_id],
                                [
                                    'class' => 'btn btn-primary',
                                    'style' => '',
                                    'title' => Yii::t('frontend', 'Barcha konkurslar sahifasiga qaytish')
                                ]
                            ) ?>
                        </div>
                    </div>
                </div>


            </div>

            <div class="row">
                <div class="col-lg-8 col-md-10 col-sm-12">
                    <?php Pjax::begin(['id' => 'pjax-gridview']); ?>

                    <?= GridView::widget([
                        'dataProvider' => $dataProvider,
                        'columns' => [
                            ['class' => 'yii\grid\SerialColumn'],
                            [
                                'attribute' => 'user_id',
                                'format' => 'raw',
                                'value' => function (ContestWinner $data) {
                            $full_str = !empty($data->user_id) ? $data->user->getFullName() : $data->user_id;
                            return $full_str;
                        },
                                'contentOptions' => ['style' => 'vertical-align: middle;'],
                                'filter' => User::getAgentList(),
                            ],
                            [
                                'attribute' => 'weight',
                                'format' => 'raw',
                                'contentOptions' => ['style' => 'vertical-align: middle;'],
                            ],
                            [
                                'label' => Yii::t('model', 'Yutuq'),
                                'format' => 'raw',
                                'value' => function (ContestWinner $data) {
                            if (!empty($data->contestImageWin->path)) {
                                return Html::img($data->contestImageWin->path, ['alt' => 'prize', 'width' => 300]);
                            }
                            return Yii::t('views', "Yutuq rasmi topilmadi");
                        },
                            ],
                            [
                                'class' => 'yii\grid\ActionColumn',
                                'template' => Helper::filterActionColumn(['update-winner', 'delete-winner']),
                                'buttons' => [
                                    'update-winner' => function ($url) {
                                return Html::a('<span class="glyphicon glyphicon-pencil"></span>', $url, [
                                    'title' => Yii::t('yii', 'Update'),
                                    'data-pjax' => 0,
                                ]);
                            },
                                    'delete-winner' => function ($url) {
                                return Html::a('<span class="glyphicon glyphicon-trash"></span>', $url, [
                                    'title' => Yii::t('yii', 'Delete'),
                                    'data' => [
                                        'confirm' => 'Are you sure you want to delete this item?',
                                        'method' => 'post',
                                    ],
                                ]);
                            }
                                ]
                            ],
                        ],
                    ]) ?>

                    <?php Pjax::end(); ?>
                </div>
            </div>

        </div>
    <?php endif; ?>