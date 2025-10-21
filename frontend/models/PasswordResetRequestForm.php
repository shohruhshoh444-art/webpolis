<?php
namespace frontend\models;

use common\models\User;
use Yii;
use yii\base\Model;

class PasswordResetRequestForm extends Model
{
    public $phone;

    public function rules()
    {
        return [
            ['phone', 'required'],
            ['phone', 'string'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'phone' => Yii::t('policy', 'App Phone'),
        ];
    }
}