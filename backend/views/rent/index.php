<?php

use backend\modules\admin\components\Helper;
use yii\helpers\Html;
use yii\grid\GridView;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\rent\RentSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('backend', 'Rents');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="rent-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?php if (Helper::checkRoute('create'))
            echo Html::a(Yii::t('views', 'Create'), ['create'], ['class' => 'btn btn-danger']); ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id',
            'item_name',
            'item_price',
            'due_date',
            'given_date',
            [
                'label' => Yii::t('backend', 'Renting user'),
                'attribute' => 'to_user_id',
                'value' => function ($model) {
            return $model->toUser ? $model->toUser->username : 'N/A';
        },
            ],
            //'from_user_id',
    
            [
                'class' => 'yii\grid\ActionColumn',
                'visibleButtons' => [
                    'update' => function ($model, $key, $index) {
                return Helper::checkRoute('update');
            },
                    'delete' => function ($model, $key, $index) {
                return Helper::checkRoute('delete');
            },
                    'view' => function ($model, $key, $index) {
                return Helper::checkRoute('view');
            },
                ],
            ],
        ],
    ]); ?>


</div>