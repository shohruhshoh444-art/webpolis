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
/* @var $model common\models\User */
/* @var $form yii\widgets\ActiveForm */
/* @var $products InsuranceProduct */
/* @var $product InsuranceProduct */
/* @var $modelItems UserProduct */
/* @var $companies Company */
/* @var $company Company */
/* @var $oldData array */
/* @var $existingCards array */ // BU QATORNI QO'SHING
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
            <div class="col-md-6">
                <?= $form->field($model, 'password')->passwordInput(['maxlength' => true]); ?>
            </div>
            <div class="col-md-6">
                <?= $form->field($model, 'password_repeat')->passwordInput(['maxlength' => true]); ?>
            </div>
        </div>

        <!-- Form field -->

        <div class="row">
            <div class="col-md-6">
                <?= $form->field($model, 'birth_date')->widget(DateRangePicker::class, [
                    'options' => [
                        'placeholder' => 'ex: 31.12.1990',
                        'class' => 'form-control',
                        'id' => 'user-birth_date'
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

        <div class="row">
            <div class="col-md-6">
                <?= $form->field($model, 'latitude')->textInput([
                    'type' => 'number',
                    'step' => 'any',
                    'min' => '-90',
                    'max' => '90',
                    'placeholder' => 'Masalan: 41.311081',
                    'id' => 'user-latitude'
                ]) ?>
            </div>
            <div class="col-md-6">
                <?= $form->field($model, 'longitude')->textInput([
                    'type' => 'number',
                    'step' => 'any',
                    'min' => '-180',
                    'max' => '180',
                    'placeholder' => 'Masalan: 69.240562',
                    'id' => 'user-longitude'
                ]) ?>
            </div>
        </div>
        <!-- Location tugmalari -->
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
                )->label($label, ['class' => 'control-label ']) ?>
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
        <!-- Karta ma'lumotlari -->
        <div class="row">
            <div class="col-12">
                <h5 class="mt-3 mb-2">
                    <i class="fa fa-credit-card"></i> Карта маълумотлари
                </h5>
            </div>
        </div>
        <!-- Kartalar container -->
        <div id="cards-container">
            <!-- Kartalar shu yerga qo'shiladi -->
        </div>

        <!-- Karta qo'shish tugmasi -->
        <div class="row">
            <div class="col-12">
                <button type="button" class="btn btn-success btn-sm" id="add-card">
                    <i class="fa fa-plus"></i> Карта қўшиш
                </button>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-6 col-md-6 col-sm-6 col-6">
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
    
            // Karta turi aniqlash funksiyasi
        function getCardType(cardNumber) {
            cardNumber = cardNumber.replace(/\D/g, '');
            
            if (cardNumber.match(/^8600/)) return 'UzCard';
            if (cardNumber.match(/^9860/)) return 'Humo';
            if (cardNumber.match(/^4/)) return 'Visa';
            if (cardNumber.match(/^5[1-5]/) || cardNumber.match(/^2[2-7]/)) return 'MasterCard';
            
            return 'Unknown';
        }
        
        // Karta turini ko'rsatish - FAQAT ko'rish uchun
        function updateCardTypeDisplay(input) {
            var cardNumber = input.val();
            var cardType = getCardType(cardNumber);
            var cardNumberGroup = input.parent();
            
            cardNumberGroup.find('.card-type-display').remove();
            
            if (cardNumber.length >= 4 && cardType !== 'Unknown') {
                var badgeClass = 'badge-secondary';
                var displayText = cardType;
                
                if (cardType === 'UzCard') {
                    badgeClass = 'badge-primary';
                    displayText = 'УзКарт';
                }
                if (cardType === 'Humo') {
                    badgeClass = 'badge-info';
                    displayText = 'Ҳумо';
                }
                if (cardType === 'Visa') {
                    badgeClass = 'badge-success';
                    displayText = 'Visa';
                }
                if (cardType === 'MasterCard') {
                    badgeClass = 'badge-warning';
                    displayText = 'MasterCard';
                }
                
                var typeDisplay = '<div class=\"card-type-display mt-2\">' +
                    '<span class=\"badge ' + badgeClass + '\">' + displayText + '</span>' +
                '</div>';
                
                cardNumberGroup.append(typeDisplay);
            }
        }
    
        // Mavjud kartalar ma'lumoti
        var existingCards = " . json_encode($existingCards ?? []) . ";
        console.log('Existing cards from PHP:', existingCards);
        
        let cardCount = 0;
        
        // Karta qo'shish funksiyasi
        function addCard() {
            let html = '<div class=\"card-row row\" style=\"background: #f9f9f9; padding: 15px; margin: 10px 0; border-radius: 5px;\">' +
                '<div class=\"col-md-5\">' +
                    '<div class=\"form-group\">' +
                        '<label class=\"control-label\">Карта рақами</label>' +
                        '<input type=\"text\" class=\"form-control card-number \" name=\"cards[' + cardCount + '][number]\" placeholder=\"1234567890123456\" maxlength=\"16\" style=\"font-family: monospace; font-weight: bold;\">' +
                        '<small class=\"text-muted\">16 та рақам</small>' +
                    '</div>' +
                '</div>' +
                '<div class=\"col-md-5\">' +
                    '<div class=\"form-group\">' +
                        '<label class=\"control-label\">Карта номи</label>' +
                        '<input type=\"text\" class=\"form-control card-name\" name=\"cards[' + cardCount + '][name]\" placeholder=\"Асосий карта\">' +
                    '</div>' +
                '</div>' +
                '<div class=\"col-md-2\">' +
                    '<div class=\"form-group\">' +
                        '<label class=\"control-label\">&nbsp;</label><br>' +
                        '<button type=\"button\" class=\"btn btn-danger btn-sm remove-card\"><i class=\"fa fa-trash\"></i></button>' +
                    '</div>' +
                '</div>' +
            '</div>';
            
            $('#cards-container').append(html);
            cardCount++;
        }
        
        // Mavjud kartalarni yuklash
        // Mavjud kartalarni yuklash - TO'G'RILANGAN
        function loadExistingCards() {
            if (existingCards && existingCards.length > 0) {
                console.log('Loading ' + existingCards.length + ' existing cards...');
                
                $('#cards-container').empty();
                cardCount = 0;
                
                existingCards.forEach(function(card, index) {
                    addCard();
                    
                    let lastCard = $('#cards-container .card-row:last');
                    let cardInput = lastCard.find('.card-number');
                    let nameInput = lastCard.find('.card-name');
                    
                    // MASK CLASS'NI O'CHIRISH - MUHIM!
                    cardInput.removeClass('mask-card-number');
                    cardInput.removeClass('mask');
                    cardInput.off('input.mask'); // Mask event'ni ham o'chirish
                    
                    // Qiymatlarni o'rnatish
                    cardInput.val(card.number || '');
                    nameInput.val(card.name || '');
                    
                    // Karta turini ko'rsatish
                    if (card.number) {
                        updateCardTypeDisplay(cardInput);
                    }
                });
                
                console.log('Successfully loaded ' + existingCards.length + ' cards');
            } else {
                console.log('No existing cards found, adding empty card');
                addCard();
            }
        }
        
        // Event listeners
        $('#add-card').click(function() {
            addCard();
        });
        
        $(document).on('click', '.remove-card', function() {
            $(this).closest('.card-row').remove();
        });
        
        // Karta raqami input - FAQAT turi ko'rsatish
        $(document).on('input', '.card-number', function() {
            var cardNumber = this.value.replace(/[^0-9]/g, '').slice(0, 16);
            this.value = cardNumber;
            
            if (cardNumber.length === 16) {
                $(this).css('border-color', '#28a745');
            } else {
                $(this).css('border-color', '');
            }
            
            // FAQAT karta turini ko'rsatish
            updateCardTypeDisplay($(this));
        });
        
        // Kartalarni yuklash
        loadExistingCards();
        
           // Passport seriyasini avtomatik katta harfga o'tkazish
                $('#signupform-pass_series').on('input', function() {
                    this.value = this.value.toUpperCase();
                });

            // Passport raqamiga faqat raqam kiritish
                $('#signupform-pass_number').on('input', function() {
                    this.value = this.value.replace(/[^0-9]/g, '');
                if (this.value.length > 7) {
                    this.value = this.value.slice(0, 7);
                }
                });
               
        // Joylashuv olish funksiyasi - yangilangan
        window.getMyLocation = function() {
            if (navigator.geolocation) {
                // Tugmani o'chirish va loading holatini ko'rsatish
                $('#get-location-btn').prop('disabled', true);
                $('#get-location-btn').html('<i class=\"fa fa-spinner fa-spin\"></i> Aniqlanmoqda...');
                $('#location-status').html('<div class=\"alert alert-info\"><i class=\"fa fa-info-circle\"></i> Joylashuv aniqlanmoqda...</div>');
                
                // Geolocation parametrlari
                var options = {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 60000
                };
                
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        // Muvaffaqiyatli koordinatalar olindi
                        var latitude = position.coords.latitude.toFixed(6);
                        var longitude = position.coords.longitude.toFixed(6);
                        
                        // Fieldlarga avtomatik tushirish
                        $('#user-latitude').val(latitude);
                        $('#user-longitude').val(longitude);
                        
                        // Muvaffaqiyat xabari
                        $('#location-status').html('<div class=\"alert alert-success\"><i class=\"fa fa-check-circle\"></i> Joylashuv muvaffaqiyatli aniqlandi!<br><strong>Latitude:</strong> ' + latitude + '<br><strong>Longitude:</strong> ' + longitude + '</div>');
                        
                        // Tugmani qayta faollashtirish
                        $('#get-location-btn').prop('disabled', false);
                        $('#get-location-btn').html('<i class=\"fa fa-crosshairs\"></i> Mening joylashuvim');
                        
                        // Input fieldlarni highlight qilish
                        $('#user-latitude, #user-longitude').addClass('field-updated');
                        setTimeout(function() {
                            $('#user-latitude, #user-longitude').removeClass('field-updated');
                        }, 2000);
                    },
                    function(error) {
                        // Xatolik sodir bo'ldi
                        var errorMsg = 'Joylashuv aniqlanmadi';
                        var errorDetail = '';
                        
                        switch(error.code) {
                            case 1: 
                                errorMsg = 'Joylashuv ruxsati berilmagan'; 
                                errorDetail = 'Browser sozlamalarida joylashuv ruxsatini yoqing.';
                                break;
                            case 2: 
                                errorMsg = 'Joylashuv mavjud emas'; 
                                errorDetail = 'GPS yoki internet aloqasi yo\\'q.';
                                break;
                            case 3: 
                                errorMsg = 'Vaqt tugadi'; 
                                errorDetail = 'Qayta urinib ko\\'ring.';
                                break;
                            default:
                                errorDetail = 'Noma\\'lum xatolik yuz berdi.';
                        }
                        
                        $('#location-status').html('<div class=\"alert alert-danger\"><i class=\"fa fa-exclamation-triangle\"></i> <strong>' + errorMsg + '</strong><br>' + errorDetail + '</div>');
                        
                        // Tugmani qayta faollashtirish
                        $('#get-location-btn').prop('disabled', false);
                        $('#get-location-btn').html('<i class=\"fa fa-crosshairs\"></i> Mening joylashuvim');
                    },
                    options
                );
            } else {
                // Browser geolocation qo'llab-quvvatlamaydi
                $('#location-status').html('<div class=\"alert alert-warning\"><i class=\"fa fa-exclamation-triangle\"></i> Sizning browseringiz joylashuvni qo\\'llab-quvvatlamaydi.</div>');
            }
        };
        
        // Xaritada ko'rish funksiyasi
        window.openMap = function() {
            var lat = $('#user-latitude').val() || 41.311081;
            var lng = $('#user-longitude').val() || 69.240562;
            
            if (!$('#user-latitude').val() || !$('#user-longitude').val()) {
                $('#location-status').html('<div class=\"alert alert-warning\"><i class=\"fa fa-exclamation-triangle\"></i> Avval joylashuvni aniqlang!</div>');
                return;
            }
            
            var url = 'https://www.google.com/maps/@' + lat + ',' + lng + ',15z';
            window.open(url, '_blank');
        };
        
        // Koordinatalar o'zgarganda status tozalash
        $('#user-latitude, #user-longitude').on('input', function() {
            $('#location-status').html('');
        });
        // JS-da qo'shing:
$('#user-birth_date').on('apply.daterangepicker', function(ev, picker) {
    $(this).val(picker.startDate.format('DD.MM.YYYY'));
});

$('#user-birth_date').on('show.daterangepicker', function(ev, picker) {
    var val = $(this).val();
    if (val && /^\d{2}\.\d{2}\.\d{4}$/.test(val)) {
        var parts = val.split('.');
        picker.setStartDate(moment(parts[2] + '-' + parts[1] + '-' + parts[0]));
    }
});
    });
", \yii\web\View::POS_READY);
?>

<?php
// CSS qo'shimcha - yangilangan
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
    
    /* Yangilangan field uchun animatsiya */
    .field-updated {
        border-color: #28a745 !important;
        box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25) !important;
        transition: all 0.3s ease;
    }
    
    /* Location status uchun stil */
    #location-status .alert {
        margin-top: 10px;
        margin-bottom: 10px;
        padding: 10px;
        border-radius: 5px;
        font-size: 13px;
    }
    
    /* Tugma loading holati */
    #get-location-btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    /* Koordinata fieldlari uchun qo'shimcha stil */
    #user-latitude, #user-longitude {
        font-weight: 500;
    }
     /* Karta turlari uchun CSS */
    .card-type-display {
        margin-top: 5px;
    }
    
    .card-type-display .badge {
        font-size: 11px;
        padding: 4px 8px;
        border-radius: 4px;
        font-weight: 500;
    }
        .badge-primary { background-color: #007bff; color: white; }
    .badge-info { background-color: #17a2b8; color: white; }
    .badge-success { background-color: #28a745; color: white; }
    .badge-warning { background-color: #ffc107; color: black; }
    .badge-secondary { background-color: #6c757d; color: white; }
");
?>