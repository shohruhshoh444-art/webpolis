<?php

use backend\modules\admin\components\Helper;
use common\models\User;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $searchModel backend\modules\user\models\AgentSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Mening Agentlarim';
$this->params['breadcrumbs'][] = $this->title;

// ⭐ User role tekshirish
$isAdmin = Yii::$app->user->can('accessAdmin');
$isCurator = Yii::$app->user->can('accessCurator') && !$isAdmin;
?>
<div class="my-agents-index">

    <p>
        <?php if ($isCurator): // ⭐ FAQAT kurator agent yarata oladi 
        ?>
            <?= Html::a('<i class="fa fa-plus"></i> Agent qo\'shish', ['create-agent'], ['class' => 'btn btn-success']) ?>
        <?php endif; ?>

        <?php if ($isAdmin): // ⭐ Admin uchun ma'lumot  
        ?>
    <div class="alert alert-info">
        <i class="fa fa-info-circle"></i>
        Siz barcha agentlarni ko'rayapsiz. Agent yaratish va o'zgartirish faqat kuratorlar uchun.
    </div>
<?php endif; ?>
</p>

<?php Pjax::begin(); ?>

<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
        ['class' => 'yii\grid\SerialColumn'],

        'first_name',
        'last_name',
        [
            'attribute' => 'phone',
            'format' => 'raw',
            'value' => function (User $data) {
                $full_str = '+' . $data->phone;
                return mask_to_phone_format($full_str);
            },
        ],
        // ⭐ Admin uchun kurator kim ekanligini ko'rsatish
        [
            'label' => 'Kurator',
            'format' => 'raw',
            'value' => function (User $data) use ($isAdmin) {
                if ($isAdmin && $data->user_id) {
                    $curator = User::findOne($data->user_id);
                    if ($curator) {
                        return Html::a(
                            $curator->first_name . ' ' . $curator->last_name,
                            ['/user/curator/view', 'id' => $curator->id],
                            ['class' => 'text-primary']
                        );
                    }
                }
                return $isAdmin ? '<span class="text-muted">Noma\'lum</span>' : '';
            },
            'visible' => $isAdmin,
        ],
        [
            'attribute' => 'status',
            'format' => 'raw',
            'value' => function (User $data) {
                return $data->getStatusName();
            },
            'filter' => User::getStatusArray(),
        ],
        'created_at:datetime',

        [
            'class' => 'yii\grid\ActionColumn',
            'template' => '{view} {update} {update-products}',
            'buttons' => [
                'update-products' =>  function ($url, $model, $key) use ($isCurator) {
                    if ($isCurator) {
                        return Html::a('<i class="fa fa-percent"></i>', ['user/update-products', 'id' => $model->id], [
                            'class' => 'btn btn-sm btn-success',
                            'title' => 'Agent foizlari',
                        ]);
                    }
                    return '';
                },
                'view' => function ($url, $model, $key) {
                    return Html::a('<i class="fa fa-eye"></i>', ['view-agent', 'id' => $model->id], [
                        'class' => 'btn btn-sm btn-info',
                        'title' => 'Ko\'rish',
                    ]);
                },
                'update' => function ($url, $model, $key) use ($isCurator) {
                    if ($isCurator) {
                        return Html::a('<i class="fa fa-edit"></i>', ['update-agent', 'id' => $model->id], [
                            'class' => 'btn btn-sm btn-primary',
                            'title' => 'Yangilash',
                        ]);
                    }
                    return '';
                },
            ],
        ],
    ],
]); ?>

<?php Pjax::end(); ?>

</div>
<?php if ($isAdmin): ?>
    <div class="alert alert-warning mt-3">
        <strong><i class="fa fa-exclamation-triangle"></i> Eslatma:</strong>
        <ul class="mb-0">
            <li>Agent yaratish va o'zgartirish faqat kuratorlar tomonidan amalga oshiriladi</li>
            <li>Agentlarni o'chirish butunlay taqiqlangan</li>
            <li>Siz faqat ko'rish huquqiga egasiz</li>
        </ul>
    </div>
<?php endif; ?>
