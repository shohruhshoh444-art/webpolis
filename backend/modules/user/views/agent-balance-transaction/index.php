<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use backend\modules\user\models\AgentBalanceTransaction;

/* @var $this yii\web\View */
/* @var $searchModel backend\modules\user\models\AgentBalanceTransactionSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('backend', 'Agent Balance Transactions');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="agent-balance-transaction-index">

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
                'filter' => AgentBalanceTransaction::getTransactionTypeArray(),
                'value' => function ($model) {
                    return AgentBalanceTransaction::getTransactionTypeArray($model->transaction_type);
                },
            ],
            [
                'attribute' => 'amount',
                'contentOptions' => function ($model) {
                    return ['class' => $model->amount > 0 ? 'text-success' : 'text-danger'];
                },
                'value' => function ($model) {
                    return ($model->amount > 0 ? '+' : '') . number_format($model->amount, 2);
                }
            ],
            [
                'attribute' => 'balance_before',
                'value' => function ($model) {
                    return number_format($model->balance_before, 2);
                }
            ],
            [
                'attribute' => 'balance_after',
                'value' => function ($model) {
                    return number_format($model->balance_after, 2);
                }
            ],
            'description',
            'created_at:datetime',
        ],
    ]); ?>

    <?php Pjax::end(); ?>

</div>
