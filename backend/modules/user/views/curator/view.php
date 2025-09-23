<?php

use backend\modules\admin\components\Helper;
use yii\helpers\Html;
use yii\widgets\DetailView;
use common\models\User;

/* @var $this yii\web\View */
/* @var $model common\models\User */
/* @var $agentsCount int */

$this->title = $model->first_name . ' ' . $model->last_name;
$this->params['breadcrumbs'][] = ['label' => Yii::t('menu_items', 'Kuratorlar'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>

<div class="curator-view box box-info">
    <div class="box-body">
        <p class="btn-group">
            <?php
            if (Helper::checkRoute('update'))
                echo Html::a(Yii::t('policy', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']);

            // ⭐ DELETE TUGMASI O'CHIRILDI!
            ?>
        </p>

        <div class="alert alert-info mt-2">
            <strong><i class="fa fa-users"></i> <?= Yii::t('backend', 'Agentlar soni:')?>  <?= $agentsCount ?></strong>
            <?php if ($agentsCount > 0): ?>
            <hr>
                    <?= Yii::t('backend', 'Ushbu kuratorga tegishli agentlar mavjud:')?>
                    <?= Html::a('Agentlarni ko\'rish', ['view-curator-agents', 'id' => $model->id], ['class' => 'btn btn-primary text-decoration-none']) ?>
            <?php endif; ?>
        </div>

        <?= DetailView::widget([
            'model' => $model,
            'attributes' => [
                [
                    'attribute' => 'phone',
                    'format' => 'raw',
                    'value' => function (User $model) {
                        if (!empty($model->phone)) {
                            $full_str = '+' . $model->phone;
                            return mask_to_phone_format($full_str);
                        }
                        return '<span class="text-muted">'.Yii::t('backend','Telefon raqami kiritilmagan').'</span>';
                    },
                ],
                'first_name',
                'last_name',
                'middle_name',
                'birth_date',
                'latitude',
                'longitude',
                'address',
                'pass_series',
                'pass_number',
                'username',
                [
                    'attribute' => 'regionName',
                    'label' => Yii::t('backend', 'Hudud nomi'),
                    'format' => 'raw',
                    'value' => $model->getRegionName(),
                ],
                [
                    'attribute' => 'districtName',
                    'label' => Yii::t('backend', 'Tuman nomi'),
                    'format' => 'raw',
                    'value' => $model->getDistrictName(),
                ],
                [
                    'attribute' => 'status',
                    'format' => 'raw',
                    'value' => $model->getStatusName(),
                ],
                'created_at:datetime',
                'updated_at:datetime',
            ],
        ]) ?>

    </div>
</div>
