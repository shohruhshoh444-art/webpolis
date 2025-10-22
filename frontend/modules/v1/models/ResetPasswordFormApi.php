<?php
namespace frontend\modules\v1\models;

use Yii;
use yii\base\Model;
use yii\base\InvalidParamException;
use common\models\User;
use frontend\modules\sms\models\Sms as ModelsSms;
use frontend\modules\sms\SMSApiPlayMobile as Sms;

/**
 * Password reset form
 *
 * @property string $phone
 * @property string $code
 * @property string $password
 * @property string $password_repeat
 */
class ResetPasswordFormApi extends Model
{
    public $phone;
    public $code;
    public $password;
    public $password_repeat;

    /**
     * @var \common\models\User
     */
    private $_user;

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            ['phone', 'required', 'on' => 'step_forget_password'],
            [['phone', 'code', 'password',], 'required', 'on' => 'step_reset_password'],
            ['code', 'validateVerifyCode', 'on' => 'step_reset_password'],
            ['password', 'string', 'min' => 3, 'on' => 'step_reset_password'],
            ['password_repeat', 'compare', 'compareAttribute' => 'password', 'skipOnEmpty' => false, 'message' => Yii::t('user','Passwords don`t match.')],
            [['phone'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['phone' => 'username']],
        ];
    }


    /**
     * @inheritdoc
     */
    public function beforeValidate()
    {
        if (parent::beforeValidate()) {
            $this->phone = clear_phone_full($this->phone);
            return true;
        } else {
            return false;
        }
    }


    /**
     * Validates the password.
     * This method serves as the inline validation for password.
     *
     * @param string $attribute the attribute currently being validated
     * @param array $params the additional name-value pairs given in the rule
     */
    public function validateVerifyCode($attribute, $params)
    {
        $condition = [
            'recipient' => clear_phone_full($this->phone),
            'code' => $this->code,
            'status' => ModelsSms::STATUS_NOT_VERIFIED,
        ];
        if (Sms::checkSMS($condition)) {
            Sms::smsVerified($condition);
        } else {
            $this->addError($attribute, 'Неверный код подтверждения.');
        }
    }


    /**
     * Resets password.
     *
     * @return bool if password was reset.
     */
    public function resetPassword()
    {
        $this->_user = $this->getUser();
        if ($this->_user === null) {
            return false;
        }
        $user = $this->_user;
        $user->setPassword($this->password);
        $user->removePasswordResetToken();

        return $user->save(false);
    }


    /**
     * Finds user by [[username]]
     *
     * @return User|null
     */
    protected function getUser()
    {
        if ($this->_user === null) {
            $this->_user = User::findByUsername(clear_phone_full($this->phone));
        }

        return $this->_user;
    }


    public function sendSMS()
    {
        /* @var $user User */
        $user = User::findOne([
            'status' => User::STATUS_ACTIVE,
            'username' => $this->phone,
        ]);

        if (!$user)
            return false;

//        $password = substr(uniqid(),-6,6);
//        $user->setPassword($password);
        $sms = new Sms();
        $data = [
            [
                'recipient' => clear_phone_full($user->username),
                'priority' => ModelsSms::PRIORITY_REALTIME,
            ],
        ];
        $sms->prepareSMS($data);
        if ($sms->sendRequest()) {
            return true;
        } else {
            $this->phone = clear_phone($user->username);
            return false;
        }

    }
    /**
     * Sends an email with a link, for resetting the password.
     *
     * @return bool whether the email was send
     */
    public function sendEmail()
    {
        /* @var $user User */
        $user = User::findOne([
            'status' => User::STATUS_ACTIVE,
            'email' => $this->email,
        ]);

        if (!$user)
            return false;

        if (!User::isPasswordResetTokenValid($user->password_reset_token)) {
            $user->generatePasswordResetToken();
            if (!$user->save())
                return false;
        }

        try {
            return Yii::$app
                ->mailer
                ->compose(
                    ['html' => 'passwordResetToken-html', 'text' => 'passwordResetToken-text'],
                    ['user' => $user]
                )
                ->setFrom([Yii::$app->params['noreplyEmail'] => Yii::$app->name])
                ->setTo($this->email)
                ->setSubject('Password reset for ' . Yii::$app->name)
                ->send();
        } catch (\Swift_SwiftException $exception) {
            return false;
        }
    }
}
