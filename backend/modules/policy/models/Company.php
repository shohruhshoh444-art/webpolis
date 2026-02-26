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

    const COMPANY_KS_CHAT_ID = '-5264208930';
    const COMPANY_KS_CHAT_MARK_USER = '@Ibragimov_S07 @Shohrux_505';
    const COMPANY_NEO_CHAT_ID = '-5264208930';
    const COMPANY_NEO_CHAT_MARK_USER = '@musaevsherzod @Ayxanov';
    const COMPANY_GROSS_CHAT_ID = '-5264208930';
    const COMPANY_GROSS_CHAT_MARK_USER = '@pmgross @Ali_MuhammadSodiq';
    const COMPANY_MY_CHAT_ID = '-5264208930';
    const COMPANY_MY_CHAT_MARK_USER = '@Kamoliddin5858  ';
    const COMPANY_EUROASIA_CHAT_ID = '-5264208930';
    const COMPANY_EUROASIA_CHAT_MARK_USER = '@Abbos555 @sarvar1919';
    const COMPANY_KAFOLAT_CHAT_ID = '-5264208930';
    const COMPANY_KAFOLAT_CHAT_MARK_USER = '@Kafolat_Inomiddinov @smartdevelopers_llc @i_muhutdinov @i_k_i2022';
    const COMPANY_ALSKOM_CHAT_ID = '-5264208930';
    const COMPANY_ALSKOM_CHAT_MARK_USER = '@jal0l0v @Abdulmutalib07';
    const COMPANY_DEFAULT_LOGO = '/themes/v2/assets/images/svg/site-logo.svg'; // SET DEFAULT EPOLISPLUS LOGO

    // Territory konstantalari
    const TERRITORY_TASHKENT_CITY = 1;
    const TERRITORY_TASHKENT_REGION = 2;
    const TERRITORY_ANDIJAN = 3;
    const TERRITORY_BUKHARA = 4;
    const TERRITORY_JIZZAKH = 5;
    const TERRITORY_KASHKADARYA = 6;
    const TERRITORY_KARAKALPAKSTAN = 7;
    const TERRITORY_NAVOI = 8;
    const TERRITORY_NAMANGAN = 9;
    const TERRITORY_SAMARKAND = 10;
    const TERRITORY_SYRDARYA = 11;
    const TERRITORY_SURKHANDARYA = 12;
    const TERRITORY_FERGANA = 13;
    const TERRITORY_KHOREZM = 14;

    const ALL_TERRITORIES = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14];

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


    // ============================================
    // TERRITORY METHODS
    // ============================================

    /**
     * Territory nomlari
     */
    public static function getTerritoryNames()
    {
        return [
            1  => 'г.Ташкент',
            2  => 'Ташкентская обл.',
            3  => 'Андижанская обл.',
            4  => 'Бухарская обл.',
            5  => 'Джизакская обл.',
            6  => 'Кашкадарьинская обл.',
            7  => 'Каракалпакстан',
            8  => 'Навоийская обл.',
            9  => 'Наманганская обл.',
            10 => 'Самаркандская обл.',
            11 => 'Сырдарьинская обл.',
            12 => 'Сурхандарьинская обл.',
            13 => 'Ферганская обл.',
            14 => 'Хорезмская обл.',
        ];
    }

    // ============================================
    // OSGO CONFIG METHODS
    // ============================================

    /**
     * osgo_config ni array sifatida olish
     */
    public function getOsgoConfigArray()
    {
        if (empty($this->osgo_config)) {
            return self::getDefaultOsgoConfig();
        }

        if (is_string($this->osgo_config)) {
            $decoded = json_decode($this->osgo_config, true);
            return $decoded ?: self::getDefaultOsgoConfig();
        }

        if (is_array($this->osgo_config)) {
            return $this->osgo_config;
        }

        return self::getDefaultOsgoConfig();
    }

    /**
     * Default osgo_config yaratish
     */
    public static function getDefaultOsgoConfig($enabled = false, $weight = 999)
    {
        $config = [];

        foreach (self::ALL_TERRITORIES as $territoryId) {
            $config[$territoryId] = [
                'limited' => ['enabled' => $enabled, 'weight' => $weight],
                'unlimited' => ['enabled' => $enabled, 'weight' => $weight],
            ];
        }

        return $config;
    }

    /**
     * osgo_config ni JSON ga o'girish
     */
    public function setOsgoConfigArray($config)
    {
        if (is_array($config)) {
            $this->osgo_config = json_encode($config, JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Bitta territory uchun config olish
     */
    public function getTerritoryConfig($territoryId, $limitType = 'limited')
    {
        $config = $this->getOsgoConfigArray();
        return $config[$territoryId][$limitType] ?? ['enabled' => false, 'weight' => 999];
    }

    /**
     * Form dan kelgan ma'lumotlarni saqlash
     */
    public function saveOsgoConfigFromPost($postData)
    {
        $config = [];

        foreach (self::ALL_TERRITORIES as $territoryId) {
            $config[$territoryId] = [
                'limited' => [
                    'enabled' => !empty($postData[$territoryId]['limited']['enabled']),
                    'weight' => (int)($postData[$territoryId]['limited']['weight'] ?? 999),
                ],
                'unlimited' => [
                    'enabled' => !empty($postData[$territoryId]['unlimited']['enabled']),
                    'weight' => (int)($postData[$territoryId]['unlimited']['weight'] ?? 999),
                ],
            ];
        }

        $this->osgo_config = json_encode($config, JSON_UNESCAPED_UNICODE);

        return $this->save(false, ['osgo_config']);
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

    /**
     * Kompaniyalar ro'yxatini territory va driver_limit bo'yicha filtrlash
     *
     * @param int|null $territory_id - Viloyat ID (handbook_fond_region.territory_id)
     * @param int $driver_limit - PolicyOsgo::DRIVER_LIMITED (1) yoki PolicyOsgo::DRIVER_UNLIMITED (0)
     * @param string|null $product_group - Mahsulot guruhi
     * @return Company[] - Filtrlangan va tartiblangan kompaniyalar
     */
    public static function getCompanyList($territory_id  = null, $driver_limit = PolicyOsgo::DRIVER_UNLIMITED)
    {
        $query = Company::find()->where(['status' => Company::STATUS_ACTIVE]);

        $driver_limit == !empty($driver_limit) ? PolicyOsgo::DRIVER_LIMITED : PolicyOsgo::DRIVER_UNLIMITED;

        // Agent uchun cheklangan kompaniyalarni chiqarib tashlash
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

        $companies = $query->all();

        if (empty($companies) || $territory_id === null) {
            return $companies;
        }

        // Driver limit turini aniqlash
        $limit_type = ($driver_limit == PolicyOsgo::DRIVER_LIMITED) ? 'limited' : 'unlimited';

        // Filtrlash va weight olish
        $filtered = [];
        foreach ($companies as $company) {
            $config = $company->getOsgoConfigArray();

            // Territory uchun sozlama mavjudligini tekshirish
            if (!isset($config[$territory_id][$limit_type])) {
                continue;
            }

            $territory_config = $config[$territory_id][$limit_type];

            // Yoqilganligini tekshirish
            if (empty($territory_config['enabled'])) {
                continue;
            }

            // Weight olish (default: kompaniyaning asosiy weighti)
            $weight = $territory_config['weight'] ?? $company->weight;

            $filtered[] = [
                'company' => $company,
                'weight' => $weight,
            ];
        }

        // Weight bo'yicha tartiblash (kichik = yuqori prioritet)
        usort($filtered, function($a, $b) {
            return $a['weight'] <=> $b['weight'];
        });

        // Faqat kompaniyalarni qaytarish
        return array_column($filtered, 'company');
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
            self::COMPANY_ALSKOM,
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
