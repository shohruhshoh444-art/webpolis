<?php

use backend\modules\policy\models\PolicyAccident;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use common\library\payment\models\PaymentTransaction;
use yii\widgets\Pjax;
use kartik\daterange\DateRangePicker;
use kartik\form\ActiveForm;

/* @var $this yii\web\View */
/* @var $title string */
/* @var $productType string */
/* @var $searchModel backend\modules\policy\models\search\PolicyAccidentSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = $title;
?>
<div class="policy-accident-index fs-9 mt-4">
        <div class="row">
            <div class="col-lg-12 col-md-12 col-sm-12 d-flex flex-row">
                <div class="col-lg-12 col-md-12 col-sm-12">
                    <?php
                    $form = ActiveForm::begin([
                        'id' => 'date-range-form',
                        'action' => Url::to(['accident', 'type' => Yii::$app->request->get('type')]),
                        'method' => 'GET',
                        'options' => [
                            'data-pjax' => 1 // Enable PJAX for this form
                        ],
                    ]);?>
                    <div class="row d-flex flex-row">
                        <div class="col-md-3">
                            <?php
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
                                        $('#policyaccidentsearch-daterange').val('');
                                        $('#date-range-form').trigger('submit');
                                    }",
                                ],
                            ])->label(Yii::t('app','Davr'));
                            ?>
                        </div>
                        <div class="col-md-3 d-flex align-items-center">
                            <?php 
                            $btnProductType = $productType;
                            if (!empty($searchModel->type) && is_scalar($searchModel->type)) {
                                $mappedType = PolicyAccident::getTypeUrlArray($searchModel->type);
                                if (is_string($mappedType)) {
                                    $btnProductType = $mappedType;
                                }
                            }
                            ?>
                            <a href="<?= Url::to(['/policy/'.$btnProductType.'/calculate']);?>" class="btn mt-2 btn-danger">
                                <?= Yii::t('frontend', 'Оформить полис') ?>
                            </a>
                        </div>
                    </div>
                    <?php  ActiveForm::end(); ?>
                </div>
            </div>
        </div>
    <div class="table-responsive fs-9 mt-2">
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
    //            [
    //                'attribute' => 'company_id',
    //                'format' => 'raw',
    //                'value' => 'company.name',
    //                'contentOptions' => ['style'=>'vertical-align: middle;'],
    //                'filter' => ArrayHelper::map(PolicyAccident::find()->with(['company'])->where(['not', ['company_id' => null]])->all(),'company_id','company.name'),
    //            ],
                'policy_series',
                'policy_number',
                [
                    'attribute' => 'type',
                    'label' => Yii::t('policy', 'Product'),
                    'value' => function ($model) {
                        return PolicyAccident::getTypeArray($model->type);
                    },
                    'filter' => PolicyAccident::getTypeArray(),
                    'contentOptions' => ['style'=>'vertical-align: middle;'],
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
                [
                    'attribute' => 'app_phone',
                    'format' => 'raw',
                    'value' => function (PolicyAccident $data) {
                        $full_str = '+'.$data->app_phone;
                        return mask_to_phone_format($full_str);
                    },
                ],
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
                    'label' => Yii::t('policy', 'Download Policy'),
                    'format' => 'raw',
                    'value' => function (PolicyAccident $model) {
                        $order = $model->policyOrder ?? null;

                        if ($order && $order->payment_status != PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $dataToEncrypt = $model->id . '|PolicyAccident';
                            $encryptedId = encrypt_decrypt($dataToEncrypt, 'encrypt');
                            $statusUrl = Url::to(['status', 'h' => $encryptedId]);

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

                            $policy_pdf_link = Url::to(['/policy/check/downloadp', 'h' => _model_encrypt($model)]);

                            return Html::a(
                                '<i class="bx bx-download"></i>&nbsp' . Yii::t('policy', 'Download'),
                                $policy_pdf_link,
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
                //'updated_at',
            ],
        ]); ?>
    </div>
</div>
