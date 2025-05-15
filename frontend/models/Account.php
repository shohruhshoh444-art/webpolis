<?php

namespace frontend\models;

use common\models\User;
use Yii;
use yii\base\Model;
use yii\imagine\Image;
use yii\web\UploadedFile;

/**
 * Customer Account model.
 *
 * @property string $firstName
 * @property string $lastName
 * @property string $email
 * @property string $phone
 * @property string $image
 * @property string $district
 * @property string $address
 *
 */
class Account extends Model
{

    public $firstName;
    public $lastName;
    public $phone;
    public $image;
    public $file;
    public $message;
    /**
     * @var mixed|string
     */

    private $_user;

    const SCENARIO_UPDATE = 'update';
    const SCENARIO_UPDATE_IMG = 'updateImage';

//            [['image'], 'image', 'skipOnEmpty' => true, 'extensions' => ['png', 'jpg', 'jpeg'], 'wrongExtension' => '{extensions} files only', 'on' => 'update', 'maxSize' => 1024 * 1024 * 2],
//            [['image'], 'image', 'skipOnEmpty' => false, 'maxSize' => 1024 * 1024 * 5, 'extensions' => ['png, jpg, jpeg'], 'on' => 'update',],
//            [['image'], 'image', 'skipOnEmpty' => false, 'extensions' => 'png, jpg'],
//            ['file', 'validateImage',],

    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['firstName', 'lastName'], 'trim',],
            [['firstName'], 'required',],
            [['firstName', 'lastName'], 'string', 'min' => 2, 'max' => 32,],
            [['image'], 'image', 'checkExtensionByMimeType' => false, 'maxSize' => 1024 * 1024 * 5,],
            ['image', 'validateImage', 'skipOnEmpty' => false, 'skipOnError' => false,],
//            'skipOnEmpty' => false, 'skipOnError' => true
        ];
    }


    public function validateImage($attribute): bool
    {
        $file = UploadedFile::getInstance($this, $attribute);
//        dd($file);
        if (!empty($file)) {
            $ext = pathinfo($file->name, PATHINFO_EXTENSION);
            $checkImageExtension = in_array($ext, self::imageFormats());
            if (!$checkImageExtension) {
                $this->addError($attribute, 'Rasm formati png, jpg, jpeg formatlarda va 5MB dan ortmagan holda bo\'lishi kerak!');
                return false;
            }
        }
        return true;
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'firstName' => Yii::t('model', 'Имя'),
            'lastName' => Yii::t('model', 'Фамилия'),
            'image' => Yii::t('model', 'Изображение'),
            'phone' => Yii::t('model', 'Телефон'),
        ];
    }

//    public function beforeVAlidate()
//    {
//        $file = UploadedFile::getInstance($this, 'image');
//        if (!empty($file)) {
//            $ext = pathinfo($file->name, PATHINFO_EXTENSION);
//            $generateName = $file->name . '_' . time() . ".{$ext}";
//            $path = Yii::getAlias('@uploadsPath') . '/users/' . $generateName;
////            dd($file);
//            if ($file->saveAs($path)) {
////                    dd($this->image);
//                $this->image = Yii::getAlias('@uploadsUrl') . '/users/' . $generateName;
//            } else {
//                Yii::$app->session->addFlash('error', Yii::t('frontend', 'ma\'lumotlar notog\'ri formatda kiritildi Iltimos tekshirib qaytadan urinib ko\'ring !'));
//            }
//        }
//    }
//
    /**
     * @inheritdoc
     */
    public function beforeValidate(): bool
    {
        if (parent::beforeValidate()) {
            if ($file = UploadedFile::getInstance($this, 'image')) {
                $ext = pathinfo($file->name, PATHINFO_EXTENSION);
                $generateName = $file->name . '_' . time() . ".{$ext}";
                $path = Yii::getAlias('@uploadsPath') . '/users/' . $generateName;
                if ($file->saveAs($path)) {
                    $this->image = Yii::getAlias('@uploadsUrl') . '/users/' . $generateName;
                } else {
                    Yii::$app->session->addFlash('error', _generate_error($this->errors));
                }
            }
            return true;
        } else {
            return false;
        }
    }

    public static function imageFormatEach(): string
    {
        $ext_array = ['jpg', 'png', 'jpeg'];
//        extract($ext_array);
        foreach ($ext_array as $key => $ext) {
            echo $ext;
        }
        return true;
    }

    public static function imageFormats(): array
    {
        return [
            'jpg', 'png', 'jpeg',
        ];
    }

    /**
     * Update user up.
     * @param integer $userId
     * @return bool
     */
    public function update(int $userId): bool
    {
        $user = User::findOne($userId);

        $user->first_name = $this->firstName;
        $user->last_name = $this->lastName;
//        dd($this->image);
        if (!empty($this->image)) {
            $user->image = $this->image;
        }
        return $user->save();
    }
}