<?php

namespace common\models;

use backend\models\post\Posts;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\handbook\models\InsAgent;
use backend\modules\policy\models\PolicyOsgoDriver;
use backend\modules\translatemanager\models\Language;
use backend\modules\user\models\AgentBalanceTransaction;
use backend\modules\user\models\UserFiles;
use backend\modules\user\models\UserProduct;
use backend\modules\user\models\UserCard; // Import qo'shing
use common\library\payment\models\PaymentTransaction;
use mdm\admin\components\UserStatus;
use Yii;
use yii\base\NotSupportedException;
use yii\behaviors\TimestampBehavior;
use yii\data\ActiveDataProvider;
use yii\db\ActiveRecord;
use yii\db\Query;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;
use yii\web\Cookie;
use yii\web\IdentityInterface;
use yii\web\UnauthorizedHttpException;
use common\models\AuthAssignment;
use Exception;
use common\models\Notification;

/**
 * User model
 *
 * @property integer $id
 * @property string $username
 * @property string $password_hash
 * @property string $password_reset_token
 * @property string $verification_token
 * @property string $first_name
 * @property string $last_name
 * @property string $middle_name
 * @property string $birth_date
 * @property integer $latitude
 * @property integer $longitude
 * @property integer $region_id
 * @property integer $district_id
 * @property string $birthday
 * @property string $pinfl
 * @property string $pass_series
 * @property string $pass_number
 * @property string $image
 * @property string $email
 * @property string $phone
 * @property string $info
 * @property string $address
 * @property string $auth_key
 * @property string $github
 * @property string $google
 * @property string $facebook
 * @property string $access_token
 * @property string $expire_at
 * @property integer $status
 * @property integer $created_at
 * @property integer $updated_at
 * @property integer $user_id
 * @property integer $parent_user_id
 * @property integer $can_use_api
 * @property string $password  write-only password
 *
 *
 * @property User $agent
 * @property User[] $subAgents
 * @property UserProduct[] $userProducts
 */
class User extends ActiveRecord implements IdentityInterface
{
    const STATUS_DELETED = 0;
    const STATUS_INACTIVE = 9;
    const STATUS_ACTIVE = 10;

    const STATUS_PROFILE_NEW = 1;
    const STATUS_PROFILE_VERIFIED = 2;
    const STATUS_PROFILE_PREMIUM = 5;

    const EXPIRE_TIME = 86400 * 360; //token expiration time, 7 days valid
    const SCENARIO_USER_UPDATE = 'user-update';   // Mavjud user yangilash

    const USER_ROLE_CURATOR = 'curator';
    const USER_ROLE_AGENT = 'agent';
    const USER_ROLE_SUBAGENT = 'subagent';
    const USER_ROLE_CRM_AGENT = 'crm_agent';

