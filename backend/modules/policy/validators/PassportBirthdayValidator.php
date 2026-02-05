<?php


namespace backend\modules\policy\validators;

use backend\modules\policy\models\Provider;
use Yii;
use yii\validators\Validator;

/**
 * PassportBirthdayValidator - Passport seriyasi, raqami va tug'ilgan sanani API orqali tekshiradi
 *
 * Ishlatilishi:
 * [
 *     ['birthday', 'pass_sery', 'pass_num'],
 *     PassportBirthdayValidator::class,
 *     'on' => [self::SCENARIO_SITE_STEP_SHORT_FORM_BIRTH],
 * ],
 *
 * @package backend\modules\policy\validators
 */
class PassportBirthdayValidator extends Validator
{
    /**
     * @var string Passport seriyasi attributi
     */
    public $passSeryAttribute = 'pass_sery';

    /**
     * @var string Passport raqami attributi
     */
    public $passNumAttribute = 'pass_num';

    /**
     * @var string Tug'ilgan sana attributi
     */
    public $birthdayAttribute = 'birthday';

    /**
     * @var bool Tekshirishni skip qilish (masalan, owner_is_applicant = true bo'lganda)
     */
    public $skipOnEmpty = true;

    /**
     * @var string API tekshirish URL
     */
    public $checkUrl;

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        if ($this->message === null) {
            $this->message = Yii::t('policy', 'Kiritilgan ma\'lumotlar bo\'yicha natija topilmadi');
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
        // Agar bu driver modeli bo'lsa
        if ($model instanceof \backend\modules\policy\models\PolicyOsgoDriver) {
            $passSery = $model->{$this->passSeryAttribute};
            $passNum = $model->{$this->passNumAttribute};
            $birthday = $model->{$this->birthdayAttribute};
        } else {
            // PolicyOsgo modeli uchun - app_ prefixi bilan
            $appPassSery = 'app_pass_sery';
            $appPassNum = 'app_pass_num';
            $appBirthday = 'app_birthday';

            // Agar owner_is_applicant = true bo'lsa, owner ma'lumotlarini tekshiramiz
            if ($model->owner_is_applicant) {
                $passSery = $model->owner_pass_sery;
                $passNum = $model->owner_pass_num;
                $birthday = $model->owner_birthday;
            } else {
                $passSery = $model->{$appPassSery};
                $passNum = $model->{$appPassNum};
                $birthday = $model->{$appBirthday};
            }
        }

        // Ma'lumotlar to'liq kiritilmagan bo'lsa, skip
        if (empty($passSery) || empty($passNum) || empty($birthday)) {
            return;
        }

        // Birthday formatini tekshirish va o'zgartirish
        $birthdayFormatted = $this->formatBirthday($birthday);
        if (!$birthdayFormatted) {
            $model->addError($attribute, Yii::t('policy', 'Tug\'ilgan sana formati noto\'g\'ri'));
            return;
        }

        // API orqali tekshirish
        $items = [
            'pass_series' => mb_strtoupper($passSery),
            'pass_number' => mb_strtoupper($passNum),
            'birthday' => $birthdayFormatted,
            'driver_id' => null,
        ];

        $result = Provider::_checkPassportBirthday($items);

        if (!empty($result['ERROR']) && $result['ERROR'] > 0) {
            $errorMessage = !empty($result['ERROR_MESSAGE'])
                ? $result['ERROR_MESSAGE']
                : $this->message;
            $model->addError($attribute, $errorMessage);
        }
    }

    /**
     * Birthday formatini dd.mm.yyyy ga o'zgartirish
     *
     * @param string $birthday
     * @return string|false
     */
    protected function formatBirthday($birthday)
    {
        // dd.mm.yyyy formatida bo'lsa
        if (preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $birthday)) {
            return $birthday;
        }

