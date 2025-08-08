<?php

use backend\models\post\PostCategories;
use backend\models\post\Posts;
use backend\modules\handbook\models\HandbookFondRegion;
use kartik\file\FileInput;
use kartik\select2\Select2;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\JsExpression;
use yii\widgets\ActiveForm;
use rmrevin\yii\fontawesome\FA;
use mihaildev\elfinder\ElFinder;
use mihaildev\ckeditor\CKEditor;
use mihaildev\elfinder\InputFile;

/* @var $this yii\web\View */
/* @var $model backend\models\post\Posts */
/* @var $modelCategory backend\models\post\PostCategories */
/* @var $form yii\widgets\ActiveForm */

$visible_field_in_types = Posts::_getVisibilityFields();
?>

<div class="posts-form box-body">

    <?php $form = ActiveForm::begin(); ?>

    <div class="row">
        <div class="col-lg-5 col-md-6 col-sm-12">
            <?= $form->field($model, 'title')->textInput(['maxlength' => true]) ?><br>
            <?php if (in_array($model->category_key, $visible_field_in_types['summary']) || Yii::$app->user->can('administrator')): ?>
                <?= $form->field($model, 'summary')->textarea(['rows' => 3]) ?>
            <?php endif; ?>

            <?php if (in_array($model->category_key, $visible_field_in_types['work_position']) || Yii::$app->user->can('administrator')): ?>
                <?php echo $form->field($model, 'work_position')->textInput(['maxlength' => true]) ?>
            <?php endif; ?>

        </div>
        <?php if (in_array($model->category_key, $visible_field_in_types['regions']) || Yii::$app->user->can('administrator')): ?>
            <div class="col-lg-5 col-md-6 col-sm-12">
                <?= $form->field($model, 'regions')->widget(Select2::class, [
                        'data' => HandbookFondRegion::_getItemsListByIdParam(),
                        'options' => [
                                'placeholder' => 'Viloyatlarni tanlang',
                                'multiple' => true
                        ],
                        'pluginOptions' => [
                                'allowClear' => true,
                                'closeOnSelect' => false
                        ]
                ]) ?>
            </div>
        <?php endif; ?>

        <?php if (in_array($model->category_key, $visible_field_in_types['image']) || Yii::$app->user->can('administrator')): ?>
            <div class="col-lg-6 col-md-10">

                <?= $form->field($model, 'image')->widget(InputFile::className(), [
                        'controller' => 'elfinder',
                        'path' => '/category/images',
                        'filter' => 'image',
                        'template' => '<div class="input-group">{input}<span class="input-group-btn">{button}</span></div>',
                        'options' => ['class' => 'form-control'],
                        'buttonOptions' => ['class' => 'btn btn-warning'],
                        'buttonName' => '<i class="fas fa-camera"></i>',
                ]) ?>
            </div>
        <?php endif; ?>
        <div class="col-lg-6 col-md-10">
            <?php if (in_array($model->category_key, $visible_field_in_types['video_url']) || Yii::$app->user->can('administrator')): ?>

                <?= $form->field($model, 'video_url')->widget(InputFile::className(), [
                        'controller' => 'elfinder',
                        'path' => '/category/files',
                        'template' => '<div class="input-group">{input}<span class="input-group-btn">{button}</span></div>',
                        'options' => ['class' => 'form-control'],
                        'buttonOptions' => ['class' => 'btn btn-warning'],
                        'buttonName' => '<i class="fas fa-camera"></i>',
                ]) ?>
            <?php endif; ?>
        </div>
        <div class="col-lg-6 col-md-10">
            <?php if (in_array($model->category_key, $visible_field_in_types['file']) || Yii::$app->user->can('administrator')): ?>

                <?= $form->field($model, 'file')->widget(InputFile::className(), [
                        'controller' => 'elfinder',
                        'path' => '/category/files',
                        'template' => '<div class="input-group">{input}<span class="input-group-btn">{button}</span></div>',
                        'options' => ['class' => 'form-control'],
                        'buttonOptions' => ['class' => 'btn btn-warning'],
                        'buttonName' => '<i class="fas fa-camera"></i>',
                ]) ?>
            <?php endif; ?>
        </div>

    </div>

    <div class="row">
        <div class="col-lg-10">

            <?php if (in_array($model->category_key, $visible_field_in_types['body']) || Yii::$app->user->can('administrator')): ?>
                <?= $form->field($model, 'body')->widget(CKEditor::className(), [
                        'editorOptions' => ElFinder::ckeditorOptions(
                                ['elfinder', 'path' => '/'],
                                [
                                        'allowedContent' => true,
                                        'height' => 500,
                                        'toolbarGroups' => [
                                                'mode', 'undo', 'selection',
                                                ['name' => 'clipboard', 'groups' => ['clipboard', 'doctools', 'cleanup']],
                                                ['name' => 'basicstyles', 'groups' => ['basicstyles', 'colors']],
                                                ['name' => 'paragraph', 'groups' => ['align', 'templates', 'list', 'indent']],
                                                'styles', 'insert', 'blocks', 'links', 'find', 'tools', 'about',
                                        ]
                                ]
                        ),
                ]) ?>
            <?php endif; ?>

        </div>
    </div>

    <?php if ((in_array($modelCategory->key, $visible_field_in_types['files'])) || Yii::$app->user->can('administrator')): ?>
        <div class="row">
            <div class="col-lg-8">
                <div class="form-group kartik-file-input">
                    <?php
                    $initialPreview = [];
                    $initialPreviewConfig = [];
                    if (!empty($images = $model->postFiles)) {
                        foreach ($images as $image) {
                            array_push($initialPreview, $image->path);
                            array_push($initialPreviewConfig, [
                                    'caption' => $image->name,
                                    'key' => $image->generate_name,
                            ]);
                        }
                    } ?>
                    <?= $form->field($model, 'uploaded_images')->hiddenInput(['id' => 'uploaded_images'])->label(false) ?>
                    <?= $form->field($model, 'deleted_images')->hiddenInput(['id' => 'deleted_images'])->label(false) ?>
                    <?= $form->field($model, 'sorted_images')->hiddenInput(['id' => 'sorted_images'])->label(false) ?>
                    <?php $this->registerJs("
//                    var uploadedImages = {}, deletedImages = [],
//                    uploaded = document.getElementById('uploaded_images'),
//                    deleted = document.getElementById('deleted_images'),
//                    sorted = document.getElementById('sorted_images');

                        var uploadedImages = {}, deletedImages = [], currentPosition = 0,
                        uploaded = document.getElementById('uploaded_images'),
                        deleted = document.getElementById('deleted_images'),
                        sorted = document.getElementById('sorted_images');
                        // Mavjud rasmlarning maksimal position'ini topish
                        var existingImages = " . json_encode($initialPreviewConfig) . ";
                        if (existingImages && existingImages.length > 0) {
                            existingImages.forEach(function(img, index) {
                                currentPosition = Math.max(currentPosition, index + 1);
                            });
                            }
                    ");
                    ?>
                    <label class="control-label"><?= Yii::t('model', 'Images') ?></label>
                    <?= FileInput::widget([
                            'name' => '_image',
                            'options' => [
                                    'accept' => 'image/*',
                                    'multiple' => true
                            ],
                            'pluginOptions' => [
                                    'uploadUrl' => Url::to(['upload-image']),
                                    'deleteUrl' => Url::to(['delete-image']),
                                    'maxFileCount' => 100,
                                    'showRemove' => false,
                                    'showUpload' => false,
                                    'showCaption' => false,
                                    'initialPreview' => $initialPreview,
                                    'initialPreviewAsData' => true,
                                    'initialPreviewConfig' => $initialPreviewConfig,
                                    'overwriteInitial' => false,
                                    'removeIcon' => '<i class="fa fa-trash"></i> ',
                                    'browseIcon' => '<i class="glyphicon glyphicon-camera"></i>&nbsp;&nbsp;',
                                    'browseLabel' => Yii::t('views', 'Browse …'),
                            ],
//                            'pluginEvents' => [
//                                    'fileuploaded' => new JsExpression('function(event, data, previewId) {
//                            uploadedImages[previewId] = data.response;
//                            uploaded.value = JSON.stringify(uploadedImages);
//                        }'),
//                                    'filedeleted' => new JsExpression('function(event, key) {
//                            deletedImages.push(key);
//                            deleted.value = JSON.stringify(deletedImages);
//                        }'),
//                                    'filesuccessremove' => new JsExpression('function(event, previewId) {
//                            delete uploadedImages[previewId];
//                            uploaded.value = JSON.stringify(uploadedImages);
//                        }'),
//                                    'filesorted' => new JsExpression('function(event, params) {
//                            sorted.value = JSON.stringify(params.stack);
//                        }')
//                            ]
                            'pluginEvents' => [
                                    'fileuploaded' => new JsExpression('function(event, data, previewId) {
                                    data.response.position = currentPosition++;
                                    uploadedImages[previewId] = data.response;
                                    uploaded.value = JSON.stringify(uploadedImages);
                                    console.log("File yuklandi, position:", data.response.position);
                                }'),
                                    'filedeleted' => new JsExpression('function(event, key) {
                                    deletedImages.push(key);
                                    deleted.value = JSON.stringify(deletedImages);
                                }'),
                                    'filesuccessremove' => new JsExpression('function(event, previewId) {
                                    delete uploadedImages[previewId];
                                    // Position\'larni qayta hisoblash
                                    currentPosition = 0;
                                    var tempImages = {};
                                    Object.keys(uploadedImages).forEach(function(key) {
                                        uploadedImages[key].position = currentPosition;
                                        tempImages[key] = uploadedImages[key];
                                        currentPosition++;
                                    });
                                    uploadedImages = tempImages;
                                    uploaded.value = JSON.stringify(uploadedImages);
                                    console.log("File o\'chirildi, yangi position\'lar:", uploadedImages);
                                }'),
                                    'filesorted' => new JsExpression('function(event, params) {
                                    // Drag & drop orqali tartiblanganda position\'larni yangilash
                                    currentPosition = 0;
                                    Object.keys(uploadedImages).forEach(function(previewId) {
                                        if (uploadedImages[previewId]) {
                                            uploadedImages[previewId].position = currentPosition++;
                                        }
                                    });
                                    sorted.value = JSON.stringify(params.stack);
                                    uploaded.value = JSON.stringify(uploadedImages);
                                    console.log("Rasmlar tartiblandi, yangi position\'lar:", uploadedImages);
                            }')
                            ]
                    ]); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8 col-md-8 col-sm-12">
            <?php if (in_array($model->category_key, $visible_field_in_types['address']) || Yii::$app->user->can('administrator')): ?>
                <?php echo $form->field($model, 'address')->textInput(['maxlength' => true, 'placeholder' => '']) ?>
            <?php endif; ?>
        </div>
        <div class="clearfix"></div>
        <div class="col-lg-5 col-md-6 col-sm-12">
            <?php if (in_array($model->category_key, $visible_field_in_types['published_date']) || Yii::$app->user->can('administrator')): ?>
                <?php echo $form->field($model, 'published_date')->input('date') ?>
            <?php endif; ?>
        </div>
        <div class="col-lg-5 col-md-6 col-sm-12">
            <?php if (in_array($model->category_key, $visible_field_in_types['end_date']) || Yii::$app->user->can('administrator')): ?>
                <?php echo $form->field($model, 'end_date')->input('date') ?>
            <?php endif; ?>
        </div>
        <div class="col-lg-4 col-md-6 col-sm-12">
            <?php if (in_array($model->category_key, $visible_field_in_types['latitude']) || Yii::$app->user->can('administrator')): ?>
                <?php echo $form->field($model, 'latitude')->textInput(['maxlength' => true, 'placeholder' => '41.021545']) ?>
            <?php endif; ?>
        </div>
        <div class="col-lg-4 col-md-6 col-sm-12">
            <?php if (in_array($model->category_key, $visible_field_in_types['longitude']) || Yii::$app->user->can('administrator')): ?>
                <?php echo $form->field($model, 'longitude')->textInput(['maxlength' => true, 'placeholder' => '62.56564']) ?>
            <?php endif; ?>
        </div>
        <div class="clearfix"></div>
        <div class="col-lg-4 col-md-6 col-sm-12">
            <?php if (in_array($model->category_key, $visible_field_in_types['work_days']) || Yii::$app->user->can('administrator')): ?>
                <?php echo $form->field($model, 'work_days')->textInput(['maxlength' => true, 'placeholder' => 'Четверг c 9.00 до 18 часов']) ?>
            <?php endif; ?>
        </div>
        <div class="col-lg-4 col-md-6 col-sm-12">
            <?php if (in_array($model->category_key, $visible_field_in_types['work_time']) || Yii::$app->user->can('administrator')): ?>
                <?php echo $form->field($model, 'work_time')->textInput(['maxlength' => true, 'placeholder' => '9:00 - 18:00']) ?>
            <?php endif; ?>
        </div>
        <div class="clearfix"></div>
        <div class="col-lg-4 col-md-6 col-sm-12">
            <?php if (in_array($model->category_key, $visible_field_in_types['work_phone']) || Yii::$app->user->can('administrator')): ?>
                <?php echo $form->field($model, 'work_phone')->textInput(['maxlength' => true]) ?>
            <?php endif; ?>
        </div>
        <div class="col-lg-4 col-md-6 col-sm-12">
            <?php if (in_array($model->category_key, $visible_field_in_types['work_email']) || Yii::$app->user->can('administrator')): ?>
                <?php echo $form->field($model, 'work_email')->textInput(['maxlength' => true]) ?>
            <?php endif; ?>
        </div>
        <div class="clearfix"></div>
        <div class="col-lg-4 col-md-6 col-sm-12">
            <?php if (in_array($model->category_key, $visible_field_in_types['work_telegram']) || Yii::$app->user->can('administrator')): ?>
                <?php echo $form->field($model, 'work_telegram')->textInput(['maxlength' => true, 'placeholder' => 'https://t.me/username']) ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6 col-md-10">
            <?php if ((in_array($model->category_key, $visible_field_in_types['meta_title']) && 0) || Yii::$app->user->can('administrator')): ?>

                <?php echo $form->field($model, 'meta_title')->textInput(['maxlength' => true]) ?>

                <?php echo $form->field($model, 'meta_keywords')->textInput(['maxlength' => true]) ?>

                <?php echo $form->field($model, 'meta_description')->textarea(['rows' => 3]) ?>

            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-2 col-sm-4  col-xs-6">
            <?php if (Yii::$app->user->can('administrator')): ?>
                <?= $form->field($model, 'status')->dropDownList($model->getStatusArray()) ?>
            <?php endif; ?>
        </div>
        <div class="col-lg-4 col-md-6 col-sm-12">
            <?php if (Yii::$app->user->can('administrator')): ?>
                <?php echo $form->field($model, 'weight')->textInput(['maxlength' => true, 'placeholder' => '0']) ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-group">
        <?= Html::submitButton($model->isNewRecord ? Yii::t('views', 'Create') : Yii::t('views', 'Update'), ['class' => 'btn btn-primary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const contestTypeSelect = document.getElementById('contest-type-select');
        const contestPreview = document.getElementById('contest-preview');
        const selectedType = document.getElementById('selected-type');
        const participantsCount = document.getElementById('participants-count');

        if (contestTypeSelect) {
            contestTypeSelect.addEventListener('change', function () {
                const selectedValue = this.value;
                const selectedText = this.options[this.selectedIndex].text;

                if (selectedValue) {
                    selectedType.textContent = selectedText;
                    contestPreview.style.display = 'block';

                    // Ajax orqali ishtirokchilar sonini olish
                    fetch('/post/get-contest-participants-count?type=' + selectedValue)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                participantsCount.textContent = data.count + ' ta';
                            } else {
                                participantsCount.textContent = 'Aniqlanmadi';
                            }
                        })
                        .catch(error => {
                            participantsCount.textContent = 'Aniqlanmadi';
                        });
                } else {
                    contestPreview.style.display = 'none';
                }
            });

            // Mavjud qiymatni ko'rsatish (update paytida)
            if (contestTypeSelect.value) {
                contestTypeSelect.dispatchEvent(new Event('change'));
            }
        }
    });
</script>