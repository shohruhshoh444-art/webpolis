<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model common\models\User */

$this->title = $model->getFullName() ?: $model->phone;
$this->params['breadcrumbs'][] = ['label' => 'CRM Agentlar', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-agent-view">

    <p>
        <?= Html::a('Tahrirlash', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            'first_name',
            'last_name',
            'middle_name',
            [
                'attribute' => 'phone',
                'format'    => 'raw',
                'value'     => !empty($model->phone) ? mask_to_phone_format('+' . $model->phone) : '<em>Yo\'q</em>',
            ],
            [
                'attribute' => 'status',
                'format'    => 'raw',
                'value'     => $model->getStatusName(),
            ],
            [
                'label' => 'Viloyat',
                'value' => $model->getRegionName(),
            ],
            [
                'label' => 'Tuman',
                'value' => $model->getDistrictName(),
            ],
            'address',
            'created_at:datetime',
            'updated_at:datetime',
        ],
    ]) ?>
</div>
