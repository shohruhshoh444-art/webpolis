<?php

use backend\models\insurance\InsuranceProduct;
use backend\models\page\SourceCounter;
use backend\modules\admin\components\Helper;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\handbook\models\InsAgent;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\telegram\models\BotUser;
use backend\modules\user\models\UserCard;
use backend\modules\user\models\UserProduct;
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
        'visible' => in_array($productType, [
            PolicyOsgo::PRODUCT_TYPE_OSGO,
            PolicyOsgo::PRODUCT_TYPE_OSGOR,
            PolicyOsgo::PRODUCT_TYPE_OSGOP
        ]) && Yii::$app->user->can('accessAdmin'),
        'contentOptions' => ['style' => 'vertical-align: middle;'],
        'filter' => User::getAgentList(),
    ],
    [
        'attribute' => 'status',
        'label' => Yii::t('model', 'Status'),
        'value' => function (PolicyOsgo $data) {
            return $data->getStatusName();
        },
        'format' => 'raw',

        'visible' => (Yii::$app->user->can('accessAdministrator')),
    ],
    [
        'label' => Yii::t('model', 'Oldingi polis'),

        'visible' => (Yii::$app->user->can('accessAdministrator')),
    ],
    [
        'label' => Yii::t('model', 'ID доп.договора'),

        'visible' => (Yii::$app->user->can('accessAdministrator')),
    ],
    [
        'label' => Yii::t('model', 'Kod'),

        'visible' => (Yii::$app->user->can('accessAdministrator')),
    ],
    [
        'attribute' => 'sub_agent',
        'label' => Yii::t('model', 'Sub agent'),
        'format' => 'raw',
        'value' => function (PolicyOsgo $data) {
            $full_str = !empty($data->created_by) ? $data->createdBy->getFullName() : $data->created_by;
            return $full_str;
        },
        'visible' => ($productType == PolicyOsgo::PRODUCT_TYPE_OSGO && !empty($searchModel->created_by)),
        'contentOptions' => ['style' => 'vertical-align: middle;'],
        'filter' => User::getSubAgentList($searchModel->created_by),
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
    'amount_uzs',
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
        'attribute' => 'discount_id',
        'value' => function (PolicyOsgo $model) {
            if (!empty($model->discount_id)) {
                $list = $model->_getDiscountList();
                return $list[$model->discount_id] ?? null;
            }
            return null;
        },

        'label' => Yii::t('policy', 'Imtiyoz'),
    ],
    [
        'label' => Yii::t('policy', 'Agent %'),
        'value' => function (PolicyOsgo $model) {
            $order = $model->policyOrder;
            if (!empty($order)) {
                return $order->agent_percent . '%';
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
                return $agent_earning . ' UZS';
            }
            return null;
        },

    ],
    [
        'label' => Yii::t('policy', 'Agent kartasi'),
        'value' => function (PolicyOsgo $model) {
            $id = $model->created_by;
            $userCards = UserCard::find()->where(['user_id' => $id])->all();
            if (!empty($userCards)) {
                return (string)$userCards[0]->card_number ?? null;
            }
            return null;
        },
        'visible' => (Yii::$app->user->can('accessAdministrator') || Yii::$app->user->can('accessCurator')),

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
        'label' => 'Payment Type',
        'format' => 'raw',
        'filter' => PaymentTransaction::getPaymentTypeArray(),
        'value' => function (PolicyOsgo $model) {
            if (!empty($model->policyOrder)) {
                $payment_type = PaymentTransaction::getPaymentTypeImgArray($model->policyOrder->payment_type);
                return (!is_array($payment_type)) ? $payment_type : null;
            }
            return null;
        },
        'visible' => (Yii::$app->user->can('accessAdministrator')),
    ],
    [
        'attribute' => 'payment_status',
        'label' => 'Payment Status',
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
        'visible' => $productType == PolicyOsgo::PRODUCT_TYPE_OSGO,
        'contentOptions' => ['style' => 'vertical-align: middle;'],
        'filter' => ArrayHelper::map(PolicyOsgo::find()->with(['company'])->where(['not', ['company_id' => null]])->all(), 'company_id', 'company.name'),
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

                        <?php $controller_name = Yii::$app->controller->id; ?>
                        <?php $report_name = 'Report_' . $controller_name . '_' . date('Y-m-d_-_H_i_s'); ?>
                        <div class="action-buttons">

                            <?php echo ExportMenu::widget([
                                'dataProvider' => $dataProvider,
                                'bsVersion' => '3.x',
                                'asDropdown' => false,
                                'columns' => $gridColumns,
                                'filename' => 'report_agent',
                                'exportConfig' => [
                                    ExportMenu::FORMAT_HTML => false,
                                    ExportMenu::FORMAT_TEXT => false,
                                    ExportMenu::FORMAT_PDF => false,
                                    ExportMenu::FORMAT_CSV => false,
                                    ExportMenu::FORMAT_EXCEL => false,
                                    ExportMenu::FORMAT_EXCEL_X => [
                                        'label' => '<i class="fa fa-download"></i>&nbsp&nbsp&nbsp' . Yii::t('policy', 'Yuklab olish'),
                                        'icon' => 'file-code-o',
                                        'iconOptions' => ['class' => 'text-danger'],
                                        'linkOptions' => [
                                            'class' => 'btn btn-danger',
                                            'target' => '_blank'
                                        ],
                                        'alertMsg' => 'The export file will be generated for download.',
                                        'showConfirmAlert' => false,
                                    ]
                                ],
                            ]); ?>
                        </div>

                    </div>

                </div>
            </div>
        </div>
    </div>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?php if (Yii::$app->user->can('accessAdministrator')) {

        echo Html::beginForm(
            Url::current(['visibleColumns' => null]),
            'get',
            ['data-pjax' => true, 'class' => 'form-inline margin-bottom-10']
        )
            . Html::checkboxList('visibleColumns', $visibleColumns, $allColumns, ['class' => 'form-group'])
            . '&nbsp;&nbsp;'
            . Html::submitButton(Yii::t('kvdrp', 'Apply'), ['class' => 'btn btn-sm btn-primary'])
            . Html::endForm();
    }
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


