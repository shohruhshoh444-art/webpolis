<?php

use backend\modules\admin\components\Helper;
use kartik\daterange\DateRangePicker;
use yii\helpers\Html;
use yii\jui\DatePicker;
use yii\grid\GridView;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\rent\RentSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('backend', 'Rents');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="rent-index">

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
            [
                'attribute' => 'due_date',
                'format' => ['date', 'php:Y-m-d'],
                'filter' => DateRangePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'due_date_range',
                    'convertFormat' => true,
                    'pluginOptions' => [
                        'locale' => [
                            'format' => 'Y-m-d',
                            'autoUpdateInput' => false,
                            'separator' => ' - ',
                        ],
                        'opens' => 'left',
                    ],
                    'options' => ['class' => 'form-control', 'placeholder' => Yii::t('backend', 'Select date range'), 'autocomplete' => 'off'],
                ])
            ],
           [
                'attribute' => 'given_date',
                'format' => ['date', 'php:Y-m-d'],
                'filter' => DateRangePicker::widget([
                    'model' => $searchModel,
                    'attribute' => 'given_date_range',
                    'convertFormat' => true,
                    'pluginOptions' => [
                        'locale' => [
                            'format' => 'Y-m-d',
                            'autoUpdateInput' => false,
                            'separator' => ' - ',
                        ],
                        'opens' => 'left',
                    ],
                    'options' => ['class' => 'form-control', 'placeholder' => Yii::t('backend', 'Select date range'), 'autocomplete' => 'off'],
                ])
            ], 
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