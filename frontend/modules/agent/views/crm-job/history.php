<?php

use yii\helpers\Html;
use yii\grid\GridView;
use common\models\crm\CrmStatus;
use backend\modules\handbook\models\HandbookFondRegion;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('app', 'My Portfolio (CRM History)');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'CRM Tasks'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-job-history">

    <p class="text-muted"><?= Yii::t('app', 'List of all orders you processed.') ?></p>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'tableOptions' => ['class' => 'table table-bordered table-hover table-striped'],
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            [
                'label'  => Yii::t('app', 'Task #'),
                'format' => 'raw',
                'value'  => fn($m) => Html::a('#' . $m->job_id, ['/agent/crm-job/view', 'id' => $m->job_id]),
            ],
            [
                'label' => Yii::t('app', 'Order ID'),
                'value' => 'order_id',
            ],
            [
                'label'  => Yii::t('app', 'Product'),
                'format' => 'raw',
                'value'  => function ($m) {
                    $order = $m->order;
                    if (!$order) return Yii::t('app', 'Empty');
                    return Html::encode($order->product_type ?? '—') .
                           '<br><small class="text-muted">' . number_format($order->total_amount, 0, '.', ' ') . ' UZS</small>';
                },
            ],
            [
                'label'  => Yii::t('app', 'Phone'),
                'format' => 'raw',
                'value'  => function ($m) {
                    $order = $m->order;
                    if (!$order) return '—';
                    $policy = $order->policyModel;
                    if ($policy && !empty($policy->app_phone)) {
                        return Html::encode($policy->app_phone);
                    }
                    return '<span class="text-muted">—</span>';
                },
            ],
            [
                'label'  => Yii::t('app', 'Region'),
                'value'  => function ($m) {
                    $order = $m->order;
                    if (!$order || !$order->region_id) return '—';
                    $region = HandbookFondRegion::find()->where(['ins_id' => $order->region_id])->one();
                    return $region ? $region->name_uz : $order->region_id;
                },
            ],
            [
                'label'  => Yii::t('app', 'Status'),
                'format' => 'raw',
                'value'  => function ($m) {
                    if ($m->crmStatus) {
                        $color = $m->crmStatus->type == \common\models\crm\CrmStatus::TYPE_ACTIVE ? 'warning' : 'success';
                        return '<span class="label label-' . $color . '">' . Html::encode($m->crmStatus->name) . '</span>';
                    }
                    return '<span class="label label-default">' . Yii::t('app', 'Not assigned') . '</span>';
                },
            ],
            [
                'label'  => Yii::t('app', 'Comment'),
                'value'  => 'comment',
            ],
            [
                'label'  => Yii::t('app', 'Updated'),
                'format' => 'datetime',
                'value'  => 'updated_at',
            ],
        ],
    ]); ?>

</div>
