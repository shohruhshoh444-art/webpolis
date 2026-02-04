<?php

namespace backend\modules\policy\models;

use common\models\User;
use common\models\UserCompany;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\Query;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "{{%company}}".
 *
 * @property int $id
 * @property string|null $name
 * @property string|null $logo
 * @property string|null $base_url_api
 * @property string|null $base_url
 * @property string|null $login
 * @property string|null $password
 * @property string|null $token
 * @property string|null $login_from
 * @property string|null $password_from
 * @property string|null $token_from
 * @property string|null $rule_osgo
 * @property string|null $rule_travel
 * @property string|null $rule_kasko
 * @property float|null $rate
 * @property float|null $osgo_limit
 * @property int|null $weight
 * @property int|null $status
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $osgo_config
 * @property int|null $status_acc
 *
 * @property string|null $ruleUrlOsgo
 *
 * @property CompanyPayment[] $companyPayments
 * @property CompanyPayment $companyPaymentPayme
 * @property CompanyPayment $companyPaymentClick
 * @property CompanyPayment $companyPaymentUzum
 * @property CompanyPayment $companyPaymentPaynet
 * @property PolicyAccident[] $policyAccidents
 * @property PolicyOsgo[] $policyOsgos
 */
class Company extends \yii\db\ActiveRecord
{
    const STATUS_ACTIVE = 1;
    const STATUS_INACTIVE = 0;
    const STATUS_DELETED = -1;

    const STATUS_ACC_ACTIVE = 1;
    const STATUS_ACC_INACTIVE = 0;

    const COMPANY_DEFAULT = 1;
    const COMPANY_KS = 1;
    const COMPANY_NEO = 2;
    const COMPANY_INSON = 3;
    const COMPANY_MY = 4;
    const COMPANY_ALSKOM = 5;
    const COMPANY_KAFOLAT = 6;
    const COMPANY_SEMURG = 7;
    const COMPANY_EUROASIA = 8;
    const COMPANY_GROSS = 9;

    const COMPANY_INGO = 0;

