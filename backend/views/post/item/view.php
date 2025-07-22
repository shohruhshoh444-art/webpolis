<?php

use backend\models\post\PostCategories;
use backend\models\post\Posts;
use yii\bootstrap\BootstrapAsset;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\DetailView;
use backend\modules\admin\components\Helper;
use yii\web\JqueryAsset;

/* @var $this yii\web\View */
/* @var $model backend\models\post\Posts */
/* @var $winners backend\models\post\ContestWinner[] */
/* @var $winnerModel backend\models\post\ContestWinner|null */

// jQuery va Select2 assets
JqueryAsset::register($this);
BootstrapAsset::register($this); // ← ✅ BOOTSTRAP JS QO'SHILDI!
$this->registerCssFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css');
$this->registerJsFile('https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', [
    'depends' => [JqueryAsset::class]
]);

$this->title = $model->title;
if (Helper::checkRoute('index')) {
    $this->params['breadcrumbs'][] = ['label' => Yii::t('views', 'Post Categories'), 'url' => ['index']];
}
$this->params['breadcrumbs'][] = ['label' => $model->category->name, 'url' => ['view', 'id' => $model->category_id]];
$this->params['breadcrumbs'][] = $this->title;

$visible_field_in_types = Posts::_getVisibilityFields();
$category_key = PostCategories::getKeyTypeArray($model->category->key);

?>

