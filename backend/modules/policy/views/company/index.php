<?php

use backend\modules\policy\models\Company;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use yii\web\View;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Kampaniyalar';
$this->params['breadcrumbs'][] = $this->title;

// Toastr CSS va JS fayllarini yuklash
$this->registerCssFile('https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css');
$this->registerJsFile('https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js', ['depends' => [\yii\web\JqueryAsset::className()]]);

// Toastr sozlamalarini faqat bitta joyda belgilash
$this->registerJs("
    $(document).ready(function() {
        toastr.options = {
            'closeButton': true,
            'debug': false,
            'newestOnTop': true,
            'progressBar': true,
            'positionClass': 'toast-top-right',
            'preventDuplicates': false,
            'onclick': null,
            'showDuration': 300,
            'hideDuration': 1000,
            'timeOut': 5000,
            'extendedTimeOut': 1000,
            'showEasing': 'swing',
            'hideEasing': 'linear',
            'showMethod': 'fadeIn',
            'hideMethod': 'fadeOut'
        };
    });
", View::POS_END);
?>

    <div class="company-index">
        <div class="row">
            <div class="col-lg-12">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">
                            <i class="fa fa-building"></i> <?= Html::encode($this->title) ?>
                        </h3>
                    </div>
                    <div class="box-body">
                        <?php Pjax::begin(['id' => 'companies-pjax']); ?>

                        <?= GridView::widget([
                            'dataProvider' => $dataProvider,
                            'tableOptions' => ['class' => 'table table-striped table-bordered'],
                            'columns' => [
                                [
                                    'attribute' => 'logo',
                                    'headerOptions' => ['width' => '200'],
                                    'contentOptions' => ['class' => 'text-center'],
                                    'format' => 'raw',
                                    'value' => function ($model) {
                                        return $model->logo ?
                                            Html::img($model->logo, ['width' => '200', 'height' => 'auto', 'class' => 'img-thumbnail', 'style' => 'object-fit:contain;mix-blend-mode: multiply;border:0 !important;']) :
                                            '<span class="text-muted">No Logo</span>';
                                    },
                                ],
                                [
                                    'attribute' => 'name',
                                    'headerOptions' => ['width' => '200'],
                                    'format' => 'raw',
                                    'value' => function ($model) {
                                        return Html::tag('strong', $model->name, ['class' => 'text-primary']);
                                    },
                                ],
                                [
                                    'attribute' => 'status',
                                    'headerOptions' => ['width' => '120'],
                                    'contentOptions' => ['class' => 'text-center'],
                                    'format' => 'raw',
                                    'value' => function ($model) {
                                        $checked = $model->status == Company::STATUS_ACTIVE ? 'checked' : '';
                                        $switchClass = $model->status == Company::STATUS_ACTIVE ? 'switch-on' : 'switch-off';

                                        return Html::tag('div',
                                            Html::tag('label',
                                                Html::checkbox('status', $model->status == Company::STATUS_ACTIVE, [
                                                    'class' => 'company-status-toggle sr-only',
                                                    'data-id' => $model->id,
                                                ]) .
                                                Html::tag('span', '', [
                                                    'class' => 'switch-slider',
                                                    'data-id' => $model->id,
                                                    'data-status' => $model->status
                                                ]),
                                                ['class' => 'switch ' . $switchClass]
                                            ),
                                            ['class' => 'toggle-container']
                                        );
                                    },
                                ],
                            ],
                        ]); ?>

                        <?php Pjax::end(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
// Custom CSS, including improved toast animations
$this->registerCss("
    .company-index .box-body {
        padding: 20px;
    }
    
    .toggle-container {
        display: flex;
        justify-content: center;
        align-items: center;
    }
    
    .table > tbody > tr > td {
        vertical-align: middle;
    }
    
    .img-thumbnail {
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 2px;
    }
    
    .badge {
        font-size: 11px;
        font-weight: bold;
    }
    
    .text-primary {
        color: #3c8dbc !important;
    }
    
    .text-info {
        color: #17a2b8 !important;
    }
    
    .text-muted {
        color: #6c757d !important;
    }
    
    .box-title i {
        margin-right: 5px;
    }
    
    /* Custom Toggle Switch CSS */
    .switch {
        position: relative;
        display: inline-block;
        width: 60px;
        height: 34px;
        cursor: pointer;
    }
    
    .switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    
    .switch-slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #ccc;
        -webkit-transition: .4s;
        transition: .4s;
        border-radius: 34px;
    }
    
    .switch-slider:before {
        position: absolute;
        content: '';
        height: 26px;
        width: 26px;
        left: 4px;
        bottom: 4px;
        background-color: white;
        -webkit-transition: .4s;
        transition: .4s;
        border-radius: 50%;
    }
    
    .switch-on .switch-slider {
        background-color: #00a65a;
    }
    
    .switch-on .switch-slider:before {
        -webkit-transform: translateX(26px);
        -ms-transform: translateX(26px);
        transform: translateX(26px);
    }
    
    .switch-off .switch-slider {
        background-color: #dd4b39;
    }
    
    .switch:hover .switch-slider {
        box-shadow: 0 0 8px rgba(0,0,0,0.3);
    }
    
    .switch-slider:after {
        content: '';
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        font-size: 12px;
        font-weight: bold;
        color: white;
        z-index: 1;
    }
    
    .switch-on .switch-slider:after {
        content: 'ON';
        left: 8px;
    }
    
    .switch-off .switch-slider:after {
        content: 'OFF';
        right: 8px;
    }
    
    /* Enhanced Toast Animation CSS */
    .toast {
        transition: all 0.3s ease-in-out !important;
        opacity: 0;
        z-index: 9999 !important;
    }
    .toast.fadeIn {
        opacity: 1 !important;
    }
    .toast.fadeOut {
        opacity: 0 !important;
    }
    .toast-success {
        background-color: #28a745 !important;
        color: #fff !important;
    }
    .toast-error {
        background-color: #dc3545 !important;
        color: #fff !important;
    }
");

// JavaScript for custom toggle functionality with Pjax handling
$this->registerJs("
    $(document).ready(function() {
        // Handle toggle click
        $(document).on('click', '.switch-slider', function() {
            var slider = $(this);
            var switchElement = slider.closest('.switch');
            var companyId = slider.data('id');
            var currentStatus = slider.data('status');
            var newStatus = currentStatus == 1 ? 0 : 1;
            
            // Disable interaction during request
            switchElement.css('pointer-events', 'none');
            switchElement.css('opacity', '0.6');
            
            // Make AJAX request
            $.ajax({
                url: '" . Url::to(['company/toggle-status']) . "',
                type: 'POST',
                data: {
                    id: companyId,
                    status: newStatus,
                    '" . Yii::$app->request->csrfParam . "': '" . Yii::$app->request->csrfToken . "'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        slider.data('status', newStatus);
                        if (newStatus == 1) {
                            switchElement.removeClass('switch-off').addClass('switch-on');
                        } else {
                            switchElement.removeClass('switch-on').addClass('switch-off');
                        }
                        toastr.success(response.message || 'Status muvaffaqiyatli yangilandi');
                    } else {
                        toastr.error(response.message || 'Status yangilanmadi');
                    }
                },
                error: function(xhr, status, error) {
                    toastr.error('Ulanish xatosi. Qayta urinib ko\'ring.');
                    console.error('AJAX Error:', error);
                },
                complete: function() {
                    switchElement.css('pointer-events', 'auto');
                    switchElement.css('opacity', '1');
                    $.pjax.reload('#companies-pjax'); // Reload GridView
                }
            });
        });
    });
", View::POS_END);
?>