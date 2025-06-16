<?php

use backend\modules\admin\components\Helper;
use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model backend\models\rent\Rent */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Rents'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="rent-view">

    <h1><?= Html::encode($this->title) ?></h1>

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
            'item_name',
            'item_price',
            'due_date',
            'given_date',
            'to_user_id',
            'from_user_id',
        ],
    ]) ?>

</div>