        // yyyy-mm-dd formatida bo'lsa
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday)) {
            $dt = \DateTime::createFromFormat('Y-m-d', $birthday);
            return $dt ? $dt->format('d.m.Y') : false;
        }

        return false;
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
        $url = $this->checkUrl ?: Yii::$app->urlManager->createUrl(['policy/osgo/check-passport-birthday']);
        $message = json_encode($this->message);

        // Driver modeli yoki PolicyOsgo modeli uchun turli xil attribute nomlarini aniqlash
        if ($model instanceof \backend\modules\policy\models\PolicyOsgoDriver) {
            // Dynamicform uchun index ni olish
            $formName = $model->formName();

            return <<<JS
(function(attribute, value, messages, deferred) {
    // Attribute ID dan driver indexini olish
    var attrId = attribute.id;
    var matches = attrId.match(/policyosgodriver-(\d+)-/i);
    var driverIndex = matches ? matches[1] : '0';
    
    var passSery = $('#policyosgodriver-' + driverIndex + '-pass_sery').val();
    var passNum = $('#policyosgodriver-' + driverIndex + '-pass_num').val();
    var birthday = $('#policyosgodriver-' + driverIndex + '-birthday').val();
    
    // Agar barcha maydonlar to'ldirilmagan bo'lsa, skip
    if (!passSery || !passNum || !birthday || 
        passSery.length < 2 || passNum.length < 7 || birthday.length < 10) {
        return;
    }
    
    var def = $.Deferred();
    deferred.push(def);
    
    // Loader ko'rsatish
    if (typeof overlay_right !== 'undefined') {
        overlay_right.show();
    }
    
    $.ajax({
        url: '{$url}',
        type: 'POST',
        data: {
            pass_sery: passSery,
            pass_num: passNum,
            birthday: birthday,
            driver_id: driverIndex
        },
        success: function(response) {
            if (typeof overlay_right !== 'undefined') {
                overlay_right.hide();
            }
            
            if (response.status === 'SUCCESS' && response.found === true) {
                if (typeof toastr !== 'undefined') {
                    toastr["success"]("Ma'lumot topildi!");
                }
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
            if (typeof overlay_right !== 'undefined') {
                overlay_right.hide();
            }
            messages.push({$message});
            def.resolve();
        }
    });
})(attribute, value, messages, deferred);
JS;
        } else {
            // PolicyOsgo modeli uchun (app_ yoki owner_)
            return <<<JS
(function(attribute, value, messages, deferred) {
    var ownerIsApplicant = $('#policyosgo-owner_is_applicant').is(':checked');
    
    var passSery, passNum, birthday;
    
    if (ownerIsApplicant) {
        passSery = $('#policyosgo-owner_pass_sery').val();
        passNum = $('#policyosgo-owner_pass_num').val();
        birthday = $('#policyosgo-owner_birthday').val();
    } else {
        passSery = $('#policyosgo-app_pass_sery').val();
        passNum = $('#policyosgo-app_pass_num').val();
        birthday = $('#policyosgo-app_birthday').val();
    }
    
    // Agar barcha maydonlar to'ldirilmagan bo'lsa, skip
    if (!passSery || !passNum || !birthday || 
        passSery.length < 2 || passNum.length < 7 || birthday.length < 10) {
        return;
    }
    
    var def = $.Deferred();
    deferred.push(def);
    
    // Loader ko'rsatish
    if (typeof overlay_right !== 'undefined') {
        overlay_right.show();
    }
    
    $.ajax({
        url: '{$url}',
        type: 'POST',
        data: {
            pass_sery: passSery,
            pass_num: passNum,
            birthday: birthday,
            driver_id: null,
            is_applicant: ownerIsApplicant ? 0 : 1
        },
        success: function(response) {
            if (typeof overlay_right !== 'undefined') {
                overlay_right.hide();
            }
            
            if (response.status === 'SUCCESS' && response.found === true) {
                if (typeof toastr !== 'undefined') {
                    toastr["success"]("Ma'lumot topildi!");
                }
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
            if (typeof overlay_right !== 'undefined') {
                overlay_right.hide();
            }
            messages.push({$message});
            def.resolve();
        }
    });
})(attribute, value, messages, deferred);
JS;
        }
    }
}