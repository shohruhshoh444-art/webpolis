<?php
namespace frontend\components;

use yii\captcha\CaptchaAction;

class NumericCaptchaAction extends CaptchaAction
{
    protected function generateVerifyCode()
    {
        $length = mt_rand($this->minLength, $this->maxLength);
        $digits = '0123456789';
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $digits[mt_rand(0, 9)];
        }
        return $code;
    }
}
