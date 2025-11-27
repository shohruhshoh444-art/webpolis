<?php

use backend\models\post\PostCategories;
use yii\helpers\Html;
use yii\widgets\Pjax;
use yii\grid\GridView;
use yii\widgets\DetailView;
use backend\models\post\Posts;
use backend\modules\admin\components\Helper;

/* @var $this yii\web\View */
/* @var $model backend\models\post\PostCategories */
/* @var $searchModel backend\models\post\PostsSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = $model->name;
if (Helper::checkRoute('index') && (Yii::$app->user->can('administrator'))) {
    $this->params['breadcrumbs'][] = ['label' => Yii::t('views', 'Post Categories'), 'url' => ['index']];
}
$this->params['breadcrumbs'][] = $this->title;

?>
<div class="post-categories-view box box-info">
    <div class="box-body">

        <div class="row">
            <div class="col-md-8 col-lg-6">
                <?= DetailView::widget([
                    'model' => $model,
                    'attributes' => [
                        'slug',
                        'name',
                        [
                            'attribute' => 'image',
                            'format' => 'raw',
                            'value' => Html::img($model->image, ['alt' => 'post','width' => '200']),
                            'visible' => (Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'status',
                            'format' => 'raw',
                            'value' => $model->getStatusName(),
                            'visible' => (Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'created_at',
                            'format' => 'date',
                            'visible' => (Yii::$app->user->can('administrator')),
                        ],
                    ],
                ]) ?>
            </div>
        </div>

        <h3><?= Html::encode($this->title) ?></h3>

        <?php if (Helper::checkRoute('create-item') && Yii::$app->user->can('accessAdmin')): ?>
            <p>
                <?= Html::a(Yii::t('views', 'Create'), ['create-item', 'category_id' => $model->id], ['class' => 'btn btn-primary']) ?>
            </p>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-12">
                <?php Pjax::begin(['id' => 'pjax-gridview']); ?>

                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'filterModel' => $searchModel,
                    'columns' => [
                        ['class' => 'yii\grid\SerialColumn'],
//                        ['class' => 'yii\grid\CheckboxColumn'],

//                        [
//                            'attribute' => 'id',
//                            'options' => ['width' => '70'],
//                        ],
                        [
                            'attribute' => 'title',
                            'format' => 'raw',
                            'value' => function (Posts $data) {
                                return Html::a($data->title, ['view-item', 'id' => $data->id], ['data-pjax' => 0]);
                            },
                        ],
                        [
                            'attribute' => 'status',
                            'format' => 'raw',
                            'filter' => Posts::getStatusArray(),
                            'value' => function (Posts $data) {
                                return $data->getStatusName();
                            },
                            'visible' => (Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'published_date',
                            'format' => 'date',
                            'filter' => false,
                            'visible' => (Yii::$app->user->can('accessAdmin')),
                        ],
                        [
                            'attribute' => 'import_status',
                            'format' => 'raw',
                            'value' => function($model) {
                                if ($model->import_status == Posts::STATUS_ACTIVE) {
                                    return '<span class="badge badge-warning"><i class="fa fa-spinner fa-spin"></i> Jarayonda...</span>';
                                } elseif ($model->import_status == Posts::STATUS_DONE) {
                                    return '<span class="badge badge-success">✅ Yakunlangan ('.$model->import_count.' ta yuklandi)</span>';
                                }
                                return '<span class="badge badge-secondary">Yangi</span>';
                            },
                            'visible' => (Yii::$app->user->can('accessAdmin') && in_array($model->key, [PostCategories::KEY_DATA_PERSON,PostCategories::KEY_DATA_VEHICLE])),
                        ],
                        [
                            'attribute' => 'end_date',
                            'format' => 'date',
                            'filter' => false,
                            'visible' => (Yii::$app->user->can('accessAdmin')),
                        ],
                        // ✅ G'oliblar kolumnasi
                        [
                            'label' => 'G\'olib(lar)',
                            'format' => 'raw',
                            'value' => function (Posts $data) {
                                if ($data->category && $data->category->key === 'konkurs') {
                                    $winners = \backend\models\post\ContestWinner::find()
                                        ->where(['post_id' => $data->id])
                                        ->with('user')
                                        ->all();

                                    if (empty($winners)) {
                                        return '<span class="text-muted"><i> '. Yii::t('frontend', 'Belgilanmagan') .'</i></span>';
                                    }

                                    $winnerNames = [];
                                    foreach ($winners as $winner) {
                                        if ($winner->user) {
                                            $fullName = trim($winner->user->first_name . ' ' . $winner->user->last_name);
                                            $displayName = !empty($fullName) ? $fullName : $winner->user->username;
                                            $winnerNames[] = '<span class="text-success"><i class="fa fa-trophy"></i> ' . Html::encode($displayName) . '</span>';
                                        }
                                    }

                                    return implode('<br>', $winnerNames);
                                }
                                return '';
                            },
                            'options' => ['width' => '200'],
                            'visible' => ($model->key === 'konkurs'), // ← Bu qator qo'shildi
                        ],

                        [
                            'class' => 'yii\grid\ActionColumn',
                            'template' => Helper::filterActionColumn(['view-item', 'update-item', 'delete-item']),
                            'buttons' => [
                                'view-item' => function ($url) {
                                    return Html::a('<span class="glyphicon glyphicon-eye-open"></span>', $url, [
                                        'title' => Yii::t('yii', 'View'),
                                        'data-pjax' => 0,
                                    ]);
                                },
                                'update-item' => function ($url) {
                                    return Html::a('<span class="glyphicon glyphicon-pencil"></span>', $url, [
                                        'title' => Yii::t('yii', 'Update'),
                                        'data-pjax' => 0,
                                    ]);
                                },
                                'delete-item' => function ($url) {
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
</div>