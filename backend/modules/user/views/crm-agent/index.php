<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use common\models\User;
use backend\modules\admin\components\Helper;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'CRM Agentlar';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-agent-index">

    <p>
        <?php if (Helper::checkRoute('create'))
            echo Html::a('CRM Agent qo`shish', ['create'], ['class' => 'btn btn-danger']); ?>
    </p>
    <?php Pjax::begin(); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],
            [
                'attribute' => 'id',
                'visible'   => Yii::$app->user->can('administrator'),
            ],
            'first_name',
            'last_name',
            [
                'attribute' => 'phone',
                'format'    => 'raw',
                'value'     => function (User $data) {
                    if (!empty($data->phone)) {
                        return mask_to_phone_format('+' . $data->phone);
                    }
                    return '<span class="text-muted">Telefon yo\'q</span>';
                },
            ],
            [
                'attribute' => 'status',
                'format'    => 'raw',
                'value'     => fn(User $data) => $data->getStatusName(),
                'filter'    => User::getStatusArray(),
            ],
            'created_at:datetime',
            [
                'class'    => 'yii\grid\ActionColumn',
                'template' => Helper::filterActionColumn(['view', 'update']),
            ],
        ],
    ]); ?>

    <?php Pjax::end(); ?>
</div>
