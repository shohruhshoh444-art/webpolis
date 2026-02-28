<?php

namespace backend\modules\policy\validators;

use backend\modules\policy\models\Provider;
use backend\modules\policy\models\PolicyOsgo;
use Yii;
use yii\validators\Validator;

/**
 * VehicleValidator - Texnik passport ma'lumotlarini API orqali tekshiradi
 * va egasining PINFL/INN sini aniqlaydi
 *
 * Ishlatilishi:
 * [
 *     ['tech_pass_series', 'tech_pass_number', 'vehicle_gov_number'],
 *     VehicleValidator::class,
 *     'on' => [self::SCENARIO_SITE_STEP_VEHICLE_CHECK],
 * ],
 *
 * @package backend\modules\policy\validators
 */
class VehicleValidator extends Validator
{
    /**
     * @var string Texnik passport seriyasi attributi
     */
    public $techPassSeriesAttribute = 'tech_pass_series';

    /**
     * @var string Texnik passport raqami attributi
     */
    public $techPassNumberAttribute = 'tech_pass_number';

    /**
     * @var string Davlat raqami attributi
     */
    public $vehicleGovNumberAttribute = 'vehicle_gov_number';

    /**
     * @var bool Tekshirishni skip qilish
     */
    public $skipOnEmpty = true;

    /**
     * @var string API tekshirish URL
     */
    public $checkUrl;

