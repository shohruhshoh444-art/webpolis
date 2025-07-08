<?php

use backend\models\insurance\InsuranceProduct;
use backend\modules\policy\models\Company;
use backend\modules\user\models\UserProduct;
use kartik\daterange\DateRangePicker;
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use backend\modules\handbook\models\HandbookFondRegion;
use kartik\depdrop\DepDrop;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model backend\modules\user\models\SignupForm */
/* @var $form yii\widgets\ActiveForm */
/* @var $existingCards array */
/* @var $existingUserProducts array */

// Agent uchun products va companies
$products = InsuranceProduct::find()->where(['status' => InsuranceProduct::STATUS_ACTIVE])->orderBy(['weight' => SORT_ASC])->all();
$companies = Company::find()->where(['status' => Company::STATUS_ACTIVE])->orderBy(['weight' => SORT_ASC])->all();

// ⭐ EXISTING USER PRODUCTS MA'LUMOTLARINI OLISH
$existingUserProducts = $existingUserProducts ?? [];

$modelItems = null;
if (!empty($products)) {
    foreach ($products as $key => $product) {
        $modelItems[$key] = new UserProduct(['product_id' => $product->id, 'agent_percent' => 0]);
        $modelItems[$key]->loadDefaultValues();
    }
}

?>

<div class="agent-form box box-body">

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
        <div class="col-md-6">
            <?= $form->field($model, 'password')->passwordInput(['maxlength' => true]); ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'password_repeat')->passwordInput(['maxlength' => true]); ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'birth_date')->widget(DateRangePicker::class, [
                'options' => [
                    'placeholder' => 'ex: 31.12.1990',
                    'class' => 'form-control',
                    'id' => 'agent-birth_date'
                ],
                'pluginOptions' => [
                    'singleDatePicker' => true,
                    'showDropdowns' => true,
                    'locale' => [
                        'format' => 'DD.MM.YYYY',
                        'separator' => ' - ',
                        'applyLabel' => 'Tanlash',
                        'cancelLabel' => 'Bekor qilish',
                    ],
                    'autoApply' => true,
                    'minDate' => '01/01/1940',
                    'maxDate' => date('m/d/Y'),
                    'opens' => 'right',
                    'showCustomRangeLabel' => false,
                    'timePicker' => false,
                    'alwaysShowCalendars' => true,
                ],
                'presetDropdown' => false,
                'convertFormat' => false,
            ]) ?>
        </div>
        <div class="col-md-2">
            <?= $form->field($model, 'pass_series')->textInput([
                'maxlength' => 2,
                'placeholder' => 'AA',
                'class' => 'form-control text-uppercase',
                'style' => 'text-transform: uppercase;'
            ])->label('Passport seriyasi') ?>
        </div>
        <div class="col-md-4">
            <?= $form->field($model, 'pass_number')->textInput([
                'maxlength' => 7,
                'placeholder' => '1234567',
                'type' => 'text',
                'pattern' => '[0-9]{7}',
                'class' => 'form-control'
            ])->label('Passport raqami') ?>
        </div>
    </div>

    <!-- JOYLASHUV FIELD'LARI -->
    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'latitude')->textInput([
                'type' => 'number',
                'step' => 'any',
                'min' => '-90',
                'max' => '90',
                'placeholder' => 'Masalan: 41.311081',
                'id' => 'agent-latitude'
            ]) ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'longitude')->textInput([
                'type' => 'number',
                'step' => 'any',
                'min' => '-180',
                'max' => '180',
                'placeholder' => 'Masalan: 69.240562',
                'id' => 'agent-longitude'
            ]) ?>
        </div>
    </div>

    <!-- LOCATION TUGMALARI -->
    <div class="row">
        <div class="col-md-12">
            <div class="btn-group" role="group">
                <button type="button" class="btn btn-info location-btn" id="get-location-btn" onclick="getMyLocation()">
                    <i class="fa fa-crosshairs"></i> Mening joylashuvim
                </button>
                <button type="button" class="btn btn-success location-btn" onclick="openMap()">
                    <i class="fa fa-external-link"></i> Xaritada ko'rish
                </button>
            </div>
            <div id="location-status" class="mt-2 small"></div>
        </div>
    </div>

    <!-- REGION VA DISTRICT FIELD'LARI -->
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
                    'id' => 'agent-region_id'
                ]
            )->label($label, ['class' => 'control-label ']) ?>
        </div>
        <div class="col-md-6">
            <?php $label = $model->getAttributeLabel('district_id'); ?>
            <?= $form->field($model, 'district_id')->widget(DepDrop::className(), [
                'data' => HandbookFondRegion::_getItemsListByInsParam('all'),
                'type' => DepDrop::TYPE_DEFAULT,
                'options' => [
                    'multiple' => false,
                    'id' => 'agent-district_id',
                    'class' => 'field__input form-control',
                ],
                'select2Options' => ['hideSearch' => true],
                'pluginOptions' => [
                    'depends' => ['agent-region_id'],
                    'url' => Url::to(['curator/get-handbook-district']),
                    'placeholder' => Yii::t('policy', 'Выберите'),
                ]
            ])->label($label, ['class' => 'control-label']) ?>
        </div>
        <div class="col-md-12">
            <?= $form->field($model, 'address')->textarea([
                'placeholder' => 'Batafsil manzil: mahalla, ko\'cha, uy raqami',
                'class' => 'form-control',
                'rows' => 3
            ]) ?>
        </div>
    </div>

    <!-- Kartalar -->
    <div class="row">
        <div class="col-12">
            <h5 class="mt-3 mb-2">
                <i class="fa fa-credit-card"></i> Карта маълумотлари
            </h5>
        </div>
    </div>
    <div id="cards-container">
        <!-- Kartalar shu yerga qo'shiladi -->
    </div>
    <div class="row">
        <div class="col-12">
            <button type="button" class="btn btn-success btn-sm" id="add-card">
                <i class="fa fa-plus"></i> Карта қўшиш
            </button>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <?= $form->field($model, 'phone')->textInput([
                'type' => 'tel',
                'maxlength' => true,
                'class' => 'field__input field--mask form-control mask-phone',
                'placeholder' => '+998XX-XXX-XX-XX',
            ])->label('Telefon raqami') ?>
        </div>
        <div class="col-md-6">
            <?= $form->field($model, 'status')->dropDownList($model->getStatusArray()) ?>
        </div>
    </div>

    <!-- ⭐ YANGI PRODUCT SECTION - EXISTING VALUES BILAN -->
    <div class="user-product-form mt-3" style="background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 6px; padding: 15px;">
        <h5 style="color: #495057; font-size: 16px; margin-bottom: 15px; border-bottom: 1px solid #dee2e6; padding-bottom: 8px;">
            <i class="fa fa-percent"></i> Махсулот фоизлари
            <?php if (!empty($existingUserProducts)): ?>
                <span class="badge badge-success">Мавжуд маълумотлар</span>
            <?php endif; ?>
        </h5>

        <?php if (!empty($products) && !empty($companies)): ?>
            <?php foreach ($products as $productKey => $product): ?>
                <div class="row mb-3" style="border: 1px solid #e9ecef; padding: 10px; border-radius: 4px; background: #fff;">
                    <div class="col-md-4">
                        <strong style="color: #495057; font-size: 14px;">
                            <?= Html::encode($product->subtitle) ?>
                        </strong>
                    </div>

                    <?php foreach ($companies as $companyKey => $company): ?>
                        <div class="col-md-4">
                            <!-- Hidden fields -->
                            <?= Html::hiddenInput("UserProduct[{$product->id}][user_id]", '') ?>
                            <?= Html::hiddenInput("UserProduct[{$product->id}][product_id]", $product->id) ?>

                            <?php
                            // EXISTING VALUE OLISH
                            $existingValue = 0;
                            if (isset($existingUserProducts[$product->id][$company->id])) {
                                $existingValue = (int)$existingUserProducts[$product->id][$company->id];
                            }
                            ?>

                            <div class="form-group mb-1">
                                <label class="control-label" style="font-size: 12px; color: #6c757d;">
                                    <?= Html::encode($company->name) ?>
                                    <?php if ($existingValue > 0): ?>
                                        <span class="badge badge-info"><?= $existingValue ?>%</span>
                                    <?php endif; ?>
                                </label>
                                <?= Html::textInput(
                                    "UserProduct[{$product->id}][{$company->id}][agent_percent]",
                                    $existingValue, // EXISTING VALUE ISHLATISH
                                    [
                                        'class' => 'form-control form-control-sm',
                                        'placeholder' => '0',
                                        'type' => 'number',
                                        'step' => '1',
                                        'min' => '0',
                                        'max' => '100',
                                        'style' => 'font-weight: bold;'
                                    ]
                                ) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-warning">
                <i class="fa fa-exclamation-triangle"></i>
                Mahsulot yoki kompaniyalar topilmadi!
            </div>
        <?php endif; ?>

        <small class="text-muted">
            <i class="fa fa-info-circle"></i>
            Фоизларни яхлит сонларда киритинг (масалан: 5, 10, 15)
            <?php if (!empty($existingUserProducts)): ?>
                <br><strong class="text-success">Мавжуд маълумотлар автоматик юкланди</strong>
            <?php endif; ?>
        </small>
    </div>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('model', 'Save'), ['class' => 'btn btn-danger']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>

