<?php

namespace frontend\modules\v1\models;

use frontend\modules\sms\models\Sms;
use frontend\modules\sms\SMSApiPlayMobile;
use Yii;
use yii\base\Model;
use yii\imagine\Image;
use common\models\User;
use yii\web\UploadedFile;

/**
 *
 * @property string $username
 * @property string $password
 * @property string $email
 * @property string $first_name
 * @property string $last_name
 * @property string $image
 * @property string $phone
 * @property string $code
 * @property integer $step
 * @property integer $location_id
 * @property string $address
 * @property string $info
 * @property string $password_repeat
 * @property boolean $offer
 *
 * Signup form
 */
class SignupFormApi extends Model
{
    public $step;
    public $username;
    public $email;
    public $full_name;
    public $first_name;
    public $last_name;
    public $middle_name;
    public $birthday;
    public $invitation;
    public $image;
    public $phone;
    public $code;
    public $location_id;
    public $address;
    public $info;
    public $password;
    public $password_repeat;
    public $verify_code;
    public $offer;
    public $source;


    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
//            [['phone'], 'unique', 'targetClass' => '\common\models\User', 'targetAttribute' => 'username', 'on' => 'step_first'],
//            [['phone'], 'match', 'pattern' => '/^\+998(\d{2})-(\d{3})-(\d{4})$/', 'on' => 'step_phone'],
//            [['phone'], 'match', 'pattern' => '/^[A-Za-z0-9_]+$/u'],
            [['phone', 'first_name', 'last_name'], 'string', 'min' => 2, 'max' => 32],
            [['phone', 'first_name', 'last_name'], 'required', 'on' => 'step_0'],

            [['phone', 'password', 'password_repeat'], 'required', 'on' => 'step_first'],

            [['email'], 'trim'],
            [['email'], 'email'],
            [['email'], 'string', 'max' => 64],
            [['invitation'], 'string', 'max' => 64],

            [['birthday'], 'string', 'max' => 64],

            [['code'], 'trim'],
            [['code'], 'string', 'min' => 4],
            [['code'], 'string', 'max' => 5],
            [['phone', 'code', ], 'required', 'on' => 'step_verification'],
            ['code', 'validateVerifyCode', 'on' => 'step_verification'],

            [['phone', 'password', 'password_repeat', 'step'], 'required', 'on' => 'step_password'],
            [['password'], 'string', 'min' => 6],
            [['password_repeat'], 'compare', 'compareAttribute' => 'password', 'skipOnEmpty' => false],

            [['image'], 'string', 'max' => 255],
            [['info'], 'string'],

            [['location_id', 'step'], 'integer'],

            ['offer', 'boolean'],
            ['offer', 'required', 'requiredValue' => true, 'message' => Yii::t('validation', 'Это поле обязательно для заполнения.'), 'on' => 'step_password'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'username' => Yii::t('model', 'По номеру телефона'),
            'email' => Yii::t('model', 'Эл. адрес'),
            'first_name' => Yii::t('model', 'Имя'),
            'last_name' => Yii::t('model', 'Фамилия'),
            'image' => Yii::t('model', 'Изображение'),
            'invitation' => Yii::t('model', 'Invitation code'),
            'code' => Yii::t('model', 'Код подтверждения'),
            'phone' => Yii::t('model', 'Телефон'),
            'location_id' => Yii::t('model', 'Район'),
            'address' => Yii::t('model', 'Адрес'),
            'info' => Yii::t('model', 'Информация'),
            'password' => Yii::t('model', 'Пароль'),
            'password_repeat' => Yii::t('model', 'Повтор пароля'),
            'verify_code' => Yii::t('model', 'Код подтверждения'),
            'offer' => Yii::t('model', 'Я прочитал и принимаю'),
        ];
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
            'status' => Sms::STATUS_NOT_VERIFIED,
        ];
        if (SMSApiPlayMobile::checkSMS($condition)) {
            SMSApiPlayMobile::smsVerified($condition);
            return true;
        } else {
            $this->addError($attribute, 'Неверный код подтверждения.');
        }
        return false;
    }

    /**
     * @inheritdoc
     */
    public function beforeValidate()
    {
        if (parent::beforeValidate()) {
            $this->phone =clear_phone_full($this->phone);
            if ($file = UploadedFile::getInstance($this, 'image')) {

                $folder = '/users/';
                $directory = Yii::getAlias('@uploadsPath'.$folder);
                if (!is_dir($directory)) {
                    \yii\helpers\FileHelper::createDirectory($directory);
                }
                $folder_thumb = '/users/thumb/';
                $directory_thumb = Yii::getAlias('@uploadsPath'.$folder_thumb);
                if (!is_dir($directory_thumb)) {
                    \yii\helpers\FileHelper::createDirectory($directory_thumb);
                }
                $ext = pathinfo($file->name, PATHINFO_EXTENSION);
                $generateName = $this->phone . '_' . time() . ".{$ext}";
                $path = $directory . $generateName;
                if ($file->saveAs($path)) {
                    Image::thumbnail($path, 100, 100)
                        ->save(Yii::getAlias($directory_thumb . $generateName), ['quality' => 50]);
                    $this->image = $directory_thumb . $generateName;
                }
            }

            return true;
        } else {
            return false;
        }
    }

    /**
     * Signs user up.
     *
     * @return User|null the saved model or null if saving fails
     */
    public function signup()
    {
//        d($this->attributes);
        $this->phone = clear_phone_full($this->phone);
        if (!$this->validate()) {
            return null;
        }
//        dd($this->attributes);

        $user = new User();
        $user->username = clear_phone_full($this->phone);
        $user->first_name = $this->first_name;
        $user->last_name = $this->last_name;
        $user->middle_name = $this->middle_name;
        $user->status = User::STATUS_INACTIVE;
        $user->setPassword($this->password);
        $user->generateAuthKey();
        if ($user->save()) {
            return $user;
        }
        return null;
    }

    /**
     * Signs user up.
     *
     * @return User|null the saved model or null if saving fails
     */
    public function updateUser()
    {
//        d($this->attributes);
        $this->phone = clear_phone_full($this->phone);
        if (!$this->validate()) {
            return null;
        }
//        dd($this->attributes);

        $user = User::findOne(['username' => clear_phone_full($this->phone)]);
        $user->status = User::STATUS_INACTIVE;
        $user->setPassword($this->password);
        $user->generateAuthKey();
        if ($user->save()) {
            return $user;
        }
        return null;
    }

    public function confirmAccount()
    {
        $user = User::findOne(['username' => clear_phone_full($this->phone)]);
        $user->status = User::STATUS_ACTIVE;
        $user->generateAccessToken();
        return $user->save() ? $user->access_token : null;
    }

    /**
     * Sends an email with a link, for activate user.
     * @param User $user
     * @return bool whether the email was send
     */
    public function sendEmail($user)
    {
        try {
            return Yii::$app
                ->mailer
                ->compose(
                    ['html' => 'confirmEmail-html', 'text' => 'confirmEmail-text'],
                    ['user' => $user]
                )
                ->setFrom([Yii::$app->params['noreplyEmail'] => Yii::$app->name])
                ->setTo($user->email)
                ->setSubject('Confirm email for ' . Yii::$app->name)
                ->send();
        } catch (\Swift_SwiftException $exception) {
            $user->delete();
            return false;
        }
    }
}