    /**
     * @var bool Model ga owner ma'lumotlarini yozish
     */
    public $setOwnerData = true;

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        if ($this->message === null) {
            $this->message = Yii::t('policy', 'Ma`lumotlarni olishda xatolik yuz berdi. Qayta urining!');
        }
    }

    /**
     * Server-side validation
     *
     * @param \yii\base\Model $model
     * @param string $attribute
     */
    public function validateAttribute($model, $attribute)
    {
        $techPassSeries = $model->{$this->techPassSeriesAttribute};
        $techPassNumber = $model->{$this->techPassNumberAttribute};
        $vehicleGovNumber = $model->{$this->vehicleGovNumberAttribute};

        // Ma'lumotlar to'liq kiritilmagan bo'lsa, skip
        if (empty($techPassSeries) || empty($techPassNumber) || empty($vehicleGovNumber)) {
            return;
        }

        // Minimal uzunlik tekshirish
        if (strlen($techPassSeries) < 2 || strlen($techPassNumber) < 7 || strlen($vehicleGovNumber) < 7) {
            return;
        }

        // API orqali tekshirish
        $items = [
            'tech_pass_series' => mb_strtoupper($techPassSeries),
            'tech_pass_number' => mb_strtoupper($techPassNumber),
            'vehicle_gov_number' => mb_strtoupper($vehicleGovNumber),
        ];

        $result = Provider::_checkVehicle($items);

        if (!empty($result['ERROR']) && $result['ERROR'] > 0) {
            $errorMessage = !empty($result['ERROR_MESSAGE'])
                ? $result['ERROR_MESSAGE']
                : $this->message;
            $model->addError($attribute, $errorMessage);
            return;
        }

        // Muvaffaqiyatli bo'lsa, model ga owner ma'lumotlarini yozish
        if ($this->setOwnerData && $result['found'] === true) {
            // owner_fy ni o'rnatish (0 - fiz, 1 - yur)
            if ($model->hasAttribute('owner_fy') || property_exists($model, 'owner_fy')) {
                $model->owner_fy = $result['owner_fy'] ?? $result['fizur'] ?? 0;
            }

            // vehicle_type_id ni o'rnatish
            if ($model->hasAttribute('vehicle_type_id') || property_exists($model, 'vehicle_type_id')) {
                $model->vehicle_type_id = $result['vehicle_type_id'] ?? 1;
            }

            // Owner PINFL yoki INN ni o'rnatish
            if ($result['owner_fy'] == PolicyOsgo::LEGAL_TYPE_YUR) {
                // Yuridik shaxs - INN
                if ($model->hasAttribute('owner_inn') || property_exists($model, 'owner_inn')) {
                    $model->owner_inn = $result['owner_inn'];
                }
            } else {
                // Jismoniy shaxs - PINFL
                if ($model->hasAttribute('owner_pinfl') || property_exists($model, 'owner_pinfl')) {
                    $model->owner_pinfl = $result['owner_pinfl'];
                }
            }
        }
    }

    /**
     * Client-side validation
     *
     * @param \yii\base\Model $model
     * @param string $attribute
     * @param \yii\web\View $view
     * @return string
     */
    public function clientValidateAttribute($model, $attribute, $view)
    {
        $url = $this->checkUrl ?: Yii::$app->urlManager->createUrl(['policy/osgo/check-vehicle']);
        $message = json_encode($this->message);
        $message404 = json_encode(Yii::t('policy', 'Transport vositasi ma\'lumotlari topilmadi. Iltimos, texnik passport ma\'lumotlarini tekshiring.'));
        $message503 = json_encode(Yii::t('policy', 'Iltimos, bir ozdan so\'ng qayta urinib ko\'ring.'));

        return <<<JS
(function(attribute, value, messages, deferred) {
    var techPassSeries = $('#policyosgo-tech_pass_series').val();
    var techPassNumber = $('#policyosgo-tech_pass_number').val();
    var vehicleGovNumber = $('#policyosgo-vehicle_gov_number').val();
    
    // Agar barcha maydonlar to'ldirilmagan bo'lsa, skip
    if (!techPassSeries || !techPassNumber || !vehicleGovNumber || 
        techPassSeries.length < 2 || techPassNumber.length < 7 || vehicleGovNumber.length < 8) {
        return;
    }
    
    var def = $.Deferred();
    deferred.push(def);
    
    var maxRetries = 3;
    var retryCount = 0;
    
    function makeRequest() {
        // Loader ko'rsatish
        if (typeof overlay !== 'undefined') {
            overlay.show();
        }
        if (typeof overlay_right !== 'undefined') {
            overlay_right.show();
        }
        
        $.ajax({
            url: '{$url}',
            type: 'POST',
            data: {
                tech_pass_series: techPassSeries,
                tech_pass_number: techPassNumber,
                vehicle_gov_number: vehicleGovNumber
            },
            success: function(response) {
                console.log('Vehicle check response:', response);
                
                // fondcode 503 - tizimda uzilish, retry qilish
                if (response.fondcode == 503 || response.ERROR == 503) {
                    if (retryCount < maxRetries - 1) {
                        retryCount++;
                        console.log('503 xatolik, qayta urinish: ' + retryCount + '/' + maxRetries);
                        if (typeof toastr !== 'undefined') {
                            toastr["info"]("Tizimga ulanilmoqda... (" + retryCount + "/" + maxRetries + ")");
                        }
                        setTimeout(makeRequest, 1000);
                        return;
                    } else {
                        // 3 marta urinishdan keyin ham xatolik
                        hideOverlays();
                        var errorMsg = {$message503};
                        if (typeof toastr !== 'undefined') {
                            toastr["error"](errorMsg);
                        }
                        messages.push(errorMsg);
                        def.resolve();
                        return;
                    }
                }
                
                hideOverlays();
                
                // fondcode 404 - transport vositasi topilmadi
                if (response.fondcode == 404 || response.ERROR == 404) {
                    var errorMsg = response.ERROR_MESSAGE || {$message404};
                    if (typeof toastr !== 'undefined') {
                        toastr["error"](errorMsg);
                    }
                    messages.push(errorMsg);
                    def.resolve();
                    return;
                }
                
                if (response.status === 'SUCCESS' && response.found === true) {
                    if (typeof toastr !== 'undefined') {
                        toastr["success"]("Transport vositasi topildi!");
                    }
                    
                    // Owner ma'lumotlarini formaga yozish
                    updateOwnerData(response);
                    
                    def.resolve();
                } else {
                    var errorMsg = response.ERROR_MESSAGE || {$message};
                    if (typeof toastr !== 'undefined') {
                        toastr["error"](errorMsg);
                    }
                    messages.push(errorMsg);
                    def.resolve();
                }
            },
            error: function() {
                hideOverlays();
                messages.push({$message});
                def.resolve();
            }
        });
    }
    
    function hideOverlays() {
        if (typeof overlay !== 'undefined') {
            overlay.hide();
        }
        if (typeof overlay_right !== 'undefined') {
            overlay_right.hide();
        }
    }
    
    function updateOwnerData(response) {
        // owner_fy ni o'rnatish
        if (response.owner_fy !== undefined || response.fizur !== undefined) {
            var ownerFy = response.owner_fy !== undefined ? response.owner_fy : response.fizur;
            $('#policyosgo-owner_fy').val(ownerFy);
            $('#owner_fy').val(ownerFy);
            
            // Fiz/Yur formani ko'rsatish/yashirish
            if (ownerFy == 1) {
                // Yuridik shaxs
                $('.pinfl-block').addClass('d-none');
                $('.inn-block').removeClass('d-none');
                
                // INN ni o'rnatish
                if (response.owner_inn) {
                    $('#policyosgo-owner_inn').val(response.owner_inn);
                    $('#owner_inn').val(response.owner_inn);
                }
            } else {
                // Jismoniy shaxs
                $('.pinfl-block').removeClass('d-none');
                $('.inn-block').addClass('d-none');
                
                // PINFL ni o'rnatish
                if (response.owner_pinfl) {
                    $('#policyosgo-owner_pinfl').val(response.owner_pinfl);
                    $('#owner_pinfl').val(response.owner_pinfl);
                }
            }
        }
        
        // vehicle_type_id ni o'rnatish
        if (response.vehicle_type_id !== undefined) {
            $('#policyosgo-vehicle_type_id').val(response.vehicle_type_id);
            $('#vehicle_type_id').val(response.vehicle_type_id);
        }
    }
    
    makeRequest();
})(attribute, value, messages, deferred);
JS;
    }
}