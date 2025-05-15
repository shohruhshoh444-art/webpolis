<?php

use backend\modules\admin\components\Helper;
use common\models\User;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
/* @var $this yii\web\View */
/* @var $searchModel backend\modules\user\models\UserSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('menu_items', 'Sotuvchlar');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="user-index">

    <p>
        <?php if (Helper::checkRoute('create'))
            echo Html::a(Yii::t('views', 'Sotuvchi qo`shish'), ['create'], ['class' => 'btn btn-success']); ?>
    </p>

    <?php Pjax::begin(); ?>
    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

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
                    $full_str = '+'.$data->phone;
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
            'created_at:datetime',
            //'updated_at',

            [
                'class' => 'yii\grid\ActionColumn',
                'template' => Helper::filterActionColumn(['view', 'update', 'delete', ]),
            ],
        ],
    ]); ?>

    <?php Pjax::end(); ?>

</div>
