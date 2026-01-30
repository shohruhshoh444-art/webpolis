<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use backend\modules\user\models\AgentCoinTransaction;

/* @var $this yii\web\View */
/* @var $searchModel backend\modules\user\models\AgentCoinTransactionSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('backend', 'Agent Coin Transactions');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="agent-coin-transaction-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <?php Pjax::begin(); ?>
    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id',
            [
                'attribute' => 'user_id',
                'value' => function ($model) {
                    return $model->user ? $model->user->username . ' (' . $model->user->id . ')' : $model->user_id;
                },
            ],
            [
                'attribute' => 'order_id',
                'value' => function ($model) {
                    return $model->order_id ?: '(Manual/None)';
                }
            ],
            [
                'attribute' => 'transaction_type',
                'filter' => AgentCoinTransaction::getTransactionTypeArray(),
                'value' => function ($model) {
                    return AgentCoinTransaction::getTransactionTypeArray($model->transaction_type);
                },
            ],
            [
                'attribute' => 'amount',
                'contentOptions' => function ($model) {
                    return ['class' => $model->amount > 0 ? 'text-success' : 'text-danger'];
                },
                'value' => function ($model) {
                    return ($model->amount > 0 ? '+' : '') . $model->amount;
                }
            ],
            'balance_before',
            'balance_after',
            'description',
            //'created_by',
            'created_at:datetime',
            //'updated_at',

            // ['class' => 'yii\grid\ActionColumn'], // View/Update/Delete buttons are probably not needed for logs, but we can enable 'view' if needed.
        ],
    ]); ?>

    <?php Pjax::end(); ?>

</div>
