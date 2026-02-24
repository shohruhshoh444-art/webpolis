<?php

namespace backend\modules\user\models;

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\user\models\UserCard;

// BU QATORni QO'SHING
use Exception;

// BU QATORNI QO'SHING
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
 * @property string $birth_date
 * @property integer $latitude
 * @property integer $longitude
 * @property integer $can_use_api
 * @property string $pass_series
 * @property string $pass_number
 *
 * Signup form
 */
class SignupForm extends Model
{
    // SCENARIO CONSTANTS
    const SCENARIO_DEFAULT = 'default';           // Standart scenario
    const SCENARIO_USER_CREATE = 'user-create';   // Yangi user yaratish
    const SCENARIO_USER_UPDATE = 'user-update';   // Mavjud user yangilash
    const SCENARIO_PROFILE_UPDATE = 'profile-update'; // Profil yangilash (o'zini)

    // Scenario constants qo'shish
    const SCENARIO_CURATOR_CREATE = 'curator-create';
    const SCENARIO_CURATOR_UPDATE = 'curator-update';
    const SCENARIO_AGENT_CREATE = 'agent-create';    // Yangi
    const SCENARIO_AGENT_UPDATE = 'agent-update';    // Yangi
    const SCENARIO_CRM_AGENT_CREATE = 'crm-agent-create';
    const SCENARIO_CRM_AGENT_UPDATE = 'crm-agent-update';

    // Yoki oddiy:
    const SCENARIO_CREATE = 'create';
    const SCENARIO_UPDATE = 'update';

    public $id;
    public $username;
    public $email;
    public $first_name;
    public $last_name;
    public $middle_name;
    public $image;
    public $phone;
    public $birth_date;
    public $latitude;
    public $longitude;
    public $region_id;
    public $district_id;
    public $address;
    public $pass_series;    // Passport seriyasi
    public $pass_number;    // Passport raqami
    public $location_id;
    public $info;
    public $password;
    public $password_repeat;
    public $status;
    public $user_id;
    public $verify_code;
    public $offer;
    public $can_use_api;
    public $balance_payment_available; // Add new property
//    private array $cards;
    public $cards = []; // Kartalar uchun property qo'shing

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['username'], 'trim'],

            // ⭐ YANGI: Universal username unique validation
            [['username'], 'unique',
                'targetClass' => '\common\models\User',
                'message' => 'Bu username allaqachon ishlatilgan',
                'filter' => function ($query) {
                    // UPDATE scenario'larida hozirgi user'ni exclude qilish
                    if (in_array($this->scenario, [
                            self::SCENARIO_USER_UPDATE,
                            self::SCENARIO_CURATOR_UPDATE,
                            self::SCENARIO_AGENT_UPDATE
                        ]) && !empty($this->id)) {
                        $query->andWhere(['!=', 'id', $this->id]); // ⭐ TUZATILDI: 'not' o'rniga '!='
                    }
                }],

            ['latitude', 'number', 'min' => -90, 'max' => 90],
            ['longitude', 'number', 'min' => -180, 'max' => 180],
            [['username', 'first_name', 'last_name', 'can_use_api'], 'safe',],

            // Birth date validation - yangilangan
            ['birth_date', 'required', 'message' => 'Tug\'ilgan sanani kiriting'],
            ['birth_date', 'validateBirthDate'], // Custom validator


            [['middle_name', 'status','user_id', 'latitude', 'longitude', 'region_id', 'district_id', 'birth_date', 'address', 'cards', 'balance_payment_available'], 'safe'],

            //            ['birth_date', 'date', 'format' => 'php:d.m.Y', 'message' => 'Sana noto\'g\'ri formatda'],
            //            ['birth_date', 'date', 'format' => 'dd.MM.yyyy'], // aniqroq qoida
            //            [['email'], 'required'],
            //            [['email'], 'email'],
            //            [['email'], 'string', 'max' => 64],
            //            [['email'], 'unique', 'targetClass' => '\common\models\User'],


            //            ['birth_date', 'date', 'format' => 'php:d.m.Y'], // dd.mm.yyyy
            //            Database uchun (Y-m-d format)
            //            ['birth_date', 'date', 'format' => 'php:Y-m-d'],
            //            [['username'], 'match', 'pattern' => '/^[A-Za-z0-9_]+$/u'],
            //            [['username', 'first_name', 'last_name'], 'required'],

            [['password', 'password_repeat'], 'required', 'except' => [
                self::SCENARIO_USER_UPDATE,
                self::SCENARIO_CURATOR_UPDATE,  // ⭐ QO'SHILDI
                self::SCENARIO_AGENT_UPDATE     // ⭐ QO'SHILDI
            ]],
            [['password'], 'string', 'min' => 6],
            [['password_repeat'], 'compare', 'compareAttribute' => 'password', 'skipOnEmpty' => false],
            [['first_name', 'last_name', 'middle_name'], 'required', 'on' => self::SCENARIO_USER_UPDATE],
            [['image'], 'string', 'max' => 255],
            [['info', 'pass_series', 'pass_number'], 'string'],
            // Unique constraint - bir xil passport bo'lmasligi uchun
            [['pass_series', 'pass_number'], 'validateUniquePassport'],

            [['location_id', 'region_id', 'district_id'], 'integer'],
