<?php

namespace common\validators;

use Yii;
use yii\validators\Validator;

/**
 * PINFL (Personal Identification Number of Physical Persons) Validator
 *
 * Validates Uzbekistan PINFL format and checksum both on server and client side.
 */
class PinflValidator extends Validator
{
    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();
        if ($this->message === null) {
            $this->message = Yii::t('validation', 'PINFL xato yoki yaroqsiz');
        }
    }

    /**
     * Server-side validation
     * @inheritdoc
     */
    public function validateAttribute($model, $attribute)
    {
        $value = $model->$attribute;

        if (empty($value)) {
            return;
        }

        if (check_pinfl($value) !== 1) {
            $this->addError($model, $attribute, $this->message);
        }
    }

    /**
     * Client-side validation
     * @inheritdoc
     */
    public function clientValidateAttribute($model, $attribute, $view)
    {
        $message = json_encode($this->message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return <<<JS
(function() {
    var pinfl = value.trim();

    if (pinfl === '') {
        return;
    }

    // Check if PINFL is 14 digits
    if (pinfl.length !== 14 || !/^\d{14}$/.test(pinfl)) {
        messages.push($message);
        return;
    }

    // Check first digit (1-6)
    var firstDigit = parseInt(pinfl.charAt(0));
    if (firstDigit < 1 || firstDigit > 6) {
        messages.push($message);
        return;
    }

    // Determine century based on first digit
    var yearPrefix = '20'; // Default for 5, 6
    if (firstDigit === 3 || firstDigit === 4) {
        yearPrefix = '19';
    } else if (firstDigit === 1 || firstDigit === 2) {
        yearPrefix = '18';
    }

    // Extract date parts
    var day = parseInt(pinfl.substring(1, 3));
    var month = parseInt(pinfl.substring(3, 5));
    var year = parseInt(yearPrefix + pinfl.substring(5, 7));

    // Validate date
    var date = new Date(year, month - 1, day);
    if (date.getFullYear() !== year || date.getMonth() !== (month - 1) || date.getDate() !== day) {
        messages.push($message);
        return;
    }

    // Calculate checksum with weights [7, 3, 1, 7, 3, 1, 7, 3, 1, 7, 3, 1, 7]
    var weights = [7, 3, 1, 7, 3, 1, 7, 3, 1, 7, 3, 1, 7];
    var sum = 0;

    for (var i = 0; i < 13; i++) {
        sum += parseInt(pinfl.charAt(i)) * weights[i];
    }

    var checkDigit = parseInt(pinfl.charAt(13));
    var calculatedCheck = sum % 10;

    if (calculatedCheck !== checkDigit) {
        messages.push($message);
    }
})();
JS;
    }
}