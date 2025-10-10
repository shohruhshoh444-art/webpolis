<?php
namespace frontend\models;

use common\models\User;
use Yii;
use yii\base\Model;

class PasswordResetRequestForm extends Model
{
    public $old_password;
    public $new_password;
    public $confirm_password;

    public function rules()
    {
        return [
            [['old_password', 'new_password', 'confirm_password'], 'required'],
            [['old_password', 'new_password', 'confirm_password'], 'string', 'min' => 6],
            ['confirm_password', 'compare', 'compareAttribute' => 'new_password', 'message' => Yii::t('app', 'Yangi parollar mos emas.')],
        ];
    }

    public function changePassword()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        if (!$user || !$user->validatePassword($this->old_password)) {
            $this->addError('old_password', Yii::t('app', 'Eski parol noto‘g‘ri.'));
            return false;
        }

        $user->setPassword($this->new_password);
        $user->removePasswordResetToken();
        return $user->save(false);
    }
}