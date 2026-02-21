<?php

use yii\helpers\Html;
use yii\grid\GridView;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'CRM Tarix (Portfel)';
$this->params['breadcrumbs'][] = ['label' => 'CRM Vazifalar', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-job-history">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            [
                'label' => 'Vazifa ID',
                'value' => 'job_id',
            ],
            [
                'label' => 'Buyurtma ID',
                'value' => 'order_id',
            ],
            [
                'label' => 'Region',
                'value' => function ($model) {
                    if ($model->order->policyOsgo) {
                        return \backend\modules\handbook\models\HandbookFondRegion::_getByTerritory($model->order->policyOsgo->region_id)->shortName ?? $model->order->policyOsgo->region_id;
                    }
                    return null;
                },
            ],
            [
                'label' => 'Status',
                'value' => function ($model) {
                    return $model->crmStatus ? $model->crmStatus->name : 'Biriktirilmagan';
                },
            ],
            [
                'label' => 'Izoh',
                'value' => 'comment',
            ],
            [
                'label' => 'Yaratilgan',
                'value' => function ($model) {
                    return Yii::$app->formatter->asDatetime($model->created_at);
                },
            ],
            [
                'label' => 'Yangilangan',
                'value' => function ($model) {
                    return Yii::$app->formatter->asDatetime($model->updated_at);
                },
            ],
        ],
    ]); ?>

</div>
