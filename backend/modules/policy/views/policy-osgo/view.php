<?php

use backend\modules\admin\components\Helper;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\PolicyOsgoDriver;
use backend\modules\telegram\models\BotUser;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyOsgo */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Policy Osgos'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="policy-osgo-view">

    <p class="btn-group">
        <?php
        if (Helper::checkRoute('update'))
            echo Html::a(Yii::t('views', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']);

        if (Helper::checkRoute('delete'))
            echo Html::a(Yii::t('views', 'Delete'), ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => Yii::t('views', 'Are you sure you want to delete this item?'),
                    'method' => 'post',
                ],
            ]); ?>
    </p>


    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            [
                'attribute' => 'company_id',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    $full_str = !empty($data->company->name) ? $data->company->name : $data->company_id;
                    return $full_str;
                },
                'contentOptions' => ['style'=>'vertical-align: middle;'],
            ],
            'policy_series',
            'policy_number',
            [
                'attribute' => 'start_date',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    $full_str = date('d.m.Y', strtotime($data->start_date));
                    return $full_str;
                },
            ],
            [
                'attribute' => 'end_date',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    $full_str = date('d.m.Y', strtotime($data->end_date));
                    return $full_str;
                },
            ],
            'amount_uzs',
//            'amount_usd',
            [
                'attribute' => 'region_id',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    $full_str = !empty($data->useTerritory->shortName) ? $data->useTerritory->shortName : $data->region_id;
                    return $full_str;
                },
            ],
            [
                'attribute' => 'period_id',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    $full_str = !empty($data->_getPeriodList($data->period_id)) ? $data->_getPeriodList($data->period_id) : $data->period_id;
                    return $full_str;
                },
            ],
            [
                'attribute' => 'driver_limit_id',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    $full_str = !empty($data->_getDriverLimitList($data->driver_limit_id)) ? $data->_getDriverLimitList($data->driver_limit_id) : $data->driver_limit_id;
                    return $full_str;
                },
            ],
            'discount_id',
            'citizenship_id',
            'owner_orgname',
            'owner_first_name',
            'owner_last_name',
            'owner_middle_name',
            'owner_birthday',
            'owner_pinfl',
            'owner_inn',
            'owner_pass_sery',
            'owner_pass_num',
            'owner_pass_issued_by',
            'owner_pass_issue_date',
            [
                'attribute' => 'owner_region',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    $full_str = !empty($data->ownerRegion->shortName) ? $data->ownerRegion->shortName : $data->owner_region;
                    return $full_str;
                },
            ],
            [
                'attribute' => 'owner_district',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    $full_str = !empty($data->ownerDistrict->shortName) ? $data->ownerDistrict->shortName : $data->owner_district;
                    return $full_str;
                },
            ],
            'owner_is_driver:boolean',
            'owner_is_applicant:boolean',
            'owner_is_pensioner',
            'owner_fy',
            'app_first_name',
            'app_last_name',
            'app_middle_name',
            'app_birthday',
            'app_pinfl',
            'app_pass_sery',
            'app_pass_num',
            'app_pass_issued_by',
            'app_pass_issue_date',
            [
                'attribute' => 'app_phone',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    $full_str = '+'.$data->app_phone;
                    return mask_to_phone_format($full_str);
                },
            ],
            'app_email:email',
            [
                'attribute' => 'app_region',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    $full_str = !empty($data->appRegion->shortName) ? $data->appRegion->shortName : $data->app_region;
                    return $full_str;
                },
            ],
            [
                'attribute' => 'app_district',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    $full_str = !empty($data->appDistrict->shortName) ? $data->appDistrict->shortName : $data->app_district;
                    return $full_str;
                },
            ],
            'app_address',
            'app_gender',
            'legal_type',
            'vehicle_gov_number',
            'tech_pass_series',
            'tech_pass_number',
            'tech_pass_issue_date',
            'vehicle_model_name',
            'vehicle_marka_id',
            'vehicle_model_id',
            'vehicle_type_id',
            'vehicle_issue_year',
            'vehicle_body_number',
            'vehicle_engine_number',
            'ins_anketa_id',
            //'ins_policy_id',
            'uuid_fond',
            [
                'attribute' => 'ins_log',
                'format' => 'ntext',
                'visible' => (Yii::$app->user->can('administrator')),
            ],
            [
                'attribute' => 'status',
                'label' => 'Status',
                'format' => 'raw',
                'filter' => PolicyOsgo::getStatusArray(),
                'value' => function (PolicyOsgo $model) {
                    return $model->getStatusName();
                },
            ],
            [
                'label' => Yii::t('policy','Download policy'),
                'format' => 'raw',
                'value' => function (PolicyOsgo $model) {
                    $policy_number = !empty($model->fullPolicyNumber) ? $model->fullPolicyNumber : '<b>'.Yii::t('policy', 'Polis nomer topilmadi.').'</b>';
                    if (!empty($model->download_url)) {
                        $policy_link = '<a href="'.$model->download_url.'" target="_blank">'.$policy_number.'</a>';
                    } else {
                        $policy_link = !empty($model->uuid_fond) ? '<a href="'.$model->getDownloadPolicyPdfLocalUrl().'" target="_blank">'.$policy_number.'</a>' : '<b>'.Yii::t('policy', 'Xatolik!!! Polis uuid berilmadi.').'</b>';
                    }
                    return $policy_link;
                },
                'visible' => (!empty($model->policy_series)),
            ],
//            'created_by',
//            'updated_by',
            'created_at:datetime',
            'updated_at:datetime',
        ],
    ]) ?>

    <?php if (!empty($model->policyOsgoDrivers)):?><h4><?= Yii::t('policy','Водители')?></h4>
        <div class="table-responsive">
            <?= GridView::widget([
                'dataProvider' => $model->getDriversDataProvider(),
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn'],

                    [
                        'label' => Yii::t('policy', 'Full name'),
                        'format' => 'raw',
                        'value' => function (PolicyOsgoDriver $data) {
                            $full_str = $data->fullName;
                            return $full_str;
                        },
                    ],
                    [
                        'attribute' => 'birthday',
                        'label' => Yii::t('policy', 'Date_birth'),
                        'format' => 'raw',
                    ],
                    [
                        'label' => Yii::t('policy', 'Passport number'),
                        'format' => 'raw',
                        'value' => function (PolicyOsgoDriver $data) {
                            $full_str = $data->fullPassNumber;
                            return $full_str;
                        },
                    ],
                    [
                        'label' => Yii::t('policy', 'License number'),
                        'format' => 'raw',
                        'value' => function (PolicyOsgoDriver $data) {
                            $full_str = $data->fullLicenseNumber;
                            return $full_str;
                        },
                    ],
                    [
                        'label' => Yii::t('policy', 'Relationship'),
                        'format' => 'raw',
                        'value' => function (PolicyOsgoDriver $data) {
                            $full_str = $data->_getRelationshipName();
                            return $full_str;
                        },
                    ],
                    [
                        'attribute' => 'resident_id',
                        'format' => 'raw',
                        'value' => function (PolicyOsgoDriver $data) {
                            $full_str = $data->getResidentName();
                            return $full_str;
                        },
                    ],
                ],
            ]); ?>

        </div>
    <?php endif;?>

</div>
