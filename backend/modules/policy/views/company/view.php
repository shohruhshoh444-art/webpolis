<?php

use backend\modules\policy\models\Company;
use yii\helpers\Html;
use yii\widgets\DetailView;
use backend\modules\admin\components\Helper;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\Company */

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Companies'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="company-view box box-info">
    <div class="box-body">
        <p class="btn-group">
            <?php

            if (Helper::checkRoute('osgo-config'))
            {
                echo \yii\helpers\Html::a(
                        '<i class="fa fa-cog"></i> ' . Yii::t('policy', 'OSGO Sozlamalari'),
                        ['osgo-config', 'id' => $model->id],
                        ['class' => 'btn btn-warning']
                );
            }

            if (Helper::checkRoute('update'))
                echo Html::a(Yii::t('policy', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']);

            if (Helper::checkRoute('delete'))
                echo Html::a(Yii::t('policy', 'Delete'), ['delete', 'id' => $model->id], [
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
                'name',
                [
                    'attribute' => 'logo',
                    'format' => 'raw',
                    'value' => function (Company $data) { return !empty($data->logo) ? Html::img($data->logo, ['alt' => 'post', 'width' => 250]) : $data->logo;},
                ],
                'rate',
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
