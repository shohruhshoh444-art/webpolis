<?php

use backend\modules\admin\components\Helper;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\PolicyOsgoDriver;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyOsgo */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Minikasko polislari'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="policy-minikasko-view">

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
                    return !empty($data->start_date) ? date('d.m.Y', strtotime($data->start_date)) : null;
                },
            ],
            [
                'attribute' => 'end_date',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    return !empty($data->end_date) ? date('d.m.Y', strtotime($data->end_date)) : null;
                },
            ],
            'amount_uzs',
            [
                'attribute' => 'region_id',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    $full_str = !empty($data->useTerritory->shortName) ? $data->useTerritory->shortName : $data->region_id;
                    return $full_str;
                },
            ],
            'owner_orgname',
            'owner_first_name',
            'owner_last_name',
            'owner_middle_name',
            'owner_birthday',
            'owner_pinfl',
            'owner_pass_sery',
            'owner_pass_num',
            [
                'attribute' => 'app_phone',
                'format' => 'raw',
                'value' => function (PolicyOsgo $data) {
                    $full_str = '+'.$data->app_phone;
                    return mask_to_phone_format($full_str);
                },
            ],
            'vehicle_gov_number',
            'tech_pass_series',
            'tech_pass_number',
            'vehicle_model_name',
            'ins_anketa_id',
            'uuid_fond',
            [
                'attribute' => 'status',
                'label' => 'Status',
                'format' => 'raw',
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
            'created_at:datetime',
            'updated_at:datetime',
        ],
    ]) ?>

</div>
