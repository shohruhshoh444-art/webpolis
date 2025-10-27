<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\ads\AdsSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('backend', 'Ads');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="ads-index">

    <p>
        <?= Html::a(Yii::t('backend', 'Create Ads'), ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); 
    ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id',
            'title',
            [
                'attribute' => 'agent_id',
                'value' => function ($model) {
                    return $model->agent->phone;
                }
            ],
            'is_active:boolean',
            'given_date',
            //'finish_date',
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, \backend\models\ads\Ads $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                }
            ],
        ],
    ]); ?>


</div>
