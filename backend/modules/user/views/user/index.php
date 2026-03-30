<?php

use backend\modules\admin\components\Helper;
use common\models\User;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
/* @var $this yii\web\View */
/* @var $searchModel backend\modules\user\models\UserSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('menu_items', 'Sotuvchilar');
$this->params['breadcrumbs'][] = $this->title;

// ⭐ USER ROLE TEKSHIRISH
$isCurator = Yii::$app->user->can('accessCurator') && !Yii::$app->user->can('accessAdmin');
$isAgent = Yii::$app->user->can('accessAgent') && !Yii::$app->user->can('accessCurator');
?>
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>

<div class="user-index">

    <p>
        <?php if (Helper::checkRoute('create')) {
            echo Html::a(Yii::t('views', 'Sotuvchi qo`shish'), ['create'], ['class' => 'btn btn-danger']);
        }
        echo Html::a(Yii::t('views', 'Barcha agentlar uchun fayl qo\'shish'), ['user/all-files'], ['class' => 'btn btn-success', 'style' => 'margin-left: 5px;']);
        ?>
    </p>
    <!-- ⭐ KURATOR UCHUN ESLATMA -->
    <?php if ($isCurator): ?>
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i>
            <strong><?= Yii::t('backend', 'Kurator uchun eslatma:') ?></strong><br>
            <?= Yii::t('backend', "Agentlarni o'chirish taqiqlangan. Siz faqat") ?>
            <?= Html::a(Yii::t('backend', 'Mening Agentlarim'), ['/user/curator/my-agents'], ['class' => 'alert-link']) ?>
            <?= Yii::t('backend', "sahifasidan o'z agentlaringizni boshqarishingiz mumkin.") ?>
        </div>
    <?php endif; ?>

    <?php Pjax::begin(); ?>
    <?php // echo $this->render('_search', ['model' => $searchModel]); 
    ?>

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
            //            'id',
            //            'username',
            //            'auth_key',
            //            'password_hash',
            //            'password_reset_token',
            //'verification_token',
            //'access_token',
            //'expire_at',
            //'email:email',
            'first_name',
            'last_name',
            //            'middle_name',
            [
                'attribute' => 'phone',
                'format' => 'raw',
                'value' => function (User $data) {
                    $full_str = '+' . $data->phone;
                    return mask_to_phone_format($full_str);
                },
            ],
            //'image',
            //'info:ntext',
            //'address:ntext',
            //'github',
            //'google',
            //'facebook',
            //'district_id',
            //'status',
            //'status_profile',
            [
                'attribute' => 'coins',
                'label' => 'Coins',
                'format' => 'raw',
                'value' => function (User $data) {
                    // Only show for agents
                    if (User::checkIsAgent()) {
                        return '<span class="text-muted">-</span>';
                    }
                    $coinBalance = \backend\modules\user\models\AgentCoinTransaction::getUserCurrentCoins($data->id);
                    return '<strong class="text-warning">🪙 ' . number_format($coinBalance, 0, '', ' ') . '</strong>';
                },
            ],
            [
                'attribute' => 'balance_payment_available',
                'filter' => [1 => 'Ha', 0 => 'Yo\'q'],
                'value' => function (User $model) {
                    return $model->balance_payment_available ? 'Ha' : 'Yo\'q';
                },
            ],
            'created_at:datetime',
            //'updated_at',

            [
                'class' => 'yii\grid\ActionColumn',
                'template' => Helper::filterActionColumn(['view', 'update', 'file', 'update-products']) . "{balance}",
                'buttons' => [
                    'view' => function ($url, $model, $key) {
                        return Html::a('<i class="fa fa-eye"></i>', ['view', 'id' => $model->id], [
                            'class' => 'btn btn-sm btn-info',
                            'title' => 'Ko\'rish',
                        ]);
                    },
                    'update' => function ($url, $model, $key) use ($isCurator) {
                        // ⭐ KURATOR UPDATE QILA OLMASLIGI KERAK (faqat my-agents orqali)
                        if ($isCurator) {
                            return Html::a('<i class="fa fa-edit"></i>', ['/user/curator/update-agent', 'id' => $model->id], [
                                'class' => 'btn btn-sm btn-primary',
                                'title' => 'Yangilash (Kurator rejimi)',
                            ]);
                        }

                        // Agent uchun oddiy update
                        return Html::a('<i class="fa fa-edit"></i>', ['update', 'id' => $model->id], [
                            'class' => 'btn btn-sm btn-primary',
                            'title' => 'Yangilash',
                        ]);
                    },
                    'file' => function ($url, $model, $key) {
                        return Html::a(
                            "<i class='bx bxs-file'></i>",
                            ['user/file-view', 'id' => $model->id],
                            ['title' => 'Fayl', 'data-pjax' => '0']
                        );
                    },
                    'update-products' => function ($url, $model, $key) {
                        return Html::a(
                            "%",
                            ['user/update-products', 'id' => $model->id],
                            ['title' => Yii::t('views', 'Update Products'), 'data-pjax' => '0']
                        );
                    },
                    'balance' => function ($url, $model, $key) {
                        return Html::a(
                            '<i class="fa fa-money"></i>',
                            ['/user/agent-balance-transaction/manage', 'id' => $model->id],
                            [
                                'class' => 'btn btn-sm btn-success',
                                'style' => 'margin-left: 4px',
                                'title' => Yii::t('backend', 'Balans boshqarish'),
                                'data-pjax' => '0',
                            ]
                        );
                    },
                ],
            ],
        ],
    ]); ?>

    <?php Pjax::end(); ?>

</div>
