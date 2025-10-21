<?php

use backend\models\content\SocialNetwork;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\content\SocialNetworkSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('app', 'Social Networks');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="social-network-index box box-default">
    <div class="box-body">
        <?php Pjax::begin(); ?>
        <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

        <p>
            <?= Html::a(Yii::t('app', 'Create Social Network'), ['create'], ['class' => 'btn btn-success']) ?>
        </p>

        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => $searchModel,
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],

                'id',
                'name',
                'url:url',
//            'html_class',
                [
                    'attribute' => 'image',
                    'format' => 'raw',
                    'filter' => false,
                    'value' => function (SocialNetwork $data) {
                        return Html::img($data->image, ['width' => 32]);
                    },
                ],
                'weight',
                'status',
                //'created_by',
                //'updated_by',
                //'deleted_by',
                //'created_at',
                //'updated_at',
                //'deleted_at',

                ['class' => 'yii\grid\ActionColumn'],
            ],
        ]); ?>
        <?php Pjax::end(); ?>
    </div>
</div>
