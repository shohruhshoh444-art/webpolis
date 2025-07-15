<?php

use backend\modules\policy\models\Company;
use yii\helpers\Html;
use yii\grid\GridView;
use backend\modules\admin\components\Helper;

/* @var $this yii\web\View */
/* @var $searchModel backend\modules\policy\models\CompanySearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('policy', 'Companies');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="company-index box box-default">
    <div class="box-body">
<!--        <p>-->
<!--            --><?php
//            if (Helper::checkRoute('create'))
//                echo Html::a(Yii::t('policy', 'Create'), ['create'], ['class' => 'btn btn-success']);
//            ?>
<!--        </p>-->
        <div class="row">
            <div class="col-lg-8 col-md-10">
                <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'filterModel' => $searchModel,
                    'columns' => [
                        ['class' => 'yii\grid\SerialColumn'],

                        'id',
                        'name',
                        [
                            'attribute' => 'image',
                            'format' => 'raw',
                            'filter' => false,
                            'value' => function (Company $data) {
                                return Html::img($data->logo, ['width' => 200]);
                            },
                        ],
//                'base_url_api:url',
//                'base_url:url',
                        //'login',
                        //'password',
                        //'token',
                        //'login_from',
                        //'password_from',
                        //'token_from',
                        'rate',
                        //'osgo_limit',
                        //'weight',
                        //'status',
                        //'created_at',
                        //'updated_at',
                        [
                            'class' => 'yii\grid\ActionColumn',
                            'template' => Helper::filterActionColumn(['view', 'update', 'delete'])
                        ],
                    ],
                ]); ?>
            </div>
        </div>

    </div>
</div>
