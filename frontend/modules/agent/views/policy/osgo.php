<?php

use backend\models\page\SourceCounter;
use backend\modules\admin\components\Helper;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOrder;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\telegram\models\BotUser;
use common\library\payment\models\PaymentTransaction;
use kartik\export\ExportMenu;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $title string */
/* @var $productType string */
/* @var $visibleColumns array */
/* @var $allColumns array */
/* @var $searchModel backend\modules\policy\models\search\PolicyOsgoSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = $title;
$gridColumns = [
    ['class' => 'yii\grid\SerialColumn'],

    [
        'attribute' => 'id',
        'format' => 'raw',
        'visible' => (Yii::$app->user->can('administrator')),
    ],
    [
        'attribute' => 'company_id',
        'format' => 'raw',
        'value' => 'company.name',
        'visible' => $productType == PolicyOsgo::PRODUCT_TYPE_OSGO,
        'contentOptions' => ['style'=>'vertical-align: middle;'],
        'filter' => ArrayHelper::map(Company::find()->all(), 'id', 'name'),
    ],
    [
        'attribute' => 'policy_series',
        'format' => 'raw',
        'value' => function (PolicyOsgo $model) {
            $policy_number = $model->policy_series;
            $policy_link = (!empty($model->uuid_fond) && (!empty($model->policy_series) && $model->status == PolicyOsgo::STATUS_GIVEN)) ? '<a href="'.$model->downloadPolicyFondUrl.'?id='.$model->uuid_fond.'" target="_blank">'.$policy_number.'</a>' : $model->policy_series;
            return $policy_number;
        },
    ],
    [
        'attribute' => 'policy_number',
        'format' => 'raw',
        'value' => function (PolicyOsgo $model) {
            $policy_number = $model->policy_number;
            $policy_link = (!empty($model->uuid_fond) && (!empty($model->policy_number) && $model->status == PolicyOsgo::STATUS_GIVEN)) ? '<a href="'.$model->downloadPolicyFondUrl.'?id='.$model->uuid_fond.'" target="_blank">'.$policy_number.'</a>' : $model->policy_number;
            return $policy_number;
        },
    ],
    [
        'attribute' => 'product_type',
        'label' => Yii::t('policy', 'Тип продукта'),
        'format' => 'raw',
        'filter' => [
            PolicyOsgo::PRODUCT_TYPE_OSGO => 'OSGO',
            PolicyOsgo::PRODUCT_MINIKASKO => 'Minikasko',
        ],
        'value' => function (PolicyOsgo $model) {
            return $model->product_type == PolicyOsgo::PRODUCT_MINIKASKO ? 'Minikasko' : 'OSGO';
        },
        'visible' => in_array($productType, [PolicyOsgo::PRODUCT_TYPE_OSGO]),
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
//                'value' => function (PolicyOsgo $data) {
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
//                'value' => function (PolicyOsgo $data) {
//                    $full_str = date('d.m.Y', strtotime($data->end_date));
//                    return $full_str;
//                },
    ],
    'amount_uzs',
    //'amount_usd',
    //'region_id',
    //'period_id',
    //'driver_limit_id',
    //'discount_id',
    //'citizenship_id',
    [
        'attribute' => 'owner_orgname',
        'label' => Yii::t('policy', 'Organization'),
        'format' => 'raw',
        'visible' => $productType == PolicyOsgo::PRODUCT_TYPE_OSGOR,
    ],
    //'owner_first_name',
    //'owner_last_name',
    //'owner_middle_name',
    //'owner_birthday',
    //'owner_pinfl',
    //'owner_inn',
    //'owner_pass_sery',
    //'owner_pass_num',
    //'owner_pass_issued_by',
    //'owner_pass_issue_date',
    //'owner_region',
    //'owner_district',
    //'owner_is_driver:boolean',
    //'owner_is_applicant:boolean',
    //'owner_is_pensioner',
    //'owner_fy',
    [
        'attribute' => 'app_first_name',
        'label' => Yii::t('policy','Mijoz'),
        'format' => 'raw',
        'visible' => in_array($productType, [PolicyOsgo::PRODUCT_TYPE_OSGO, PolicyOsgo::PRODUCT_TYPE_OSGOP]),
        'value' => function (PolicyOsgo $data) {
            $full_str = $data->appFullName;
            return $full_str;
        },
    ],
    //'app_last_name',
    //'app_middle_name',
    //'app_birthday',
    //'app_pinfl',
    //'app_pass_sery',
    //'app_pass_num',
    //'app_pass_issued_by',
    //'app_pass_issue_date',
    [
        'attribute' => 'app_phone',
        'format' => 'raw',
        'visible' => Yii::$app->user->can('accessAdmin'),
        'value' => function (PolicyOsgo $data) {
            $full_str = '+'.$data->app_phone;
            return mask_to_phone_format($full_str);
        },
    ],
    //'app_email:email',
    //'app_region',
    //'app_district',
    //'app_address',
    //'app_gender',
    //'legal_type',
    [
        'attribute' => 'vehicle_gov_number',
        'format' => 'raw',
        'visible' => in_array($productType, [PolicyOsgo::PRODUCT_TYPE_OSGO, PolicyOsgo::PRODUCT_TYPE_OSGOP]),
    ],
    //'tech_pass_series',
    //'tech_pass_number',
    //'tech_pass_issue_date',
    //'vehicle_model_name',
    //'vehicle_marka_id',
    //'vehicle_model_id',
    //'vehicle_type_id',
    //'vehicle_issue_year',
    //'vehicle_body_number',
    //'vehicle_engine_number',
    //'source',

//    'ins_anketa_id',
    //'ins_policy_id',
    //'uuid_fond',
    //'ins_log:ntext',
    [
        'attribute' => 'status',
        'label' => 'Status',
        'format' => 'raw',
        'filter' => PolicyOsgo::getStatusArray(),
        'value' => function (PolicyOsgo $model) {
            return $model->getStatusName();
        },
        'visible' => (Yii::$app->user->can('administrator')),
    ],
    //'created_by',
    //'updated_by',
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
        'value' => function (PolicyOsgo $model) {

            $order = $model->policyOrder ?? null;

            if ($order && $order->payment_status != PaymentTransaction::STATUS_PAYMENT_PAID) {

                $dataToEncrypt = $model->id . '|PolicyOsgo';
                $encryptedId = encrypt_decrypt($dataToEncrypt, 'encrypt');
                $statusUrl = \yii\helpers\Url::to(['status', 'h' => $encryptedId]);

                return Html::a(
                    '<i class="fa fa-refresh" aria-hidden="true" style="margin-right: 4px"></i> ' . Yii::t('policy', 'Not paid'),
                    $statusUrl,
                    [
                        'class' => 'btn btn-sm text-white d-flex align-items-center justify-content-center',
                        'data-pjax' => '0',
                        'style' => 'background-color: rgba(182, 55, 52, 1); color: white; padding: 6px 8px; font-size: 12px; line-height: 1.2;',
                        'title' => Yii::t('policy', 'To‘lovni tekshirish')
                    ]
                );

            }

            if ($order && $order->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {

                $download_url = !empty($model->download_url) ? $model->download_url : Url::to(['/policy/check/downloadp', 'h' => $model->uuid_fond]);

                return Html::a(
                    '<i class="bx bx-download"></i>&nbsp' . Yii::t('policy', 'Download'),
                    $download_url,
                    [
                        'class' => 'btn btn-sm text-white d-flex align-items-center justify-content-center',
                        'target' => '_blank',
                        'data-pjax' => '0',
                        'style' => 'background-color: #165ab7; color: white; padding: 6px 8px; font-size: 12px; line-height: 1.2;',
                    ]
                );
            }

            return '';
        },
    ],


    [
        'label' => Yii::t('policy', 'Yangilash'),
        'format' => 'raw',
        'value' => function (PolicyOsgo $model) {
            return Html::a(
                '<i class="bx bx-edit-alt me-1"></i>&nbsp'.Yii::t('frontend', 'Update'),
                ['/policy/osgo/form', 'h' => _model_encrypt($model)],
                [
                    'class' => 'cursor-pointer btn btn-sm btn-secondary run-loader d-flex align-items-center justify-content-center',
                    'data-pjax' => '0',
                ]
            );
        },
        'visible' => in_array($productType, [PolicyOsgo::PRODUCT_TYPE_OSGO]),
    ],
//    [
//        'format' => 'raw',
//        'filter' => PolicyOsgo::getStatusArray(),
//        'value' => function (PolicyOsgo $model) {
//
//            if (in_array($model->status, [PolicyOsgo::STATUS_NEW])) {
//                $dataToEncrypt = $model->id . '|PolicyOsgo';
//                $encryptedId = encrypt_decrypt($dataToEncrypt, 'encrypt');
//                $statusUrl = \yii\helpers\Url::to(['/policy/check/status', 'h' => $encryptedId]);
//                $statusIcon = ' <a href="' . $statusUrl . '" class="text-primary" title="To\'lovni tekshirish" style="margin-left: 10px;">
//                <i class="fa fa-refresh"></i>
//            </a>';
//                return $statusIcon;
//            }
//            return '';
//        },
//    ],

    //'updated_at',
];
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<div class="policy-osgo-index">
    <div class="d-flex justify-content-end">
        <a href="<?= Url::to(['/policy/'.$productType.'/calculate']);?>" style="background-color: rgba(182, 55, 52, 1); color: white" class="btn mt-auto">
            <?= Yii::t('frontend', 'Оформить полис') ?>
        </a>
    </div>
    <div class="table-responsive fs-9 mt-2">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => $searchModel,
            'columns' => $gridColumns
        ]); ?>
    </div>
</div>


