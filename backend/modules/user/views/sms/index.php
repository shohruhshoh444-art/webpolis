<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use frontend\modules\sms\models\Sms;

/* @var $this yii\web\View */
/* @var $searchModel backend\modules\user\models\SmsSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('backend', 'SMS Logs');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="sms-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <?php Pjax::begin(); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'rowOptions' => function ($model) {
            if ($model->type == Sms::TYPE_BIRTHDAY) {
                return ['class' => 'success'];
            }
            return [];
        },
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id',
            'recipient',
            [
                'attribute' => 'message_id',
                'format' => 'raw',
                'value' => function ($model) {
                    return Html::encode($model->message_id);
                }
            ],
            [
                'attribute' => 'text',
                'format' => 'ntext',
                'contentOptions' => ['style' => 'max-width: 400px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;'],
            ],
            [
                'attribute' => 'type',
                'filter' => Sms::getTypesArray(),
                'value' => function ($model) {
                    $types = Sms::getTypesArray();
                    return isset($types[$model->type]) ? $types[$model->type] : $model->type;
                },
            ],
            'status',
            'created_at:datetime',
        ],
    ]); ?>

    <?php Pjax::end(); ?>

</div>
