<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var string $type */
?>

<div class="table-responsive">
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'summary' => false,
        'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],
            [
                'attribute' => 'policy_number',
                'label' => 'Polis raqami',
            ],
            [
                'label' => 'Muddati',
                'value' => function ($model) {
                    return $model->start_date . ' / ' . $model->end_date;
                }
            ],
            [
                'attribute' => 'status',
                'format' => 'raw',
                'value' => function ($model) {
                    $class = $model->status == 'active' ? 'bg-success' : 'bg-warning text-dark';
                    $text = $model->status == 'active' ? 'Faol' : 'Kutilmoqda';
                    return "<span class='badge $class'>$text</span>";
                }
            ],
            [
                'class' => 'yii\grid\ActionColumn',
                'template' => '{view} {update} {download}', // Tahrirlash tugmasi qo'shildi
                'buttons' => [
                    'view' => function ($url, $model) use ($type) {
                        return Html::a('<i class="fas fa-eye"></i>', ["/$type/view", 'id' => $model->id], [
                            'class' => 'btn btn-sm btn-outline-primary',
                        ]);
                    },
                    'update' => function ($url, $model) {
    // '/agent/dashboard/update' EMAS, aynan 'update-policy' bo'lishi kerak
    return Html::a('<i class="fas fa-edit"></i>', ['update-policy', 'id' => $model->id], [
        'class' => 'btn btn-sm btn-outline-warning mx-1',
    ]);
},


                    'download' => function ($url, $model) {
                        return Html::a('<i class="fas fa-download"></i>', ['download', 'id' => $model->id], [
                            'class' => 'btn btn-sm btn-outline-secondary',
                        ]);
                    },
                ],
            ],
        ],
    ]); ?>
</div>