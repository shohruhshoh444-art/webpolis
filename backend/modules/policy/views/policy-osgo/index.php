<?php

use backend\modules\admin\components\Helper;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\Company;
use backend\modules\user\models\UserCard;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use kartik\daterange\DateRangePicker;
use kartik\export\ExportMenu;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use kartik\form\ActiveForm;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $visibleColumns array */
/* @var $productType string */
/* @var $title string */
/* @var $allColumns array */
/* @var $searchModel backend\modules\policy\models\search\PolicyOsgoSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = $title;
$this->params['breadcrumbs'][] = $this->title;


$gridColumns = [
    ['class' => 'yii\grid\SerialColumn'],

    [
        'attribute' => 'id',
        'format' => 'raw',
        'visible' => (Yii::$app->user->can('accessAdministrator')),
    ],
    [
        'attribute' => 'created_by',
        'label' => Yii::t('model', 'Agent'),
        'format' => 'raw',
        'value' => function (PolicyOsgo $data) {
            $full_str = !empty($data->created_by) ? $data->createdBy->getFullName() : $data->created_by;
            return $full_str;
        },
        'visible' => (in_array($productType, [
            PolicyOsgo::PRODUCT_TYPE_OSGO,
            PolicyOsgo::PRODUCT_TYPE_OSGOR,
            PolicyOsgo::PRODUCT_TYPE_OSGOP
        ]) && Yii::$app->user->can('accessAdmin')) || ($productType === PolicyOsgo::PRODUCT_TYPE_OSGOP && Yii::$app->user->can('/policy/policy-osgo/index?product_type=osgop')),
        'contentOptions' => ['style' => 'vertical-align: middle;'],
        'filter' => User::getAgentList(),
    ],
    [
        'attribute' => 'sub_agent',
        'label' => Yii::t('model', 'Login'),
        'format' => 'raw',
        'value' => function (PolicyOsgo $data) {
            $full_str = !empty($data->created_by) ? $data->createdBy->username : $data->created_by;
            return $full_str;
        },
        'visible' => ($productType == PolicyOsgo::PRODUCT_TYPE_OSGO && (!empty($searchModel->created_by) || Yii::$app->user->can('accessCurator'))),
        'contentOptions' => ['style' => 'vertical-align: middle;'],
        //        'filter' => User::getSubAgentList(),
    ],
    [
        'attribute' => 'status',
        'label' => Yii::t('model', 'Status'),
        'value' => function (PolicyOsgo $data) {
            return PolicyOsgo::getStatusName($data->status);
        },
        'format' => 'raw',

        'visible' => (Yii::$app->user->can('accessAdministrator')),
    ],
    [
        'attribute' => 'policy_series',
        'format' => 'raw',
        'value' => function (PolicyOsgo $model) {
            $policy_number = $model->policy_series;
            return $policy_number;
        },
    ],
    [
        'attribute' => 'policy_number',
        'format' => 'raw',
        'value' => function (PolicyOsgo $model) {
            $policy_number = $model->policy_number;
            return $policy_number;
        },
    ],
    [
        'attribute' => 'start_date',
        'format' => 'raw',
        //                'value' => function (PolicyOsgo $data) {
        //                    $full_str = date('d.m.Y', strtotime($data->start_date));
        //                    return $full_str;
        //                },
    ],
    [
        'attribute' => 'end_date',
        'format' => 'raw',
        //                'value' => function (PolicyOsgo $data) {
        //                    $full_str = date('d.m.Y', strtotime($data->end_date));
        //                    return $full_str;
        //                },
    ],
    //'amount_usd',
    //'region_id',
    //'period_id',
    //'driver_limit_id',
    //'discount_id',
    //'citizenship_id',
    [
        'attribute' => 'owner_orgname',
        'label' => Yii::t('policy', 'Transport egasi nomi'),
        'format' => 'raw',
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
    //    [
    //        'attribute' => 'app_first_name',
    //        'format' => 'raw',
    //        'visible' => in_array($productType, [PolicyOsgo::PRODUCT_TYPE_OSGO, PolicyOsgo::PRODUCT_TYPE_OSGOP]),
    //        'value' => function (PolicyOsgo $data) {
    //            $full_str = $data->appFullName;
    //            return $full_str;
    //        },
    //    ],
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
        'visible' => (Yii::$app->user->can('accessAdmin')),

        'value' => function (PolicyOsgo $data) {
            return mask_to_phone_format($data->app_phone);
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
    [
        'attribute' => 'region_id',
        'value' => function (PolicyOsgo $model) {
            $model = HandbookFondRegion::_getByTerritory($model->region_id);
            if (!empty($model)) {
                return $model->shortName;
            }
            return null;
        },
    ],
    [
        'label'   => 'CRM Status',
        'format'  => 'raw',
        'visible' => Yii::$app->user->can('accessAdmin'),
        'value'   => function (PolicyOsgo $model) {
            $order = \backend\modules\policy\models\PolicyOrder::find()
                ->where(['revision_id' => $model->id, 'revision_model' => 'PolicyOsgo'])
                ->one();
            if (!$order) {
                return '<span class="label label-default">—</span>';
            }
            $item = \common\models\crm\CrmJobItem::find()
                ->where(['order_id' => $order->id])
                ->orderBy(['id' => SORT_DESC])
                ->one();
            if (!$item) {
                return '<span class="label label-default">Biriktirilmagan</span>';
            }
            if ($item->crmStatus) {
                $color = $item->crmStatus->type == \common\models\crm\CrmStatus::TYPE_ACTIVE ? 'warning' : 'success';
                return '<span class="label label-' . $color . '">' . \yii\helpers\Html::encode($item->crmStatus->name) . '</span>';
            }
            return '<span class="label label-info">Jarayonda</span>';
        },
    ],
    [
        'attribute' => 'amount_uzs',
        'value' => function (PolicyOsgo $model) {
            if (!empty($model->amount_uzs)) {
                return intval($model->amount_uzs);
            }
            return null;
        },
    ],
    [
        'attribute' => 'discount_id',
        'label' => Yii::t('policy', 'Imtiyoz'),
        'value' => function (PolicyOsgo $model) {
            if (!empty($model->discount_id)) {
                $list = PolicyOsgo::_getDiscountList();
                return $list[$model->discount_id] ?? null;
            }
            return null;
        },
    ],
    [
        'label' => Yii::t('policy', 'Agent %'),
        'value' => function (PolicyOsgo $model) {
            $order = $model->policyOrder;
            if (!empty($order)) {
                return $order->agent_percent;
            }
            return null;
        },

    ],
    [
        'label' => Yii::t('policy', 'Agent foydasi'),
        'value' => function (PolicyOsgo $model) {
            $order = $model->policyOrder;
            if (!empty($order)) {
                $percent = $order->agent_percent;
                $order_amount = $order->total_amount;
                $agent_earning = ($percent / 100) * $order_amount;
                return $agent_earning;
            }
            return null;
        },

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
    [
        'attribute' => 'payment_type',
        'label' => Yii::t('policy', "To'lov turi"),
        'format' => 'raw',
        'filter' => PaymentTransaction::getPaymentTypeArray(),
        'value' => function (PolicyOsgo $model) {
            if (!empty($model->policyOrder)) {
                if ($model->policyOrder->payment_type === 'balance' || $model->policyOrder->paid_with_balance) {
                    return PaymentTransaction::getPaymentTypeImgArray('balance');
                }

                $balanceTransaction = \backend\modules\user\models\AgentBalanceTransaction::find()
                    ->where(['order_id' => $model->policyOrder->id, 'transaction_type' => 'spending'])
                    ->exists();

                if ($balanceTransaction) {
                    return PaymentTransaction::getPaymentTypeImgArray('balance');
                }

                $payment_type = PaymentTransaction::getPaymentTypeImgArray($model->policyOrder->payment_type);
                return (!is_array($payment_type)) ? $payment_type : null;
            }
            return null;
        },
    ],
    [
        'attribute' => 'source_type',
        'label' => Yii::t('policy', 'Sotuv manbai'),
        'format' => 'raw',
        'filter' => [
            'telegram' => 'Telegram',
            'website' => 'Sayt',
        ],
        'value' => function (PolicyOsgo $model) {
            if (!empty($model->bot_user_id)) {
                return Yii::t('policy', 'Telegram');
            }
            return Yii::t('policy', 'Sayt');
        },
    ],
    [
        'attribute' => 'buyer_type',
        'label' => Yii::t('policy', 'Xaridor turi'),
        'format' => 'raw',
        'filter' => \backend\modules\policy\models\PolicyOrder::getBuyerTypeOptions(),
        'value' => function (PolicyOsgo $model) {
            $order = $model->policyOrder;
            if (!empty($order)) {
                return $order->getBuyerTypeLabel();
            }
            return null;
        },
    ],
    [
        'attribute' => 'payment_status',
        'label' => Yii::t('policy', "To'lov holati"),
        'format' => 'raw',
        'filter' => PaymentTransaction::getPaymentStatusArray(),
        'value' => function (PolicyOsgo $model) {
            if (!empty($model->policyOrder)) {
                return PaymentTransaction::_getPaymentStatusName($model->policyOrder->payment_status);
            }
            return null;
        },
    ],
    [
        'attribute' => 'company_id',
        'format' => 'raw',
        'value' => 'company.name',
        'contentOptions' => ['style' => 'vertical-align: middle;'],
        'filter' => ArrayHelper::map(Company::find()->all(), 'id', 'name'),
    ],
    'ins_anketa_id',
    //'ins_policy_id',
    //'uuid_fond',
    //'ins_log:ntext',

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
        'visible' => (Yii::$app->user->can('accessAdministrator')),
    ],
    //'updated_at',


    [
        'label' => Yii::t('policy', 'Kompaniya beradigan %'),
        'value' => function (PolicyOsgo $model) {
            $order = $model->policyOrder;
            if (empty($order)) {
                return null;
            }

            return strval($order->agent_percent_parent) . '%';
        },

        'visible' => (Yii::$app->user->can('accessAdmin')),
    ],

    [
        'label' => Yii::t('policy', 'Qoladigan %'),
        'value' => function (PolicyOsgo $model) {
            $order = $model->policyOrder;
            if (empty($order)) {
                return null;
            }

            $company_percent = $order->agent_percent_parent;

            return $company_percent - $order->agent_percent . '%';
        },

        'visible' => (Yii::$app->user->can('accessAdmin')),
    ],

    [
        'label' => Yii::t('policy', 'Qoladigan summa'),
        'value' => function (PolicyOsgo $model) {
            $order = $model->policyOrder;
            if (empty($order)) {
                return null;
            }

            $total = $model->policyOrder->total_amount;
            $company_percent = $order->agent_percent_parent;
            $agent_percent = $order->agent_percent;

            $leftover_percent = $company_percent - $agent_percent;

            return Yii::$app->formatter->asDecimal(($total * $leftover_percent) / 100, 0);
        },
        'visible' => (Yii::$app->user->can('accessAdmin')),
    ],

    [
        'format' => 'raw',
        'filter' => PolicyOsgo::getStatusArray(),
        'value' => function (PolicyOsgo $model) {

            if (in_array($model->status, [PolicyOsgo::STATUS_NEW])) {
                $dataToEncrypt = $model->id . '|PolicyOsgo';
                $encryptedId = encrypt_decrypt($dataToEncrypt, 'encrypt');
                $statusUrl = \yii\helpers\Url::to(['/policy/check/status', 'h' => $encryptedId]);
                $statusIcon = ' <a href="' . $statusUrl . '" class="text-primary" title="To\'lovni tekshirish" style="margin-left: 10px;">
                <i class="fa fa-refresh"></i>
            </a>';
                return $statusIcon;
            }
            return '';
        },
    ],
    [
        'class' => 'yii\grid\ActionColumn',
        'template' => Helper::filterActionColumn(['view', 'update', 'delete',]),
        'visibleButtons' => [
            'update' => function ($model) {
                return ($model->status != PolicyOsgo::STATUS_GIVEN);
            },
        ]
    ],


]; ?>
<div class="policy-osgo-index">
    <div class="row">
        <div class="col-lg-12 col-md-12 col-sm-12 d-flex flex-row">
            <div class="col-lg-8 col-md-8 col-sm-8">
                <?php
                $form = ActiveForm::begin([
                    'id' => 'date-range-form',
                    'action' => Url::to(['index', 'product_type' => $productType]),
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
                                        $('#policyordersearch-daterange').val('');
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

                    <div>
                        <?php if (Helper::checkRoute('create'))
                            echo Html::a(Yii::t('views', 'Create'), ['create'], ['class' => 'btn btn-success']); ?>
                        <?php if (Helper::checkRoute('count-policy'))
                            echo Html::a(Yii::t('views', 'Count'), ['count-policy'], ['class' => 'btn btn-warning']); ?>

                    </div>

                    <div class="action-buttons" style="margin-top: 10px;">
                        <div class="btn-group">
                            <button type="button" class="btn btn-info dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <?= Yii::t('policy', 'Yuklab olish') ?>
                            </button>
                            <div class="dropdown-menu">
                                <?= Html::a('XLSX', Url::current(['export-large', 'format' => 'xlsx']), ['class' => 'dropdown-item']) ?>
                                <?= Html::a('CSV', Url::current(['export-large', 'format' => 'csv']), ['class' => 'dropdown-item']) ?>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </div>
</div>

<?php // echo $this->render('_search', ['model' => $searchModel]); 
?>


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
