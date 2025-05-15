<?php

namespace backend\modules\user\models;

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
 * @property integer $location_id
 * @property string $address
 * @property string $info
 * @property string $password_repeat
 * @property boolean $offer
 *
 * Signup form
 */
class SignupForm extends Model
{
    const SCENARIO_USER_UPDATE = 'user-update';
    public $id;
    public $username;
    public $email;
    public $first_name;
    public $last_name;
    public $middle_name;
    public $image;
    public $phone;
    public $location_id;
    public $address;
    public $info;
    public $password;
    public $password_repeat;
    public $status;
    public $verify_code;
    public $offer;


    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['username'], 'trim'],
            [['username'], 'unique', 'targetClass' => '\common\models\User',    'filter' => function ($query) {
                if ($this->scenario === self::SCENARIO_USER_UPDATE && !empty($this->id)) {
                    $query->andWhere(['not', ['id' => $this->id]]);
                }
            }],
//            [['username'], 'match', 'pattern' => '/^[A-Za-z0-9_]+$/u'],
//            [['username', 'first_name', 'last_name'], 'required'],
            [['username', 'first_name', 'last_name'], 'string', 'min' => 2, 'max' => 32],

            [['middle_name', 'status'], 'safe'],
//            [['email'], 'required'],
//            [['email'], 'email'],
//            [['email'], 'string', 'max' => 64],
//            [['email'], 'unique', 'targetClass' => '\common\models\User'],

            [['password', 'password_repeat'], 'required','except' => self::SCENARIO_USER_UPDATE],
            [['password'], 'string', 'min' => 6],
            [['password_repeat'], 'compare', 'compareAttribute' => 'password', 'skipOnEmpty' => false],
            [['first_name', 'last_name','middle_name'],'required','on' => self::SCENARIO_USER_UPDATE],
            [['image'], 'string', 'max' => 255],
            [['info'], 'string'],

            [['location_id'], 'integer'],
            [['phone'], 'required'],
            [['phone', 'address'], 'string', 'max' => 255],
            [['phone'], 'match', 'pattern' => '/^\+998 \((\d{2})\) (\d{3})-(\d{2})-(\d{2})$/'],

        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'username' => Yii::t('model', 'Имя пользователя'),
            'email' => Yii::t('model', 'Эл. адрес'),
            'first_name' => Yii::t('model', 'Имя'),
            'last_name' => Yii::t('model', 'Фамилия'),
            'image' => Yii::t('model', 'Изображение'),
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
     * @inheritdoc
     */
    public function beforeValidate()
    {
        if (parent::beforeValidate()) {
            $this->username = clear_phone_full($this->phone);

            if ($file = UploadedFile::getInstance($this, 'image')) {
                $ext = pathinfo($file->name, PATHINFO_EXTENSION);
                $generateName = $this->username . '_' . time() . ".{$ext}";
                $path = Yii::getAlias('@uploadsPath') . '/users/' . $generateName;
                if ($file->saveAs($path)) {
                    Image::thumbnail($path, 100, 100)
                        ->save(Yii::getAlias(Yii::getAlias('@uploadsPath') . '/users/thumb/' . $generateName), ['quality' => 50]);
                    $this->image = Yii::getAlias('@uploadsUrl') . '/users/thumb/' . $generateName;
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
        $user = new User();
        $user->username = $this->username;
        $user->email = $this->email;
        $user->first_name = $this->first_name;
        $user->last_name = $this->last_name;
        $user->middle_name = $this->middle_name;
        $user->image = $this->image;
        $user->phone = clear_phone_full($this->phone);
        $user->status = $this->status;
        $user->user_id = Yii::$app->user->getId();
        $user->setPassword($this->password);
        $user->generateAuthKey();

        if ($user->save()) {
            return $user;
        } else {
            Yii::$app->session->addFlash('error', _generate_error($user->errors));
            return null;
        }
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
        } catch (\Swift_SwiftException $e) {

            $title = $e->getMessage();
            $message = "Code: " . $e->getCode();
            $message .= "\nFile: " . $e->getFile();
            $message .= "\nLine: " . $e->getLine();
            _send_error($title, $message, $e);
            Yii::$app->session->addFlash('error', $title);
//            Yii::$app->session->addFlash('error', $message);
            $message = [
                $title,
                Yii::t('app', 'Пожалуйста попробуйте позже'),
            ];
//            Yii::$app->session->addFlash('error', $message);
            $user->delete();
            return false;
        }
    }

    /**
     * Locations List
     * @return array
     */
    public function getLocationsList()
    {
        return [];
    }


    public static function getStatusArray($status = null)
    {
        $statuses =  [
            User::STATUS_ACTIVE => Yii::t('policy','АКТИВНЫЙ'),
            User::STATUS_INACTIVE => Yii::t('policy','НЕАКТИВНЫЙ'),
        ];

        return !empty($status) ? $statuses[$status] : $statuses;
    }

    public function loadUpdateInformation(User $user)
    {
        $this->id = $user->id;
        $this->first_name = $user->first_name;
        $this->last_name = $user->last_name;
        $this->middle_name = $user->middle_name;
        $this->phone = $user->username;
        $this->status = $user->status;
    }
    
    public function updateUserInformation(User $user): bool
    {   
        if (!$this->validate())
            return false;
        $user->username = $this->username;
        $user->first_name = $this->first_name;
        $user->last_name = $this->last_name;
        $user->middle_name = $this->middle_name;
        $user->phone = clear_phone_full($this->phone);
        $user->status = $this->status;
        if (!empty($this->password))
        {
            $user->setPassword($this->password);
        }
        $user->generateAuthKey();

        if ($user->save()) {
            return true;
        } else {
            Yii::$app->session->addFlash('error', _generate_error($user->errors));
            return false;
        }
    }
}
