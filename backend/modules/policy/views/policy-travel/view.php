<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyTravel */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Policy Travels', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="policy-travel-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Update', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Delete', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => 'Are you sure you want to delete this item?',
                'method' => 'post',
            ],
        ]) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            'start_date',
            'end_date',
            'days',
            'policy_series',
            'policy_number',
            'amount_uzs',
            'amount_usd',
            'purpose_id',
            'program_id',
            'abroad_group',
            'abroad_type_id',
            'multi_days_id',
            'is_family:boolean',
            'app_name',
            'app_surname',
            'app_birthday',
            'app_pinfl',
            'app_pass_sery',
            'app_pass_num',
            'app_phone',
            'app_email:email',
            'app_address',
            'source',
            'bot_user_id',
            'uuid_ins',
            'ins_log:ntext',
            'ins_anketa_id',
            'ins_policy_id',
            'status',
            'created_by',
            'updated_by',
            'created_at',
            'updated_at',
        ],
    ]) ?>

</div>
