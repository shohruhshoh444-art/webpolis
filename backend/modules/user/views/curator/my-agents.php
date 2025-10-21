<?php

use backend\modules\admin\components\Helper;
use common\models\User;
use kartik\export\ExportMenu;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $searchModel backend\modules\user\models\AgentSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Mening Agentlarim';
$this->params['breadcrumbs'][] = $this->title;

$isAdmin = Yii::$app->user->can('accessAdmin');
$isCurator = Yii::$app->user->can('accessCurator') && !$isAdmin;

$gridColumns = [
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
        'label' => Yii::t('backend', 'Kurator'),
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
            return $isAdmin
                ? '<span class="text-muted">' . Yii::t('backend', "Noma'lum") . '</span>'
                : '';
        },
        'visible' => $isAdmin,
        'filter' => Html::activeTextInput($searchModel, 'curator_name', [
            'class' => 'form-control',
        ]),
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
];

// ⭐ User role tekshirish
?>
<div class="my-agents-index">

    <p>
        <?php if ($isCurator): // ⭐ FAQAT kurator agent yarata oladi 
        ?>
            <?= Html::a('<i class="fa fa-plus"></i> ' . Yii::t('backend', "Agent qo'shish"), ['create-agent'], ['class' => 'btn btn-success']) ?>
        <?php endif; ?>
    </p>

    <?= ExportMenu::widget([
        'dataProvider' => $dataProvider,
        'columns' => $gridColumns,
        'bsVersion' => '3.x',
        'asDropdown' => false,
        'filename' => 'agent-performance-report',
        'exportConfig' => [
            ExportMenu::FORMAT_EXCEL => false,
            ExportMenu::FORMAT_HTML => false,
            ExportMenu::FORMAT_TEXT => false,
            ExportMenu::FORMAT_PDF => false,
            ExportMenu::FORMAT_CSV => false,
            ExportMenu::FORMAT_EXCEL_X => [
                'label' => '<i class="fa fa-download"></i>&nbsp&nbsp&nbsp' . Yii::t('policy', 'Yuklab olish'),
                'icon' => 'file-code-o',
                'iconOptions' => ['class' => 'text-primary'],
                'linkOptions' => [
                    'class' => 'btn btn-success',
                    'target' => '_blank'
                ],
                'alertMsg' => 'The CSV export file will be generated for download.',
                'showConfirmAlert' => false,
            ]
        ]
    ]); ?>


    <?php Pjax::begin(); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => $gridColumns,
    ]); ?>

    <?php Pjax::end(); ?>

</div>
