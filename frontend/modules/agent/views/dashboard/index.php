<?php

use backend\modules\policy\models\PolicyOrder;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\search\AgentEarningsSearch;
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
/* @var $data_chart array */
/* @var $data array */
/* @var $data_agent array */
/* @var $referral_url string */
/* @var $searchModel backend\modules\policy\models\search\PolicyOrderSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('menu_items','Report');
//$allModel = $dataProvider->getModels();
//$totalAmount = PolicyOrder::getTotalAmount($allModel);
//$totalCalculatedAmount = PolicyOrder::getCalculatedTotalAmount($allModel);
$params = Yii::$app->request->get();

$gridColumns = [
    ['class' => 'yii\grid\SerialColumn'],

    [
        'attribute' => 'id',
        'format' => 'raw',
        'visible' => (Yii::$app->user->can('administrator')),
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
        'attribute' => 'company_id',
        'format' => 'raw',
        'value' => function ($model) {
            return AgentEarningsSearch::getCompanyList()[$model['company_id']] ?? $model['company_id'];
        },
        'filter' => AgentEarningsSearch::getCompanyList(),
    ],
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
        'label' => Yii::t('policy', 'Policy Series'),
        'format' => 'raw',
        'value' => function (PolicyOrder $model) {
            $policy_number = $model->policyModel->policy_series;
            return $policy_number;
        },
    ],
    [
        'attribute' => Yii::t('policy', 'Policy Number'),
        'format' => 'raw',
        'value' => function (PolicyOrder $model) {
            $policy_number = $model->policyModel->policy_number;
            return $policy_number;
        },
    ],
    [
        'label' => Yii::t('policy','Mijoz'),
        'format' => 'raw',
        'value' => function (PolicyOrder $data) {
            $full_str = $data->policyModel->appFullName;
            return $full_str;
        },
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

    <div class="container">
        <div class="row row-gap-4">
            <div class="col-lg-12 col-md-12 col-sm-12 d-flex flex-row">
                <div class="col-lg-4 col-md-4 col-sm-8">
                    <?php
                    $form = ActiveForm::begin([
                        'id' => 'date-range-form',
                        'action' => Url::to(['index']),
                        'method' => 'GET',
                        'options' => [
                            'data-pjax' => 1 // Enable PJAX for this form
                        ],
                    ]);?>
                    <div class="row d-flex flex-row">
                        <div class="col-md-10">
                        <?php foreach ($params as $key => $value) {
                            foreach ($value as $paramKey => $paramValue) {
                                echo Html::hiddenInput($key . '[' . $paramKey . ']',  $paramValue);
                            }
                        } ?>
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
<!--                <div class="col-lg-3 col-md-3 col-sm-3">-->
<!--                    <div class="text-right">-->
<!--                        <label class="form-label has-star"><span> &nbsp;</span></label>-->
<!--                        --><?php //echo ExportMenu::widget([
//                            'dataProvider' => $dataProvider,
//                            'bsVersion' => '3.x',
//                            'asDropdown' => false,
//                            'columns' => $gridColumns,
//                            'filename' => 'report_agent',
//                            'exportConfig' => [
//                                ExportMenu::FORMAT_HTML => false,
//                                ExportMenu::FORMAT_TEXT => false,
//                                ExportMenu::FORMAT_PDF => false,
//                                ExportMenu::FORMAT_CSV => false,
//                                ExportMenu::FORMAT_EXCEL => false,
//                                ExportMenu::FORMAT_EXCEL_X => [
//                                    'label' => '<i class="fa fa-download"></i>&nbsp&nbsp&nbsp'. Yii::t('policy','Yuklab olish'),
//                                    'icon' => 'file-code-o',
//                                    'iconOptions' => ['class' => 'text-primary'],
//                                    'linkOptions' => [
//                                        'class' => 'btn btn-success',
//                                        'target' => '_blank'
//                                    ],
//                                    'alertMsg' => 'The export file will be generated for download.',
//                                    'showConfirmAlert' => false,
//                                ]
//                            ],
//                        ]); ?>
<!--                    </div>-->
<!--                </div>-->
                <div class="col-lg-5 col-md-5 col-sm-5">
                    <p> &nbsp; </p>
<!--                    <div class="flex flex-row justify-content-start align-bottom code-container">-->
<!--                        <b>--><?php //echo Yii::t('policy', "Referral havola")?><!--: </b> &nbsp;-->
<!--                        <code id="myText" class="me-5">--><?php //echo $referral_url?><!--</code> &nbsp;-->
<!--                        <button class="copy-btn" onclick="copyText()"><box-icon name='copy'></box-icon></button>-->
<!--                    </div>-->
                    <script>
                        function copyText() {
                            const text = document.getElementById("myText").textContent;
                            navigator.clipboard.writeText(text).then(function() {
                                alert("Havola nusxalandi!");
                            }, function(err) {
                                alert("Nusxalashda xatolik: " + err);
                            });
                        }
                    </script>
                  <style>
                    .code-container {
                      position: relative;
                      display: inline-block;
                    }

                    .copy-btn {
                        position: absolute;
                        top: 0;
                        right: 0;
                        background: #eee;
                        border: none;
                        cursor: pointer;
                        padding: 0;
                        font-size: 14px;
                        border-radius: 4px;
                        outline: none;
                        border: none;
                    }

                    pre {
                        background-color: #f5f5f5;
                        padding: 15px;
                        border-radius: 6px;
                        overflow-x: auto;
                    }
                    </style>

                </div>
            </div>
        </div>
        <div class="row row-gap-4">
            <div class="col-xl-7 col-md-7">
                <div class="d-flex align-items-center justify-content-center w-100 h-100 table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>№</th>
                                <th><?=Yii::t('policy','Sug\'urta turi')?></th>
                                <th><?=Yii::t('policy','Sug\'urta premyasi') ?> <?=Yii::t('policy','(so`m)') ?></th>
                                <th><?=Yii::t('policy','Daromad')?> <?=Yii::t('policy','(so`m)') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $product_list = [];?>
                        <?php $total_sold = 0;?>
                        <?php $total_agent_earning = 0;?>
                        <?php $table_index = 1;?>
                        <?php if (!empty($data_agent)):?>
                            <?php foreach ($data_agent as $key_a => $value_a):?>
                                <?php $total_sold += $value_a['total_sold'];?>
                                <?php $total_agent_earning += $value_a['total_agent_earning'];?>
                                <?php $product_list[] = $value_a['type_group'];?>
                                <tr>
                                    <td><?= ($table_index++)?></td>
                                    <td><?= PolicyOrder::getProductsListAsArrayFiltered(($value_a['type_group']))?></td>
                                    <td><?= number_format(($value_a['total_sold']), 0, '.', ' ')?></td>
                                    <td><?= number_format(($value_a['total_agent_earning']), 0, '.', ' ')?></td>
<!--                                    <td>-->
<!--                                        <div class="d-flex justify-content-end">-->
<!--                                            <a href="--><?php //= Url::to(['/policy/'.PolicyOrder::getProductsListGroup($value_a['type_group']).'/calculate']);?><!--" class="btn mt-auto btn-primary">-->
<!--                                                --><?php //= Yii::t('frontend', 'Оформить полис') ?>
<!--                                            </a>-->
<!--                                        </div>-->
<!--                                    </td>-->
                                </tr>
                            <?php endforeach;?>
                        <?php endif;?>
                        <?php $product_list_array = PolicyOrder::getProductsListAsArrayFiltered();?>
                        <?php if (!empty($product_list_array)):?>
                            <?php foreach ($product_list_array as $key_b => $value_a):?>
                                <?php if (!in_array($key_b, $product_list)):?>
                                    <tr>
                                        <td><?= ($table_index++)?></td>
                                        <td><?= PolicyOrder::getProductsListAsArrayFiltered($key_b)?></td>
                                        <td>0</td>
                                        <td>0</td>
<!--                                        <td>-->
<!--                                            <div class="d-flex justify-content-end">-->
<!--                                                <a href="--><?php //= Url::to(['/policy/'.PolicyOrder::getProductsListGroup($key_b).'/calculate']);?><!--" class="btn mt-auto btn-primary">-->
<!--                                                    --><?php //= Yii::t('frontend', 'Оформить полис') ?>
<!--                                                </a>-->
<!--                                            </div>-->
<!--                                        </td>-->
                                    </tr>
                                <?php endif;?>
                            <?php endforeach;?>
                        <?php endif;?>
                        <tr>
                            <td colspan="2">
                                <b><?= Yii::t('policy', "Summa")?>:</b>
                            </td>
                            <td><?= number_format(($total_sold), 0, '.', ' ')?></td>
                            <td><?= number_format(($total_agent_earning), 0, '.', ' ')?></td>
                            <td> </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-xl-7 col-md-7 d-none">
                <div class="d-flex align-items-center justify-content-center w-100 h-100">
                    <canvas id="stackedBarChart"></canvas>
                </div>
            </div>
            <div class="col-xl-4 d-none">
                <div class="d-flex align-items-center justify-content-center w-100 h-100">
                    <canvas id="lineChart"></canvas>
                </div>
            </div>
            <input type="hidden" id="chart_pie_label" value="<?php echo Yii::t('menu_items', "Policy")?>">
            <input type="hidden" id="chart_bar_label" value="<?php echo Yii::t('frontend', "6 oylik")?>">
            <input type="hidden" id="chart_pie_label_text" value="<?php echo Yii::t('frontend', "Sotildi")?>">
            <input type="hidden" id="chart_pie_type_label" value='<?php echo json_encode($data['pie_labels'])?>'>
            <input type="hidden" id="chart_pie_type_value" value='<?php echo json_encode($data['pie_values'])?>'>
            <input type="hidden" id="chart_bar_type_label" value='<?php echo json_encode($data['bar']['labels'])?>'>
            <input type="hidden" id="chart_bar_type_value" value='<?php echo json_encode($data['bar']['items'])?>'>
        </div>
    </div>

<!--<div class="policy-order-index fs-9">-->
<!--    <div class="table-responsive fs-9 mt-2">-->
<!--        --><?php
//        $gridColumns = array_merge($gridColumns,
//            [[
//                'label' => Yii::t('policy', 'Download Policy'),
//                'format' => 'raw',
//                'value' => function (PolicyOrder $model) {
//                    $policy_pdf_link = (!empty($model->policyModel->downloadPolicyFondUrlView)) ? $model->policyModel->downloadPolicyFondUrlView : null;
//                    return $policy_pdf_link ? Html::a(
//                        Yii::t('policy', 'Download'),
//                        $policy_pdf_link,
//                        [
//                            'class' => 'btn btn-primary btn-sm',
//                            'target' => '_blank',
//                            'data-pjax' => '0',
//                        ]
//                    ) : '';
//                },
//            ]]);
//        ?>
<!--        --><?php //= GridView::widget([
//            'dataProvider' => $dataProvider,
//            'filterModel' => $searchModel,
//            'showFooter' => false,
//            'columns' => $gridColumns,
//        ]); ?>
<!--    </div>-->
<!--</div>-->
<?php
$css = <<<CSS
    .content li {
        list-style-type: none!important;
        padding-left: 0!important;
    }
CSS;
$this->registerCss($css);

?>
