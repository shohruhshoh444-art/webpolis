<?php

use common\models\User;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $curator common\models\User */
/* @var $searchModel backend\modules\user\models\AgentSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = $curator->first_name . ' ' . $curator->last_name . ' - Agentlari';
$this->params['breadcrumbs'][] = ['label' => 'Kuratorlar', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $curator->first_name . ' ' . $curator->last_name, 'url' => ['view', 'id' => $curator->id]];
$this->params['breadcrumbs'][] = 'Agentlari';
?>

<div class="curator-agents-view">

    <div class="box box-info">
        <div class="box-header">
            <h3><i class="fa fa-user"></i> Kurator: <?= Html::encode($curator->first_name . ' ' . $curator->last_name) ?></h3>
        </div>
        <div class="box-body">

            <?php Pjax::begin(); ?>

            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn'],

                    'first_name',
                    'last_name',
                    [
                        'attribute' => 'phone',
                        'format' => 'raw',
                        'value' => function (User $data) {
                            $full_str = '+' . $data->phone;
                            return mask_to_phone_format($full_str);
                        },
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => function (User $data) {
                            return $data->getStatusName();
                        },
                        'filter' => User::getStatusArray(),
                    ],
                    [
                        'label' => 'Coins',
                        'format' => 'raw',
                        'value' => function (User $data) {
                            $coinBalance = \backend\modules\user\models\AgentCoinTransaction::getUserCurrentCoins($data->id);
                            return '<strong class="text-warning">🪙 ' . number_format($coinBalance, 0, '', ' ') . '</strong>';
                        },
                    ],
                    'created_at:datetime',

                    [
                        'class' => 'yii\grid\ActionColumn',
                        'template' => '{view}',
                        'buttons' => [
                            'view' => function ($url, $model, $key) {
                                return Html::a('<i class="fa fa-eye"></i>', ['/user/user/view', 'id' => $model->id], [
                                    'class' => 'btn btn-sm btn-info',
                                    'title' => 'Ko\'rish',
                                ]);
                            },
                        ],
                    ],
                ],
            ]); ?>

            <?php Pjax::end(); ?>

        </div>
    </div>

</div>