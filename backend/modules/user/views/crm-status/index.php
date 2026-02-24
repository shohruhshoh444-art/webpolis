<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use common\models\crm\CrmStatus;
use backend\modules\admin\components\Helper;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'CRM Statuslar';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-status-index">

    <p>
        <?php if (Helper::checkRoute('create'))
            echo Html::a('Status qo`shish', ['create'], ['class' => 'btn btn-success']); ?>
    </p>

    <?php Pjax::begin(); ?>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],
            'id',
            'name',
            [
                'attribute' => 'type',
                'format'    => 'raw',
                'value'     => fn(CrmStatus $m) => $m->type === CrmStatus::TYPE_ACTIVE
                    ? '<span class="badge badge-success">Active</span>'
                    : '<span class="badge badge-default">Passive</span>',
                'filter'    => CrmStatus::getTypeOptions(),
            ],
            [
                'attribute' => 'status',
                'format'    => 'raw',
                'value'     => fn(CrmStatus $m) => $m->status
                    ? '<span class="badge badge-success">Yoqilgan</span>'
                    : '<span class="badge badge-danger">O\'chirilgan</span>',
            ],
            'created_at:datetime',
            [
                'class'    => 'yii\grid\ActionColumn',
                'template' => Helper::filterActionColumn(['update', 'delete']),
            ],
        ],
    ]); ?>
    <?php Pjax::end(); ?>

</div>
