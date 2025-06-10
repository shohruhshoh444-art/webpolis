<?php

use backend\modules\admin\components\Helper;
use backend\modules\policy\models\search\PolicyOrderSearch;
use backend\modules\user\models\UserProduct;
use common\models\User;
use yii\data\ActiveDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $searchModel PolicyOrderSearch */
/* @var $dataProvider ActiveDataProvider */
/* @var $model common\models\User */

$this->title = clear_phone_full($model->username);
$this->params['breadcrumbs'][] = ['label' => Yii::t('model', 'Users'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>

<div class="user-view box box-info">
    <div class="box-body">
        <p class="btn-group">
            <?php
            if (Helper::checkRoute('update'))
                echo Html::a(Yii::t('policy', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']);

            if (Helper::checkRoute('delete'))
                echo Html::a(Yii::t('policy', 'Delete'), ['delete', 'id' => $model->id], [
                    'class' => 'btn btn-danger',
                    'data' => [
                        'confirm' => Yii::t('views', 'Are you sure you want to delete this item?'),
                        'method' => 'post',
                    ],
                ]); ?>
        </p>
        <?= DetailView::widget([
            'model' => $model,
            'attributes' => [
//                'username',
                [
                    'attribute' => 'phone',
                    'format' => 'raw',
                    'value' => function (User $model) {
                        $full_str = '+'.$model->phone;
                        return mask_to_phone_format($full_str);
                    },
                ],
                'first_name',
                'last_name',
                'middle_name',
                'birth_date',
                'latitude',
                'longitude',
                'address',
                [
                    'attribute' => 'regionName',
                    'format' => 'raw',
                    'value' => $model->getRegionName(),
                ],
                [
                    'attribute' => 'districtName',
                    'format' => 'raw',
                    'value' => $model->getDistrictName(),
                ],
                [
                    'attribute' => 'status',
                    'format' => 'raw',
                    'value' => $model->getStatusName(),
                ],
                'created_at:datetime',
                'updated_at:datetime',
            ],
        ]) ?>

        <?php if (!empty($model->getItemsDataProvider())):?><h3 class="mt-3"><?= Yii::t('policy','Products')?></h3>
            <div class="table-responsive">
                <?= GridView::widget([
                    'dataProvider' => $model->getItemsDataProvider(),
                    'columns' => [
                        ['class' => 'yii\grid\SerialColumn'],

                        [
                            'attribute' => 'product_id',
                            'label' => Yii::t('policy', 'Name'),
                            'format' => 'raw',
                            'value' => function (UserProduct $data) {
                                $full_str = $data->product->subtitle;
                                return $full_str;
                            },
                        ],
                        [
                            'attribute' => 'company_id',
                            'label' => Yii::t('policy', 'Company'),
                            'format' => 'raw',
                            'value' => function (UserProduct $data) {
                                $full_str = $data->company->name;
                                return $full_str;
                            },
                        ],
                        [
                            'attribute' => 'agent_percent',
                            'format' => 'raw',
                        ],
                    ],
                ]); ?>

            </div>
        <?php endif;?>
    </div>
</div>
<div class="box box-info">
    <div class="box-body">
        <?= $this->render('policy/index',[
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]) ?>
    </div>
</div>
