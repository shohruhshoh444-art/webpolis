<?php

namespace frontend\modules\v1\models;

use common\models\User;
use Yii;
use yii\base\Model;

/**
 * Login form
 */
class LoginFormApi extends Model
{

    public $username;
    public $password;
    public $rememberMe = true;
    public $access_token = null;

    private $_user;


    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            // username and password are both required
            [['username', 'password'], 'required', 'message' => false],
            // rememberMe must be a boolean value
            ['rememberMe', 'boolean'],
            // password is validated by validatePassword()
            ['password', 'validatePassword'],
        ];
    }

    /**
     * Validates the password.
     * This method serves as the inline validation for password.
     *
     * @param string $attribute the attribute currently being validated
     * @param array $params the additional name-value pairs given in the rule
     */
    public function validatePassword($attribute, $params)
    {
        if (!$this->hasErrors()) {
            $user = $this->getUser();
            if (!$user || !$user->validatePassword($this->password)) {
                $this->addError($attribute, 'Неверный phone или пароль.');
            }
        }
    }

    /**
     * Logs in a user using the provided username and password.
     *
     * @return bool whether the user is logged in successfully
     */
    public function login()
    {
        Yii::warning("\n\nLOGIN->login\n");
        Yii::warning($this->attributes);
        if ($this->validate()) {
//            return Yii::$app->user->login($this->getUser(), $this->rememberMe ? 3600 * 24 * 30 : 0);
            if ($this->getUser()) {
                $this->access_token = $this->_user->generateAccessToken();
                $this->_user->save();
                Yii::$app->user->login($this->_user, User::EXPIRE_TIME);
                return $this->access_token;
            }
        } else {
            Yii::warning("\n\nLOGIN->login NOT VALIDATE\n\n");
            Yii::warning($this->errors);
            return $this->errors;
        }
        return false;
    }


    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'username' => \app\widgets\BlocksWidget::widget(['slug' => 'Login']),
            'password' => \app\widgets\BlocksWidget::widget(['slug' => 'Пароль']),
            'rememberMe' => \app\widgets\BlocksWidget::widget(['slug' => 'Запомни меня']),
        ];
    }

    /**
     * Finds user by [[username]]
     *
     * @return User|null
     */
    protected function getUser()
    {
        if ($this->_user === null) {
            $this->_user = User::findByUsername(clear_phone_full($this->username));
        }

        return $this->_user;
    }
}