    const COMPANY_KS_CHAT_ID = '-4161745862';
    const COMPANY_KS_CHAT_MARK_USER = '@Ibragimov_S07 @Shohrux_505';
    const COMPANY_NEO_CHAT_ID = '-4815536471';
    const COMPANY_NEO_CHAT_MARK_USER = '@musaevsherzod @Ayxanov';
    const COMPANY_GROSS_CHAT_ID = '-4161745862';
    const COMPANY_GROSS_CHAT_MARK_USER = '@pmgross @Ali_MuhammadSodiq';
    const COMPANY_MY_CHAT_ID = '-1002551542682';
    const COMPANY_MY_CHAT_MARK_USER = ' ';
    const COMPANY_EUROASIA_CHAT_ID = '-4161745862';
    const COMPANY_EUROASIA_CHAT_MARK_USER = '@Abbos555 @sarvar1919';
    const COMPANY_DEFAULT_LOGO = '/themes/v2/assets/images/svg/site-logo.svg'; // SET DEFAULT EPOLISPLUS LOGO

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%company}}';
    }

    /**
     * @inheritdoc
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
            [['rate'], 'number'],
            [['weight', 'status', 'status_acc'], 'default', 'value' => null],
            [['weight', 'status', 'status_acc'], 'integer'],
            [['created_at', 'updated_at', 'osgo_limit', 'osgo_config'], 'safe'],
            [['name', 'logo', 'base_url_api', 'base_url', 'login', 'password', 'token', 'login_from', 'password_from', 'token_from'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('policy', 'ID'),
            'name' => Yii::t('policy', 'Name'),
            'logo' => Yii::t('policy', 'Logo'),
            'base_url_api' => Yii::t('policy', 'Base Url Api'),
            'base_url' => Yii::t('policy', 'Base Url'),
            'login' => Yii::t('policy', 'Login'),
            'password' => Yii::t('policy', 'Password'),
            'token' => Yii::t('policy', 'Token'),
            'rate' => Yii::t('policy', 'Rate'),
            'weight' => Yii::t('policy', 'Weight'),
            'status' => Yii::t('policy', 'Status'),
            'created_at' => Yii::t('policy', 'Created At'),
            'updated_at' => Yii::t('policy', 'Updated At'),
            'status_acc' => Yii::t('policy', 'Status Accident'),
        ];
    }


    /**
     * Status Array
     * @param integer|null $status
     * @return array|string
     */
    public static function getStatusArray($status = null)
    {
        $array = [
            self::STATUS_INACTIVE => Yii::t('model', 'Inactive'),
            self::STATUS_ACTIVE => Yii::t('model', 'Active'),
        ];

        return $status === null ? $array : $array[$status];
    }

    /**
     * Status Name
     * @return string
     */
    public function getStatusName()
    {
        $array = [
            self::STATUS_ACTIVE => '<span class="text-bold text-green">' . self::getStatusArray(self::STATUS_ACTIVE) . '</span>',
            self::STATUS_INACTIVE => '<span class="text-bold text-red">' . self::getStatusArray(self::STATUS_INACTIVE) . '</span>',
        ];

        return isset($array[$this->status]) ? $array[$this->status] : $this->status;
    }

    public function getRuleUrlOsgo()
    {
        return $this->rule_osgo;
    }

    /**
     * Gets query for [[PolicyAccidents]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPolicyAccidents()
    {
        return $this->hasMany(PolicyAccident::className(), ['company_id' => 'id']);
    }

    /**
     * Gets query for [[PolicyOsgos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPolicyOsgos()
    {
        return $this->hasMany(PolicyOsgo::className(), ['company_id' => 'id']);
    }

    /**
     * Gets query for [[CompanyPayments]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCompanyPayments()
    {
        return $this->hasMany(CompanyPayment::className(), ['company_id' => 'id']);
    }

    /**
     * Gets query for [[CompanyPayments]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCompanyPaymentPayme()
    {
        return $this->hasOne(CompanyPayment::className(), ['company_id' => 'id'])->andOnCondition(['status' => CompanyPayment::STATUS_ACTIVE, 'type' => CompanyPayment::PAYMENT_TYPE_PAYME]);
    }

    /**
     * Gets query for [[CompanyPayments]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCompanyPaymentClick()
    {
        return $this->hasOne(CompanyPayment::className(), ['company_id' => 'id'])->andOnCondition(['status' => CompanyPayment::STATUS_ACTIVE, 'type' => CompanyPayment::PAYMENT_TYPE_CLICK]);
    }

    /**
     * Gets query for [[CompanyPayments]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCompanyPaymentUzum()
    {
        return $this->hasOne(CompanyPayment::className(), ['company_id' => 'id'])->andOnCondition(['status' => CompanyPayment::STATUS_ACTIVE, 'type' => CompanyPayment::PAYMENT_TYPE_UZUM]);
    }

    /**
     * Gets query for [[CompanyPayments]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCompanyPaymentPaynet()
    {
        return $this->hasOne(CompanyPayment::className(), ['company_id' => 'id'])->andOnCondition(['status' => CompanyPayment::STATUS_ACTIVE, 'type' => CompanyPayment::PAYMENT_TYPE_PAYNET]);
    }

    /**
     * @return array|\yii\db\ActiveRecord[]
     */
    public static function getCompanyListAccident()
    {
        $query = Company::find()->where(['status_acc' => self::STATUS_ACC_ACTIVE]);

        if (User::checkIsAgent()) {
            $user_id = Yii::$app->user->getId();

            $restricted_companies = (new Query())
                ->select(['company_id'])
                ->from(UserCompany::tableName())
                ->where(['user_id' => $user_id])
                ->column();

            if (!empty($restricted_companies)) {
                $query->andWhere(['not in', 'id', $restricted_companies]);
            }
        }

        return $query->orderBy(['weight' => SORT_ASC])->all();
    }

    public static function getCompanyList($use_territory_id = PolicyOsgo::USE_TERRITORY_REGION_OTHER, $driver_limit = PolicyOsgo::DRIVER_UNLIMITED)
    {
        $query = Company::find()->where(['status' => Company::STATUS_ACTIVE]);

        $driver_limit == !empty($driver_limit) ? PolicyOsgo::DRIVER_LIMITED : PolicyOsgo::DRIVER_UNLIMITED;

        if (User::checkIsAgent()) {
            $user_id = Yii::$app->user->getId();

            $restricted_companies = (new Query())
                ->select(['company_id'])
                ->from(UserCompany::tableName())
                ->where(['user_id' => $user_id])
                ->column();

            if (!empty($restricted_companies)) {
                $query->andWhere(['not in', 'id', $restricted_companies]);
            }
        }

        $companies = $query->orderBy(['weight' => SORT_ASC])->all();

        if (!empty($companies)) {

            foreach ($companies as $key_c => $company)
            {
                $osgo_config = ($company->osgo_config);
                $tmp_use_t = false;
                foreach ($osgo_config as $use_t_id => $config) {
                    if ($use_territory_id == $use_t_id) {
                        $tmp_use_t = true;
                        if (($driver_limit == PolicyOsgo::DRIVER_LIMITED && (isset($config['osgo_limit']) && $config['osgo_limit'] === false)) || ($driver_limit == PolicyOsgo::DRIVER_UNLIMITED && (isset($config['osgo']) && $config['osgo'] === false))) {
                            unset($companies[$key_c]);
                        }
                    }
                }
                if (!$tmp_use_t) {
                    unset($companies[$key_c]);
                }

//                $user = Yii::$app->user->identity; //TODO check company id for only MY user after test
//                if (!empty($user)) {
//                    $allowedPhones = User::allowedPhones();
//                    // Agar foydalanuvchining telefon raqami ruxsat berilgan ro'yxatda topilmasa
//                    if (in_array($user->phone, $allowedPhones) && $company['id'] != Company::COMPANY_MY) {
//                        unset($companies[$key_c]);
//                    }
////                    elseif (!Yii::$app->user->identity->can_use_api && $company['id'] == Company::COMPANY_MY) {
////                        unset($companies[$key_c]); // TODO after test to do disable this elseif
////                    }
//                }

            }
        }

        return $companies;
    }

    public static function getCompanyListAsArray($use_territory_id = PolicyOsgo::USE_TERRITORY_REGION_CITY, $driver_limit = PolicyOsgo::DRIVER_UNLIMITED)
    {
        return ArrayHelper::map(self::getCompanyList($use_territory_id, $driver_limit), 'id', 'name');
    }

    public function fields()
    {
        $image = ($this['company']['logo'] ?? Company::COMPANY_DEFAULT_LOGO);
        return [
            'company_id' => function() {
            return $this['id'] ?? 0;
            },
            'company_name' => function() {
            return (string)$this['name'] ?? $this['company_name'];
            },
            'company_image' => function() use ($image) {
                return (string) substr($image,1);
            },
        ];
    }

    public static function getListForShortOsgoForm()
    {
        $list = [
            self::COMPANY_NEO,
            self::COMPANY_GROSS,
        ];
        return $list;
    }
    public static function getListForShortOsgoFormBirth()
    {
        $list = [
            self::COMPANY_MY,
            self::COMPANY_EUROASIA,
            self::COMPANY_KAFOLAT,
        ];
        return $list;
    }
}
