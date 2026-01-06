<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var backend\modules\policy\models\ProductCoinConfig $model */

$this->title = 'Coin Configuration #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Coin Configurations', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="product-coin-config-view">


    <p>
        <?= Html::a('Update', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Delete', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => 'Are you sure you want to delete this item?',
                'method' => 'post',
            ],
        ]) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            [
                'attribute' => 'product_id',
                'value' => $model->product ? $model->product->title : null,
            ],
            [
                'attribute' => 'company_id',
                'value' => $model->company ? $model->company->name : 'Global (All Companies)',
            ],
            [
                'attribute' => 'region_id',
                'value' => $model->region ? $model->region->shortName : 'Global (All Regions)',
            ],
            [
                'attribute' => 'vehicle_type_id',
            ],
            [
                'attribute' => 'period_id',
                'value' => function ($model) {
                    $periods = \backend\modules\policy\models\ProductCoinConfig::getPeriodList();
                    return $model->period_id && isset($periods[$model->period_id])
                        ? $periods[$model->period_id]
                        : 'Global (All Periods)';
                },
            ],
            'coin_amount',
            [
                'attribute' => 'is_active',
                'value' => $model->is_active ? 'Active' : 'Inactive',
            ],
            'created_at:datetime',
            'updated_at:datetime',
        ],
    ]) ?>

</div>