//            [['phone'], 'required'],

            // PHONE - FAQAT AGENT/SUBAGENT UCHUN REQUIRED
            // YANGI KOD:
            [['phone'], 'required',
                'when' => function ($model) {
                    // ✅ KURATOR UCHUN HAM TELEFON MAJBURIY
                    if (in_array($model->scenario, [self::SCENARIO_CURATOR_CREATE, self::SCENARIO_CURATOR_UPDATE])) {
                        return true; // ⭐ FALSE DAN TRUE GA O'ZGARTIRDIK
                    }
                    // Agent uchun telefon majburiy
                    if (in_array($model->scenario, [self::SCENARIO_AGENT_CREATE, self::SCENARIO_AGENT_UPDATE])) {
                        return true;
                    }
                    // CREATE scenario - har doim required (agent/subagent yaratiladi)
                    if ($model->scenario !== self::SCENARIO_USER_UPDATE) {
                        return true;
                    }

                    // UPDATE scenario - faqat agent/subagent uchun required
                    if (!empty($model->id)) {
                        $userRole = User::getRoleName($model->id);
                        return in_array($userRole, ['agent', 'subagent', 'curator']); // ⭐ 'curator' QO'SHILDI
                    }

                    return false;
                },
                'enableClientValidation' => false,
                'message' => 'Telefon raqami majburiy maydon'
            ],
            // ⭐ YANGI: Phone unique validation (barcha scenario'lar uchun)
            [['phone'], 'unique',
                'targetClass' => '\common\models\User',
                'message' => 'Bu telefon raqami allaqachon ishlatilgan',
                'filter' => function ($query) {
                    // UPDATE scenario'larida hozirgi user'ni exclude qilish
                    if (in_array($this->scenario, [
                            self::SCENARIO_USER_UPDATE,
                            self::SCENARIO_CURATOR_UPDATE,
                            self::SCENARIO_AGENT_UPDATE
                        ]) && !empty($this->id)) {
                        $query->andWhere(['!=', 'id', $this->id]); // ⭐ TUZATILDI: 'not' o'rniga '!='
                    }
                }],
            // ⭐ QOSHIMCHA: Username ham phone field'i bilan unique bo'lishi kerak
            [['username'], 'unique',
                'targetClass' => '\common\models\User',
                'targetAttribute' => 'phone', // username phone field'i bilan unique
                'message' => 'Bu telefon raqami allaqachon ishlatilgan',
                'filter' => function ($query) {
                    if (in_array($this->scenario, [
                            self::SCENARIO_USER_UPDATE,
                            self::SCENARIO_CURATOR_UPDATE,
                            self::SCENARIO_AGENT_UPDATE
                        ]) && !empty($this->id)) {
                        $query->andWhere(['!=', 'id', $this->id]);
                    }
                }],

