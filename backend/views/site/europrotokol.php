<?php

use backend\models\review\Contact;
use backend\models\review\Subscribe;
use yii\widgets\Pjax;
use yii\grid\GridView;
use kartik\select2\Select2;
use backend\widgets\PageSize;
use backend\models\comment\Comments;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\comment\CommentsSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('views', 'Yevroprotokol');
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="comments box box-default">
    <div class="box-body">
        <?php Pjax::begin(['id' => 'pjax_comment']); ?>
        <?= PageSize::widget() ?>
        <div class="table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'filterSelector' => 'select[name="per_page"]',
                'columns' => [
                    ['class' => 'yii\grid\SerialColumn'],

                    [
                        'attribute' => 'id',
                        'options' => ['width' => '70'],
                    ],
                    'full_name',
                    [
                        'attribute' => 'phone',
                        'format' => 'raw',
                        'value' => function (Contact $data) {
                            $full_str = '+'.$data->phone;
                            return mask_to_phone_format($full_str);
                        },
                    ],
//                'email',
//                'subject',
                    'message',
                    [
                        'attribute' => 'created_at',
//                    'format' => 'datetime',
                        'options' => ['width' => '100'],
                        'filter' => false,
                    ],
                    [
                        'format' => 'raw',
                        'options' => ['width' => '100'],
                        'value' => function (Contact $data) {
                            $a = \yii\helpers\Html::a('Send telegram', ['site/contact-tg', 'id'=>$data->id]);
                            return $a;
                        },
                        'visible' => Yii::$app->user->can('administrator'),
                    ]

                ],
            ]); ?>
        </div>
        <?php Pjax::end(); ?>
    </div>
</div>