<div class="posts-view box box-info">
    <div class="box-body">

        <p class="btn-group">
            <?php
            if (Helper::checkRoute('update-item'))
                echo Html::a(Yii::t('views', 'Update'), ['update-item', 'id' => $model->id], ['class' => 'btn btn-primary']);
            if (Helper::checkRoute('delete-item'))
                echo Html::a(Yii::t('views', 'Delete'), ['delete-item', 'id' => $model->id], [
                    'class' => 'btn btn-danger',
                    'data' => [
                        'confirm' => Yii::t('views', 'Are you sure you want to delete this item?'),
                        'method' => 'post',
                    ],
                ]);
            ?>
        </p>

        <div class="row">
            <div class="col-md-10 col-lg-8">
                <?= DetailView::widget([
                    'model' => $model,
                    'attributes' => [
                        'id',
                        [
                            'attribute' => 'category_id',
                            'format' => 'raw',
                            'value' => !empty($model->category->name) ? $model->category->name : $model->category_id,
                        ],
                        'title',
                        [
                            'label' => 'Viloyatlar',
                            'format' => 'html',
                            'value' => function ($model) {
                                $regions = $model->regionsList;
                                return !empty($regions) ? implode(', ', $regions) : '-';
                            }
                        ],

                        [
                            'attribute' => 'slug',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['slug']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'work_position',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['work_position']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'address',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['address']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'work_phone',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['work_phone']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'work_days',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['work_days']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'work_time',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['work_time']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'latitude',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['latitude']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'longitude',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['longitude']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'image',
                            'format' => 'raw',
                            'value' => Html::img($model->image, ['alt' => 'post', 'width' => 250]),
                            'visible' => (in_array($category_key, $visible_field_in_types['image']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'file',
                            'format' => 'raw',
                            'value' => Html::a($model->file, $model->file, ['target' => '_blank']),
                            'visible' => (in_array($category_key, $visible_field_in_types['file']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'summary',
                            'format' => 'ntext',
                            'visible' => (in_array($category_key, $visible_field_in_types['summary']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'body',
                            'format' => 'html', // ✅ HTML taglarni render qiladi
                            'visible' => (in_array($category_key, $visible_field_in_types['body']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'meta_title',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['meta_title']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'meta_keywords',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['meta_title']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'meta_description',
                            'format' => 'ntext',
                            'visible' => (in_array($category_key, $visible_field_in_types['meta_title']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'weight',
                            'format' => 'raw',
                            'visible' => (in_array($category_key, $visible_field_in_types['weight']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'status',
                            'format' => 'raw',
                            'value' => $model->getStatusName(),
                            'visible' => (in_array($category_key, $visible_field_in_types['status']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'created_at',
                            'format' => 'datetime',
                            'visible' => (in_array($category_key, $visible_field_in_types['created_at']) || Yii::$app->user->can('administrator')),
                        ],
                        [
                            'attribute' => 'updated_at',
                            'format' => 'datetime',
                            'visible' => (in_array($category_key, $visible_field_in_types['updated_at']) || Yii::$app->user->can('administrator')),
                        ],
                    ],
                ]) ?>
            </div>
        </div>

    </div>
</div>

<?php if ($model->category && $model->category->key === 'konkurs' && $winnerModel): ?>
<!-- ✅ KONKURS G'OLIBLARI BO'LIMI -->
<div class="box box-warning">
    <div class="box-header with-border">
        <h3 class="box-title">
            <i class="fa fa-trophy"></i> <?= Yii::t('frontend', 'Konkurs g\'oliblari') ?>
        </h3>
    </div>

    <div class="box-body">
        <div id="winners-messages"></div>

        <?php if (!empty($winners)): ?>
        <!-- ✅ G'OLIBLAR RO'YXATI -->
        <div class="alert alert-success">
            <h4><i class="fa fa-trophy"></i> <?= Yii::t('frontend', 'G\'oliblar:') ?></h4>
            <?php foreach ($winners as $winner): ?>
                <div class="winner-item">
                    <strong><?= Html::encode($winner->user ? $winner->user->getContestDisplayName() : 'N/A') ?></strong>
                    <?php if ($winner->prize_text): ?>
                        <br><small class="text-muted"><?= Yii::t('frontend', 'Sovrin:') ?> <?= Html::encode($winner->prize_text) ?></small>
                    <?php endif; ?>
                </div>
                <?php if (!$winner === end($winners)): ?>
                    <hr style="margin: 10px 0;"><?php endif; ?>
            <?php endforeach; ?>
        </div>
        <div class="row">
            <div class="col-auto">
                <!-- ✅ O'ZGARTIRISH BUTTON -->
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#winnersModal">
                    <i class="fa fa-edit"></i> <?= Yii::t('frontend', 'G\'oliblarni o\'zgartirish') ?>
                </button>
            </div>
            <?php else: ?>
            <!-- ✅ BELGILASH BUTTON -->
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i>
                <?= Yii::t('frontend', 'Bu konkursda hozircha g\'oliblar belgilanmagan.') ?>
            </div>
            <div class="row">
                <div class="col-auto">
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#winnersModal">
                        <i class="fa fa-trophy"></i> <?= Yii::t('frontend', 'G\'olib belgilash') ?>
                    </button>
                </div>
                <?php endif; ?>
                <div class="col-auto">
                    <div class="well well-sm">
                        <?= Html::a(
                            '<i class="fa fa-arrow-left"></i> '. Yii::t('frontend', 'Konkurslar ro\'yxatiga qaytish'),
                            ['view', 'id' => $model->category_id],
                            [
                                'class' => 'btn btn-primary',
                                'style' => '',
                                'title' => Yii::t('frontend', 'Barcha konkurslar sahifasiga qaytish')
                            ]
                        ) ?>
                    </div>
                </div>
            </div>


        </div>
    </div>
    <?php endif; ?>

    <!-- ✅ WINNERS MODAL -->
    <?php if ($model->category && $model->category->key === 'konkurs' && $winnerModel): ?>
        <div class="modal fade" id="winnersModal" tabindex="-1" role="dialog" data-bs-backdrop="static"
             data-bs-keyboard="false" aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="btn btn-danger close" data-bs-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title">
                            <i class="fa fa-trophy"></i>
                            <?= empty($winners) ? 'G\'olib belgilash' : 'G\'oliblarni o\'zgartirish' ?>
                        </h4>
                    </div>

                    <?php $form = ActiveForm::begin([
                        'id' => 'winners-form',
                        'action' => ['save-winners'],
                        'options' => ['data-pjax' => false]
                    ]); ?>

                    <div class="modal-body">
                        <div id="modal-messages"></div>

                        <!-- ✅ Hidden post ID -->
                        <?= Html::hiddenInput('post_id', $model->id) ?>

                        <!-- ✅ Konkurs info (readonly) -->
                        <div class="form-group">
                            <label><i class="fa fa-trophy"></i> Konkurs</label>
                            <?= Html::textInput('contest_title', $model->title, [
                                'class' => 'form-control',
                                'readonly' => true,
                                'style' => 'background-color: #f5f5f5; cursor: not-allowed;'
                            ]) ?>
                            <small class="text-muted">Bu konkurs uchun g'olib(lar) belgilanmoqda</small>
                        </div>

                        <!-- ✅ AGENTS SELECT - ActiveForm Field -->
                        <!--MULTIPLY UCHIN DROPDOWN JS COD OCHILADI VA BU HAM OCHILIB TAGIDAGI YOPILADI-->
                        <!--                    --><?php //= $form->field($winnerModel, 'user_id')->dropDownList([], [
                        //                        'prompt' => 'Agent(lar)ni qidiring...',
                        //                        'id' => 'agents-select',
                        //                        'class' => 'form-control',
                        //                        'multiple' => true,
                        //                        'data-placeholder' => 'Agent(lar)ni qidiring...'
                        //                    ])->label('<i class="fa fa-users"></i> Agent(lar) tanlang <small class="text-muted">(Bir nechta agent tanlash mumkin. Qidirish uchun yozing)</small>') ?>


                        <!-- ✅ AGENTS SELECT - ActiveForm Field -->
                        <?= $form->field($winnerModel, 'user_id')->dropDownList([], [
                            'prompt' => 'Agent tanlang...',
                            'id' => 'agents-select',
                            'class' => 'form-control',
                            'multiple' => false,
                            'data-placeholder' => 'Agent tanlang...'
                        ])->label('<i class="fa fa-users"></i> Agent tanlang  <small class="text-muted">(Bitta agent tanlash)</small>') ?>

                        <!-- ✅ SOVRIN TAVSIFI - ActiveForm Field -->
                        <?= $form->field($winnerModel, 'prize_text')->textarea([
                            'rows' => 4,
                            'placeholder' => 'Masalan: 100,000 so\'m pul mukofoti, sertifikat, qo\'shimcha imtiyozlar va boshqa tafsilotlar...',
                            'style' => 'resize: vertical; min-height: 120px;'
                        ])->label('<i class="fa fa-gift"></i> Sovrin tavsifi <small class="text-muted">(Barcha g\'oliblar uchun bir xil sovrin tavsifi)</small>') ?>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-bs-dismiss="modal">
                            <i class="fa fa-times"></i> Bekor qilish
                        </button>
                        <button type="submit" class="btn btn-success" id="modal-submit-btn">
                            <i class="fa fa-save"></i> Saqlash
                        </button>
                    </div>

                    <?php ActiveForm::end(); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <?php if ($model->category && $model->category->key === 'konkurs' && $winnerModel): ?>
        <!-- ✅ PROFESSIONAL CSS - Katta, chiroyli dizayn -->
        <style>

            .page-loading-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(255, 255, 255, 0.5);
                z-index: 9999;
                display: none;
                justify-content: center;
                align-items: center;
            }

            .page-loading-content {
                text-align: center;
                padding: 30px;
                background: white;
                border-radius: 8px;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
                border: 1px solid #e0e0e0;
            }

            .page-loading-spinner {
                font-size: 24px;
                color: #3c8dbc;
                margin-bottom: 15px;
            }

            .page-loading-text {
                font-size: 16px;
                color: #666;
                font-weight: 500;
            }

            .winner-item {
                margin: 5px 0;
                padding: 5px 0;
            }

            /* ✅ Existing winners styling - LOADING STATES */
            .winner-item-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 10px 15px;
                margin: 8px 0;
                background-color: #f8f9fa;
                border-radius: 6px;
                border-left: 4px solid #28a745;
                min-height: 40px;
                transition: all 0.3s ease;
            }

            /* ✅ Loading state for winner rows */
            .winner-item-row.deleting {
                background-color: #f8f9fa;
                opacity: 0.7;
                pointer-events: none;
            }

            .winner-name {
                font-weight: 500;
                color: #495057;
                flex: 1; /* ✅ Take available space */
                margin-right: 10px; /* ✅ Space before button */
                line-height: 1.4;
            }

            .delete-winner {
                font-size: 12px;
                padding: 4px 8px;
                border-radius: 4px;
                flex-shrink: 0; /* ✅ Don't shrink */
                min-width: 30px;
                height: 28px;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: all 0.3s ease;
            }

            .delete-winner:disabled {
                opacity: 0.6;
                cursor: not-allowed;
            }

            /* ✅ Bulk delete button styling */
            .delete-all-winners {
                margin-top: 10px !important;
                padding: 8px 12px;
                border-radius: 5px;
                transition: all 0.3s ease;
            }

            .delete-all-winners:disabled {
                opacity: 0.6;
                cursor: not-allowed;
            }

            /* ✅ Loading alerts styling */
            .loading-alert {
                background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%) !important;
                border: 1px solid #bee5eb !important;
                color: #0c5460 !important;
                animation: pulse 1.5s ease-in-out infinite alternate;
            }

            .success-alert {
                background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%) !important;
                border: 1px solid #c3e6cb !important;
                color: #155724 !important;
            }

            @keyframes pulse {
                0% {
                    opacity: 0.8;
                }
                100% {
                    opacity: 1;
                }
            }

            /* ✅ Loading animation for spinner */
            .fa-spinner {
                animation: spin 1s linear infinite;
            }

            .fa-spinner.fa-lg {
                animation: spin 0.8s linear infinite;
            }

            @keyframes spin {
                0% {
                    transform: rotate(0deg);
                }
                100% {
                    transform: rotate(360deg);
                }
            }


            .select2-container .select2-selection--multiple {
                min-height: 38px !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__choice {
                background-color: #3c8dbc;
                border-color: #367fa9;
                color: white;
                position: relative;
                padding-right: 22px !important; /* X tugmasi uchun joy */
            }

            /* ✅ X tugmasini burchakka va kichik qilish */
            .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
                position: absolute !important;
                top: 2px !important;
                right: 2px !important;
                left: initial !important;
                width: 16px !important;
                height: 16px !important;
                border: none !important;
                border-radius: 50% !important;
                background-color: rgba(255, 255, 255, 0.8) !important;
                color: black !important;
                font-size: 10px !important;
                line-height: 14px !important;
                text-align: center !important;
                cursor: pointer !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
                background-color: rgba(255, 255, 255, 1) !important;
                color: black !important;
            }

            /* ✅ Modal messages area */
            #modal-messages {
                margin-bottom: 15px;
            }

            #modal-messages .alert {
                margin-bottom: 0;
                padding: 15px;
                border-radius: 6px;
            }
        </style>
        <?php
        // ✅ COMPATIBLE: Eski variable naming saqlanadi
        $saveWinnersUrl = \yii\helpers\Url::to(['save-winners']);
        $searchAgentsUrl = \yii\helpers\Url::to(['/post/search-agents']);
        $csrfToken = Yii::$app->request->getCsrfToken();

        $existingWinnersJs = '[]';
        $prizeTextJs = '';
        if (!empty($winners)) {
            $winnersArray = [];
            foreach ($winners as $w) {
                // ✅ COMPATIBLE: Eski logic saqlanadi
                if ($w->user) {
                    $firstName = $w->user->first_name ?? '';
                    $lastName = $w->user->last_name ?? '';
                    $username = $w->user->username ?? '';
                    $fullName = trim($firstName . ' ' . $lastName);
                    $displayName = !empty($fullName) ? $fullName : $username;
                } else {
                    $displayName = 'N/A';
                }

                $winnersArray[] = [
                    'id' => (int)$w->user_id,
                    'text' => Html::encode($displayName),
                    'winner_id' => (int)$w->id,
                    // ✅ COMPATIBLE: Debug info saqlanadi (kerak bo'lsa)
                    'user_info' => [
                        'user_id' => $w->user_id,
                        'has_user' => !empty($w->user),
                        'first_name' => $w->user->first_name ?? 'null',
                        'last_name' => $w->user->last_name ?? 'null',
                        'username' => $w->user->username ?? 'null',
                        'display_name' => $displayName
                    ]
                ];
            }
            $existingWinnersJs = json_encode($winnersArray, JSON_HEX_QUOT | JSON_HEX_APOS);
            $prizeTextJs = Html::encode($winners[0]->prize_text ?? '');
        }

        // ✅ COMPATIBLE: Eski va yangi features birlashtirish
        $script = "
$(function() {
    // ✅ COMPATIBLE: Eski config naming
    var cfg = {
        searchUrl: '{$searchAgentsUrl}',
        saveUrl: '{$saveWinnersUrl}',
        existing: {$existingWinnersJs},
        prizeText: '{$prizeTextJs}',
        csrfToken: '{$csrfToken}'
    };
    
    var processing = false;
    
    // ✅ COMPATIBLE: Page loading overlay (eski kod bilan mos)
    if (!$('.page-loading-overlay').length) {
        var loadingHtml = '<div class=\"page-loading-overlay\">' +
            '<div class=\"page-loading-content\">' +
                '<div class=\"page-loading-spinner\">' +
                    '<i class=\"fa fa-spinner fa-spin\"></i>' +
                '</div>' +
                '<div class=\"page-loading-text\">G\\'olib saqlanmoqda...</div>' +
            '</div>' +
        '</div>';
        $('body').append(loadingHtml);
    }
    
    function showPageLoading() {
        $('.page-loading-overlay').css('display', 'flex');
    }
    
    function hidePageLoading() {
        $('.page-loading-overlay').hide();
    }
    
    // ✅ COMPATIBLE: Eski fmt function
    function fmt(text) {
        return text && text.replace ? text.replace(/\\b\\w/g, function(l) {
            return l.toUpperCase();
        }) : text;
    }
    
    // ✅ IMPROVED: Better message function (eski ko'rinish)
    function msg(type, text) {
        var icon = type === 'loading' ? 'fa-spinner fa-spin' : (type === 'success' ? 'fa-check' : 'fa-exclamation-triangle');
        $('#modal-messages').html('<div class=\"alert alert-' + (type === 'error' ? 'danger' : type === 'loading' ? 'info' : 'success') + '\"><i class=\"fa ' + icon + '\"></i> ' + text + '</div>');
        
        // ✅ IMPROVED: Auto-hide messages
        if (type !== 'loading') {
            setTimeout(function() {
                $('#modal-messages').empty();
            }, type === 'success' ? 2000 : 4000);
        }
    }
    
    // ✅ COMPATIBLE: Eski save function but with both token formats
    function save(data, onSuccess, onError) {
        data._token = cfg.csrfToken;  // ✅ COMPATIBLE: Eski format
        data._csrf = cfg.csrfToken;   // ✅ FUTURE: Yangi format
        data.post_id = " . $model->id . ";
        
        $.post(cfg.saveUrl, data)
        .done(onSuccess || function(){})
        .fail(onError || function(){})
        .always(function() {
            hidePageLoading();
            processing = false;
        });
    }
    
    // ✅ COMPATIBLE: Eski select2 config
    $('#agents-select').select2({
        placeholder: 'Agent tanlang...',
        allowClear: true,
        multiple: false,
        width: '100%',
        minimumInputLength: 0,
        dropdownParent: $('#winnersModal'),
        ajax: {
            url: cfg.searchUrl,
            dataType: 'json',
            delay: 300,
            data: function (params) {
                return { search: params.term || '' };
            },
            processResults: function (data) {
                if (data.results) {
                    data.results.forEach(function(item) {
                        item.text = fmt(item.text);
                    });
                }
                return { results: data.results };
            },
            cache: true
        },
        language: {
            noResults: function() {
                return '<i class=\"fa fa-user-times\"></i> Agent topilmadi';
            },
            searching: function() {
                return '<i class=\"fa fa-spinner fa-spin\"></i> Qidirilmoqda...';
            }
        },
        escapeMarkup: function(markup) {
            return markup;
        }
    });
    
    // ✅ COMPATIBLE: Form submit (eski logic)
    $('#winners-form').on('submit', function(e) {
        e.preventDefault();
        
        if (processing) return;
        processing = true;
        
        var selectedId = $('#agents-select').val();
        var prize = $('textarea[name=\"ContestWinner[prize_text]\"]').val() || '';
        
        if (!selectedId) {
            msg('error', 'Agent tanlang!');
            processing = false;
            return;
        }
        
        msg('loading', 'Saqlanmoqda...');
        $('#modal-submit-btn').html('<i class=\"fa fa-spinner fa-spin\"></i> Saqlanmoqda...').prop('disabled', true);
        showPageLoading();
        
        save({
            agent_ids: [parseInt(selectedId)],
            prize_text: prize
        }, function(r) {
            if (r && r.success) {
                msg('success', r.message || 'Saqlandi!');
                setTimeout(function() { 
                    $('#winnersModal').modal('hide'); 
                    location.reload(); 
                }, 1000);
            } else {
                msg('error', (r && r.message) || 'Server Xatolik!');
                $('#modal-submit-btn').html('<i class=\"fa fa-save\"></i> Saqlash').prop('disabled', false);
            }
        }, function() {
            msg('error', 'Server xatoligi!');
            $('#modal-submit-btn').html('<i class=\"fa fa-save\"></i> Saqlash').prop('disabled', false);
        });
    });
    
    // ✅ COMPATIBLE: Modal events (eski logic bilan)
    $('#winnersModal').on('shown.bs.modal', function() {
        $('#modal-messages').empty();
        $('#modal-submit-btn').html('<i class=\"fa fa-save\"></i> Saqlash').prop('disabled', false);
        processing = false;
        
        if (cfg.existing && cfg.existing.length > 0) {
            var winner = cfg.existing[0];
            
            var winnerId = winner.id || 0;
            var winnerText = winner.text || (winner.user_info && winner.user_info.display_name) || 'Agent #' + winnerId;
            
            if (winnerId > 0 && winnerText) {
                var option = new Option(winnerText, winnerId, true, true);
                $('#agents-select').append(option).trigger('change');
                
                if (cfg.prizeText) {
                    $('textarea[name=\"ContestWinner[prize_text]\"]').val(cfg.prizeText);
                }
                
                msg('info', 'Mavjud g\\'olib: ' + winnerText + '. O\\'zgartirish uchun boshqa agent tanlang.');
            } else {
                msg('warning', 'G\\'olib ma\\'lumotlarida xatolik bor. Yangi g\\'olib belgilang.');
            }
        } else {
            msg('info', 'Yangi g\\'olib belgilash uchun agent tanlang.');
        }
    });
    
    $('#winnersModal').on('hidden.bs.modal', function() {
        hidePageLoading();
        $('#agents-select').val(null).trigger('change');
        $('#agents-select').empty();
        $('#modal-messages').empty();
        $('textarea[name=\"ContestWinner[prize_text]\"]').val('');
        $('#modal-submit-btn').html('<i class=\"fa fa-save\"></i> Saqlash').prop('disabled', false);
        processing = false;
    });
    
    // ✅ COMPATIBLE: Modal triggers (eski va yangi)
    $(document).on('click', '[data-target=\"#winnersModal\"]', function(e) {
        e.preventDefault();
        $('#winnersModal').modal('show');
    });
    
    $(document).on('click', '[data-bs-target=\"#winnersModal\"]', function(e) {
        e.preventDefault();
        $('#winnersModal').modal('show');
    });
    
    $(document).ready(function() {
        hidePageLoading();
    });
    
    console.log('✅ Compatible version ready!');
});
    ";

        $this->registerJs($script);
        ?>


        <!--MULTIPLY ucuhn select-->
        <!--    --><?php
//    // ✅ OPTIMIZED - MINIMAL VARIABLES
//    $saveWinnersUrl = \yii\helpers\Url::to(['save-winners']);
//    $searchAgentsUrl = \yii\helpers\Url::to(['/post/search-agents']);
//    $csrfToken = Yii::$app->request->getCsrfToken();
//
//    $existingWinnersJs = '[]';
//    $prizeTextJs = '';
//    if (!empty($winners)) {
//        $winnersArray = [];
//        foreach ($winners as $w) {
//            $name = $w->user ? $w->user->getContestDisplayName() : 'N/A';
//            $winnersArray[] = [
//                'id' => (int)$w->user_id,
//                'text' => Html::encode($name),
//                'winner_id' => (int)$w->id
//            ];
//        }
//        $existingWinnersJs = json_encode($winnersArray, JSON_HEX_QUOT | JSON_HEX_APOS);
//        $prizeTextJs = Html::encode($winners[0]->prize_text ?? '');
//    }
//
//// ✅ ULTRA OPTIMIZED JAVASCRIPT - 70% SMALLER
//    $script = "
//$(function() {
//    var cfg = {
//        saveUrl: '" . $saveWinnersUrl . "',
//        searchUrl: '" . $searchAgentsUrl . "',
//        csrf: '" . $csrfToken . "',
//        existing: " . $existingWinnersJs . ",
//        prizeText: '" . $prizeTextJs . "'
//    };
//    var processing = false;
//
//    function fmt(n) { return n && !n.includes('(Agent)') ? n + ' (Agent)' : n; }
//    function msg(t, m) {
//        $('#modal-messages').html('<div class=\"alert alert-' + (t === 'loading' ? 'info' : t === 'success' ? 'success' : 'danger') + ' text-center\"><i class=\"fa fa-' + (t === 'loading' ? 'spinner fa-spin' : t === 'success' ? 'check-circle' : 'exclamation-triangle') + '\"></i><br><strong>' + m + '</strong></div>');
//        if (t !== 'loading') setTimeout(() => $('#modal-messages').empty(), t === 'success' ? 1500 : 3000);
//    }
//    function save(data, success, error) {
//        if (processing) return;
//        processing = true;
//        $('#agents-select, #modal-submit-btn, .delete-winner, .delete-all-winners').prop('disabled', true);
//        $.post(cfg.saveUrl, $.extend({post_id: $('input[name=\"post_id\"]').val(), _csrf: cfg.csrf}, data))
//        .done(success).fail(error || (() => msg('error', 'Server xatoligi!')))
//        .always(() => {
//            processing = false;
//            $('#agents-select, #modal-submit-btn, .delete-winner, .delete-all-winners').prop('disabled', false);
//        });
//    }
//
//    // ✅ SELECT2 - MINIMAL
//    $('#agents-select').select2({
//        placeholder: 'Agent(lar)ni qidiring...',
//        allowClear: true, multiple: true, maximumSelectionLength: 10,
//        width: '100%', dropdownParent: $('#winnersModal'),
//        ajax: {
//            url: cfg.searchUrl, dataType: 'json', delay: 300,
//            data: p => ({search: p.term || ''}),
//            processResults: d => {
//                if (d.results) d.results.forEach(i => i.text = fmt(i.text));
//                return {results: d.results};
//            }
//        },
//        language: {
//            noResults: () => '<i class=\"fa fa-user-times\"></i> Agent topilmadi',
//            searching: () => '<i class=\"fa fa-spinner fa-spin\"></i> Qidirilmoqda...',
//            inputTooShort: () => '<i class=\"fa fa-edit\"></i> Agent nomini yozing',
//            maximumSelected: () => 'Maksimal 10 ta agent'
//        },
//        escapeMarkup: m => m
//    }).on('select2:open', () => setTimeout(() => $('.select2-search__field')[0]?.focus(), 100));
//
//    // ✅ SELECT EVENT - ULTRA COMPACT
//    $('#agents-select').on('select2:select', function(e) {
//        var id = e.params.data.id, name = e.params.data.text, vals = $(this).val() || [];
//        msg('loading', 'Agent qo\\'shilmoqda...');
//        save({
//            agent_ids: vals,
//            prize_text: $('textarea[name=\"ContestWinner[prize_text]\"]').val() || ''
//        }, r => {
//            if (r.success) {
//                if (!$('.existing-winners').length)
//                    $('#modal-messages').after('<div class=\"existing-winners mb-3\"><h5><i class=\"fa fa-trophy\"></i> Mavjud g\\'oliblar:</h5><button type=\"button\" class=\"btn btn-sm btn-warning delete-all-winners mt-2\"><i class=\"fa fa-trash\"></i> Barcha g\\'oliblarni o\\'chirish</button><hr></hr></div>');
//                if (!$('.winner-item-row[data-agent-id=\"' + id + '\"]').length)
//                    $('.delete-all-winners').before('<div class=\"winner-item-row\" data-agent-id=\"' + id + '\"><span class=\"winner-name\">• ' + fmt(name) + '</span><button type=\"button\" class=\"btn btn-xs btn-danger pull-right delete-winner\" data-winner-id=\"temp-' + id + '\"><i class=\"fa fa-times\"></i></button></div>');
//                msg('success', 'Agent qo\\'shildi!');
//            } else {
//                $(this).val(vals.filter(v => +v !== +id)).trigger('change.select2');
//                msg('error', 'Xatolik!');
//            }
//        }, () => {
//            $(this).val(vals.filter(v => +v !== +id)).trigger('change.select2');
//            msg('error', 'Server xatoligi!');
//        });
//    });
//
//    // ✅ UNSELECT EVENT - ULTRA COMPACT
//    $('#agents-select').on('select2:unselect', function(e) {
//        var id = e.params.data.id, name = e.params.data.text, vals = $(this).val() || [], isLast = !vals.length;
//        if (isLast && !confirm(name + '\\n\\nOxirgi g\\'olib o\\'chirilsinmi?')) {
//            e.preventDefault();
//            setTimeout(() => $(this).val([id]).trigger('change.select2'), 100);
//            return;
//        }
//        msg('loading', isLast ? 'Oxirgi g\\'olib o\\'chirilmoqda...' : 'G\\'olib o\\'chirilmoqda...');
//        $('.winner-item-row[data-agent-id=\"' + id + '\"]').addClass('deleting');
//        save({
//            agent_ids: vals,
//            prize_text: isLast ? '' : $('textarea[name=\"ContestWinner[prize_text]\"]').val() || ''
//        }, r => {
//            if (r.success) {
//                $('.winner-item-row[data-agent-id=\"' + id + '\"]').fadeOut(300, function() {
//                    $(this).remove();
//                    if (!$('.winner-item-row').length) $('.existing-winners').remove();
//                });
//                if (isLast) {
//                    msg('success', 'Oxirgi g\\'olib o\\'chirildi');
//                    setTimeout(() => { $('#winnersModal').modal('hide'); location.reload(); }, 1500);
//                } else msg('success', 'G\\'olib o\\'chirildi!');
//            }
//        }, () => {
//            $(this).val(vals.concat([id])).trigger('change.select2');
//            $('.winner-item-row[data-agent-id=\"' + id + '\"]').removeClass('deleting');
//            msg('error', 'Xatolik!');
//        });
//    });
//
//    // ✅ FORM SUBMIT - MINIMAL
//    $('#winners-form').on('submit', function(e) {
//        e.preventDefault();
//        var ids = $('#agents-select').val() || [], prize = $('textarea[name=\"ContestWinner[prize_text]\"]').val() || '';
//        msg('loading', 'Saqlanmoqda...');
//        $('#modal-submit-btn').html('<i class=\"fa fa-spinner fa-spin\"></i> Saqlanmoqda...');
//        save({agent_ids: ids, prize_text: prize}, r => {
//            if (r?.success) {
//                msg('success', r.message || 'Saqlandi!');
//                setTimeout(() => { $('#winnersModal').modal('hide'); location.reload(); }, 1500);
//            } else msg('error', r?.message || 'Xatolik!');
//        });
//    });
//
//    // ✅ DELETE EVENTS - MINIMAL
//    $(document).on('click', '.delete-winner', function() {
//        var row = $(this).closest('.winner-item-row'), id = row.data('agent-id'), name = row.find('.winner-name').text().replace('• ', '');
//        if (!confirm('G\\'olib o\\'chirilsinmi?\\n\\n' + name)) return;
//        msg('loading', 'O\\'chirilmoqda...');
//        row.addClass('deleting');
//        var remaining = [];
//        $('.winner-item-row').each(function() { if ($(this).data('agent-id') != id) remaining.push(+$(this).data('agent-id')); });
//        save({agent_ids: remaining, prize_text: $('textarea[name=\"ContestWinner[prize_text]\"]').val() || ''}, r => {
//            if (r.success) {
//                $('#agents-select').val($('#agents-select').val().filter(v => +v !== +id)).trigger('change.select2');
//                row.fadeOut(300, function() {
//                    $(this).remove();
//                    if (!$('.winner-item-row').length) {
//                        $('.existing-winners').remove();
//                        msg('success', 'Barcha g\\'oliblar o\\'chirildi');
//                        setTimeout(() => { $('#winnersModal').modal('hide'); location.reload(); }, 1000);
//                    } else msg('success', 'G\\'olib o\\'chirildi!');
//                });
//            } else msg('error', 'Xatolik!');
//        }, () => { row.removeClass('deleting'); msg('error', 'Server xatoligi!'); });
//    });
//
//    $(document).on('click', '.delete-all-winners', function() {
//        var count = $('.winner-item-row').length;
//        if (!confirm('Barcha g\\'oliblar o\\'chirilsinmi?\\n\\n' + count + ' ta g\\'olib')) return;
//        msg('loading', 'Barcha g\\'oliblar o\\'chirilmoqda...');
//        $('.winner-item-row').addClass('deleting');
//        save({agent_ids: [], prize_text: ''}, r => {
//            if (r.success) {
//                $('#agents-select').val(null).trigger('change.select2');
//                $('.existing-winners').fadeOut(300, () => $('.existing-winners').remove());
//                $('textarea[name=\"ContestWinner[prize_text]\"]').val('');
//                msg('success', 'Barcha g\\'oliblar o\\'chirildi');
//                setTimeout(() => { $('#winnersModal').modal('hide'); location.reload(); }, 1200);
//            } else msg('error', 'Xatolik!');
//        }, () => { $('.winner-item-row').removeClass('deleting'); msg('error', 'Server xatoligi!'); });
//    });
//
//    // ✅ MODAL EVENTS - MINIMAL
//    $(document).on('click', '[data-target=\"#winnersModal\"]', e => { e.preventDefault(); $('#winnersModal').modal('show'); });
//    $(document).on('click', '#winnersModal .close, #winnersModal [data-dismiss=\"modal\"]', () => !processing && $('#winnersModal').modal('hide'));
//
//    $('#winnersModal').on('shown.bs.modal', function() {
//        if (cfg.existing?.length) {
//            var html = '<div class=\"existing-winners mb-3\"><h5><i class=\"fa fa-trophy\"></i> Mavjud g\\'oliblar:</h5>';
//            cfg.existing.forEach(w => html += '<div class=\"winner-item-row\" data-winner-id=\"' + w.winner_id + '\" data-agent-id=\"' + w.id + '\"><span class=\"winner-name\">• ' + fmt(w.text) + '</span><button type=\"button\" class=\"btn btn-xs btn-danger pull-right delete-winner\" data-winner-id=\"' + w.winner_id + '\"><i class=\"fa fa-times\"></i></button></div>');
//            html += '<button type=\"button\" class=\"btn btn-sm btn-warning delete-all-winners mt-2\"><i class=\"fa fa-trash\"></i> Barcha g\\'oliblarni o\\'chirish</button><hr></hr></div>';
//            $('#modal-messages').after(html);
//            cfg.existing.forEach(w => $('#agents-select').append(new Option(fmt(w.text), w.id, true, true)));
//            $('#agents-select').trigger('change');
//            $('textarea[name=\"ContestWinner[prize_text]\"]').val(cfg.prizeText);
//        }
//    }).on('hidden.bs.modal', function() {
//        processing = false;
//        $('#agents-select').val(null).trigger('change.select2');
//        $('textarea[name=\"ContestWinner[prize_text]\"]').val('');
//        $('#modal-messages').empty();
//        $('.existing-winners').remove();
//        $('#modal-submit-btn').html('<i class=\"fa fa-save\"></i> Saqlash').prop('disabled', false);
//        // ✅ O'ZGARISH 3: PLACEHOLDER OPTION O'CHIRISH
//        $('#agents-select option[value=\"\"]').remove();  // ← O'ZGARISH 3: Empty option olib tashlash
//        console.log('✅ Ehtiyotkor cleanup - styling saqlanadi');  // ← O'ZGARISH 4: Console log
//    });
//
//    console.log('✅ Ultra optimized winners modal ready!');
//    console.log('✅ Alternative fix - styling buzilmaydi!');  // ← O'ZGARISH 5: Console log
//});
//";
//
//    $this->registerJs($script);
//    ?>

    <?php endif; ?>
