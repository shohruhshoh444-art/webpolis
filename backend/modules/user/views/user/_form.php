<?php

use backend\models\insurance\InsuranceProduct;
use backend\modules\policy\models\Company;
use backend\modules\user\models\UserProduct;
use yii\helpers\Html;
//use yii\jui\DatePicker;
use yii\widgets\ActiveForm;
use backend\modules\handbook\models\HandbookFondRegion;
use kartik\depdrop\DepDrop;
use yii\helpers\Url;
use kartik\date\DatePicker;

/* @var $this yii\web\View */
/* @var $model common\models\User */
/* @var $form yii\widgets\ActiveForm */
/* @var $products InsuranceProduct */
/* @var $product InsuranceProduct */
/* @var $modelItems UserProduct */
/* @var $companies Company */
/* @var $company Company */
/* @var $oldData array */
?>

<div class="user-form  box box-body">

    <?php $form = ActiveForm::begin(); ?>

    <div class="row">
        <div class="col-md-4">
            <?= $form->field($model, 'first_name')->textInput(['maxlength' => true]); ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'last_name')->textInput(['maxlength' => true]); ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'middle_name')->textInput(['maxlength' => true]); ?>
        </div>
    </div>
    <div class="row">
        <div class="col-md-4">
            <?= $form->field($model, 'password')->passwordInput(['maxlength' => true]); ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'password_repeat')->passwordInput(['maxlength' => true]); ?>
        </div>
    </div>

    <!-- Form field -->

<!--    <div class="row">-->
<!--        <div class="col-md-4">-->
<!--            --><?php //= $form->field($model, 'birth_date')->widget(DatePicker::class, [
//                'options' => [
//                    'placeholder' => 'ex: 31.12.1990',
//                    'class' => 'form-control'
//                ],
//                'pluginOptions' => [
//                    'format' => 'dd.mm.yyyy',
//                    'autoclose' => true,
//                    'todayHighlight' => true,
//                    'startDate' => '01.01.1940',
//                    'endDate' => 'today',
//                    'showOnFocus' => true,  // Focus da ochiladi
//                    'forceParse' => false,
//                ],
//                // Faqat clear buttonni o'chirish
//                'removeButton' => false,
//
//            ]) ?>
<!--        </div>-->
<!--    </div>-->



<!--    <div class="row">-->
<!--        <div class="col-md-6">-->
<!--            --><?php //= $form->field($model, 'latitude')->textInput([
//                'type' => 'number',
//                'step' => 'any',
//                'min' => '-90',
//                'max' => '90',
//                'placeholder' => 'Masalan: 41.311081'
//            ]) ?>
<!--        </div>-->
<!--        <div class="col-md-6">-->
<!--            --><?php //= $form->field($model, 'longitude')->textInput([
//                'type' => 'number',
//                'step' => 'any',
//                'min' => '-180',
//                'max' => '180',
//                'placeholder' => 'Masalan: 69.240562'
//            ]) ?>
<!--        </div>-->
<!--    </div>-->
    <!-- Location tugmalari -->
