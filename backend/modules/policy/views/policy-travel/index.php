<?php

use backend\modules\admin\components\Helper;
use backend\modules\policy\models\PolicyTravel;
use backend\modules\policy\models\PolicyTravelProgram;
use backend\modules\policy\models\PolicyTravelPurpose;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use kartik\daterange\DateRangePicker;
use kartik\export\ExportMenu;
use kartik\form\ActiveForm;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $searchModel backend\modules\policy\models\search\PolicyTravelSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Policy Travels';
$this->params['breadcrumbs'][] = $this->title;

$gridColumns = [
    ['class' => 'yii\grid\SerialColumn'],

    [
        'attribute' => 'id',
        'format' => 'raw',
        'visible' => (Yii::$app->user->can('administrator')),
    ],
    [
        'attribute' => 'created_by',
        'label' => Yii::t('model', 'Agent'),
        'format' => 'raw',
        'value' => function (PolicyTravel $data) {
            if (!empty($data->created_by) && User::getRoleName($data->created_by) == 'agent') {
                $full_str = !empty($data->createdBy) ? $data->createdBy->getFullName() : $data->created_by;
            } elseif (!empty($data->created_by) && User::getRoleName($data->created_by) == 'subagent') {
                $full_str = !empty($data->createdBy->agent) ? $data->createdBy->agent->getFullName() : $data->createdBy->getFullName();
            } else {
                $full_str = !empty($data->createdBy) ? $data->createdBy->getFullName() : $data->created_by;
            }
            return $full_str;
        },
        'visible' => true,
        'contentOptions' => ['style' => 'vertical-align: middle;'],
        'filter' => User::getAgentList(),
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
//                'value' => function (PolicyTravel $data) {
//                    $full_str = date('d.m.Y', strtotime($data->start_date));
//                    return $full_str;
//                },
    ],
    [
        'attribute' => 'end_date',
        'format' => 'raw',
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
            $full_str = '+' . $data->app_phone;
            return mask_to_phone_format($full_str);
        },
    ],
    [
        'attribute' => 'payment_type',
        'label' => 'Payment Type',
        'format' => 'raw',
        'filter' => PaymentTransaction::getPaymentTypeArray(),
        'value' => function (PolicyTravel $model) {
            if (!empty($model->policyOrder)) {
                $payment_type = PaymentTransaction::getPaymentTypeImgArray($model->policyOrder->payment_type);
                return (!is_array($payment_type)) ? $payment_type : null;
            }
            return null;
        },
        'visible' => (Yii::$app->user->can('administrator')),
    ],
    [
        'attribute' => 'payment_status',
        'label' => 'Payment Status',
        'format' => 'raw',
        'filter' => PaymentTransaction::getPaymentStatusArray(),
        'value' => function (PolicyTravel $model) {
            if (!empty($model->policyOrder)) {
                return PaymentTransaction::_getPaymentStatusName($model->policyOrder->payment_status);
            }
            return null;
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
        'class' => 'yii\grid\ActionColumn',
        'template' => Helper::filterActionColumn(['view', 'update', 'delete',]),
        'visibleButtons' => [
            'update' => function ($model) {
                return ($model->status != PolicyTravel::STATUS_GIVEN);
            },
        ]
    ],
];
?>
<div class="policy-travel-index">
    <div class="row">
        <div class="col-lg-12 col-md-12 col-sm-12 d-flex flex-row">
            <div class="col-lg-8 col-md-8 col-sm-8">
                <?php
                $form = ActiveForm::begin([
                    'id' => 'date-range-form',
                    'action' => Url::to(['index']),
                    'method' => 'GET',
                    'options' => [
                        'data-pjax' => 1 // Enable PJAX for this form
                    ],
                ]); ?>
                <div class="row d-flex flex-row">
                    <div class="col-md-4">
                        <?php
                        // DateRangePicker with ActiveForm and model. Check the `required` model validation for
                        // the attribute. This also features configuration of Bootstrap input group addon.
                        echo $form->field($searchModel, 'dateRange', [
                            'addon' => ['prepend' => ['content' => '<i class="fas fa-calendar-alt"></i>']],
                            'options' => ['class' => 'drp-container mb-2']
                        ])->widget(DateRangePicker::class, [
                            'convertFormat' => true,
                            'pluginOptions' => [
                                'locale' => [
                                    'format' => 'd.m.Y',
                                    'separator' => ' dan ',
                                ],
                                'opens' => 'left',
                            ],
                            'pluginEvents' => [
                                "apply.daterangepicker" => "function(ev, picker) {
                                $('#date-range-form').submit();
                            }",
                                "cancel.daterangepicker" => "function() {
                                        $('#policytravelsearch-daterange').val('');
                                        $('#date-range-form').trigger('submit');
                                    }",
                            ],
                        ])->label(Yii::t('app', 'Davr'));
                        ?>
                    </div>
                </div>
                <?php ActiveForm::end(); ?>
            </div>
            <div class="col-lg-4 col-md-4 col-sm-4">
                <div class="text-right">
                    <label class="form-label has-star">
                    </label>

                    <div class="action-buttons" style="margin-top: 10px;">
                        <div class="btn-group">
                            <button type="button" class="btn btn-info dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <?= Yii::t('policy', 'Yuklab olish') ?>
                            </button>
                            <div class="dropdown-menu">
                                <?= Html::a('XLSX', Url::current(['export-large', 'format' => 'xlsx']), ['class' => 'dropdown-item', 'data-pjax' => 0]) ?>
                                <?= Html::a('CSV', Url::current(['export-large', 'format' => 'csv']), ['class' => 'dropdown-item', 'data-pjax' => 0]) ?>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </div>
    <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => $searchModel,
            'columns' => $gridColumns,
        ]); ?>
    </div>
</div>
<style>
    .action-buttons {
        display: flex;
        justify-content: end;
    }
</style>
<?php
$this->registerJsFile(
    'https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js',
    ['depends' => [\yii\web\JqueryAsset::class]]
);

