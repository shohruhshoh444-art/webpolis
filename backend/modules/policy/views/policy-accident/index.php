<?php

use backend\modules\admin\components\Helper;
use backend\modules\policy\models\PolicyAccident;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use kartik\daterange\DateRangePicker;
use kartik\form\ActiveForm;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $title string */
/* @var $type string */
/* @var $searchModel backend\modules\policy\models\search\PolicyAccidentSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = $title;
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="policy-accident-index">

    <?php Pjax::begin(); ?>
    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <div class="row">
        <div class="col-lg-12 col-md-12 col-sm-12 d-flex flex-row">
            <div class="col-lg-8 col-md-8 col-sm-8">
                <?php
                $form = ActiveForm::begin([
                    'id' => 'date-range-form',
                    'action' => Url::to(['index', 'type' => $type]),
                    'method' => 'GET',
                    'options' => [
                        'data-pjax' => 1 // Enable PJAX for this form
                    ],
                ]);?>
                <div class="row d-flex flex-row">
                    <div class="col-md-4">
                        <?php
                        // DateRangePicker with ActiveForm and model. Check the `required` model validation for
                        // the attribute. This also features configuration of Bootstrap input group addon.
                        echo $form->field($searchModel, 'dateRange', [
                            'addon'=>['prepend'=>['content'=>'<i class="fas fa-calendar-alt"></i>']],
                            'options'=>['class'=>'drp-container mb-2']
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
                        ])->label(Yii::t('app','Davr'));
                        ?>
                    </div>
                </div>
                <?php  ActiveForm::end(); ?>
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
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],

                [
                    'attribute' => 'id',
                    'format' => 'raw',
                    'visible' => (Yii::$app->user->can('administrator')),
                ],
                [
                    'attribute' => 'created_by',
                    'label' => Yii::t('model','Agent'),
                    'format' => 'raw',
                    'value' => function (PolicyAccident $data) {
                        if (!empty($data->created_by) && User::getRoleName($data->created_by) == 'agent') {
                            $full_str = !empty($data->createdBy) ? $data->createdBy->getFullName() : $data->created_by;
                        } elseif (!empty($data->created_by) && User::getRoleName($data->created_by) == 'subagent') {
                            $full_str = !empty($data->createdBy->agent) ? $data->createdBy->agent->getFullName() : $data->createdBy->getFullName();
                        } else {
                            $full_str = !empty($data->createdBy) ? $data->createdBy->getFullName() : $data->created_by;
                        }
                        return $full_str;
                    },
                    'contentOptions' => ['style'=>'vertical-align: middle;'],
                    'filter' => User::getAgentList(),
                ],
                [
                    'attribute' => 'sub_agent',
                    'label' => Yii::t('model','Sub agent'),
                    'format' => 'raw',
                    'value' => function (PolicyAccident $data) {
                        $full_str = !empty($data->createdBy) ? $data->createdBy->getFullName() : $data->created_by;
                        return $full_str;
                    },
                    'visible' => (!empty($searchModel->created_by)),
                    'contentOptions' => ['style'=>'vertical-align: middle;'],
                    'filter' => User::getSubAgentList($searchModel->created_by),
                ],
                'policy_series',
                'policy_number',
                [
                    'attribute' => 'type',
                    'label' => Yii::t('policy', 'Product'),
                    'value' => function ($model) {
                        return PolicyAccident::getTypeArray($model->type);
                    },
                    'filter' => PolicyAccident::getTypeArray(),
                ],
                'start_date',
                'end_date',
                //'prem_id',
                'amount_uzs',
                //'amount_usd',
                //'region_id',
                //'district',
                [
                    'attribute' => 'app_first_name',
                    'label' => Yii::t('policy','Mijoz'),
                    'format' => 'raw',
                    'value' => function (PolicyAccident $data) {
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
                //'app_phone',
                //'app_email:email',
                //'app_address',
                //'app_gender',
                //'source',
                //'bot_user_id',
                //'ins_anketa_id',
                //'ins_agent_id',
                //'ins_policy_id',
                //'uuid_ins',
                //'ins_log:ntext',
                [
                    'attribute' => 'payment_status',
                    'label' => 'Payment Status',
                    'format' => 'raw',
                    'filter' => PaymentTransaction::getPaymentStatusArray(),
                    'value' => function (PolicyAccident $model) {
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
                    'filter' => PolicyAccident ::getStatusArray(),
                    'value' => function (PolicyAccident $model) {
                        return $model->getStatusName();
                    },
                    'visible' => (Yii::$app->user->can('administrator')),
                ],
                //'created_by',
                //'updated_by',
                [
                    'attribute' => 'company_id',
                    'format' => 'raw',
                    'value' => 'company.name',
                    'contentOptions' => ['style'=>'vertical-align: middle;'],
                    'filter' => ArrayHelper::map(PolicyAccident::find()->with(['company'])->where(['not', ['company_id' => null]])->all(),'company_id','company.name'),
                ],
                'ins_anketa_id',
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
                    'format' => 'raw',
                    'filter' => PolicyAccident::getStatusArray(),
                    'value' => function (PolicyAccident $model) {

                        if (in_array($model->status, [PolicyAccident::STATUS_NEW])) {
                            $dataToEncrypt = $model->id . '|PolicyAccident';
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
                //'updated_at',

                [
                    'class' => 'yii\grid\ActionColumn',
                    'template' => Helper::filterActionColumn(['view', 'update', 'delete',]),
                    'visibleButtons' => [
                        'update' => function ($model) {
                            return ($model->status != PolicyAccident::STATUS_GIVEN);
                        },
                    ]
                ],
                ],
        ]); ?>
    </div>

    <?php Pjax::end(); ?>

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

