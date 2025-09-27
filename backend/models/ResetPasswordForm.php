<?php
namespace backend\models;

use yii\base\Model;
use Yii;

class ResetPasswordForm extends Model
{
    public $phone;
    public $otp;
    public $password;
    public $retypePassword;

    public function rules()
    {
        return [
            [['phone', 'otp', 'password', 'retypePassword'], 'required'],
            [['phone', 'otp', 'password', 'retypePassword'], 'string'],
            ['retypePassword', 'compare', 'compareAttribute' => 'password', 'message' => Yii::t('app', "Passwords don't match")],
        ];
    }

    public function attributeLabels()
    {
        return [
            'phone' => Yii::t('policy', 'App Phone'),
            'otp' => Yii::t('backend', 'OTP Code'),
            'password' => Yii::t('backend', 'Password'),
            'retypePassword' => Yii::t('app', 'Retype Password'),
        ];
    }
}