<!--    <div class="row">-->
<!--        <div class="col-md-12">-->
<!--            <div class="btn-group" role="group">-->
<!--                <button type="button" class="btn btn-info location-btn" onclick="getMyLocation()">-->
<!--                    <i class="fa fa-crosshairs"></i> Mening joylashuvim-->
<!--                </button>-->
<!--                <button type="button" class="btn btn-success location-btn" onclick="openMap()">-->
<!--                    <i class="fa fa-external-link"></i> Xaritada ko'rish-->
<!--                </button>-->
<!--                <button type="button" class="btn btn-warning location-btn" onclick="selectFromMap()">-->
<!--                    <i class="fas fa-map"></i> Xaritadan tanlash-->
<!--                </button>-->
<!--            </div>-->
<!--            <div id="location-status" class="mt-2 small"></div>-->
<!--        </div>-->
<!--    </div>-->

    <!-- Region va District fieldlari -->
    <div class="row">
        <div class="col-md-6">
            <?php $label = $model->getAttributeLabel('region_id'); ?>
            <?= $form->field($model, "region_id", ['options' => ['class' => 'form-group']])->dropDownList(
                HandbookFondRegion::_getItemsListByInsParam(),
                [
                    'multiple' => false,
                    'readonly' => false,
                    'maximumSelectionLength' => 1,
                    'class' => 'field__input form-control',
                    'prompt' => Yii::t('policy', 'Выберите'),
                    'id' => 'user-region_id'
                ]
            )->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
        </div>
        <div class="col-md-6">
            <?php $label = $model->getAttributeLabel('district_id'); ?>
            <?= $form->field($model, 'district_id')->widget(DepDrop::className(), [
                'data' => HandbookFondRegion::_getItemsListByInsParam('all'),
                'type' => DepDrop::TYPE_DEFAULT,
                'options' => [
                    'multiple' => false,
                    'id' => 'user-district_id',
                    'class' => 'field__input form-control',
                ],
                'select2Options' => ['hideSearch' => true],
                'pluginOptions' => [
                    'depends' => ['user-region_id'],
                    'url' => Url::to(['user/get-handbook-district']),
                    'placeholder' => Yii::t('policy', 'Выберите'),
                ]
            ])->label($label, ['class' => 'control-label main-form-label small label-color my-1 ms-2']) ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'address')->textarea([
                'placeholder' => 'Batafsil manzil: mahalla, ko\'cha, uy raqami',
                'class' => 'form-control',
                'rows' => 3
            ]) ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <?php $label = $model->getAttributeLabel('phone'); ?>
            <?= $form->field($model, 'phone', ['options' => ['class' => 'form-group']])->textInput([
                'type' => 'tel',
                'maxlength' => true,
                'class' => 'field__input field--mask form-control mask-phone',
                'placeholder' => Yii::t('policy', '+998XX-XXX-XX-XX'),
            ])->label($label) ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'status')->dropDownList($model->getStatusArray()) ?>
        </div>
    </div>
    <?php if (!empty($products) && !empty($modelItems)): ?>
        <div class="user-product-form  box box-body mt-4">
            <?php foreach ($products as $key => $product): ?>
                <?php if (!empty($modelItems[$key])): ?>
                    <div class="row mt-2">
                        <div class="col-md-2">
                            <?= $product->subtitle; ?>
                            <span>
                            <?= Html::activeHiddenInput($modelItems[$key], "[{$product->id}]user_id"); ?>
                            <?= Html::activeHiddenInput($modelItems[$key], "[{$product->id}]product_id"); ?>
                            </span>
                        </div>
                        <?php foreach ($companies as $key_c => $company):?>
                            <?php if ($key_c < 4):?>
                                <div class="col-md-2">
                                    <?php $label = $modelItems[$key_c]->getAttributeLabel('agent_percent'); ?>
                                    <?php $label .= ' - '.$company->name; ?> <!--TODO CHECK OLD DATA WHEN UPDATE-->
                                    <?php
                                    if (isset($oldData[$product->id][$company->id])) {
                                        $modelItems[$key_c]->agent_percent = $oldData[$product->id][$company->id];
                                    } else {
                                        $modelItems[$key_c]->agent_percent = null;
                                    }
                                    ?>
                                    <?= $form->field($modelItems[$key_c], "[{$product->id}][{$company->id}]agent_percent")
                                        ->textInput(['maxlength' => true])
                                        ->label($label)
                                    ?>
                                </div>
                            <?php elseif ($key_c > 3):?>
                                <div class="col-md-2">
                                    <?php $label = $modelItems[$key_c]->getAttributeLabel('agent_percent'); ?>
                                    <?php $label .= ' - '.$company->name; ?>
                                    <?php $modelItems[$key_c]->agent_percent = !empty($oldData[$product->id][$company->id]) ? $oldData[$product->id][$company->id] : $modelItems[$key_c]->agent_percent; ?>
                                    <?= $form->field($modelItems[$key_c], "[{$product->id}][{$company->id}]agent_percent")
                                        ->textInput(['maxlength' => true])
                                        ->label($label)
                                    ?>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <div class="col-md-12">
                            <hr class="my-2">
                        </div>
                    </div>
                    <div class="clearfix"></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('model', 'Save'), ['class' => 'btn btn-danger']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
<?php
// JavaScript - yangilangan versiya
$this->registerJs("
    $(document).ready(function() {
        // Joylashuv funksiyalari (eski kodingiz)
        window.getMyLocation = function() {
            if (navigator.geolocation) {
                $('.location-btn').prop('disabled', true);
                $('#location-status').html('<i class=\"fa fa-spinner fa-spin\"></i> Joylashuv aniqlanmoqda...');
                
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        $('#user-latitude').val(position.coords.latitude.toFixed(6));
                        $('#user-longitude').val(position.coords.longitude.toFixed(6));
                        $('#location-status').html('<i class=\"fa fa-check text-success\"></i> Joylashuv aniqlandi!');
                        $('.location-btn').prop('disabled', false);
                    },
                    function(error) {
                        var errorMsg = 'Joylashuv aniqlanmadi';
                        switch(error.code) {
                            case 1: errorMsg = 'Joylashuv ruxsati berilmagan'; break;
                            case 2: errorMsg = 'Joylashuv mavjud emas'; break;
                            case 3: errorMsg = 'Vaqt tugadi'; break;
                        }
                        $('#location-status').html('<i class=\"fa fa-times text-danger\"></i> ' + errorMsg);
                        $('.location-btn').prop('disabled', false);
                    }
                );
            } else {
                alert('Browser joylashuvni qo\\'llab-quvvatlamaydi');
            }
        };
        
        window.openMap = function() {
            var lat = $('#user-latitude').val() || 41.311081;
            var lng = $('#user-longitude').val() || 69.240562;
            var url = 'https://www.google.com/maps/@' + lat + ',' + lng + ',15z';
            window.open(url, '_blank');
        };
        
        window.selectFromMap = function() {
            var lat = $('#user-latitude').val() || 41.311081;
            var lng = $('#user-longitude').val() || 69.240562;
            
            var newLat = prompt('Latitude kiriting:', lat);
            var newLng = prompt('Longitude kiriting:', lng);
            
            if (newLat && newLng) {
                $('#user-latitude').val(newLat);
                $('#user-longitude').val(newLng);
                $('#location-status').html('<i class=\"fa fa-check text-success\"></i> Koordinatalar o\\'zgartirildi!');
            }
        };
    });
", \yii\web\View::POS_READY);
?>

<?php
// CSS qo'shimcha
$this->registerCss("
    .ui-datepicker {
        font-size: 12px;
    }
    
    .ui-datepicker-title {
        text-align: center;
    }
    
    #user-birth_date {
        cursor: pointer;
    }
    
    .field--mask:focus {
        border-color: #007bff;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }
");
?>