//            // Phone unique validation ham qo'shish kerak:
//            [['phone'], 'unique',
//                'targetClass' => '\common\models\User',
//                'filter' => function ($query) {
//                    if ($this->scenario === self::SCENARIO_USER_UPDATE && !empty($this->id)) {
//                        $query->andWhere(['not', ['id' => $this->id]]);
//                    }
//                    // Update scenario'larda ham check qilish
//                    if (in_array($this->scenario, [self::SCENARIO_CURATOR_UPDATE, self::SCENARIO_AGENT_UPDATE]) && !empty($this->id)) {
//                        $query->andWhere(['not', ['id' => $this->id]]);
//                    }
//                },
//                'message' => 'Bu telefon raqami allaqachon ishlatilgan'
//            ],
            [['phone', 'address'], 'string', 'max' => 255],
            [['phone'], 'match', 'pattern' => '/^\+998 \((\d{2})\) (\d{3})-(\d{2})-(\d{2})$/'],

        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        $scenarios = parent::scenarios();

        // Barcha scenario'larni qo'shish
        $scenarios[self::SCENARIO_CURATOR_CREATE] = ['first_name', 'last_name', 'middle_name', 'password', 'password_repeat', 'birth_date', 'pass_series', 'pass_number', 'latitude', 'longitude', 'region_id', 'district_id', 'address', 'phone', 'status'];
        $scenarios[self::SCENARIO_CURATOR_UPDATE] = ['first_name', 'last_name', 'middle_name', 'password', 'password_repeat', 'birth_date', 'pass_series', 'pass_number', 'latitude', 'longitude', 'region_id', 'district_id', 'address', 'phone', 'status'];
        $scenarios[self::SCENARIO_AGENT_CREATE] = ['first_name', 'last_name', 'middle_name', 'password', 'password_repeat', 'birth_date', 'pass_series', 'pass_number', 'latitude', 'longitude', 'region_id', 'district_id', 'address', 'phone', 'status', 'cards'];
        $scenarios[self::SCENARIO_AGENT_UPDATE] = ['first_name', 'last_name', 'middle_name', 'password', 'password_repeat', 'birth_date', 'pass_series', 'pass_number', 'latitude', 'longitude', 'region_id', 'district_id', 'address', 'phone', 'status', 'cards'];
        $scenarios[self::SCENARIO_CRM_AGENT_CREATE] = ['first_name', 'last_name', 'middle_name', 'password', 'password_repeat', 'birth_date', 'pass_series', 'pass_number', 'latitude', 'longitude', 'region_id', 'district_id', 'address', 'phone', 'status'];
        $scenarios[self::SCENARIO_CRM_AGENT_UPDATE] = ['first_name', 'last_name', 'middle_name', 'password', 'password_repeat', 'birth_date', 'pass_series', 'pass_number', 'latitude', 'longitude', 'region_id', 'district_id', 'address', 'phone', 'status'];
        
        return $scenarios;
    }

    /**
     * Custom validator for birth_date
     */
    public function validateBirthDate($attribute, $params)
    {
        if (!empty($this->$attribute)) {
            // DD.MM.YYYY formatini tekshirish
            if (!preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $this->$attribute)) {
                $this->addError($attribute, 'Sana DD.MM.YYYY formatida bo\'lishi kerak (masalan: 15.06.1990)');
                return;
            }

            // Sanani parsing qilish
            $date = \DateTime::createFromFormat('d.m.Y', $this->$attribute);
            if ($date === false || $date->format('d.m.Y') !== $this->$attribute) {
                $this->addError($attribute, 'Noto\'g\'ri sana kiritilgan');
                return;
            }

            // Yosh chegaralarini tekshirish
            $today = new \DateTime();
            $minDate = new \DateTime('1940-01-01');

            if ($date > $today) {
                $this->addError($attribute, 'Tug\'ilgan sana bugungi kundan keyin bo\'lolmaydi');
                return;
            }

            if ($date < $minDate) {
                $this->addError($attribute, 'Tug\'ilgan sana 1940 yildan keyin bo\'lishi kerak');
                return;
            }
        }
    }

    public function validateUniquePassport($attribute, $params)
    {
        if (!empty($this->pass_series) && !empty($this->pass_number)) {
            $existingUser = User::find()
                ->where(['pass_series' => $this->pass_series, 'pass_number' => $this->pass_number])
                ->andWhere(['!=', 'id', $this->id ?? 0]) // Update uchun
                ->one();

            if ($existingUser) {
                $this->addError($attribute, 'Bu passport allaqachon ro\'yxatdan o\'tgan');
            }
        }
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
            'middle_name' => Yii::t('model', 'Middle Name'),
            'image' => Yii::t('model', 'Изображение'),
            'phone' => Yii::t('model', 'Телефон'),
            'location_id' => Yii::t('model', 'Район'),
            'address' => Yii::t('model', 'Адрес'),
            'info' => Yii::t('model', 'Информация'),
            'password' => Yii::t('model', 'Пароль'),
            'password_repeat' => Yii::t('model', 'Повтор пароля'),
            'verify_code' => Yii::t('model', 'Код подтверждения'),
            'offer' => Yii::t('model', 'Я прочитал и принимаю'),
            'birth_date' => Yii::t('model', 'Дата рождения'),
            'latitude' => Yii::t('model', 'Широта'),
            'longitude' => Yii::t('model', 'Долгота'),
            'region_id' => Yii::t('model', 'Провинция/Город'),
            'district_id' => Yii::t('model', 'Провинция/Район/Округ'),
            'pass_series' => Yii::t('model', 'Серия паспорта'),
            'pass_number' => Yii::t('model', 'Номер паспорта'),
            'can_use_api' => Yii::t('model', 'Polis orqali ma`lumot qidirish'),
            'balance_payment_available' => Yii::t('model', 'Balans orqali to\'lov qilish imkoniyati'),

        ];
    }

    /**
     * Convert birth_date from DB format (Y-m-d) to form format (d.m.Y)
     */
    private function convertDateFromDb($dateString)
    {
        if (empty($dateString)) {
            return null;
        }

        // Agar allaqachon DD.MM.YYYY formatida bo'lsa
        if (preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $dateString)) {
            return $dateString;
        }

        // Y-m-d formatidan DD.MM.YYYY ga o'tkazish
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateString)) {
            $date = \DateTime::createFromFormat('Y-m-d', $dateString);
            if ($date !== false) {
                return $date->format('d.m.Y');
            }
        }

        return $dateString;
    }

    /**
     * Convert birth_date from form format (d.m.Y) to DB format (Y-m-d)
     */
    private function convertDateToDb($dateString)
    {
        if (empty($dateString)) {
            return null;
        }

        // Agar allaqachon Y-m-d formatida bo'lsa
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateString)) {
            return $dateString;
        }

        // DD.MM.YYYY formatidan Y-m-d ga o'tkazish
        if (preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $dateString)) {
            $date = \DateTime::createFromFormat('d.m.Y', $dateString);
            if ($date !== false) {
                return $date->format('Y-m-d');
            }
        }

        return $dateString;
    }

    /**
     * @inheritdoc
     */
    public function beforeValidate()
    {
        if (parent::beforeValidate()) {

            // Kurator uchun username yaratish
//            if (in_array($this->scenario, [self::SCENARIO_CURATOR_CREATE, self::SCENARIO_CURATOR_UPDATE])) {
//                if (!empty($this->first_name) && !empty($this->last_name)) {
//                    $this->username = strtolower(
//                        $this->transliterate($this->first_name) . '_' .
//                        $this->transliterate($this->last_name) . '_' . time()
//                    );
//                } else {
//                    $this->username = 'curator_' . time() . '_' . rand(1000, 9999);
//                }
//            }
            // YANGI KOD (TO'G'RI):
            // ✅ KURATOR UCHUN HAM PHONE = USERNAME
            if (in_array($this->scenario, [self::SCENARIO_CURATOR_CREATE, self::SCENARIO_CURATOR_UPDATE])) {
                if (!empty($this->phone)) {
                    $this->username = clear_phone_full($this->phone); // ⭐ PHONE = USERNAME
                } else {
                    // Fallback (agar phone bo'sh bo'lsa - bu holat bo'lmasligi kerak validation tufayli)
                    $this->username = 'curator_' . time() . '_' . rand(1000, 9999);
                }
            } // Agent uchun telefon = username
            elseif (in_array($this->scenario, [self::SCENARIO_AGENT_CREATE, self::SCENARIO_AGENT_UPDATE])) {
                if (!empty($this->phone)) {
                    $this->username = clear_phone_full($this->phone);
                }
            } // Qolgan user scenario'lar uchun
            else {
                if ($this->scenario === self::SCENARIO_USER_UPDATE && !empty($this->id)) {
                    $userRole = User::getRoleName($this->id);
                    if (in_array($userRole, ['agent', 'subagent', 'curator']) && !empty($this->phone)) {
                        $this->username = clear_phone_full($this->phone);
                    }
                } else {
                    if (!empty($this->phone)) {
                        $this->username = clear_phone_full($this->phone);
                    }
                }
            }

//            // FAQAT AGENT/SUBAGENT UCHUN PHONE = USERNAME
//            if ($this->scenario === self::SCENARIO_USER_UPDATE && !empty($this->id)) {
//                $userRole = User::getRoleName($this->id);
//
//                // Agent/subagent uchun phone = username
//                if (in_array($userRole, ['agent', 'subagent']) && !empty($this->phone)) {
//                    $this->username = clear_phone_full($this->phone);
//                }
//                // Administrator/admin/moderator uchun username o'zgarmasin
//                // (username field'ini o'zgartirilmasin)
//
//            } else {
//                // CREATE scenario - har doim phone = username (agent/subagent yaratiladi)
//                if (!empty($this->phone)) {
//                    $this->username = clear_phone_full($this->phone);
//                }
//            }

//            $this->username = clear_phone_full($this->phone);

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

        if (!empty($this->phone)) {
            $user->phone = clear_phone_full($this->phone);
        }

        $user->email = $this->email;
        $user->first_name = $this->first_name;
        $user->last_name = $this->last_name;
        $user->middle_name = $this->middle_name;
        $user->birth_date = $this->convertDateToDb($this->birth_date);
        $user->latitude = $this->latitude;
        $user->longitude = $this->longitude;
        $user->region_id = $this->region_id;
        $user->district_id = $this->district_id;
        $user->address = $this->address;
        $user->pass_series = strtoupper($this->pass_series);
        $user->pass_number = $this->pass_number;
        $user->image = $this->image;
        $user->status = $this->status;
        $user->can_use_api = $this->can_use_api;
        $user->balance_payment_available = $this->balance_payment_available;

        $user->user_id = $this->user_id;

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
        $statuses = [
            User::STATUS_ACTIVE => Yii::t('policy', 'АКТИВНЫЙ'),
            User::STATUS_INACTIVE => Yii::t('policy', 'НЕАКТИВНЫЙ'),
        ];

        return !empty($status) ? $statuses[$status] : $statuses;
    }

    public function loadUpdateInformation(User $user)
    {
        $this->id = $user->id;
        $this->first_name = $user->first_name;
        $this->last_name = $user->last_name;
        $this->middle_name = $user->middle_name;
        $this->user_id = $user->user_id;
        // ❌ MUAMMO:
        // $this->phone = $user->username;
        // ✅ TO'G'RI:
        $this->phone = $user->phone; // username emas, phone field'ini olish
        $this->status = $user->status;
        $this->address = $user->address;

        // Birth date - DB formatdan form formatiga o'girish
        $this->birth_date = $this->convertDateFromDb($user->birth_date);
        $this->latitude = $user->latitude;
        $this->longitude = $user->longitude;
        $this->district_id = $user->district_id;
        $this->pass_series = $user->pass_series;
        $this->pass_number = $user->pass_number;
        $this->can_use_api = $user->can_use_api;
        $this->balance_payment_available = $user->balance_payment_available;

        // Kartalarni yuklash - YANGI KOD
        $this->loadUserCards($user->id);

        // Region'ni district orqali aniqlash kerak:
        if ($user->district_id) {
            // ins_id bo'yicha district topish
            $district = \backend\modules\handbook\models\HandbookFondRegion::find()
                ->where(['ins_id' => $user->district_id])
                ->one();

            if ($district && $district->parent_id) {
                // parent_id bu shahar'ning id'si
                $city = \backend\modules\handbook\models\HandbookFondRegion::findOne($district->parent_id);
                if ($city) {
                    $this->region_id = $city->ins_id;  // Shahar'ning ins_id'sini region sifatida olish
                }
            }
        }
    }

    /**
     * @throws \yii\db\Exception
     * @throws Exception
     *  updateUserInformation - ROLE ASOSIDA USERNAME UPDATE
     */
    public function updateUserInformation(User $user): bool
    {
        // ⭐ MUHIM: ID ni to'g'ri set qilish
        $this->id = $user->id;

        // ⭐ VALIDATION - agar fail bo'lsa to'xtatish
        if (!$this->validate()) {
            Yii::warning($this->errors);
            return false;
        }

        // ROLE TEKSHIRISH
        $userRole = User::getRoleName($user->id);
        $isCurrentUser = ($user->id == Yii::$app->user->getId());

        // ⭐ SECURITY O'ZGARISHLARINI TRACKING QILISH
        $securityChanges = false;

        // FAQAT AGENT/SUBAGENT/CURATOR UCHUN USERNAME VA PHONE UPDATE
        if (in_array($userRole, ['agent', 'subagent', 'curator'])) {
            if (!empty($this->phone)) {
                $newUsername = clear_phone_full($this->phone);
                $newPhone = clear_phone_full($this->phone);

                // ⭐ DOUBLE CHECK: Manual duplicate check
                if ($user->username !== $newUsername) {
                    $existingUser = User::find()
                        ->where(['username' => $newUsername])
                        ->andWhere(['!=', 'id', $user->id])
                        ->one();

                    if ($existingUser) {
                        $this->addError('phone', 'Bu telefon raqami allaqachon ishlatilgan!');
                        return false;
                    }
                }

                // Username yoki phone o'zgarganmi?
                if ($user->username !== $newUsername || $user->phone !== $newPhone) {
                    $securityChanges = true;
                    Yii::info("Security change detected: username/phone change for user {$user->id}", 'auth-update');
                }

                $this->username = $newUsername;
                $user->username = $newUsername;
                $user->phone = $newPhone;
            }
        } else {
            // ADMINISTRATOR/ADMIN/MODERATOR UCHUN - USERNAME O'ZGARMASIN
            if (!empty($this->phone)) {
                $newPhone = clear_phone_full($this->phone);
                if ($user->phone !== $newPhone) {
                    $securityChanges = true;
                    Yii::info("Security change detected: phone change for user {$user->id}", 'auth-update');
                }
                $user->phone = $newPhone; // ⭐ TYPO TUZATISH: $$newPhone -> $newPhone
            }
        }

        $user->first_name = $this->first_name;
        $user->last_name = $this->last_name;
        $user->middle_name = $this->middle_name;
        $user->status = $this->status;
        $user->address = $this->address;
        $user->user_id = $this->user_id;

        // Birth date - form formatdan DB formatiga o'girish
        $user->birth_date = $this->convertDateToDb($this->birth_date);
        $user->latitude = $this->latitude;
        $user->longitude = $this->longitude;
        $user->district_id = $this->district_id;
        $user->pass_series = strtoupper($this->pass_series);
        $user->pass_number = $this->pass_number;
        $user->can_use_api = $this->can_use_api;
        $user->balance_payment_available = $this->balance_payment_available;

        // ⭐ AUTH KEY LOGIC - FAQAT SECURITY O'ZGARISHLARIDA
        if (!empty($this->password)) {
            // PASSWORD O'ZGARSA - har doim auth key yangilash
            $user->setPassword($this->password);
            $user->generateAuthKey();
        } elseif ($securityChanges) {
            // USERNAME/PHONE O'ZGARSA - auth key yangilash
            $user->generateAuthKey();
        }

        if ($user->save()) {
            return true;
        } else {
            Yii::warning($user->errors);
            Yii::$app->session->addFlash('error', _generate_error($user->errors));
            return false;
        }
    }
//    public function updateUserInformation(User $user): bool
//    {
//        if (!$this->validate())
//            return false;
//
//        // ROLE TEKSHIRISH
//        $userRole = User::getRoleName($user->id);
//        $isCurrentUser = ($user->id == Yii::$app->user->getId()); // Hozirgi foydalanuvchimi?
//
//        // ⭐ SECURITY O'ZGARISHLARINI TRACKING QILISH
//        $securityChanges = false;
//
//        // FAQAT AGENT/SUBAGENT/CURATOR UCHUN USERNAME VA PHONE UPDATE
//        if (in_array($userRole, ['agent', 'subagent', 'curator'])) {
//            if (!empty($this->phone)) {
//                $newUsername = clear_phone_full($this->phone);
//                $newPhone = clear_phone_full($this->phone);
//
//                // Username yoki phone o'zgarganmi?
//                if ($user->username !== $newUsername || $user->phone !== $newPhone) {
//                    $securityChanges = true;
//                    Yii::info("Security change detected: username/phone change for user {$user->id}", 'auth-update');
//                }
//
//                $this->username = $newUsername;
//                $user->username = $newUsername;
//                $user->phone = $newPhone;
//            }
//        } else {
//            // ADMINISTRATOR/ADMIN/MODERATOR UCHUN - USERNAME O'ZGARMASIN
//            if (!empty($this->phone)) {
//                $newPhone = clear_phone_full($this->phone);
//                if ($user->phone !== $newPhone) {
//                    $securityChanges = true;
//                    Yii::info("Security change detected: phone change for user {$user->id}", 'auth-update');
//                }
//                $user->phone = $$newPhone;
//            }
//        }
//
//        $user->first_name = $this->first_name;
//        $user->last_name = $this->last_name;
//        $user->middle_name = $this->middle_name;
//        $user->status = $this->status;
//        $user->address = $this->address;
//
//        // Birth date - form formatdan DB formatiga o'girish
//        $user->birth_date = $this->convertDateToDb($this->birth_date);
//        $user->latitude = $this->latitude;
//        $user->longitude = $this->longitude;
//        $user->district_id = $this->district_id;
//        $user->pass_series = strtoupper($this->pass_series);
//        $user->pass_number = $this->pass_number;
//
//        // ⭐ AUTH KEY LOGIC - FAQAT SECURITY O'ZGARISHLARIDA
//        if (!empty($this->password)) {
//            // PASSWORD O'ZGARSA - har doim auth key yangilash
//            $user->setPassword($this->password);
//            $user->generateAuthKey();
//        } elseif ($securityChanges) {
//            // USERNAME/PHONE O'ZGARSA - auth key yangilash
//            $user->generateAuthKey();
//        }
//
//        if ($user->save()) {
//            return true;
//        } else {
//            Yii::$app->session->addFlash('error', _generate_error($user->errors));
//            return false;
//        }
//    }


    /**
     * User kartalarini yuklash
     */
    private function loadUserCards($userId)
    {
        try {
            $userCards = UserCard::find()
                ->where(['user_id' => $userId])
                ->all();

            $this->cards = [];
            foreach ($userCards as $card) {
                $this->cards[] = [
                    'number' => $card->card_number,
                    'name' => $card->card_name ?: 'Номсиз карта', // Bo'sh bo'lsa default nom
                ];
            }
            // DEBUG uchun
            Yii::info("Loaded " . count($this->cards) . " cards for user $userId", 'user-cards');
        } catch (\Exception $e) {
            // Xatolik bo'lsa, bo'sh array va log
            Yii::error("Error loading cards for user $userId: " . $e->getMessage(), 'user-cards');
            // Xatolik bo'lsa, bo'sh array
            $this->cards = [];
        }
    }

    private function transliterate($str)
    {
        return str_replace([' ', '.', ','], '_', strtolower($str));
    }
}
