<?php

use yii\helpers\Html;
use yii\grid\GridView;
use common\models\crm\CrmStatus;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'CRM Statuslar';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-status-index box box-primary">
    <div class="box-header with-border">
        <?= Html::a('Yaratish', ['create'], ['class' => 'btn btn-success btn-flat']) ?>
    </div>
    <div class="box-body table-responsive no-padding">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'summary' => false,
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],

                'name',
                [
                    'attribute' => 'type',
                    'value' => function ($model) {
                        return CrmStatus::getTypesArray()[$model->type] ?? $model->type;
                    },
                ],
                [
                    'attribute' => 'status',
                    'value' => function ($model) {
                        return $model->status ? 'Active' : 'Inactive';
                    }
                ],

                ['class' => 'yii\grid\ActionColumn', 'template' => '{update} {delete}'],
            ],
        ]); ?>
    </div>
</div>