    /**
     * @var mixed|string|null
     */
    public $firstName;
    public $github;
    public $google;
    public $facebook;
    public $new_password;
    public $confirm_password;
    public $firstname;
    public $lastname;
    public $app_phone;


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%user}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::className(),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['username', 'email'], 'required'],
            [['firstname', 'lastname', 'app_phone'], 'string'],
            ['new_password', 'string', 'min' => 6],
            ['confirm_password', 'compare', 'compareAttribute' => 'new_password'],
            ['status', 'default', 'value' => self::STATUS_INACTIVE],
            ['status', 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_DELETED]],
            ['balance_payment_available', 'integer', 'when' => function ($model) {
                return Yii::$app->has('user') && (Yii::$app->user->can('accessAdmin') || Yii::$app->user->can('accessAnvar'));
            }],
            [['region_id', 'district_id'], 'integer'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'first_name' => Yii::t('backend', 'First Name'),
            'last_name' => Yii::t('backend', 'Last Name'),
            'middle_name' => Yii::t('backend', 'Middle Name'),
            'birth_date' => Yii::t('backend', 'Birthday Date'),
            'phone' => Yii::t('backend', 'Phone'),
            'latitude' => Yii::t('backend', 'Latitude'),
            'longitude' => Yii::t('backend', 'Longitude'),
            'address' => Yii::t('backend', 'Address'),
            'pass_series' => Yii::t('backend', 'Pass Series'),
            'pass_number' => Yii::t('backend', 'Pass Number'),
            'status' => Yii::t('backend', 'Status'),
            'username' => Yii::t('backend', 'Username'),
            'created_at' => Yii::t('backend', 'Created At'),
            'updated_at' => Yii::t('backend', 'Updated At'),
            'can_use_api' => Yii::t('model', 'Polis orqali ma`lumot qidirish'),
            'balance_payment_available' => Yii::t('model', 'Balans orqali to\'lov qilish imkoniyati'),
            'region_id' => Yii::t('backend', 'Region'),
            'district_id' => Yii::t('backend', 'District'),
        ];
    }
    public function getUserFiles()
    {
        return $this->hasMany(UserFiles::class, ['user_id' => 'id']);
    }


    /**
     * {@inheritdoc}
     */
    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * @inheritdoc
     */
    public static function findIdentityByAccessToken($token, $type = null)
    {
        //        throw new NotSupportedException('"findIdentityByAccessToken" is not implemented.');
        $user = static::findOne(['access_token' => $token, 'status' => self::STATUS_ACTIVE]);
        if (!$user) {
            return false;
        }
        if ($user->expire_at < time()) {
            throw new UnauthorizedHttpException('the access - token expired ', -1);
        } else {
            return $user;
        }
    }
    public static function getCuratorsAsArray(): array
    {
        return ArrayHelper::map(
            self::find()
                ->joinWith('authAssignments')
                ->where(['auth_assignment.item_name' => self::USER_ROLE_CURATOR])
                ->all(),
            'id',
            'phone'
        );
    }
    public static function curatorsToOptions()
    {
        $curators = self::getCuratorsAsArray();
        $options = [];

        foreach ($curators as $index => $name) {
            $options[] = [
                'value' => $index,
                'label' => 'Kurator ' . $name
            ];
        }

        return $options;
    }


    public function getAuthAssignments()
    {
        return $this->hasMany(AuthAssignment::class, ['user_id' => 'id']);
    }


    /**
     * Finds user by username
     *
     * @param string $username
     * @return static|null
     */
    public static function findByUsername($username)
    {
        return static::findOne(['username' => $username, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * Finds user by password reset token
     *
     * @param string $token password reset token
     * @return static|null
     */
    public static function findByPasswordResetToken($token)
    {
        if (!static::isPasswordResetTokenValid($token)) {
            return null;
        }

        return static::findOne([
            'password_reset_token' => $token,
            'status' => self::STATUS_ACTIVE,
        ]);
    }

    /**
     * Finds user by verification email token
     *
     * @param string $token verify email token
     * @return static|null
     */
    public static function findByVerificationToken($token)
    {
        return static::findOne([
            'verification_token' => $token,
            'status' => self::STATUS_INACTIVE
        ]);
    }

    /**
     * Finds out if password reset token is valid
     *
     * @param string $token password reset token
     * @return bool
     */
    public static function isPasswordResetTokenValid($token)
    {
        if (empty($token)) {
            return false;
        }

        $timestamp = (int) substr($token, strrpos($token, '_') + 1);
        $expire = Yii::$app->params['user.passwordResetTokenExpire'];
        return $timestamp + $expire >= time();
    }

    /**
     * {@inheritdoc}
     */
    public function getId()
    {
        return $this->getPrimaryKey();
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthKey()
    {
        return $this->auth_key;
    }

    /**
     * {@inheritdoc}
     */
    public function validateAuthKey($authKey)
    {
        return $this->getAuthKey() === $authKey;
    }

    /**
     * Validates password
     *
     * @param string $password password to validate
     * @return bool if password provided is valid for current user
     */
    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    /**
     * Generates password hash from password and sets it to the model
     *
     * @param string $password
     */
    public function setPassword($password)
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
    }

    /**
     * Generates "remember me" authentication key
     */
    public function generateAuthKey()
    {
        $this->auth_key = Yii::$app->security->generateRandomString(64);
    }

    /**
     * Generate accessToken string
     * @throws \yii\base\Exception
     */
    public function generateAccessToken()
    {
        $this->access_token = Yii::$app->security->generateRandomString(64);
        $this->expire_at = time() + self::EXPIRE_TIME;
        return $this->access_token;
    }

    /**
     * Generates new password reset token
     */
    public function generatePasswordResetToken()
    {
        $this->password_reset_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Generates new token for email verification
     */
    public function generateEmailVerificationToken()
    {
        $this->verification_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Removes password reset token
     */
    public function removePasswordResetToken()
    {
        $this->password_reset_token = null;
    }

    public static function getStatusArray($status = null)
    {
        $statuses = [
            self::STATUS_ACTIVE => Yii::t('policy', 'АКТИВНЫЙ'),
            self::STATUS_INACTIVE => Yii::t('policy', 'НЕАКТИВНЫЙ'),
        ];

        return !empty($status) ? $statuses[$status] : $statuses;
    }

    /**
     * Status Name
     * @return string
     */
    public function getStatusName()
    {
        $array = [
            self::STATUS_ACTIVE => '<span class="text-bold text-blue">' . self::getStatusArray(self::STATUS_ACTIVE) . '</span>',
            self::STATUS_INACTIVE => '<span class="text-bold text-red">' . self::getStatusArray(self::STATUS_INACTIVE) . '</span>',
        ];

        return isset($array[$this->status]) ? $array[$this->status] : $this->status;
    }

    public function getDistrictName()
    {
        if ($this->district_id) {
            // ins_id bo'yicha qidirish (id emas!)
            $district = \backend\modules\handbook\models\HandbookFondRegion::find()
                ->where(['ins_id' => $this->district_id])
                ->one();
            return $district ? $district->name_uz : null;
        }
        return null;
    }
    public function getRegionName()
    {
        if ($this->district_id) {
            // District topish
            $district = \backend\modules\handbook\models\HandbookFondRegion::find()
                ->where(['ins_id' => $this->district_id])
                ->one();

            if ($district && $district->parent_id) {
                // Parent_id bu `id` maydoni, `ins_id` emas!
                $city = \backend\modules\handbook\models\HandbookFondRegion::find()
                    ->where(['id' => $district->parent_id])  // ins_id emas, id!
                    ->one();
                return $city ? $city->name_uz : null;
            }
        }
        return null;
    }

    /**
     * Gets query for [[UserProducts]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUserProducts()
    {
        return $this->hasMany(UserProduct::className(), ['user_id' => 'id']);
    }


    /**
     * Gets query for [[UserProducts]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getSubAgents()
    {
        return $this->hasMany(self::className(), ['user_id' => 'id']);
    }

    /**
     * Gets query for [[UserProducts]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAgent()
    {
        return $this->hasOne(self::className(), ['id' => 'user_id']);
    }


    /**
     * @return ActiveDataProvider
     */
    public function getItemsDataProvider()
    {
        $query = new ActiveDataProvider([
            'query' => UserProduct::find()->where([
                'user_id' => $this->id,
            ])->orderBy(['id' => SORT_ASC]),
            'sort' => false,
        ]);
        return $query;
    }

    public static function getActiveUsers(): array
    {
        return self::find()->andWhere(['status' => self::STATUS_ACTIVE])->andWhere(['>', 'id', 4])->all();
    }

    public static function getActiveUsersAsArray(): array
    {
        return ArrayHelper::map(self::getActiveUsers(), 'id', 'username');
    }
    /**
     * @throws \Exception
     */
    public function assignCuratorRole()
    {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole('curator');
        $auth->assign($role, $this->id);
    }
    /**
     * Subagent metodlari qoldirildi (kelajakda kerak bo'lishi mumkin)
     * Hozircha ishlatilmaydi, lekin kodda saqlanadi:
     * - assignSubAgentRole()
     * - getSubAgents()
     * - getSubAgentIds()
     * - getSubAgentList()
     */
    /**
     * @throws \Exception
     */
    public function assignAgentRole()
    {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole(self::USER_ROLE_AGENT);
        $auth->assign($role, $this->id);
    }
    /**
     * @throws \Exception
     */
    public function assignCrmAgentRole()
    {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole(self::USER_ROLE_CRM_AGENT);
        $auth->assign($role, $this->id);
    }
    /**
     * @throws \Exception
     */
    public function assignSubAgentRole()
    {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole(self::USER_ROLE_SUBAGENT);
        $auth->assign($role, $this->id);
    }

    public function getFullName()
    {
        $parts = array_filter([
            $this->last_name,
            $this->first_name,
            $this->middle_name
        ]);

        return implode(' ', $parts);
    }

    public function getFullNameShort()
    {
        $parts = array_filter([
            $this->last_name,
            $this->first_name
        ]);

        return implode(' ', $parts);
    }

    public function getFullNameId()
    {
        $parts = array_filter([
            $this->id,
            ' - ',
            $this->last_name,
            $this->first_name,
            $this->middle_name
        ]);

        return implode(' ', $parts);
    }

    /**
     * @throws \Exception
     */
    public static function getRoleName($user_id = null)
    {
        $user_id = $user_id ?: Yii::$app->user->getId();
        $role = Yii::$app->db->createCommand("
                    SELECT item_name FROM auth_assignment WHERE user_id = :user_id ")
            ->bindValue(':user_id', $user_id)->queryScalar() ?: 'guest';
        return $role;
    }



    /**
     * Agent/Subagent check - subagent kodini qoldiramiz (kelajakda kerak bo'lishi mumkin)
     * @throws \Exception
     */
    public static function checkIsAgent()
    {
        $role = self::getRoleName();
        return in_array($role, [self::USER_ROLE_AGENT, self::USER_ROLE_SUBAGENT]); // subagent qoldirildi
    }


    // Agent vs Subagentlarni olish funksiyasi
    public static function getAgentSubAgentIds($user_id)
    {
        // Foydalanuvchi roli tekshiriladi
        $role = (new Query())
            ->select(['item_name'])
            ->from('auth_assignment')
            ->where(['user_id' => $user_id])
            ->scalar();

        // Agar foydalanuvchi admin bo'lsa, faqat self::self::USER_ROLE_AGENT roliga ega bo'lgan userlarni olish
        if (Yii::$app->user->can('admin')) {
            // 1. Agentlarni olish (faqat self::self::USER_ROLE_AGENT roliga ega userlar)
            $agentIds = (new Query())
                ->select(['user_id'])
                ->from('auth_assignment')
                ->where(['item_name' => self::USER_ROLE_AGENT])
                ->column();

            // 2. Ushbu agentlarning subagentlarini olish
            $subAgentIds = (new Query())
                ->select(['id'])
                ->from('user')
                ->where(['user_id' => $agentIds])
                ->column();

            // Agentlar + subagentlarni birga qaytarish
            return array_merge($agentIds, $subAgentIds);
        } else {
            // Agar user oddiy agent bo‘lsa, faqat o‘zining subagentlarini qaytarish
            return (new Query())
                ->select(['id'])
                ->from('user')
                ->where(['user_id' => $user_id])
                ->column();
        }
    }

    // Subagentlarni olish funksiyasi
    public static function getSubAgentIds($user_id, $filter = false)
    {
        // Faqat o‘zining subagentlarini qaytarish
        if ($filter) {
            $query = (new Query())
                ->select(['id'])
                ->from('user')
                ->where(['id' => $user_id])
                ->column();
        } else {
            $query = (new Query())
                ->select(['id'])
                ->from('user')
                ->where(['user_id' => $user_id])
                ->orWhere(['id' => $user_id])
                ->column();
        }
        return $query;
    }

    // Agentlarni olish funksiyasi
    public static function getAgentList($user_id = null, $filter = false)
    {
        $role_name = null;
        if (empty($user_id)) {
            $user_id = Yii::$app->user->getId();
            // Foydalanuvchi roli tekshiriladi
            $role_name = (new Query())
                ->select(['item_name'])
                ->from('auth_assignment')
                ->where(['user_id' => $user_id])
                ->scalar();
        }


        if ($role_name == User::USER_ROLE_CURATOR) {

            // 1. Kuratorlarni olish (faqat self::self::USER_ROLE_AGENT roliga ega userlar)
            $agentIds = (new Query())
                ->select(['user_id'])
                ->from('auth_assignment')
                ->where(['item_name' => self::USER_ROLE_AGENT])
                ->column();

            // Faqat o‘zining subagentlarini qaytarish
            $subAgents = User::find()
                ->where(['id' => $agentIds])
                ->andWhere(['user_id' => $user_id])
                ->orderBy(['last_name' => SORT_ASC, 'first_name' => SORT_ASC, 'middle_name' => SORT_ASC])
                ->all();
        } elseif ($role_name == User::USER_ROLE_AGENT) {

            // 1. Agentlarni olish (faqat self::self::USER_ROLE_AGENT roliga ega userlar)
            $agentIds = (new Query())
                ->select(['user_id'])
                ->from('auth_assignment')
                ->where(['item_name' => self::USER_ROLE_AGENT])
                ->column();


            // Faqat o‘zining subagentlarini qaytarish
            $subAgents = User::find()
                ->where(['id' => $agentIds])
                ->andWhere(['user_id' => $user_id])
                ->orderBy(['last_name' => SORT_ASC, 'first_name' => SORT_ASC, 'middle_name' => SORT_ASC])
                ->all();
        } else {
            // 1. Agentlarni olish (faqat self::self::USER_ROLE_AGENT roliga ega userlar)
            $agentIds = (new Query())
                ->select(['user_id'])
                ->from('auth_assignment')
                ->where(['item_name' => self::USER_ROLE_AGENT])
                ->column();

            // Barcha sub/agentlarini qaytarish
            $subAgents = User::find()
                ->where(['id' => $agentIds])
                ->orderBy(['last_name' => SORT_ASC, 'first_name' => SORT_ASC, 'middle_name' => SORT_ASC])
                ->all();
        }

        $item_list = [];
        if (!empty($subAgents)) {
            /* @var User $agent */
            foreach ($subAgents as $agent) {
                $item_list[$agent->id] = $agent->phone;
            }
        }

        return $item_list;
    }

    public static function agentsListToOptions($user_id = null, $filter = false): array
    {
        $agents = self::getAgentList($user_id, $filter);
        $options = [];

        foreach ($agents as $id => $name) {
            $options[] = [
                'value' => $id,
                'label' => $name,
            ];
        }

        return $options;
    }

    public static function getAgentsAndCuratorsListToOption()
    {
        $agent_ids = self::agentsListToOptions();
        $curator_ids = self::curatorsToOptions();
        $both = array_merge($agent_ids, $curator_ids);

        return $both;
    }

    // Subagentlarni olish funksiyasi
    public static function getSubAgentList($user_id = null, $filter = false)
    {
        $item_list = [];

        $role_name = null;
        if (empty($user_id)) {
            $user_id = Yii::$app->user->getId();
            // Foydalanuvchi roli tekshiriladi
            $role_name = (new Query())
                ->select(['item_name'])
                ->from('auth_assignment')
                ->where(['user_id' => $user_id])
                ->scalar();
            if ($role_name != self::USER_ROLE_CURATOR) {
                $user_id = null;
            }
        }
        if (!empty($user_id)) {
            // Faqat o‘zining subagentlarini qaytarish
            $subAgents = User::find()
                ->where(['user_id' => $user_id])
                ->orderBy(['last_name' => SORT_ASC, 'first_name' => SORT_ASC, 'middle_name' => SORT_ASC])
                ->all();
            if (!empty($subAgents)) {
                /* @var User $agent */
                foreach ($subAgents as $agent) {
                    $item_list[$agent->id] = $agent->getFullName();
                }
            }
        }

        return $item_list;
    }



    /**
     * @param $length
     * @return false|string
     */
    public static function couponCodeGenerator()
    {
        $coupon_generated = randomString();
        if ((self::findOne(['referral_code' => $coupon_generated])) != null) {
            $coupon_generated = self::couponCodeGenerator();
        }
        return $coupon_generated;
    }

    /**
     * @return false|string|null
     */
    public static function getReferralCode($user_id = null)
    {
        $user_id = empty($user_id) ? Yii::$app->user->id : $user_id;
        /* @var $model self */
        $model = self::find()->where(['id' => $user_id])->one();
        if (empty($model->referral_code)) {
            $promo = self::couponCodeGenerator();
        } else {
            $promo = $model->referral_code;
        }
        $model->referral_code = $promo;

        $prop_name = 'referral_code';
        $promo_tmp = mb_strtoupper($promo);
        $model->$prop_name = $promo_tmp;
        if ($model->isAttributeChanged($prop_name) && !$model->save(false)) {
            Yii::warning($model->errors);
            _send_error('InsAgent promo not saved', json_encode($model->errors, JSON_UNESCAPED_UNICODE));
        }

        return $model->referral_code;
    }

    /**
     * @return false|string|null
     */
    public static function getReferralUrl($user_id = null)
    {
        $referral_code = self::getReferralCode($user_id);
        $baseUrl = Yii::$app->params['tg.BotUrl'];
        return $baseUrl . '?start=' . $referral_code;
    }


    /**
     * @param $code
     * @return array
     */
    public static function counterSource($code, $lang = null)
    {
        $length = mb_strlen($code);
        $prefix = null;
        if ($length > 5) {
            $prefix = mb_substr($code, 0, 2);
            $code = mb_substr($code, 2);
        }
        //        Yii::warning("\n\n\nINS AGENT counterSource\n\n\n");
        //        Yii::warning("\n\n$prefix\n\n");
        //        Yii::warning("\n\n$code\n\n");
        $code_ar = explode('p-', $code);
        if (!empty($code_ar[1]) && is_numeric(trim($code_ar[1]))) {
            $code = trim($code_ar[1]);
        }
        //        Yii::warning("\n\n\nINS AGENT counterSource CODE\n\n\n");
        //        Yii::warning("\n\n$code\n\n");
        $column_name = 'referral_count';
        $url = '/policy/osgo/calculate';
        if (!empty($prefix)) {
            $prefix_list = InsAgent::_getPromoPrefixList();
            if (!empty($prefix_list)) {
                foreach ($prefix_list as $prefix_i => $link) {
                    if ($prefix_i == mb_strtolower($prefix)) {
                        $url = $link;
                    }
                }
            }
        }
        $column_name = mb_strtolower($column_name);
        $sourceModel = (is_numeric($code)) ? self::findOne(['id' => $code]) : self::findOne(['referral_code' => $code]);
        $sid = null;
        if (!empty($sourceModel)) {
            $sourceModel->updateCounters([$column_name => 1]);
            $sid = $sourceModel->id;
            $session = Yii::$app->session;
            $session['source_promo_id'] = [
                'number' => $sid,
                'lifetime' => 3600 * 24 * 365 * 10,
            ];
            $cookie = new Cookie([
                'name' => 'source_promo_id',
                'domain' => '',
                'value' => $sid,
                'expire' => time() + 86400 * 365 * 10
            ]);
            Yii::$app->response->cookies->add($cookie);
        }
        if (!empty($lang)) {
            $langModel = Language::findOne(['language' => mb_strtolower($lang)]);
            $lang = !empty($langModel->language_id) ? $langModel->language_id : $lang;
            Yii::$app->language = $lang;
            $cookie = new Cookie([
                'name' => 'language',
                'domain' => '',
                'value' => $lang,
                'expire' => time() + 86400 * 30
            ]);
            Yii::$app->response->cookies->add($cookie);
        }
        $response = [
            $url,
            's_p_id' => $sid,
        ];
        return $response;
    }

    /**
     * Gets query for [[UserCards]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUserCards()
    {
        return $this->hasMany(UserCard::class, ['user_id' => 'id']);
    }

    /**
     * Gets active user cards
     *
     * @return \yii\db\ActiveQuery
     */
    public function getActiveUserCards()
    {
        return $this->hasMany(UserCard::class, ['user_id' => 'id'])->andWhere(['is_active' => true]);
    }

    /**
     * Get primary card (first active card)
     *
     * @return UserCard|null
     */
    public function getPrimaryCard()
    {
        return $this->getActiveUserCards()->one();
    }

    /**
     * Check if user has cards
     *
     * @return bool
     */
    public function hasCards()
    {
        return $this->getActiveUserCards()->count() > 0;
    }



    /**
     * Kurator uchun agentlarni olish
     */
    public static function getAgentsByCurator($curatorId): array
    {
        return User::find()
            ->joinWith(['authAssignments' => function ($query) {
                $query->where(['item_name' => self::USER_ROLE_AGENT]);
            }])
            ->where(['user.user_id' => $curatorId])
            ->all();
    }

    /**
     * Auth assignments relation qo'shish
     */


    /**
     * Konkurs ishtirokchilarini olish (faqat agentlar)
     * @return array [user_id => display_name]
     */
    public static function getContestParticipants()
    {
        try {
            // 1. Auth assignment dan agent user ID larni olish
            $userIds = (new \yii\db\Query())
                ->select('user_id')
                ->from('auth_assignment')
                ->where(['item_name' => 'agent'])
                ->column();

            if (empty($userIds)) {
                return [];
            }

            // 2. User ID lar bo'yicha faol agentlarni olish
            $users = self::find()
                ->where(['status' => self::STATUS_ACTIVE])
                ->andWhere(['IN', 'id', $userIds])
                ->all();

            $result = [];
            foreach ($users as $user) {
                $result[$user->id] = $user->getContestDisplayName();
            }

            return $result;
        } catch (Exception $e) {
            Yii::error("User::getContestParticipants xatolik: " . $e->getMessage(), 'contest-participants');
            return [];
        }
    }


    /**
     * Mavjud rollarni tekshirish
     */
    public static function getAvailableRoles()
    {
        try {
            $roles = Yii::$app->db->createCommand(
                "SELECT DISTINCT item_name FROM auth_assignment"
            )->queryColumn();

            return $roles;
        } catch (Exception $e) {
            // Agar jadval yo'q bo'lsa yoki xatolik bo'lsa
            return ['administrator', 'moderator', 'translator']; // default
        }
    }

    /**
     * User rolini xavfsiz olish
     */
    public function getUserMainRole()
    {
        try {
            $role = Yii::$app->db->createCommand("
            SELECT item_name FROM auth_assignment WHERE user_id = :user_id LIMIT 1
        ")->bindValue(':user_id', $this->id)->queryScalar();

            return $role ?: 'user';
        } catch (Exception $e) {
            return 'user';
        }
    }

    /**
     * Contest display name - faqat agentlar uchun
     */
    public function getContestDisplayName()
    {
        $fullName = trim($this->first_name . ' ' . $this->last_name);
        $displayName = !empty($fullName) ? $fullName : $this->username;

        // Faqat "Agent" yozish - role check kerak emas
        return $displayName . ' (Agent)';
    }
    /**
     * @param bool $unreadOnly
     * @param int|null $limit
     * @return array|ActiveRecord[]
     */
    public function getNotifications(bool $unreadOnly = false, int $limit = null)
    {
        $query = Notification::find()->where(['to_user_id' => $this->id]);

        if ($unreadOnly) {
            $query->andWhere(['is_read' => false]);
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->orderBy(['created_at' => SORT_DESC])->all();
    }

    // ===== BALANCE-RELATED METHODS =====

    /**
     * Get relation for balance transactions
     * @return \yii\db\ActiveQuery
     */
    public function getBalanceTransactions()
    {
        return $this->hasMany(AgentBalanceTransaction::className(), ['user_id' => 'id']);
    }

    /**
     * Get total earnings from all paid orders
     * @param int|null $userId
     * @param int|null $dateFrom timestamp
     * @param int|null $dateTo timestamp
     * @return float
     */
    public static function getTotalEarnings($userId = null, $dateFrom = null, $dateTo = null)
    {
        $userId = $userId ?? Yii::$app->user->id;

        $query = (new Query())
            ->from('agent_balance_ledger')
            ->where(['user_id' => $userId])
            ->andWhere(['transaction_type' => AgentBalanceTransaction::TRANSACTION_TYPE_EARNING]);



        if ($dateFrom) $query->andWhere(['>=', 'created_at', $dateFrom]);
        if ($dateTo) $query->andWhere(['<=', 'created_at', $dateTo]);

        // Calculate earnings: sum of (total_amount * agent_percent/100) where agent_percent > 0
        $sum = $query->sum('ABS(amount)');

        return (float) ($sum ?? 0);
    }

    /**
     * Get total spending from balance payments
     * @param int|null $userId
     * @param int|null $dateFrom timestamp
     * @param int|null $dateTo timestamp
     * @return float
     */
    public static function getTotalSpending($userId = null, $dateFrom = null, $dateTo = null)
    {
        $userId = $userId ?? Yii::$app->user->id;

        $query = (new Query())
            ->from('agent_balance_ledger')
            ->where(['user_id' => $userId])
            ->andWhere(['transaction_type' => 'spending']);


        if ($dateFrom) $query->andWhere(['>=', 'created_at', $dateFrom]);
        if ($dateTo) $query->andWhere(['<=', 'created_at', $dateTo]);

        // Amount is negative for spending, so we use ABS to get positive value
        $sum = $query->sum('ABS(amount)');

        return (float) ($sum ?? 0);
    }

    /**
     * Get available balance = earnings - spending
     * Calculated on-the-fly from database
     * @param int|null $userId
     * @param int|null $dateFrom timestamp
     * @param int|null $dateTo timestamp
     * @return float
     */
    public static function getAvailableBalance($userId = null, $dateFrom = null, $dateTo = null)
    {
        $earnings = self::getTotalEarnings($userId, $dateFrom, $dateTo);
        $spending = self::getTotalSpending($userId, $dateFrom, $dateTo);

        Yii::error("Insufficient balance for user $userId. earnings: {$earnings}");
        Yii::error("Insufficient balance for user $userId. spending: {$spending}");
        return intval($earnings - $spending);
    }

    /**
     * Alias for getAvailableBalance for consistency
     * @param int|null $userId
     * @return float
     */
    public static function getBalance($userId = null)
    {
        return AgentBalanceTransaction::getUserCurrentBalance($userId);
    }

    /**
     * Check if user has sufficient balance for a purchase
     * @param float $amount
     * @param int|null $userId
     * @return bool
     */
    public static function hasSufficientBalance($amount, $userId = null)
    {
        $balance = self::getBalance($userId);
        return $balance >= $amount;
    }

    /**
     * Get balance transactions for a date range
     * @param int|null $dateFrom timestamp
     * @param int|null $dateTo timestamp
     * @param int|null $userId
     * @return \yii\db\ActiveQuery
     */
    public static function getBalanceTransactionsQuery($dateFrom = null, $dateTo = null, $userId = null)
    {
        $userId = $userId ?? Yii::$app->user->id;

        return \backend\modules\user\models\AgentBalanceTransaction::getUserTransactions($userId, $dateFrom, $dateTo);
    }

    public static function allowedPhones()
    {
        $allowedPhones = [
            '998940481840',
            '998901804949',
            '998992261020'
        ];
        return $allowedPhones;
    }
}
