<?php

use backend\modules\admin\components\Helper;
use backend\modules\policy\models\PolicyTravel;
use backend\modules\policy\models\PolicyTravelProgram;
use backend\modules\policy\models\PolicyTravelPurpose;
use common\library\payment\models\PaymentTransaction;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $searchModel backend\modules\policy\models\search\PolicyTravelSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$title = Yii::t('menu_items', 'Sayohat');
$this->title = $title;
$gridColumns = [
    ['class' => 'yii\grid\SerialColumn'],

    [
        'attribute' => 'id',
        'format' => 'raw',
        'visible' => (Yii::$app->user->can('administrator')),
    ],
    [
        'attribute' => 'policy_series',
        'format' => 'raw',
        'value' => function (PolicyTravel $model) {
            return $model->getPolicySeriesLink();
        }
    ],
    [
        'attribute' => 'policy_number',
        'format' => 'raw',
        'value' => function (PolicyTravel $model) {
            return $model->getPolicyNumberLink();
        }
    ],
    [
        'attribute' => 'start_date',
        'format' => 'raw',
        'filter' => \yii\jui\DatePicker::widget([
            'model' => $searchModel,
            'attribute' => 'start_date',
            'dateFormat' => 'php:Y-m-d',
            'clientOptions' => ['class' => 'form-control'],
            'options' => ['class' => 'form-control'],
        ]),
//                'value' => function (PolicyTravel $data) {
//                    $full_str = date('d.m.Y', strtotime($data->start_date));
//                    return $full_str;
//                },
    ],
    [
        'attribute' => 'end_date',
        'format' => 'raw',
        'filter' => \yii\jui\DatePicker::widget([
            'model' => $searchModel,
            'attribute' => 'end_date',
            'dateFormat' => 'php:Y-m-d',
            'clientOptions' => ['class' => 'form-control'],
            'options' => ['class' => 'form-control'],
        ]),
//                'value' => function (PolicyTravel $data) {
//                    $full_str = date('d.m.Y', strtotime($data->end_date));
//                    return $full_str;
//                },
    ],
    'days',
    'amount_uzs',
    [
        'attribute' => 'purpose_id',
        'format' => 'raw',
        'filter' => PolicyTravelPurpose::_getItemsList(),
        'value' => function (PolicyTravel $data) {
            $full_str = $data->purpose->name_ru ?? $data->purpose_id;
            return $full_str;
        },
    ],
    [
        'attribute' => 'program_id',
        'format' => 'raw',
        'filter' => PolicyTravelProgram::_getItemsList(),
        'value' => function (PolicyTravel $data) {
            $full_str = $data->program->name_ru ?? $data->program_id;
            return $full_str;
        },
    ],
    [
        'attribute' => 'app_name',
        'format' => 'raw',
        'value' => function (PolicyTravel $data) {
            $full_str = $data->appFullName;
            return $full_str;
        },
    ],
    [
        'attribute' => 'app_phone',
        'format' => 'raw',
        'value' => function (PolicyTravel $data) {
            $full_str = '+'.$data->app_phone;
            return mask_to_phone_format($full_str);
        },
    ],
    [
        'attribute' => 'status',
        'label' => 'Status',
        'format' => 'raw',
        'filter' => PolicyTravel::getStatusArray(),
        'value' => function (PolicyTravel $model) {
            return $model->getStatusName();
        },
        'visible' => (Yii::$app->user->can('administrator')),
    ],
//                'created_by',
//                'updated_by',
    [
        'attribute' => 'created_at',
        'format' => 'datetime',
        'filter' => \yii\jui\DatePicker::widget([
            'model' => $searchModel,
            'attribute' => 'created_at',
            'dateFormat' => 'php:Y-m-d',
            'clientOptions' => ['class' => 'form-control'],
            'options' => ['class' => 'form-control'],
        ]),
    ],
    [
        'attribute' => 'created_date',
        'filter' => \yii\jui\DatePicker::widget([
            'model' => $searchModel,
            'attribute' => 'created_at',
            'dateFormat' => 'php:Y-m-d',
            'clientOptions' => ['class' => 'form-control'],
            'options' => ['class' => 'form-control'],
        ]),
        'visible' => (Yii::$app->user->can('administrator')),
    ],
    [
        'label' => Yii::t('policy', 'Download Policy'),
        'format' => 'raw',
        'value' => function (PolicyTravel $model) {
            $policy_pdf_link = (!empty($model->ins_anketa_id) || $model->status == PolicyTravel::STATUS_GIVEN) ? 'https://openapi.ksc.uz/p/'.$model->ins_policy_id.'/'.$model->ins_anketa_id : null;
            return $policy_pdf_link ? Html::a(
                Yii::t('policy', 'Download'),
                $policy_pdf_link,
                [
                    'class' => 'btn btn-primary btn-sm',
                    'target' => '_blank',
                    'data-pjax' => '0',
                ]
            ) : '';
        },
    ],
];
?>
<div class="policy-travel-index fs-9">

    <div class="d-flex justify-content-end">
        <a href="<?= Url::to(['/policy/travel/calculate']);?>" class="btn mt-auto btn-primary">
            <?= Yii::t('frontend', 'Оформить полис') ?>
        </a>
    </div>
    <div class="table-responsive fs-9 mt-2">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => $searchModel,
            'columns' => $gridColumns,
        ]); ?>
    </div>


</div>

