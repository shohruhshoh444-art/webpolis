<?php

use backend\modules\admin\components\Helper;
use backend\modules\policy\models\PolicyAccident;
use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyAccident */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Policy Accidents'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="policy-accident-view">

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
            'start_date',
            'end_date',
            'policy_series',
            'policy_number',
//            'prem_id',
            'amount_uzs',
//            'amount_usd',
            [
                'attribute' => 'region_id',
                'format' => 'raw',
                'value' => function (PolicyAccident $data) {
                    $full_str = !empty($data->region->shortName) ? $data->region->shortName : $data->region_id;
                    return $full_str;
                },
            ],
//            'district',
            'app_first_name',
            'app_last_name',
            'app_middle_name',
            'app_birthday',
            'app_pinfl',
            'app_pass_sery',
            'app_pass_num',
//            'app_pass_issued_by',
//            'app_pass_issue_date',
            [
                'attribute' => 'app_phone',
                'format' => 'raw',
                'value' => function (PolicyAccident $data) {
                    $full_str = '+'.$data->app_phone;
                    return mask_to_phone_format($full_str);
                },
            ],
//            'app_email:email',
            'app_address',
//            'app_gender',
            'ins_anketa_id',
//            'ins_agent_id',
//            'ins_policy_id',
//            'uuid_ins',
            'ins_log:ntext',
            [
                'attribute' => 'status',
                'label' => 'Status',
                'format' => 'raw',
                'value' => function (PolicyAccident $model) {
                    return $model->getStatusName();
                },
            ],
            [
                'label' => Yii::t('policy','Download policy'),
                'format' => 'raw',
                'value' => function (PolicyAccident $model) {
                    $policy_number = !empty($model->fullPolicyNumber) ? $model->fullPolicyNumber : '<b>'.Yii::t('policy', 'Polis nomer topilmadi.').'</b>';
                    if (!empty($model->download_url)) {
                        $policy_link = '<a href="'.$model->download_url.'" target="_blank">'.$policy_number.'</a>';
                    } else {
                        $policy_link = !empty($model->uuid_fond) ? '<a href="'.$model->downloadPolicyFondUrl.'?id='.$model->uuid_fond.'" target="_blank">'.$policy_number.'</a>' : '<b>'.Yii::t('policy', 'Xatolik!!! Polis uuid berilmadi.').'</b>';
                    }
                    return $policy_link;
                },
                'visible' => (!empty($model->policy_series)),
            ],
//            'created_by',
//            'updated_by',
            'created_at',
            'updated_at',
        ],
    ]) ?>

</div>
