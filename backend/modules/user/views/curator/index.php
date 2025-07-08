<?php

use backend\modules\admin\components\Helper;
use common\models\User;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $searchModel backend\modules\user\models\CuratorSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('menu_items', 'Kuratorlar');
$this->params['breadcrumbs'][] = $this->title;
?>
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>

<div class="curator-index">

    <p>
        <?php if (Helper::checkRoute('create'))
            echo Html::a(Yii::t('views', 'Kurator qo`shish'), ['create'], ['class' => 'btn btn-danger']); ?>
    </p>
    <div class="alert alert-warning">
        <strong><i class="fa fa-exclamation-triangle"></i> Eslatma:</strong>
        Kuratorlarni o'chirish taqiqlangan. Faqat ko'rish va yangilash mumkin.
    </div>
    <?php Pjax::begin(); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            [
                'attribute' => 'id',
                'format' => 'raw',
                'visible' => (Yii::$app->user->can('administrator')),
            ],
            'first_name',
            'last_name',
            [
                'attribute' => 'phone',
                'format' => 'raw',
                'value' => function (User $data) {
                    if (!empty($data->phone)) {
                        $full_str = '+' . $data->phone;
                        return mask_to_phone_format($full_str);
                    }
                    return '<span class="text-muted">Telefon yo\'q</span>';
                },
            ],
            [
                'attribute' => 'status',
                'format' => 'raw',
                'value' => function (User $data) {
                    return $data->getStatusName();
                },
                'filter' => User::getStatusArray(),
            ],
            [
                'label' => 'Agentlar soni',
                'format' => 'raw',
                'value' => function (User $data) {
                    // YANGI KOD (TO'G'RI):
                    $count = User::find()
                        ->where(['user_id' => $data->id])  // user.user_id = kurator ID
                        ->andWhere([
                            'id' => (new \yii\db\Query())
                                ->select(['user_id'])
                                ->from('auth_assignment')
                                ->where(['item_name' => 'agent'])
                        ])
                        ->count();
                    $badgeClass = $count > 0 ? 'badge-primary' : 'badge-secondary';
                    return '<span class="badge ' .$badgeClass. ' text-dark">' . $count . '</span>';
                },
            ],
            'created_at:datetime',

            [
                'class' => 'yii\grid\ActionColumn',
                // ⭐ DELETE O'CHIRILDI! Faqat view va update qoldi
                'template' => Helper::filterActionColumn(['view', 'update']) . ' {agents}',
                'buttons' => [
                    'agents' => function ($url, $model, $key) {

                        // YANGI KOD (TO'G'RI):
                        $agentsCount = User::find()
                            ->where(['user_id' => $model->id])  // user.user_id = kurator ID
                            ->andWhere([
                                'id' => (new \yii\db\Query())
                                    ->select(['user_id'])
                                    ->from('auth_assignment')
                                    ->where(['item_name' => 'agent'])
                            ])
                            ->count();

                        return Html::a(
                            "<i class='bx bx-group'></i>",
                            ['view-curator-agents', 'id' => $model->id],
                            [
                                'title' => "Agentlar ($agentsCount)",
                                'data-pjax' => '0',
                                'class' => 'btn btn-sm btn-info'
                            ]
                        );
                    },
                ],
            ],
        ],
    ]); ?>

    <?php Pjax::end(); ?>

</div>
<style>
    .badge-primary {
        background-color: #007bff !important;
        color: white !important;
    }
    .badge-secondary {
        background-color: #6c757d !important;
        color: white !important;
    }
</style>