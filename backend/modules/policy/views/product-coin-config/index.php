<?php

use backend\modules\policy\models\ProductCoinConfig;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var backend\modules\policy\models\search\ProductCoinConfigSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Coin Configurations';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="product-coin-config-index">


    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id',
            [
                'attribute' => 'product_id',
                'value' => function($model) {
                    return $model->product ? $model->product->title : null;
                },
                'filter' => \yii\helpers\ArrayHelper::map(
                    \backend\models\insurance\InsuranceProduct::find()->all(),
                    'id',
                    'title'
                ),
            ],
            [
                'attribute' => 'company_id',
                'value' => function($model) {
                    return $model->company ? $model->company->name : '<span class="text-muted">Global (All)</span>';
                },
                'format' => 'raw',
                'filter' => \yii\helpers\ArrayHelper::map(
                    \backend\modules\policy\models\Company::find()->all(),
                    'id',
                    'name'
                ),
            ],
            [
                'attribute' => 'region_id',
                'value' => function($model) {
                    return $model->region ? $model->region->shortName : '<span class="text-muted">Global (All)</span>';
                },
                'format' => 'raw',
                'filter' => \yii\helpers\ArrayHelper::map(
                    \backend\modules\handbook\models\HandbookFondRegion::find()->all(),
                    'id',
                    'name_uz'
                ),
            ],
            [
                'attribute' => 'period_id',
                'value' => function($model) {
                    $periods = \backend\modules\policy\models\ProductCoinConfig::getPeriodList();
                    return $model->period_id && isset($periods[$model->period_id]) 
                        ? $periods[$model->period_id] 
                        : '<span class="text-muted">Global (All)</span>';
                },
                'format' => 'raw',
                'filter' => \backend\modules\policy\models\ProductCoinConfig::getPeriodList(),
            ],
            [
                'attribute' => 'coin_amount',
                'value' => function($model) {
                    return '<strong class="text-warning">' . $model->coin_amount . ' coins</strong>';
                },
                'format' => 'raw',
            ],
            [
                'attribute' => 'is_active',
                'value' => function($model) {
                    return $model->is_active 
                        ? '<span class="badge bg-success">Active</span>' 
                        : '<span class="badge bg-secondary">Inactive</span>';
                },
                'format' => 'raw',
                'filter' => [1 => 'Active', 0 => 'Inactive'],
            ],
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, ProductCoinConfig $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                 }
            ],
        ],
    ]); ?>


</div>
