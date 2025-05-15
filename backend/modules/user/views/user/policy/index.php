<?php

use backend\modules\policy\models\PolicyOrder;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\search\PolicyOrderSearch;
use common\models\User;
use kartik\daterange\DateRangePicker;
use kartik\export\ExportMenu;
use kartik\form\ActiveForm;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use yii\jui\DatePicker;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $searchModel backend\modules\policy\models\search\PolicyOrderSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
$allModel = $dataProvider->getModels();
//$totalAmount = PolicyOrder::getTotalAmount($allModel);
//$totalCalculatedAmount = PolicyOrder::getCalculatedTotalAmount($allModel);
$gridColumns = [
    ['class' => 'yii\grid\SerialColumn'],

    [
        'attribute' => 'id',
        'format' => 'raw',
        'footer' => 'Total',
        'visible' => (Yii::$app->user->can('administrator')),
    ],
//    [
////        'attribute' => 'user_id',
//        'label' => 'Username',
//        'format' => 'raw',
//        'footer' => 'Total',
////        'filter' => Html::activeDropDownList($searchModel, 'user_id', User::getActiveUsersAsArray(), ['class' => 'form-control', 'prompt' => '']),
//        'value' => function (PolicyOrder $model) {
//            return $model->user->username;
//        }
//    ],
    [
        'attribute' => 'user_id',
        'value' => function (PolicyOrder $model) {
            return $model->user->getFullName();
        },
        'format' => 'raw',
        'filter' => false,
    ],
    [
        'attribute' => 'revision_id',
        'format' => 'raw',
        'visible' => (Yii::$app->user->can('administrator')),
    ],
    [
        'attribute' => 'revision_model',
        'format' => 'raw',
        'value' => function (PolicyOrder $model) {
            return $model->getProductName();
        },
        'visible' => (Yii::$app->user->can('administrator')),
    ],
    //'first_name',
    //'last_name',
    //'phone',
    [
        'attribute' => 'type',
        'format' => 'raw',
        'filter' => Html::activeDropDownList($searchModel,'type',PolicyOrder::getProductsListAsArray(),['class' => 'form-control', 'prompt' => '']),
        'value' => function (PolicyOrder $model) {
            $items = PolicyOrder::getProductsListAsArray();
            return isset($items[$model->type]) ? $items[$model->type] : '';
        }
    ],
    [
        'attribute' => 'total_amount',
        'format' => 'decimal',
//        'footer' => number_format($totalAmount,0,'.',' '),
    ],
    'agent_percent',
    [
        'label' => Yii::t('policy','Calculated Amount'),
        'format' => 'decimal',
        'value' => function (PolicyOrder $model) {
            return $model->total_amount * $model->agent_percent / 100;
        },
//        'footer' => number_format($totalCalculatedAmount,0,'.',' '), // Display total salary in the footer
//        'footerOptions' => ['style' => 'font-weight:bold'],
    ],
    //'payment_type',
//    'payment_status',
    //'status',
    //'comment:ntext',
    [
        'attribute' => 'created_at',
        'format' => 'datetime',
        'filter' => DatePicker::widget([
            'model' => $searchModel,
            'attribute' => 'created_at',
            'dateFormat' => 'php:Y-m-d',
            'clientOptions' => ['class' => 'form-control'],
            'options' => ['class' => 'form-control'],
        ]),
    ],
    //'updated_at',

];
?>
<div class="policy-order-index fs-9 mt-4">
        <div class="row">
            <div class="col-lg-12 col-md-12 col-sm-12 d-flex flex-row">
                <div class="col-lg-8 col-md-8 col-sm-8">
                    <?php
                    $form = ActiveForm::begin([
                        'id' => 'date-range-form',
//                        'action' => Url::to(['view']),
                        'method' => 'GET',
                        'options' => [
                            'data-pjax' => 1 // Enable PJAX for this form
                        ],
                    ]);?>
                    <div class="row d-flex flex-row">
                        <div class="col-md-4">
                            <?php
                            // DateRangePicker with ActiveForm and model. Check the `required` model validation for
                            // the attribute. This also features configuration of Bootstrap input group addon.
                            echo $form->field($searchModel, 'dateRange', [
                                'addon'=>['prepend'=>['content'=>'<i class="fas fa-calendar-alt"></i>']],
                                'options'=>['class'=>'drp-container mb-2']
                            ])->widget(DateRangePicker::class, [
                                'convertFormat' => true,
                                'pluginOptions' => [
                                    'locale' => [
                                        'format' => 'd.m.Y',
                                        'separator' => ' dan ',
                                    ],
                                    'opens' => 'left',
                                ],
                                'pluginEvents' => [
                                    "apply.daterangepicker" => "function(ev, picker) {
                                $('#date-range-form').submit();
                            }",
                                    "cancel.daterangepicker" => "function() {
                                        $('#policyordersearch-daterange').val('');
                                        $('#date-range-form').trigger('submit');
                                    }",
                                ],
                            ])->label(Yii::t('app','Davr'));
                            ?>
                        </div>
                    </div>
                    <?php  ActiveForm::end(); ?>
                </div>
                <div class="col-lg-4 col-md-4 col-sm-4">
                    <?php if (count($allModel) > 0): ?>
                        <div class="text-right">
                        <label class="form-label has-star">
                        </label>
                        <?php echo ExportMenu::widget([
                            'dataProvider' => $dataProvider,
                            'bsVersion' => '3.x',
                            'asDropdown' => false,
                            'columns' => $gridColumns,
                            'filename' => 'report',
                            'exportConfig' => [
                                ExportMenu::FORMAT_EXCEL => false,
                                ExportMenu::FORMAT_HTML => false,
                                ExportMenu::FORMAT_TEXT => false,
                                ExportMenu::FORMAT_PDF => false,
                                ExportMenu::FORMAT_CSV => false,
                                ExportMenu::FORMAT_EXCEL_X => [
                                    'label' => '<i class="fa fa-download"></i>&nbsp&nbsp&nbsp'. Yii::t('policy','Yuklab olish'),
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
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div>
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'showFooter' => false,
                'columns' => $gridColumns,
            ]); ?>
        </div>
</div>
<?php
$css = <<<CSS
    .content li {
        list-style-type: none!important;
        padding-left: 0!important;
    }
CSS;
$this->registerCss($css);

?>