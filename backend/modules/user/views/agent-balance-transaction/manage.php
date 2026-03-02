<?php

use backend\modules\user\models\AgentBalanceTransaction;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $agent common\models\User */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $currentBalance float */

$this->title = Yii::t('backend', 'Баланс операциялари') . ': ' . Html::encode($agent->getFullName() ?: $agent->username);
$this->params['breadcrumbs'][] = ['label' => Yii::t('menu_items', 'Sotuvchilar'), 'url' => ['/user/user/index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="agent-balance-manage">

    <!-- Agent Info + Balance Card -->
    <div class="row" style="margin-bottom: 20px;">
        <div class="col-md-4">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">
                        <i class="fa fa-user"></i>
                        <?= Html::encode($agent->getFullName() ?: $agent->username) ?>
                    </h3>
                </div>
                <div class="box-body">
                    <table class="table table-condensed" style="margin:0;">
                        <tr>
                            <td class="text-muted">
                                <?= Yii::t('model', 'ID') ?>
                            </td>
                            <td><strong>#
                                    <?= $agent->id ?>
                                </strong></td>
                        </tr>
                        <tr>
                            <td class="text-muted">
                                <?= Yii::t('model', 'Phone') ?>
                            </td>
                            <td>
                                <?= Html::encode('+' . $agent->phone) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">
                                <?= Yii::t('backend', 'Joriy balans') ?>
                            </td>
                            <td>
                                <strong
                                    style="font-size:18px; color: <?= $currentBalance >= 0 ? '#00a65a' : '#dd4b39' ?>;">
                                    <?= number_format($currentBalance, 2, '.', ' ') ?> UZS
                                </strong>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Add Transaction Form -->
        <div class="col-md-8">
            <div class="box box-warning">
                <div class="box-header with-border">
                    <h3 class="box-title">
                        <i class="fa fa-plus-circle"></i>
                        <?= Yii::t('backend', 'Yangi operatsiya qo\'shish') ?>
                    </h3>
                </div>
                <div class="box-body">
                    <?php $form = ActiveForm::begin([
                        'action' => ['agent-balance-transaction/manage', 'id' => $agent->id],
                        'method' => 'post',
                    ]); ?>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>
                                    <?= Yii::t('backend', 'Operatsiya turi') ?> <span class="text-danger">*</span>
                                </label>
                                <?= Html::dropDownList('adjustment_type', null, [
                                    'credit' => Yii::t('backend', 'Kredit (qo\'shish)'),
                                    'debit' => Yii::t('backend', 'Debet (ayirish)'),
                                ], [
                                    'class' => 'form-control',
                                    'required' => true,
                                    'id' => 'adjustment-type',
                                ]) ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>
                                    <?= Yii::t('model', 'Amount') ?> <span class="text-danger">*</span>
                                </label>
                                <?= Html::input('number', 'amount', null, [
                                    'class' => 'form-control',
                                    'placeholder' => '0.00',
                                    'min' => '0.01',
                                    'step' => '0.01',
                                    'required' => true,
                                ]) ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>
                                    <?= Yii::t('model', 'Description') ?> <span class="text-danger">*</span>
                                </label>
                                <?= Html::textarea('description', null, [
                                    'class' => 'form-control',
                                    'rows' => 1,
                                    'placeholder' => Yii::t('backend', 'Izoh kiriting...'),
                                    'required' => true,
                                    'maxlength' => 500,
                                ]) ?>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <?= Html::submitButton(
                                '<i class="fa fa-save"></i> ' . Yii::t('backend', 'Saqlash'),
                                ['class' => 'btn btn-warning']
                            ) ?>
                            <?= Html::a(
                                '<i class="fa fa-arrow-left"></i> ' . Yii::t('backend', 'Orqaga'),
                                ['/user/user/index'],
                                ['class' => 'btn btn-default']
                            ) ?>
                        </div>
                    </div>

                    <?php ActiveForm::end(); ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Transaction History -->
    <div class="box box-default">
        <div class="box-header with-border">
            <h3 class="box-title">
                <i class="fa fa-history"></i>
                <?= Yii::t('backend', 'Operatsiyalar tarixi') ?>
            </h3>
        </div>
        <div class="box-body">
            <?php Pjax::begin(); ?>
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'tableOptions' => ['class' => 'table table-bordered table-striped table-hover'],
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn'],

                    'id',

                    [
                        'attribute' => 'transaction_type',
                        'label' => Yii::t('model', 'Transaction Type'),
                        'format' => 'raw',
                        'value' => function (AgentBalanceTransaction $model) {
                $map = [
                    AgentBalanceTransaction::TRANSACTION_TYPE_EARNING => ['label' => Yii::t('model', 'Earning'), 'class' => 'success'],
                    AgentBalanceTransaction::TRANSACTION_TYPE_SPENDING => ['label' => Yii::t('model', 'Spending'), 'class' => 'danger'],
                    AgentBalanceTransaction::TRANSACTION_TYPE_ADJUSTMENT => ['label' => Yii::t('model', 'Adjustment'), 'class' => 'warning'],
                    AgentBalanceTransaction::TRANSACTION_TYPE_REFUND => ['label' => Yii::t('model', 'Refund'), 'class' => 'info'],
                ];
                $info = $map[$model->transaction_type] ?? ['label' => $model->transaction_type, 'class' => 'default'];
                return '<span class="label label-' . $info['class'] . '">' . $info['label'] . '</span>';
            },
                    ],

                    [
                        'attribute' => 'amount',
                        'label' => Yii::t('model', 'Amount'),
                        'format' => 'raw',
                        'contentOptions' => function (AgentBalanceTransaction $model) {
                return ['class' => $model->amount >= 0 ? 'text-success' : 'text-danger'];
            },
                        'value' => function (AgentBalanceTransaction $model) {
                $sign = $model->amount > 0 ? '+' : '';
                return '<strong>' . $sign . number_format($model->amount, 2, '.', ' ') . '</strong>';
            },
                    ],

                    [
                        'attribute' => 'balance_before',
                        'label' => Yii::t('model', 'Balance Before'),
                        'value' => function (AgentBalanceTransaction $model) {
                return number_format($model->balance_before, 2, '.', ' ');
            },
                    ],

                    [
                        'attribute' => 'balance_after',
                        'label' => Yii::t('model', 'Balance After'),
                        'format' => 'raw',
                        'value' => function (AgentBalanceTransaction $model) {
                return '<strong>' . number_format($model->balance_after, 2, '.', ' ') . '</strong>';
            },
                    ],

                    [
                        'attribute' => 'order_id',
                        'label' => Yii::t('model', 'Order ID'),
                        'value' => function (AgentBalanceTransaction $model) {
                return $model->order_id ? '#' . $model->order_id : '—';
            },
                    ],

                    'description',

                    [
                        'attribute' => 'created_by',
                        'label' => Yii::t('model', 'Created By'),
                        'value' => function (AgentBalanceTransaction $model) {
                if (!$model->created_by)
                    return '—';
                return $model->createdBy
                    ? Html::encode($model->createdBy->getFullName() ?: $model->createdBy->username)
                    : '#' . $model->created_by;
            },
                    ],

                    'created_at:datetime',
                ],
            ]); ?>
            <?php Pjax::end(); ?>
        </div>
    </div>

</div>