<?php
// JavaScript - location va cards uchun
$this->registerJs('
$(document).ready(function() {
    
    var existingCards = ' . json_encode($existingCards ?? []) . ';
    let cardCount = 0;

    function addCard() {
        let html = "<div class=\"card-row row\" style=\"background: #f9f9f9; padding: 15px; margin: 10px 0; border-radius: 5px;\">" +
            "<div class=\"col-md-5\">" +
            "<div class=\"form-group\">" +
            "<label class=\"control-label\">Карта рақами</label>" +
            "<input type=\"text\" class=\"form-control card-number\" name=\"cards[" + cardCount + "][number]\" placeholder=\"1234567890123456\" maxlength=\"16\" style=\"font-family: monospace; font-weight: bold;\">" +
            "<small class=\"text-muted\">16 та рақам</small>" +
            "</div>" +
            "</div>" +
            "<div class=\"col-md-5\">" +
            "<div class=\"form-group\">" +
            "<label class=\"control-label\">Карта номи</label>" +
            "<input type=\"text\" class=\"form-control card-name\" name=\"cards[" + cardCount + "][name]\" placeholder=\"Асосий карта\">" +
            "</div>" +
            "</div>" +
            "<div class=\"col-md-2\">" +
            "<div class=\"form-group\">" +
            "<label class=\"control-label\">&nbsp;</label><br>" +
            "<button type=\"button\" class=\"btn btn-danger btn-sm remove-card\"><i class=\"fa fa-trash\"></i></button>" +
            "</div>" +
            "</div>" +
            "</div>";

        $("#cards-container").append(html);
        cardCount++;
    }

    function loadExistingCards() {
        if (existingCards && existingCards.length > 0) {
            $("#cards-container").empty();
            cardCount = 0;

            existingCards.forEach(function(card, index) {
                addCard();

                let lastCard = $("#cards-container .card-row:last");
                let cardInput = lastCard.find(".card-number");
                let nameInput = lastCard.find(".card-name");

                cardInput.val(card.number || "");
                nameInput.val(card.name || "");
            });
        } else {
            addCard();
        }
    }

    $("#add-card").click(function() {
        addCard();
    });

    $(document).on("click", ".remove-card", function() {
        $(this).closest(".card-row").remove();
    });

    $(document).on("input", ".card-number", function() {
        var cardNumber = this.value.replace(/[^0-9]/g, "").slice(0, 16);
        this.value = cardNumber;
    });

    loadExistingCards();

    // Passport validations
    $("#signupform-pass_series").on("input", function() {
        this.value = this.value.toUpperCase();
    });

    $("#signupform-pass_number").on("input", function() {
        this.value = this.value.replace(/[^0-9]/g, "");
        if (this.value.length > 7) {
            this.value = this.value.slice(0, 7);
        }
    });

    // LOCATION JAVASCRIPT
    window.getMyLocation = function() {
        if (navigator.geolocation) {
            $("#get-location-btn").prop("disabled", true);
            $("#get-location-btn").html("<i class=\"fa fa-spinner fa-spin\"></i> Aniqlanmoqda...");
            
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    var latitude = position.coords.latitude.toFixed(6);
                    var longitude = position.coords.longitude.toFixed(6);

                    $("#agent-latitude").val(latitude);
                    $("#agent-longitude").val(longitude);

                    $("#location-status").html("<div class=\"alert alert-success\">Joylashuv aniqlandi!</div>");
                    $("#get-location-btn").prop("disabled", false);
                    $("#get-location-btn").html("<i class=\"fa fa-crosshairs\"></i> Mening joylashuvim");
                },
                function(error) {
                    $("#location-status").html("<div class=\"alert alert-danger\">Joylashuv aniqlanmadi</div>");
                    $("#get-location-btn").prop("disabled", false);
                    $("#get-location-btn").html("<i class=\"fa fa-crosshairs\"></i> Mening joylashuvim");
                }
            );
        }
    };

    window.openMap = function() {
        var lat = $("#agent-latitude").val() || 41.311081;
        var lng = $("#agent-longitude").val() || 69.240562;
        var url = "https://www.google.com/maps/@" + lat + "," + lng + ",15z";
        window.open(url, "_blank");
    };
});
', \yii\web\View::POS_READY);
?>

<style>
    .user-product-form .form-control-sm {
        font-size: 14px !important;
        padding: 4px 8px !important;
    }
    .user-product-form label {
        margin-bottom: 3px !important;
        font-weight: 600 !important;
    }
    .badge-success { background-color: #28a745 !important; color: white !important; }
    .badge-info { background-color: #17a2b8 !important; color: white !important; }
</style>