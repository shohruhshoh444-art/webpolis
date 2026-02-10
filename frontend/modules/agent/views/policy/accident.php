<?php

use backend\modules\policy\models\PolicyAccident;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use yii\widgets\Pjax;
/* @var $this yii\web\View */
/* @var $title string */
/* @var $productType string */
/* @var $searchModel backend\modules\policy\models\search\PolicyAccidentSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = $title;
?>
<div class="policy-accident-index fs-9 mt-4">
    <div class="d-flex justify-content-end">
        <a href="<?= Url::to(['/policy/'.$productType.'/calculate']);?>" class="btn mt-auto btn-danger">
            <?= Yii::t('frontend', 'Оформить полис') ?>
        </a>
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
                        $policy_pdf_link = (!empty($model->ins_anketa_id) && $model->status == PolicyAccident::STATUS_GIVEN) ? 'https://openapi.ksc.uz/p/'.$model->ins_policy_id.'/'.$model->ins_anketa_id : null;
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
                //'updated_at',
            ],
        ]); ?>
    </div>
</div>
