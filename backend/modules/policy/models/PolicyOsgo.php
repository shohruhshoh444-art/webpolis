<?php

namespace backend\modules\policy\models;

use backend\behaviors\TranslateDatabaseBehavior;
use backend\models\page\SourceCounter;
use backend\modules\handbook\models\HandbookDocType;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\handbook\models\InsAgent;
use backend\modules\policy\validators\PassportBirthdayValidator;
use backend\modules\policy\validators\VehicleValidator;
use backend\modules\telegram\models\BotUser;
use backend\modules\telegram\models\BotUserMessage;
use common\components\behaviors\AuthorBehavior;
use common\components\InsuranceErrorParser;
use common\library\payment\models\PaymentTransaction;
use common\models\Settings;
use common\models\User;
use console\jobs\SyncOsgoJob;
use DateTime;
use Mpdf\Mpdf;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\data\ActiveDataProvider;
use yii\db\Exception;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use common\validators\PinflValidator;
use backend\modules\policy\models\PolicyMinikaskoTariff;

/**
 * This is the model class for table "{{%policy_osgo}}".
 *
 * @property int $id
 * @property int|null $company_id
 * @property string $start_date
 * @property string $end_date
 * @property string $policy_series
 * @property string $policy_number
 * @property int $tariff_id
 * @property double $amount_uzs
 * @property double $amount_uzs_otv
 * @property double $amount_usd
 * @property int $region_id
 * @property int $period_id
 * @property int $period
 * @property int $driver_limit_id
 * @property int $discount_id
 * @property int $citizenship_id
 * @property string $owner_orgname
 * @property string $owner_first_name
 * @property string $owner_last_name
 * @property string $owner_middle_name
 * @property string $owner_birthday
 * @property string $owner_pinfl
 * @property string $owner_inn
 * @property string $owner_pass_sery
 * @property string $owner_pass_num
 * @property string $owner_pass_issued_by
 * @property string $owner_pass_issue_date
 * @property string $owner_region
 * @property string $owner_district
 * @property string $owner_is_driver
 * @property int $owner_is_applicant
 * @property int $owner_is_pensioner
 * @property int $owner_fy
 * @property string $app_first_name
 * @property string $app_last_name
 * @property string $app_middle_name
 * @property string $app_birthday
 * @property string $app_pinfl
 * @property string $app_pass_sery
 * @property string $app_pass_num
 * @property string $app_pass_issued_by
 * @property string $app_pass_issue_date
 * @property string $app_phone
 * @property string $app_email
 * @property string $app_region
 * @property string $app_district
 * @property string $app_address
 * @property string $app_gender
 * @property string $app_inn
 * @property string $app_orgname
 * @property int $legal_type
 * @property string $vehicle_gov_number
 * @property string $tech_pass_series
 * @property string $tech_pass_number
 * @property string $tech_pass_issue_date
 * @property string $vehicle_model_name
 * @property int $vehicle_marka_id
 * @property int $vehicle_model_id
 * @property int $vehicle_type_id
 * @property int $vehicle_issue_year
 * @property string $vehicle_body_number
 * @property string $vehicle_engine_number
 * @property string $source
 * @property string $accident_id
 * @property string $is_document
 *  OSGOP/OSGOR FIELDS
 * @property string $product_type
 * @property int $vehicle_seats_count
 * @property string $contract_number
 * @property string $contract_date
 * @property string $owner_oked
 * @property string $owner_address
 * @property string $org_okonx
 * @property numeric $org_okonx_coef
 * @property numeric $org_annual_salary
 *
 * @property integer $bot_user_id
 * @property integer $ins_agent_id
 * @property string $ins_anketa_id
 * @property string $ins_policy_id
 * @property string $uuid_fond
 * @property string $ins_log
 * @property string $pay_link_payme
 * @property string $pay_link_click
 * @property string $pay_link_uzum
 * @property string $pay_link_paynet
 * @property int $status
 * @property int $created_by
 * @property int $updated_by
 * @property int $created_at
 * @property int $updated_at
 * @property string $license_seria
 * @property string $license_number
 * @property string $license_begindate
 * @property string $license_enddate
 * @property string $license_typecode
 *
 * @property string $fullFileName
 * @property string $fullPolicyNumber
 * @property string $ownerFullName
 * @property string $ownerFullPassNumber
 * @property string $appFullName
 * @property string $appFullPassNumber
 * @property string $fullTechPassNumber
 * @property string $bot_group_chat_id
 * @property int $vehicle_owner_type
 * @property int $ref_user_id
 * @property string $country
 * @property string $region_name
 * @property int|null $useTerritoryIdByGovNum
 *
 * @property int $_use_territory_id
 * @property int $_policy_price_uzs
 * @property int $_policy_price_usd
 * @property int $_ins_amount
 * @property int $_ins_plus_amount
 * @property int $_ins_docs_amount
 * @property int $offer
 * @property int $minDriverLimit
 * @property boolean $documentPolicyRequired
 * @property array $driversArray
 * @property boolean $isManual
 * @property boolean $_calculated
 *
 * @property string $baseDownloadUrl
 * @property string $downloadPolicyFondUrl
 * @property string $downloadPolicyFondUrlView
 * @property string $downloadPolicyLocalUrlFile
 * @property string $downloadPolicyPdfLocalUrl
 *
 * @property PolicyAccident $policyAccident
 * @property SourceCounter $source0
 * @property BotUser $botUser
 * @property Company $company
 * @property HandbookFondRegion $useTerritory
 * @property HandbookFondRegion $ownerRegion
 * @property HandbookFondRegion $ownerDistrict
 * @property HandbookFondRegion $appRegion
 * @property HandbookFondRegion $appDistrict
 * @property PolicyOrder $policyOrder
 * @property User $createdBy
 * @property User $updatedBy
 * @property User $refUser
 * @property PolicyOsgoDriver[] $policyOsgoDrivers
 * @property PolicyOsgoDriver[] $policyOsgoDriversApiInfo
 */
class PolicyOsgo extends \yii\db\ActiveRecord
{
    const SCENARIO_SITE_STEP_CALC_FRONT = 'site_step_calc_front';
    const SCENARIO_SITE_STEP_OSGOR_FORM = 'site_step_osgor_form';
    const SCENARIO_SITE_STEP_OSGOP_FORM = 'site_step_osgop_form';
    const SCENARIO_SITE_STEP_CALC = 'site_step_calc';
    const SCENARIO_SITE_STEP_FORM = 'site_step_form';
    const SCENARIO_SITE_STEP_SHORT_FORM = 'site_step_short_form';
    const SCENARIO_SITE_STEP_SHORT_FORM_BIRTH = 'site_step_short_form_birth';
    const SCENARIO_SITE_STEP_GAS_FORM = 'site_step_gas_form';
    const SCENARIO_SITE_POLICY_MANUAL = 'site_policy_manual';
    const SCENARIO_MINIKASKO_FORM = 'minikasko_form';

    const SCENARIO_SITE_API = 'api';

    const SCENARIO_SITE_SHORT_API = 'short_api';

    const DOCUMENT_ADD_FOR_LIMIT = false;

    const RENEW_IS_ENABLED = false;

    const ENABLE_CALCULATE_INS = true;

    const PRODUCT_MINIKASKO = 'minikasko';
    const TYPE_MINIKASKO = 267;

    public $district_id;
    public $_calculated = false;
    const CALC_TYPE_SECOND = true;

    const INSURANCE_SUM = 40000000; // UZS (2025-yilgacha)
    const INSURANCE_SUM_2026 = 80000000; // UZS (01.01.2026 dan boshlab)
    const NEW_RATES_START_DATE = '2026-01-01 00:00:00'; // Yangi tariflar boshlanish sanasi
    const INSURANCE_DOCS_SUM = 500000; // UZS
    const INSURANCE_PLUS_SUM = 10000; // UZS
    const INSURANCE_SUM_COVERAGE_HEALTH = 65; // %
    const INSURANCE_SUM_COVERAGE_PROPERTY = 35; // %

    const VEHICLE_GOV_NUMBER_LENGTH_MIN = 4;
    const VEHICLE_GOV_NUMBER_LENGTH_MAX = 9;

    const TECH_PASS_SERIES_LENGTH_MIN = 3;
    const TECH_PASS_SERIES_LENGTH_MAX = 6;

    const TECH_PASS_NUMBER_LENGTH_MIN = 5;
    const TECH_PASS_NUMBER_LENGTH_MAX = 7;

    const LEGAL_TYPE_FIZ = 0;
    const LEGAL_TYPE_YUR = 1;

    const MIN_DRIVER_LIMIT = 0;
    const MIN_DRIVER_LIMIT_1 = 1;
    const MAX_DRIVER_LIMIT = 5;

    const DEFAULT_OWNER_IS_PENSIONER = 1; // DEFAULT OWNER_IS_APPLICANT
    const DEFAULT_OWNER_IS_APPLICANT = 1; // DEFAULT OWNER_IS_APPLICANT

    const DEFAULT_OWNER_NO_APPLICANT = 0; // NOT OWNER_IS_APPLICANT

    const DEFAULT_VEHICLE_TYPE = 1; // DEFAULT VEHICLE TYPE - Passenger cars
    const DEFAULT_USE_TERRITORY_REGION = 1; // TASHKENT
    const DEFAULT_PERIOD = 2; // 1 YEAR
    const DEFAULT_DRIVER_LIMIT = 0; // UNLIMITED
    const DEFAULT_DISCOUNT = 0; // UNLIMITED

    const VEHICLE_TYPE_CAR = 1; // Легковые автомобили  0.1
    const VEHICLE_TYPE_TRACK = 6; // Грузовые автомобили  0.12
    const VEHICLE_TYPE_BUS = 9; // Автобусы и микроавтобусы  0.12
    const VEHICLE_TYPE_TRAMS = 15; // Трамваи, мотоциклы и мотороллеры, тракторы, самоходные дорожно-строительные и иные машины  0.04

    const USE_TERRITORY_REGION_CITY = 1; // Регион регистрации транспортного средства - г.Ташкент и Ташкентская область
    const USE_TERRITORY_REGION_OTHER = 2; // Регион регистрации транспортного средства - Другие регионы
    const USE_TERRITORY_REGION_DISTRICT = 3; // Регион регистрации транспортного средства - Другие регионы
    const USE_TERRITORY_REGION_CITY_2 = 15; // Регион регистрации транспортного средства - Другие регионы


    const DRIVER_LIMITED = 1; // Количество водителей - Ограничено до 5 человек
    const DRIVER_UNLIMITED = 0; // Количество водителей - Не ограничено

    const DRIVER_LIMITED_NEO = 2; // Количество водителей - Ограничено до 5 человек
    const DRIVER_UNLIMITED_NEO = 1; // Количество водителей - Не ограничено

    const PERIOD_6_MONTH = 1; // Период страхования - 6 месяцев
    const PERIOD_12_MONTH = 2; // Период страхования - 1 год
    const PERIOD_2_MONTH = 3; // Период страхования - 2 месяца
    const PERIOD_20_DAY = 4; // Период страхования - 20 день

    const PERIOD_6_MONTH_NAPP = 1; // Период страхования - 6 месяцев
    const PERIOD_12_MONTH_NAPP = 7; // Период страхования - 1 год
    const PERIOD_20_DAY_NAPP = 8; // Период страхования - 20 день
    const PERIOD_2_MONTH_NAPP = 3; // Период страхования - 2 месяца

    const PERIOD_6_MONTH_NEO = 2; // Период страхования - 6 месяцев
    const PERIOD_12_MONTH_NEO = 1; // Период страхования - 1 год

    const PERIOD_6_MONTH_GROSS = 2; // Период страхования - 6 месяцев
    const PERIOD_12_MONTH_GROSS = 1; // Период страхования - 1 год

    const PERIOD_6_MONTH_ALSKOM = 6; // Период страхования - 6 месяцев
    const PERIOD_12_MONTH_ALSKOM = 12; // Период страхования - 1 год

    const TERM_CONCLUSION_ID_12_MONTH_NAPP = 1; // Период страхования - 1 год
    const TERM_CONCLUSION_ID_SEASON_NAPP = 2; // Период страхования - Сезонного использования

    const START_DAY_MIN = 0;
    const START_DAY_MAX = 60;

    const DISCOUNT_TYPE_NO = 1; // БЕЗ ЛЬГОТ
    const DISCOUNT_TYPE_PENSIONER = 2; // ПЕНСИОНЕР
    const DISCOUNT_TYPE_PENSIONER_NEO = 7; // ПЕНСИОНЕР
    const DISCOUNT_TYPE_DISABLED_PERSON = 3; // ИНВАЛИД
    const DISCOUNT_TYPE_DISABLED_PERSON_NEO = 8; // ИНВАЛИД
    const DISCOUNT_TYPE_SECOND_WAR = 4; // УЧАСТНИК ВОЙНЫ 1941-1945 ЛИБО ПРИРАВНЕННЫМИ К НИМ ЛИЦАМИ
    const DISCOUNT_TYPE_VETERAN_OF_THE_LABOR_FRONT = 5; // ВЕТЕРАН ТРУДОВОГО ФРОНТА 1941-1945
    const DISCOUNT_TYPE_FORMER_PRISONER = 6; // БЫВШИЙ УЗНИК КОНЦЕНТРАЦИОННЫХ ЛАГЕРЕЙ
    const DISCOUNT_TYPE_WIDOW_PARENT_DEAD_SERVICE_SERVANT = 7; // ВДОВА/РОДИТЕЛЬ ПОГИБШЕГО ВОЕННОСЛУЖАЩЕГО
    const DISCOUNT_TYPE_INJURED_CHERNOBYL_NPP = 8; // ПОСТРАДАВШИЙ В ЧЕРНОБОЛЬСКОЙ АЭС
    const DISCOUNT_TYPE_PARTICIPANTS_AFGHAN_WAR = 9; // УЧАСТНИКИ АФГАНСКОЙ ВОЙНЫ

    const DEFAULT_PRODUCT_TYPE = 'osgo'; // DEFAULT PRODUCT_TYPE
    const PRODUCT_TYPE_OSGO = 'osgo'; // DEFAULT PRODUCT_TYPE
    const PRODUCT_TYPE_OSGOP = 'osgop'; // DEFAULT PRODUCT_TYPE
    const PRODUCT_TYPE_OSGOR = 'osgor'; // DEFAULT PRODUCT_TYPE
    const PRODUCT_TYPE_GAZ = 'gas'; // DEFAULT PRODUCT_TYPE

    const DEFAULT_PERIOD_OSGOP = 3; // TASHKENT

    const PERIOD_3 = 3;
    const PERIOD_6 = 6;
    const PERIOD_9 = 9;
    const PERIOD_12 = 12;

    const PERIOD_INS_3 = 7;
    const PERIOD_INS_6 = 3;
    const PERIOD_INS_12 = 4;

    const POLICY_DOWNLOAD_URL_OSGOP = 'https://ersp.e-osgo.uz/site/export-to-pdf';
    const POLICY_DOWNLOAD_URL_OSGOR = 'https://ersp.e-osgo.uz/site/export-to-pdf';
    const VEHICLE_TYPE_OSGOP_CAR = 1; // Легковые автомобили  0.1
    const VEHICLE_TYPE_OSGOP_BUS_MIN = 2; // Микроавтобусы  0.1
    const VEHICLE_TYPE_OSGOP_BUS = 3; // Автобусы 0.12
    const VEHICLE_TYPE_OSGOP_TROLLEY = 4; // Троллейбусы  0.12
    const VEHICLE_TYPE_OSGOP_TRAMS = 5; // Трамваи  0.12
    const VEHICLE_TYPE_OSGOP_METRO = 6; // Метрополитен  0.12
    const VEHICLE_TYPE_OSGOP_RAILWAY = 7; // Железнодорожный транспорт  0.12
    const VEHICLE_TYPE_OSGOP_AIR = 8; // Воздушный транспорт
    const VEHICLE_TYPE_OSGOP_OTHERS = 9; // Другие транспортные средства

    const MODEL_CAR_VALIDATE = 'model_car_validate';
    const INSURANCE_AMOUNT_GAS = 40000;

    const EXCEL_BATCH_SIZE = 1000;

    const PDF_MAX_SIZE = (285 * 1024);

    public $okonx_list = [];

    public $_vehicleTypesList;
    public $_useTerritoryRegionsList;
    public $_periodList;
    public $_driverLimitList;

    public $bot_group_chat_id = CHAT_ID_ME; // Online Sale Osgo group id

    public $_use_territory_id;
    public $_policy_price_uzs;
    public $_policy_price_usd;
    public $_ins_amount;
    public $_ins_docs_amount;
    public $_ins_plus_amount;
    public $_tmp_message;
    public $offer;

    public $sub_agent;
    public $country;
    public $region_name;

    public $driversArray;
    public $isManual = false;
    public $app_oked;
    public $kafolat_vehicle_type_id = 2; // Default to Light vehicles (2)

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%policy_osgo}}';
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        $behaviors = [
            TimestampBehavior::className(),
        ];
        if ((Yii::$app->id != 'app-console')) {
            $behaviors[] = [
                'class' => AuthorBehavior::className(),
                'value' => function ($event) {
                    $session = Yii::$app->session;
                    if (!empty($session['source_promo_id']['number'])) {
                        return $session['source_promo_id']['number'];
                    }

                    $cookie = Yii::$app->request->cookies->get('source_promo_id');
                    if ($cookie !== null) {
                        return $cookie->value;
                    }

                    /* @var $model self */
                    $model = $event->sender; // Bu sizning ActiveRecord modelingiz (masalan, Lead, Request, Order va h.k.)
                    if (!empty($model->bot_user_id)) {
                        // BotUser modelini topamiz
                        $botUser = BotUser::findOne($model->bot_user_id);

                        if (!empty($botUser->phone)) {
                            // User modelidan phone va username bir xil bo'lganini topamiz
                            /* @var $user User */
                            $user = User::find()
                                ->where(['username' => clear_phone_full($botUser->phone)])
                                ->andWhere(['status' => User::STATUS_ACTIVE])
                                ->one();
                            if ($user) {
                                return $user->id;
                            }
                        }
                    }

                    return Yii::$app->user->id; // fallback agar session/cookie yo‘q bo‘lsa
                },
            ];
        }

        return $behaviors;
    }



    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        $start_day_min = self::START_DAY_MIN;
        $start_day_max = self::START_DAY_MAX;
        $begin_Date = ($this->isNewRecord) ? date('d.m.Y', strtotime("+{$start_day_min} day", time())) : date('d.m.Y', strtotime($this->start_date));
        $end_Date = ($this->isNewRecord) ? date('d.m.Y', strtotime("+{$start_day_max} days", time())) : date('d.m.Y', strtotime($this->end_date));

        return [

            [
                [
                    'vehicle_gov_number',
                    'tech_pass_series',
                    'tech_pass_number',
                    'owner_pass_sery',
                    'owner_pass_num',
                    'owner_birthday',
                    'app_pass_sery',
                    'app_pass_num',
                    'app_birthday',
                    'app_phone',
                    'amount_uzs',
                    'start_date',
                    'driver_limit_id',
                    'period_id',
                ],
                'required',
                'on'      => self::SCENARIO_SITE_SHORT_API,
                'message' => Yii::t('validation', 'Необходимо заполнить'),
            ],

            [['vehicle_gov_number', 'tech_pass_series', 'tech_pass_number', 'driver_limit_id',], 'required', 'on' => self::SCENARIO_SITE_STEP_CALC_FRONT, 'message' => Yii::t('validation', 'Необходимо заполнить')],
            [['vehicle_type_id', '_use_territory_id', 'region_id', 'period_id', 'driver_limit_id', 'start_date', 'end_date',], 'required', 'on' => self::SCENARIO_SITE_STEP_CALC, 'message' => Yii::t('validation', 'Необходимо заполнить')],
            [['vehicle_gov_number', 'tech_pass_series', 'tech_pass_number', 'tech_pass_issue_date', 'vehicle_model_name', 'vehicle_issue_year', 'driver_limit_id', 'vehicle_body_number', 'vehicle_engine_number', 'vehicle_type_id', 'region_id', 'owner_fy', 'owner_birthday', 'owner_first_name', 'owner_last_name', 'owner_middle_name', 'owner_region', 'owner_district', 'app_phone', 'company_id', 'amount_uzs', 'start_date'], 'required', 'on' => self::SCENARIO_SITE_API, 'message' => Yii::t('validation', 'Необходимо заполнить')],
            [['vehicle_gov_number', 'tech_pass_series', 'tech_pass_number', 'vehicle_model_name', 'vehicle_type_id', 'region_id', 'vehicle_issue_year', 'app_phone', 'period', 'owner_orgname', 'vehicle_seats_count', 'start_date', 'end_date', 'license_seria', 'license_number', 'license_begindate', 'license_enddate', 'license_typecode',], 'required', 'on' => self::SCENARIO_SITE_STEP_OSGOP_FORM, 'message' => Yii::t('validation', 'Необходимо заполнить')],
            [['vehicle_gov_number', 'tech_pass_series', 'tech_pass_number', 'tech_pass_issue_date', 'vehicle_model_name', 'vehicle_type_id', 'region_id', 'vehicle_issue_year', 'tech_pass_issue_date', 'app_phone', 'owner_region', 'owner_district', 'owner_address', 'owner_orgname', 'start_date', 'end_date',], 'required', 'on' => self::SCENARIO_SITE_POLICY_MANUAL, 'message' => Yii::t('validation', 'Необходимо заполнить')],
            [['vehicle_gov_number', 'tech_pass_series', 'tech_pass_number', 'app_pass_sery', 'app_pass_num', 'app_phone', 'tariff_id', 'amount_uzs', 'amount_uzs_otv', 'start_date'], 'required', 'on' => self::SCENARIO_MINIKASKO_FORM, 'message' => Yii::t('validation', 'Необходимо заполнить')],
            [['start_date', 'end_date', 'created_by','owner_oked'], 'safe', 'on' => self::SCENARIO_SITE_STEP_FORM],
            [['owner_inn', 'owner_orgname', 'owner_address', 'owner_region', 'owner_district', 'owner_oked', 'org_okonx', 'org_annual_salary', 'start_date', 'end_date',], 'required', 'on' => self::SCENARIO_SITE_STEP_OSGOR_FORM, 'message' => Yii::t('validation', 'Необходимо заполнить')],
            [['app_phone',], 'required', 'on' => [self::SCENARIO_SITE_STEP_FORM, self::SCENARIO_SITE_STEP_GAS_FORM], 'message' => Yii::t('validation', 'Необходимо заполнить')],
            [['company_id', 'start_date', 'end_date', 'owner_birthday', 'owner_region', 'owner_district', 'owner_is_driver', 'owner_is_pensioner', 'owner_pass_issue_date', 'app_birthday', 'app_pass_issue_date', 'app_inn', 'app_orgname', 'tech_pass_issue_date', 'vehicle_type_id', 'owner_fy', 'app_region', 'app_district', 'bot_user_id', 'ins_agent_id', 'is_document', 'pay_link_payme', 'pay_link_click', 'pay_link_uzum', 'pay_link_paynet', 'vehicle_owner_type', 'ref_user_id', 'kafolat_vehicle_type_id', 'country', 'tariff_id', 'amount_uzs_otv'], 'safe'],
        [
            ['vehicle_gov_number'], 
            VehicleValidator::class, 
            'on' => [self::SCENARIO_SITE_STEP_CALC_FRONT],
            'when' => function ($model) {
                return empty($model->vehicle_owner_type);
            },
            'whenClient' => "function (attribute, value) {
                return $('input[name=\"PolicyOsgo[vehicle_owner_type]\"]:checked').length === 0;
            }"
        ],
//            [['owner_address',], 'required', 'on' => self::SCENARIO_SITE_STEP_FORM, 'message' => Yii::t('validation', 'Необходимо заполнить'),],
            [
                ['start_date',],
                'date',
                'format' => 'dd.MM.yyyy',
                'on' => [self::SCENARIO_SITE_STEP_FORM, self::SCENARIO_SITE_POLICY_MANUAL,],
                'min' => $begin_Date,
                'tooSmall' => Yii::t('validation', 'Дата начала страхования не соответствует требованиям'),
                'max' => $end_Date,
                'tooBig' => Yii::t('validation', 'Дата начала страхования не соответствует требованиям'),
            ],
            [
                ['start_date',],
                'date',
                'format' => 'dd.MM.yyyy',
                'min' => $begin_Date,
                'tooSmall' => Yii::t('validation', 'Дата начала страхования не соответствует требованиям'),
                'on' => self::SCENARIO_SITE_API
            ],
            [
                ['app_birthday', 'app_pass_sery', 'app_pass_num', 'app_last_name', 'app_first_name', 'app_middle_name', 'app_region', 'app_district',],
                'required',
                'message' => Yii::t('validation', 'Необходимо заполнить'),
                'on' => [self::SCENARIO_SITE_STEP_FORM, self::SCENARIO_SITE_POLICY_MANUAL,],
                'when' => function ($model) {
                    return !$model->owner_is_applicant;
                },
                'whenClient' => "function (attribute, value) {
                        return !($('#policyosgo-owner_is_applicant').is(':checked'));
                    }"
            ],
            [
                ['owner_pinfl', 'owner_pass_sery', 'owner_pass_num',],
                'required',
                'message' => Yii::t('validation', 'Необходимо заполнить'),
                'on' => [self::SCENARIO_SITE_STEP_FORM, self::SCENARIO_SITE_API, self::SCENARIO_SITE_POLICY_MANUAL, self::SCENARIO_SITE_STEP_SHORT_FORM,],
                'when' => function ($model) {
                    return $model->owner_fy != self::LEGAL_TYPE_YUR;
                },
                'whenClient' => "function (attribute, value) {
                        return ($('#owner_fy').val() == 0);
                    }"
            ],
            // PINFL validation
            [
                ['owner_pinfl',],
                PinflValidator::class,
                'on' => [self::SCENARIO_SITE_STEP_FORM, self::SCENARIO_SITE_API, self::SCENARIO_SITE_POLICY_MANUAL, self::SCENARIO_SITE_STEP_SHORT_FORM,],
                'when' => function ($model) {
                    return $model->owner_fy != self::LEGAL_TYPE_YUR;
                },
                'whenClient' => "function (attribute, value) {
                        return ($('#owner_fy').val() == 0);
                    }"
            ],
            [
                ['app_pinfl',],
                PinflValidator::class,
                'on' => [self::SCENARIO_SITE_API, self::SCENARIO_SITE_STEP_FORM, self::SCENARIO_SITE_API, self::SCENARIO_SITE_POLICY_MANUAL, self::SCENARIO_SITE_STEP_SHORT_FORM,],
                'when' => function ($model) {
                    return !$model->owner_is_applicant;
                },
                'whenClient' => "function (attribute, value) {
                        return !($('#policyosgo-owner_is_applicant').is(':checked'));
                    }"
            ],
            [
                ['app_birthday', 'app_pass_sery', 'app_pass_num', 'app_last_name', 'app_pinfl', 'app_first_name', 'app_middle_name',],
                'required',
                'message' => Yii::t('validation', 'Необходимо заполнить'),
                'on' => self::SCENARIO_SITE_API,
                'when' => function ($model) {
                    return !$model->owner_is_applicant;
                },
                'whenClient' => "function (attribute, value) {
                        return !($('#policyosgo-owner_is_applicant').is(':checked'));
                    }"
            ],
            [
                ['app_birthday', 'app_pass_sery', 'app_pass_num',],
                'required',
                'message' => Yii::t('validation', 'Необходимо заполнить'),
                'on' => self::SCENARIO_SITE_STEP_SHORT_FORM_BIRTH,
                'when' => function ($model) {
                    return !$model->owner_is_applicant;
                },
                'whenClient' => "function (attribute, value) {
                        return !($('#policyosgo-owner_is_applicant').is(':checked'));
                    }"
            ],
            [
                ['app_birthday', 'app_pass_sery', 'app_pass_num', ],
                PassportBirthdayValidator::class,
                'on' => [self::SCENARIO_SITE_STEP_SHORT_FORM_BIRTH, ],
                'when' => function ($model) {
                    return !$model->owner_is_applicant;
                },
                'whenClient' => "function (attribute, value) {
                        return !($('#policyosgo-owner_is_applicant').is(':checked'));
                    }"
            ],
//            [
//                'owner_address',
//                'required',
//                'message' => Yii::t('validation', 'Необходимо заполнить'),
//                'on' => [self::SCENARIO_SITE_STEP_FORM, self::SCENARIO_SITE_POLICY_MANUAL, self::SCENARIO_SITE_STEP_SHORT_FORM, self::SCENARIO_SITE_STEP_OSGOP_FORM,],
//                'when' => function ($model) {
//                    return $model->owner_fy == self::LEGAL_TYPE_YUR;
//                },
//                'whenClient' => "function (attribute, value) {
//                    return ($('#owner_fy').val() == 1);
//                }"
//            ],
            [['product_type',], 'default', 'value' => self::DEFAULT_PRODUCT_TYPE],
            [
                ['app_phone'],
                'match',
                'pattern' => '/^\+998 \((\d{2})\) (\d{3})-(\d{2})-(\d{2})$/',
                'on' => [self::SCENARIO_SITE_STEP_FORM, self::SCENARIO_SITE_STEP_OSGOR_FORM, self::SCENARIO_SITE_STEP_OSGOP_FORM, self::SCENARIO_SITE_POLICY_MANUAL, self::SCENARIO_SITE_STEP_SHORT_FORM, self::SCENARIO_SITE_STEP_SHORT_FORM_BIRTH, self::SCENARIO_MINIKASKO_FORM],
                'message' => Yii::t('validation', 'Неверный формат телефона')
            ],
            [
                ['app_phone'],
                'match',
                'pattern' => '/^(998)[0-9]{9}$/',
                'on' => self::SCENARIO_SITE_API,
                'message' => Yii::t('validation', 'Неверный формат телефона')
            ],
            [
                ['app_phone'],
                'validatePhonePattern',
                'on' => [
                    self::SCENARIO_SITE_STEP_FORM,        // OSGO uchun
                    self::SCENARIO_SITE_STEP_OSGOR_FORM,  // OSGOR uchun
                    self::SCENARIO_SITE_STEP_OSGOP_FORM,  // OSGOP uchun
                    self::SCENARIO_SITE_API,               // API uchun
                    self::SCENARIO_SITE_POLICY_MANUAL,               // Policy manual uchun
                    self::SCENARIO_SITE_STEP_SHORT_FORM,               // Policy manual uchun
                    self::SCENARIO_SITE_STEP_SHORT_FORM_BIRTH,               // Policy manual uchun
                    self::SCENARIO_MINIKASKO_FORM,
                ]
            ],
            [
                ['owner_inn'],
                'required',
                'message' => Yii::t('validation', 'Необходимо заполнить'),
                'on' => self::SCENARIO_SITE_STEP_SHORT_FORM,
                'when' => function ($model) {
                    return $model->owner_fy == self::LEGAL_TYPE_YUR;
                },
                'whenClient' => "function (attribute, value) {
                    return ($('#owner_fy').val() == 1);
                }"
            ],
            [
                ['owner_inn'],
                'match',
                'pattern' => '/^\d{9}$/',
                'message' => 'STIR 9 xonali bo‘lishi kerak',
                'on' => self::SCENARIO_SITE_STEP_SHORT_FORM,
                'when' => function ($model) {
                    return $model->owner_fy == self::LEGAL_TYPE_YUR;
                },
                'whenClient' => "function (attribute, value) {
                    return ($('#owner_fy').val() == 1);
                }"
            ],
            [
                ['app_pinfl', 'app_pass_sery', 'app_pass_num'],
                'required',
                'message' => Yii::t('validation', 'Необходимо заполнить'),
                'on' => self::SCENARIO_SITE_STEP_SHORT_FORM,
                'when' => function ($model) {
                    return !$model->owner_is_applicant;
                },
                'whenClient' => "function (attribute, value) {
                    return !($('#policyosgo-owner_is_applicant').is(':checked'));
                }"
            ],
            // owner_oked validation for OSGOP (required for legal entities)
            // owner_oked validation for OSGOP (required for legal entities)
            [
                ['owner_oked'],
                'required',
                'message' => Yii::t('validation', 'Необходимо заполнить'),
                'on' => self::SCENARIO_SITE_STEP_OSGOP_FORM,
                'when' => function ($model) {
                    return $model->owner_fy == self::LEGAL_TYPE_YUR;
                },
                'whenClient' => "function (attribute, value) {
                    return ($('#owner_fy').val() == 1);
                }"
            ],

            [['owner_is_pensioner',], 'default', 'value' => self::DEFAULT_OWNER_IS_PENSIONER],
            [['status',], 'default', 'value' => self::STATUS_NEW],
            [['amount_uzs', 'amount_usd'], 'number'],
            [['period_id', 'driver_limit_id', 'discount_id', 'citizenship_id', 'legal_type', 'vehicle_model_id', 'vehicle_issue_year', 'ins_anketa_id', 'ins_policy_id', 'status', 'created_by', 'updated_by', 'created_at', 'updated_at'], 'integer'],
            [['owner_is_applicant',], 'integer', 'except' => [self::SCENARIO_SITE_STEP_OSGOR_FORM, self::SCENARIO_MINIKASKO_FORM]],
            [['uuid_fond', 'ins_log'], 'string'],
            [['policy_series', 'policy_number', 'owner_orgname', 'owner_first_name', 'owner_last_name', 'owner_middle_name', 'owner_pinfl', 'owner_inn', 'owner_oked', 'owner_pass_sery', 'owner_pass_num', 'owner_pass_issued_by', 'app_first_name', 'app_last_name', 'app_middle_name', 'app_pinfl', 'app_pass_sery', 'app_pass_num', 'app_pass_issued_by', 'app_phone', 'app_email', 'app_address', 'app_oked', 'app_gender', 'vehicle_gov_number', 'tech_pass_series', 'tech_pass_number', 'vehicle_model_name', 'vehicle_body_number', 'vehicle_engine_number', 'source'], 'string', 'max' => 255],

            [['region_id', 'created_by', 'accident_id', 'okonx_list', 'product_type', 'owner_address', 'vehicle_seats_count', 'period', 'vehicle_marka_id', 'country'], 'safe'],

            ['offer', 'boolean'],
            ['offer', 'required', 'requiredValue' => true, 'message' => Yii::t('validation', 'Это поле обязательно для заполнения.'), 'on' => self::SCENARIO_SITE_STEP_CALC],

            // Short form validation rules for GROSS and similar companies
            [['vehicle_gov_number', 'tech_pass_series', 'tech_pass_number',], 'required', 'on' => self::SCENARIO_SITE_STEP_SHORT_FORM, 'message' => Yii::t('validation', 'Необходимо заполнить')],

            [['bot_user_id'], 'exist', 'skipOnError' => true, 'targetClass' => BotUser::className(), 'targetAttribute' => ['bot_user_id' => 'id']],
            [['accident_id'], 'exist', 'skipOnError' => true, 'targetClass' => PolicyAccident::className(), 'targetAttribute' => ['accident_id' => 'id']],
            [['company_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::className(), 'targetAttribute' => ['company_id' => 'id']],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['created_by' => 'id']],
            [['updated_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['updated_by' => 'id']],
        ];
    }

    /**
     * @param $attribute
     * @param $params
     * @throws BadRequestHttpException
     */
    public function validateVehicleNumber($attribute, $params)
    {
        $plateAndPassport = [
            'tech_pass_series' => mb_strtoupper($this->tech_pass_series),
            'tech_pass_number' => mb_strtoupper($this->tech_pass_number),
            'vehicle_gov_number' => mb_strtoupper($this->vehicle_gov_number),
        ];

        $cached = Yii::$app->session->get(self::MODEL_CAR_VALIDATE);

        if (
            $cached
            && !empty($cached['vehicle_type_id'])
            && $cached['vehicle_gov_number'] === $plateAndPassport['vehicle_gov_number']
            && $cached['tech_pass_series'] === $plateAndPassport['tech_pass_series']
            && $cached['tech_pass_number'] === $plateAndPassport['tech_pass_number']
        ) {
            $this->load($cached, '');
            return;
        }

        Yii::$app->session->remove(self::MODEL_CAR_VALIDATE);

        $providerOut = $this->checkVehicleDataAuto()
            ? Provider::_getTechPassData($plateAndPassport, new PolicyOsgo(), self::MODEL_CAR_VALIDATE)
            : [];

        $fresh = Yii::$app->session->get(self::MODEL_CAR_VALIDATE);

        if ($fresh && !empty($fresh['vehicle_type_id'])) {
            $this->attributes = (array)$fresh;
            return;
        }

        if ($this->checkVehicleDataAuto()) {
            if (!empty($providerOut['ERROR']) && $providerOut['ERROR'] == 404) {
                $message = Yii::t('policy', 'Kiritilgan ma‘lumotlar bo‘yicha natija topilmadi. Iltimos ma‘lumotlarni qaytadan tekshiring!');
            } else {
                $message = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
            }
            Yii::$app->session->addFlash('error', $message);
            if ($attribute == 'vehicle_gov_number') {
                $this->addError($attribute, ' ');
            } else {
                $this->addError($attribute, Yii::t('frontend', 'Проверьте еще раз'));
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('policy', 'ID'),
            'company_id' => Yii::t('policy', 'Kompaniya'),
            'start_date' => Yii::t('policy', 'Start Date'),
            'end_date' => Yii::t('policy', 'End Date'),
            'policy_series' => Yii::t('policy', 'Policy Series'),
            'policy_number' => Yii::t('policy', 'Policy Number'),
            'amount_uzs' => Yii::t('policy', "Sug'urta mukofoti"),
            'amount_usd' => Yii::t('policy', 'Amount Usd'),
            '_use_territory_id' => Yii::t('policy', 'Регион регистрации транспортного средства'),
            'owner_fy' => Yii::t('policy', 'Transport vositasi egasi Yuridik tashkilot'),
            'region_id' => Yii::t('policy', 'Region'),
            'period_id' => Yii::t('policy', 'Период страхования'),
            'period' => Yii::t('policy', 'Period'),
            'driver_limit_id' => Yii::t('policy', 'Количество водителей'),
            'discount_id' => Yii::t('policy', 'Discount ID'),
            'citizenship_id' => Yii::t('policy', 'Citizenship'),
            'owner_orgname' => Yii::t('policy', 'Owner full name'),
            'owner_first_name' => Yii::t('policy', 'Owner First Name'),
            'owner_last_name' => Yii::t('policy', 'Owner Last Name'),
            'owner_middle_name' => Yii::t('policy', 'Owner Middle Name'),
            'owner_birthday' => Yii::t('policy', 'Owner Birthday'),
            'owner_pinfl' => Yii::t('policy', 'Owner Pinfl'),
            'owner_inn' => Yii::t('policy', 'Owner Inn'),
            'owner_pass_sery' => Yii::t('policy', 'Owner Passport/ID sery'),
            'owner_pass_num' => Yii::t('policy', 'Owner Passport/ID number'),
            'owner_pass_issued_by' => Yii::t('policy', 'Owner Pass Issued By'),
            'owner_pass_issue_date' => Yii::t('policy', 'Owner Pass Issue Date'),
            'owner_is_applicant' => Yii::t('policy', 'Мурожаат қилувчи ТВ эгаси'),
            'owner_region' => Yii::t('policy', 'Регион регистрации ТС'),
            'owner_district' => Yii::t('policy', 'Район регистрации ТС'),
            'owner_is_driver' => Yii::t('policy', 'Я также являюсь одним из водителей данного транспортного средства'),
            'owner_is_pensioner' => Yii::t('policy', 'Сийлов'),
            'app_first_name' => Yii::t('policy', 'App First Name'),
            'app_last_name' => Yii::t('policy', 'App Last Name'),
            'app_middle_name' => Yii::t('policy', 'App Middle Name'),
            'app_birthday' => Yii::t('policy', 'App Birthday'),
            'app_pinfl' => Yii::t('policy', 'App Pinfl'),
            'app_pass_sery' => Yii::t('policy', 'Applicant passport/ID'),
            'app_pass_num' => Yii::t('policy', 'App Passport/ID Num'),
            'app_pass_issued_by' => Yii::t('policy', 'App Pass Issued By'),
            'app_pass_issue_date' => Yii::t('policy', 'App Pass Issue Date'),
            'app_phone' => Yii::t('policy', 'Owner Phone'),
            'app_email' => Yii::t('policy', 'App Email'),
            'app_region' => Yii::t('policy', 'App Region'),
            'app_district' => Yii::t('policy', 'App District'),
            'app_address' => Yii::t('policy', 'App Address'),
            'app_gender' => Yii::t('policy', 'App Gender'),
            'legal_type' => Yii::t('policy', 'Legal Type'),
            'vehicle_gov_number' => Yii::t('policy', 'Vehicle Gov Number'),
            'tech_pass_series' => Yii::t('policy', ''),
            'tech_pass_number' => Yii::t('policy', ''),
            'tech_pass_issue_date' => Yii::t('policy', 'Tech Pass Issue Date'),
            'vehicle_model_name' => Yii::t('policy', 'Vehicle Model Name'),
            'vehicle_marka_id' => Yii::t('policy', 'Vehicle Marka ID'),
            'vehicle_model_id' => Yii::t('policy', 'Vehicle Model ID'),
            'vehicle_type_id' => Yii::t('policy', 'Вид транспортного средства'),
            'vehicle_issue_year' => Yii::t('policy', 'Vehicle Issue Year'),
            'vehicle_body_number' => Yii::t('policy', 'Vehicle Body Number'),
            'vehicle_engine_number' => Yii::t('policy', 'Vehicle Engine Number'),
            'source' => Yii::t('policy', 'Source'),
            'bot_user_id' => Yii::t('policy', 'Bot User ID'),
            'ins_agent_id' => Yii::t('policy', 'Agent ID'),
            'ins_anketa_id' => Yii::t('policy', 'Anketa ID'),
            'ins_policy_id' => Yii::t('policy', 'Policy ID'),
            'ins_log' => Yii::t('policy', 'Ins Log'),
            'status' => Yii::t('policy', 'Status'),
            'offer' => Yii::t('policy', 'Я прочитал и принимаю'),
            'owner_address' => Yii::t('policy', 'Owner address'),
            'owner_oked' => Yii::t('policy', 'OKED kodi'),
            'org_okonx' => Yii::t('policy', 'Owner address'),
            'org_okonx_coef' => Yii::t('policy', 'Org okonx coef'),
            'org_annual_salary' => Yii::t('policy', 'Org annual salary'),
            'created_by' => Yii::t('policy', 'Created By'),
            'updated_by' => Yii::t('policy', 'Updated By'),
            'created_at' => Yii::t('policy', 'Yaratilgan sana'),
            'updated_at' => Yii::t('policy', "Tahrirlangan sana"),
            'vehicle_owner_type' => Yii::t('policy', 'Transport vositasi turi'),
            'license' => Yii::t('policy', 'License'),
            'license_seria' => Yii::t('policy', 'License seria'),
            'license_number' => Yii::t('policy', 'License number osgop'),
            'license_begindate' => Yii::t('policy', 'License begin date'),
            'license_enddate' => Yii::t('policy', 'License end date'),
            'license_typecode' => Yii::t('policy', 'License type code'),
            'vehicle_seats_count' => Yii::t('policy', 'Vehicle Seats Count'),
            'region_name' => Yii::t('policy', 'Region Name'),
        ];
    }

    /**
     * @return void
     */
    public function _loadDefaultValues()
    {
        $this->product_type = $this->product_type ?: self::PRODUCT_TYPE_OSGO;
        $this->vehicle_type_id = self::DEFAULT_VEHICLE_TYPE;
        $this->_use_territory_id = self::DEFAULT_USE_TERRITORY_REGION;
        $this->region_id = self::DEFAULT_USE_TERRITORY_REGION;
        $this->period_id = self::DEFAULT_PERIOD;
        $this->driver_limit_id = self::DEFAULT_DRIVER_LIMIT;
        $this->discount_id = self::DEFAULT_DISCOUNT;
        $this->start_date = date('d.m.Y');
        $this->setEndDate();
        $this->end_date = date('d.m.Y', strtotime($this->end_date));

        $this->owner_is_applicant = self::DEFAULT_OWNER_IS_APPLICANT;
        $this->owner_is_pensioner = self::DEFAULT_OWNER_IS_PENSIONER;
        $this->owner_is_driver = 0;

        $phone_def = '+998';
        //        if (!empty(Yii::$app->session->get('b_u_id'))) {
        //            $bot_user_id = Yii::$app->session->get('b_u_id');
        //            $botModel = BotUser::findOne($bot_user_id);
        //            if (!empty($botModel->ref_user_id)) {
        //                $this->created_by = $botModel->ref_user_id;
        //                $this->ref_user_id = $botModel->ref_user_id;
        //            } elseif (!empty($botModel->phone)) {
        //                //                $phone_def = '+'.clear_phone_full($botModel->phone);
        //                $user = User::find()->where(['username' => clear_phone_full($botModel->phone)])->limit(1)->one();
        //                if (!empty($user->id)) {
        //                    $this->created_by = $user->id;
        //                }
        //            }
        //        }
        //        $this->app_phone = (!Yii::$app->user->isGuest && is_numeric(clear_phone_full(Yii::$app->user->identity['username']))) ? Yii::$app->user->identity['username'] : $phone_def;
        $this->app_phone = $phone_def;
        $this->vehicle_gov_number = LOCAL_DOMAIN ? '50N902LA' : null;
        $this->tech_pass_series = LOCAL_DOMAIN ? 'AAF' : null;
        $this->tech_pass_number = LOCAL_DOMAIN ? '5081656' : null;
        if ($this->product_type == self::PRODUCT_TYPE_OSGOP) {
            $this->period = self::DEFAULT_PERIOD_OSGOP;
        }
    }

    /**
     * Telefon raqamda takrorlanuvchi raqamlarni tekshirish
     * OSGO, OSGOP, OSGOR - barcha product'lar uchun bir xil
     */
    public function validatePhonePattern($attribute, $params)
    {
        if (empty($this->$attribute)) {
            return;
        }

        $phone = preg_replace('/[^0-9]/', '', $this->$attribute);

        if (strlen($phone) >= 12 && substr($phone, 0, 3) === '998') {
            $phoneNumber = substr($phone, 3);

            // 1. Barcha raqamlar bir xil
            if (preg_match('/^(\d)\1{8}$/', $phoneNumber)) {
                $this->addError($attribute, Yii::t('validation', 'Телефон рақамида барча рақамлар бир хил бўлиши мумкин эмас'));
                return;
            }

            // 3. Noto'g'ri pattern'lar
            $invalidPatterns = [
                '111111111',
                '222222222',
                '333333333',
                '444444444',
                '555555555',
                '666666666',
                '777777777',
                '888888888',
                '999999999',
                '000000000'
            ];

            if (in_array($phoneNumber, $invalidPatterns)) {
                $this->addError($attribute, Yii::t('validation', 'Киритилган телефон рақами нотўғри форматда'));
            }
        } else {
            $this->addError($attribute, Yii::t('validation', 'Телефон рақами узунлиги нотўғри (998XXXXXXXXX)'));
        }
    }

    /**
     * @return string
     */
    public function getAppFullName()
    {
        return $this->app_last_name . ' ' . $this->app_first_name . ' ' . $this->app_middle_name;
    }

    /**
     * @return string
     */
    public function getOwnerFullName()
    {
        return !empty($this->owner_orgname) ? $this->owner_orgname : $this->owner_last_name . ' ' . $this->owner_first_name . ' ' . $this->owner_middle_name;
    }

    /**
     * @return string
     */
    public function getFullPolicyNumber()
    {
        $policy_number = $this->policy_series ?: null;
        $policy_number .= (!empty($this->policy_number)) ? ' ' . $this->policy_number : null;
        return $policy_number;
    }

    /**
     * @return string
     */
    public function getFullFileName()
    {
        $str = trim($this->fullPolicyNumber . '-' . $this->vehicle_gov_number);
        return $str;
    }

    /**
     * @return string
     */
    public function getFullTechPassNumber()
    {
        $full_string = $this->tech_pass_series ?: null;
        $full_string .= (!empty($this->tech_pass_number)) ? ' ' . $this->tech_pass_number : null;
        return $full_string;
    }

    /**
     * @return string
     */
    public function getAppFullPassNumber()
    {
        $full_string = $this->app_pass_sery ?: null;
        $full_string .= (!empty($this->app_pass_num)) ? ' ' . $this->app_pass_num : null;
        return $full_string;
    }

    /**
     * @return string
     */
    public function getOwnerFullPassNumber()
    {
        $full_string = $this->owner_pass_sery ?: null;
        $full_string .= (!empty($this->owner_pass_num)) ? ' ' . $this->owner_pass_num : null;
        return $full_string;
    }

    /**
     * Gets query for [[Company]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPolicyAccident()
    {
        return $this->hasOne(PolicyAccident::className(), ['id' => 'accident_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getBotUser()
    {
        return $this->hasOne(BotUser::className(), ['id' => 'bot_user_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getSource0()
    {
        return $this->hasOne(SourceCounter::className(), ['id' => 'source']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUseTerritory()
    {
        return $this->hasOne(HandbookFondRegion::className(), ['territory_id' => 'region_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getOwnerRegion()
    {
        return $this->hasOne(HandbookFondRegion::className(), ['ins_id' => 'owner_region']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getOwnerDistrict()
    {
        return $this->hasOne(HandbookFondRegion::className(), ['ins_id' => 'owner_district']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getAppRegion()
    {
        return $this->hasOne(HandbookFondRegion::className(), ['ins_id' => 'app_region']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getAppDistrict()
    {
        return $this->hasOne(HandbookFondRegion::className(), ['ins_id' => 'app_district']);
    }

    /**
     * Gets query for [[Company]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCompany()
    {
        return $this->hasOne(Company::className(), ['id' => 'company_id']);
    }
    public function getRegion()
    {
        return $this->hasOne(HandbookFondRegion::class, ['id' => 'region_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getPolicyOrder()
    {
        return $this->hasOne(PolicyOrder::className(), ['revision_id' => 'id'])->onCondition(['revision_model' => $this->formName()]);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::className(), ['id' => 'created_by']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUpdatedBy()
    {
        return $this->hasOne(User::className(), ['id' => 'updated_by']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getRefUser()
    {
        return $this->hasOne(User::className(), ['id' => 'ref_user_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getPolicyOsgoDrivers()
    {
        return $this->hasMany(PolicyOsgoDriver::className(), ['policy_osgo_id' => 'id'])->orderBy(['id' => SORT_ASC]);
    }

    public function getPolicyOsgoDriversApiInfo()
    {
        $drivers_info = [];
        if (!empty($this->policyOsgoDrivers)) {
            /** @var PolicyOsgoDriver $policyDriver */
            foreach ($this->policyOsgoDrivers as $key => $policyDriver) {
                $drivers_info[] = [
                    'full_name' => $policyDriver->fullName ?: '',
                    'relation_name' => (string)$policyDriver->_getRelationshipName() ?: '',
                ];
            }
        }
        return $drivers_info;
    }


    /**
     * @return void
     */
    public function setEndDate()
    {
        if ($this->product_type == self::PRODUCT_TYPE_OSGOP) {
            if ($this->period == self::PERIOD_3) {
                $this->end_date = date('Y-m-d', strtotime("+3 month", strtotime($this->start_date)));
            } elseif ($this->period == self::PERIOD_6) {
                $this->end_date = date('Y-m-d', strtotime("+6 month", strtotime($this->start_date)));
            } else {
                $this->end_date = date('Y-m-d', strtotime("+1 year", strtotime($this->start_date)));
            }
            $this->end_date = date('Y-m-d', strtotime("-1 day", strtotime($this->end_date)));
        } else {
            if ($this->period_id == self::PERIOD_12_MONTH) {
                $this->end_date = date('Y-m-d', strtotime("+1 year", strtotime($this->start_date)));
            } elseif ($this->period_id == self::PERIOD_6_MONTH) {
                $this->end_date = date('Y-m-d', strtotime("+6 months", strtotime($this->start_date)));
            } elseif ($this->period_id == self::PERIOD_2_MONTH) {
                $this->end_date = date('Y-m-d', strtotime("+2 months", strtotime($this->start_date)));
            }  elseif ($this->period_id == self::PERIOD_20_DAY) {
                $this->end_date = date('Y-m-d', strtotime("+15 days", strtotime($this->start_date)));
            } else {
                $this->end_date = date('Y-m-d', strtotime("+1 year", strtotime($this->start_date)));
            }
            $this->end_date = date('Y-m-d', strtotime("-1 day", strtotime($this->end_date)));
        }
    }

    /**
     * @return void
     */
    public function setRegion()
    {
        if (!empty($this->owner_region) && is_numeric($this->owner_region)) {
            $handbookRegionModel = HandbookFondRegion::find()->where(['ins_id' => $this->owner_region])->one();
            if (!empty($handbookRegionModel->handbookFondRegion)) {
                $districts = ArrayHelper::map($handbookRegionModel->handbookFondRegions, 'ins_id', 'ins_id');
                if (is_array($districts)) {
                    if (!in_array($this->owner_district, $districts)) {
                        $this->owner_district = $handbookRegionModel->handbookFondRegion->ins_id;
                    }
                } else {
                    $this->owner_district = $handbookRegionModel->handbookFondRegion->ins_id;
                }
            }
        } else {
            $car_number_prefix = _getCarAutoNumberPrefix($this->vehicle_gov_number);
            $region_list_info = HandbookFondRegion::_getAllModelsList();

            foreach ($region_list_info as $_key => $region) {
                if (in_array($car_number_prefix, explode(',', $region->car_number_prefixes))) {
                    $this->owner_region = $region->ins_id; /*Setting owner_region id by car number*/
                    $this->owner_district = $region->handbookFondRegion->ins_id; /*Setting owner_district id by car number*/
                    break;
                }
            }
        }

        $region_ins_id = $this->owner_region;
        $district_ins_id = $this->owner_district;

        if ($this->owner_is_applicant && $this->owner_fy == PolicyOsgo::LEGAL_TYPE_FIZ) {
            $this->app_region = $region_ins_id;
            $this->app_district = $district_ins_id;
        } elseif (empty($this->app_region)) {
            $this->app_region = $region_ins_id;
            $this->app_district = $district_ins_id;
        } elseif (!empty($this->app_region)) {
            $handbookRegionModel = HandbookFondRegion::find()->where(['ins_id' => $this->app_region])->one();
            if (!empty($handbookRegionModel->handbookFondRegion)) {
                $districts = ArrayHelper::map($handbookRegionModel->handbookFondRegions, 'ins_id', 'ins_id');
                if (is_array($districts)) {
                    if (!in_array($this->app_district, $districts)) {
                        $this->app_district = $handbookRegionModel->handbookFondRegion->ins_id;
                    }
                } else {
                    $this->app_district = $handbookRegionModel->handbookFondRegion->ins_id;
                }
            }
        } // TODO check app region info

        if (empty($this->region_id) && !empty($this->owner_region) && ($region = HandbookFondRegion::_getByInsId($this->owner_region))) {
            $this->region_id = !empty($region->territory_id) ? $region->territory_id : $this->region_id;
        }


    }

    /**
     * @return void
     */
    public function setAppPhone()
    {
        if (empty($this->app_phone)) {
            $this->app_phone = '+998';
        }
    }

    /**
     * @return int
     */
    public function getMinDriverLimit()
    {
        return ($this->driver_limit_id == self::DRIVER_LIMITED) ? self::MIN_DRIVER_LIMIT_1 : self::MIN_DRIVER_LIMIT;
    }

    /**
     * @return bool
     */
    public function getDocumentPolicyRequired()
    {
        return ($this->owner_fy == self::LEGAL_TYPE_FIZ && $this->driver_limit_id == self::DRIVER_LIMITED && $this->region_id <= 2 && PolicyOsgo::DOCUMENT_ADD_FOR_LIMIT);
    }

    public function checkVehicleDataAuto()
    {
        return (empty($this->vehicle_owner_type) || $this->vehicle_owner_type == self::VEHICLE_OWNER_TYPE_LBG_SP);
    }

    public function checkVehicleOwnerDataManual()
    {
        return (!empty($this->vehicle_owner_type) && ($this->vehicle_owner_type == self::VEHICLE_OWNER_TYPE_LBG_SP || $this->vehicle_owner_type == self::VEHICLE_OWNER_TYPE_FOREIGN || $this->vehicle_owner_type == self::VEHICLE_OWNER_TYPE_SPECIAL));
    }

    public function checkVehicleOwnerForeign()
    {
        return (!empty($this->vehicle_owner_type) && ($this->vehicle_owner_type == self::VEHICLE_OWNER_TYPE_FOREIGN));
    }

    /**
     * @return array|mixed
     * @throws BadRequestHttpException
     */
    public function calculatePremPrice($driver_items = [], $local = true)
    {
        if ($this->product_type == self::PRODUCT_MINIKASKO) {
            return $this->calculatePremPriceNeoMiniKasko();
        }
        $response = [];
        $prem = $this->amount_uzs ?? 0;
        $company = Company::findOne(['id' => Company::COMPANY_KS]);
        if ((self::ENABLE_CALCULATE_INS || !empty($company)) && empty($local)) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V2);
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_CALC_PREM_KS_V2);
            if (!empty($this->vehicle_owner_type) && $this->vehicle_owner_type == self::VEHICLE_OWNER_TYPE_SPECIAL) {
                $this->vehicle_type_id = self::VEHICLE_TYPE_TRAMS;
            }
            if (!empty($this->vehicle_owner_type) && $this->vehicle_owner_type == self::VEHICLE_OWNER_TYPE_FOREIGN) {
                $this->vehicle_type_id = self::VEHICLE_TYPE_TRACK;
            }
            //            Yii::warning($this->attributes);
            if (!empty($this->vehicle_type_id) && !empty($this->useTerritoryIdByGovNum) && !is_null($this->driver_limit_id) && !empty($this->period_id)) {
                $params = [
                    'vehicle' => [
                        'vehicle' => $this->vehicle_type_id,
                        'renumber' => mb_strtoupper($this->vehicle_gov_number),
                        'foreignVehicle' => ($this->vehicle_owner_type == self::VEHICLE_OWNER_TYPE_FOREIGN),
                    ],
                    'period' => $this->period_id,
                    'use_territory' => $this->useTerritoryIdByGovNum,
                    'driver_limit' => intval($this->driver_limit_id),
                    'discount' => $this->discount_id,
                    'owner' => [
                        'owner_pinfl' => $this->owner_pinfl ?? '30101995750028',
                    ],
                    'drivers' => $driver_items,
                ];
                $handBookService->setParams($params);
                $data = $handBookService->sendRequestIns();
                if (!empty($data['insurance_premium'])) {
                    $response = $data;
                    $response['prem'] = $data['insurance_premium'];
                    $prem = $data['insurance_premium'];
                    $this->_policy_price_uzs = !empty($data['insurance_premium']) ? $data['insurance_premium'] : 0;
                    $this->amount_uzs = !empty($data['insurance_premium']) ? $data['insurance_premium'] : 0;
                    $this->_policy_price_usd = !empty($data['response']['fullprice']['price']) ? $data['response']['fullprice']['price'] : 0;
                } else {
                    $this->_policy_price_usd = 0;
                    $this->_policy_price_uzs = 0;
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $this->_tmp_message = $title;
                    _send_error($title, json_encode($data, JSON_UNESCAPED_UNICODE));
                    throw new BadRequestHttpException($title);
                }
                $this->_ins_amount = self::getCurrentInsuranceSum();
                $this->_ins_plus_amount = self::INSURANCE_PLUS_SUM;
                $this->_ins_docs_amount = self::INSURANCE_DOCS_SUM;
            } else {
                $this->_policy_price_usd = 0;
                $this->_policy_price_uzs = 0;
                //            $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                //            _send_error($title, $title);
                //            throw new BadRequestHttpException($title);
            }
        } else {
//            Yii::warning($this->attributes);
            $vehicle_type_coeff = is_numeric($this->_getVehicleTypesCoeffList($this->vehicle_type_id)) ? $this->_getVehicleTypesCoeffList($this->vehicle_type_id) : 1;
            $use_territory_coeff = is_numeric($this->_getUseTerritoryCoeffList($this->useTerritoryIdByGovNum)) ? $this->_getUseTerritoryCoeffList($this->useTerritoryIdByGovNum) : 1;
            $driver_limit_coeff = is_numeric($this->_getDriverLimitCoeffList($this->driver_limit_id)) ? $this->_getDriverLimitCoeffList($this->driver_limit_id) : 1;
            $period_coeff = is_numeric($this->_getPeriodCoeffList($this->period_id)) ? $this->_getPeriodCoeffList($this->period_id) : 1;
            $discount_coeff = is_numeric($this->_getDiscountCoeffList($this->owner_is_pensioner)) ? $this->_getDiscountCoeffList($this->owner_is_pensioner) : 1;

            $prem = self::getCurrentInsuranceSum() * $vehicle_type_coeff / 100 * $use_territory_coeff * $driver_limit_coeff * $period_coeff * $discount_coeff;

//            Yii::warning("\n\ncalculatePremPrice\n");
//            Yii::warning($this->attributes);
//            Yii::warning("\n\nvehicle_type_coeff\n");
//            Yii::warning($vehicle_type_coeff);
//            Yii::warning("\n\nuse_territory_coeff\n");
//            Yii::warning($use_territory_coeff);
//            Yii::warning("\n\ndriver_limit_coeff\n");
//            Yii::warning($driver_limit_coeff);
//            Yii::warning("\n\nperiod_coeff\n");
//            Yii::warning($period_coeff);
            Yii::warning("\n\nprem\n");
            Yii::warning($prem);

            $this->_policy_price_uzs = $prem ?: 0;
            $this->amount_uzs = $prem ?: 0;
            $this->_ins_amount = self::getCurrentInsuranceSum();
            $this->_ins_plus_amount = self::INSURANCE_PLUS_SUM;
            $this->_ins_docs_amount = self::INSURANCE_DOCS_SUM;
        }
        $response['prem'] = $prem;
        $this->setEndDate();
        $response['end_date'] = date('d.m.Y', strtotime($this->end_date));
        $response['period_name'] = $this->_getPeriodList($this->period_id);

        return $response;
    }


    /**
     * @param null $item
     * @return array
     * @throws BadRequestHttpException
     */
    public static function getVehicleTypesKafolat()
    {
        return [
            1 => Yii::t('policy', 'Avtobuslar'),
            2 => Yii::t('policy', 'Yengil avtomobillar'),
            3 => Yii::t('policy', 'Tirkamalar'),
            4 => Yii::t('policy', 'Mototsikl va motorollerlar'),
            5 => Yii::t('policy', 'Elektromobillar'),
            6 => Yii::t('policy', 'Yuk avtomobillar'),
            7 => Yii::t('policy', 'Mikroavtobuslar'),
            8 => Yii::t('policy', 'Maxsus texnika'),
            9 => Yii::t('policy', 'Boshqa er usti transport vositalari'),
            10 => Yii::t('policy', 'Yuk-yo\'lovchi transport vositalari'),
            11 => Yii::t('policy', 'Yarim tirkamalar'),
            12 => Yii::t('policy', 'Trolleybuslar'),
            13 => Yii::t('policy', 'Tramvaylar'),
            14 => Yii::t('policy', 'Metropoliten'),
            15 => Yii::t('policy', 'Temir yo\'l transporti'),
            16 => Yii::t('policy', 'Havo transporti'),
        ];
    }

    public function getVehicleTypesList($item = null)
    {
        $response = [];
        if (self::ENABLE_CALCULATE_INS && 0) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_GET_VEHICLE_TYPES);

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data)) {
                $name_field_default = 'name';
                $name_field = 'name';
                $name_field .= '_' . _lang();
                $name_field = mb_strtoupper($name_field);
                $name_field_default = mb_strtoupper($name_field_default);
                foreach ($data as $dataItem) {
                    //                dd($dataItem);
                    if (!empty($dataItem['ID'])) {
                        $response[$dataItem['ID']] = !empty($dataItem[$name_field]) ? $dataItem[$name_field] : $dataItem[$name_field_default];
                        if ($dataItem['ID'] == self::DEFAULT_VEHICLE_TYPE) {
                            if ($this->vehicle_type_id == null) {
                                $this->vehicle_type_id = $dataItem['ID'];
                            }
                        }
                    }
                }
            } else {
                $this->vehicle_type_id = self::DEFAULT_VEHICLE_TYPE;
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $this->_tmp_message = $title;
                _send_error($title, json_encode($data, JSON_UNESCAPED_UNICODE));
                throw new BadRequestHttpException($title);
            }
        } else {
            $response = [
                self::VEHICLE_TYPE_CAR => Yii::t('policy', 'Легковые автомобили'),
                self::VEHICLE_TYPE_TRACK => Yii::t('policy', 'Грузовые автомобили'),
                self::VEHICLE_TYPE_BUS => Yii::t('policy', 'Автобусы и микроавтобусы'),
                self::VEHICLE_TYPE_TRAMS => Yii::t('policy', 'Maxsus texnika'),
            ];
        }

        if (!empty($item)) {
            return !empty($response[$item]) ? $response[$item] : $item;
        }
        return $response;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function _getUseTerritoryList($item = null)
    {
        $arr = [
            self::USE_TERRITORY_REGION_CITY => Yii::t('policy', 'г.Ташкент и Ташкентская область'),
            2 => Yii::t('policy', 'г.Ташкент и Ташкентская область'),
            self::USE_TERRITORY_REGION_DISTRICT => Yii::t('policy', 'Другие регионы'),
            4 => Yii::t('policy', 'Другие регионы'),
            5 => Yii::t('policy', 'Другие регионы'),
            6 => Yii::t('policy', 'Другие регионы'),
            7 => Yii::t('policy', 'Другие регионы'),
            8 => Yii::t('policy', 'Другие регионы'),
            9 => Yii::t('policy', 'Другие регионы'),
            10 => Yii::t('policy', 'Другие регионы'),
            11 => Yii::t('policy', 'Другие регионы'),
            12 => Yii::t('policy', 'Другие регионы'),
            13 => Yii::t('policy', 'Другие регионы'),
            14 => Yii::t('policy', 'Другие регионы'),
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function _getUseTerritoryId($item = null)
    {
        $arr = [
            1 => self::USE_TERRITORY_REGION_CITY,
            2 => self::USE_TERRITORY_REGION_CITY,
            3 => self::USE_TERRITORY_REGION_OTHER,
            4 => self::USE_TERRITORY_REGION_OTHER,
            5 => self::USE_TERRITORY_REGION_OTHER,
            6 => self::USE_TERRITORY_REGION_OTHER,
            7 => self::USE_TERRITORY_REGION_OTHER,
            8 => self::USE_TERRITORY_REGION_OTHER,
            9 => self::USE_TERRITORY_REGION_OTHER,
            10 => self::USE_TERRITORY_REGION_OTHER,
            11 => self::USE_TERRITORY_REGION_OTHER,
            12 => self::USE_TERRITORY_REGION_OTHER,
            13 => self::USE_TERRITORY_REGION_OTHER,
            14 => self::USE_TERRITORY_REGION_OTHER,
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        } elseif (!empty($this->region_id)) {
            return !empty($arr[$this->region_id]) ? $arr[$this->region_id] : $this->region_id;
        } elseif (!empty($this->owner_region) && ($region = HandbookFondRegion::_getByInsId($this->owner_region))) {
            return !empty($arr[$region->territory_id]) ? $arr[$region->territory_id] : $this->region_id;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function _getUseTerritoryIdForCompany($item = null)
    {
        $arr = [
            1 => self::USE_TERRITORY_REGION_CITY,
            2 => self::USE_TERRITORY_REGION_CITY_2,
            3 => self::USE_TERRITORY_REGION_OTHER,
            4 => self::USE_TERRITORY_REGION_OTHER,
            5 => self::USE_TERRITORY_REGION_OTHER,
            6 => self::USE_TERRITORY_REGION_OTHER,
            7 => self::USE_TERRITORY_REGION_OTHER,
            8 => self::USE_TERRITORY_REGION_OTHER,
            9 => self::USE_TERRITORY_REGION_OTHER,
            10 => self::USE_TERRITORY_REGION_OTHER,
            11 => self::USE_TERRITORY_REGION_OTHER,
            12 => self::USE_TERRITORY_REGION_OTHER,
            13 => self::USE_TERRITORY_REGION_OTHER,
            14 => self::USE_TERRITORY_REGION_OTHER,
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        } elseif (!empty($this->region_id)) {
            return !empty($arr[$this->region_id]) ? $arr[$this->region_id] : $this->region_id;
        } elseif (!empty($this->owner_region) && ($region = HandbookFondRegion::_getByInsId($this->owner_region))) {
            return !empty($arr[$region->territory_id]) ? $arr[$region->territory_id] : $this->region_id;
        }
        return $arr;
    }

    public function _getCarRegionIdByNumber($auto_number)
    {
        $prefix = _getCarAutoNumberPrefix($auto_number);

        foreach (_getRegionInfoList() as $regionId => $info) {
            if (in_array($prefix, $info['auto_numbers'])) {
                return $regionId;
            }
        }

        return null;
    }


    /**
     * @param $item
     * @return array|mixed
     */
    public static function _getUseTerritoryIdStatic($item = null)
    {
        $arr = [
            1 => self::USE_TERRITORY_REGION_CITY,
            2 => self::USE_TERRITORY_REGION_CITY,
            3 => self::USE_TERRITORY_REGION_OTHER,
            4 => self::USE_TERRITORY_REGION_OTHER,
            5 => self::USE_TERRITORY_REGION_OTHER,
            6 => self::USE_TERRITORY_REGION_OTHER,
            7 => self::USE_TERRITORY_REGION_OTHER,
            8 => self::USE_TERRITORY_REGION_OTHER,
            9 => self::USE_TERRITORY_REGION_OTHER,
            10 => self::USE_TERRITORY_REGION_OTHER,
            11 => self::USE_TERRITORY_REGION_OTHER,
            12 => self::USE_TERRITORY_REGION_OTHER,
            13 => self::USE_TERRITORY_REGION_OTHER,
            14 => self::USE_TERRITORY_REGION_OTHER,
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        } else {
            return $item;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function _getDriverLimitList($item = null)
    {
        $arr = [
            self::DRIVER_UNLIMITED => Yii::t('policy', 'Не ограничено'),
            self::DRIVER_LIMITED => Yii::t('policy', 'Ограничено до 5 человек'),
        ];

        if (!is_null($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function _getAddDriverLabelList($item = null)
    {
        $arr = [
            self::DRIVER_UNLIMITED => Yii::t('policy', 'Добавить родственник'),
            self::DRIVER_LIMITED => Yii::t('policy', 'Добавить водителя'),
        ];

        if (!is_null($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function _getCountDriverLabelList($item = null)
    {
        $arr = [
            self::DRIVER_UNLIMITED => Yii::t('policy', 'Родственник'),
            self::DRIVER_LIMITED => Yii::t('policy', 'Водитель'),
        ];

        if (!is_null($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function getDriverLimitNeo($item = null)
    {
        $arr = [
            self::DRIVER_UNLIMITED => self::DRIVER_UNLIMITED_NEO,
            self::DRIVER_LIMITED => self::DRIVER_LIMITED_NEO,
        ];

        if (!is_null($this->driver_limit_id)) {
            return !empty($arr[$this->driver_limit_id]) ? $arr[$this->driver_limit_id] : $this->driver_limit_id;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function _getPeriodList($item = null)
    {
        $arr = [
            self::PERIOD_12_MONTH => Yii::t('policy', '1 год'),
            self::PERIOD_6_MONTH => Yii::t('policy', '6 месяцев'),
            self::PERIOD_20_DAY => Yii::t('policy', '20 дней'),
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function _getPeriodListByCompany($item = null)
    {
        $arr = [
            Company::COMPANY_MY => [
                self::PERIOD_12_MONTH => Yii::t('policy', '1 год'),
                self::PERIOD_6_MONTH => Yii::t('policy', '6 месяцев'),
//                self::PERIOD_20_DAY => Yii::t('policy', '20 дней'),
            ],
            Company::COMPANY_ALSKOM => [
                self::PERIOD_12_MONTH => Yii::t('policy', '1 год'),
                self::PERIOD_6_MONTH => Yii::t('policy', '6 месяцев'),
            ],
            Company::COMPANY_KAFOLAT => [
                self::PERIOD_12_MONTH => Yii::t('policy', '1 год'),
                self::PERIOD_6_MONTH => Yii::t('policy', '6 месяцев'),
//                self::PERIOD_20_DAY => Yii::t('policy', '20 дней'),
            ],
            Company::COMPANY_SEMURG => [
                self::PERIOD_12_MONTH => Yii::t('policy', '1 год'),
                self::PERIOD_6_MONTH => Yii::t('policy', '6 месяцев'),
            ],
            Company::COMPANY_EUROASIA => [
                self::PERIOD_12_MONTH => Yii::t('policy', '1 год'),
                self::PERIOD_6_MONTH => Yii::t('policy', '6 месяцев'),
            ],
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function getPeriodNeo($item = null)
    {
        $arr = [
            self::PERIOD_12_MONTH => self::PERIOD_12_MONTH_NEO,
            self::PERIOD_6_MONTH => self::PERIOD_6_MONTH_NEO,
        ];

        if (!is_null($this->period_id)) {
            return !empty($arr[$this->period_id]) ? $arr[$this->period_id] : $this->period_id;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function getPeriodGross($item = null)
    {
        $arr = [
            self::PERIOD_12_MONTH => self::PERIOD_12_MONTH_GROSS,
            self::PERIOD_6_MONTH => self::PERIOD_6_MONTH_GROSS,
        ];

        if (!is_null($this->period_id)) {
            return !empty($arr[$this->period_id]) ? $arr[$this->period_id] : $this->period_id;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function getPeriodAlskom($item = null)
    {
        $arr = [
            self::PERIOD_12_MONTH => self::PERIOD_12_MONTH_ALSKOM,
            self::PERIOD_6_MONTH => self::PERIOD_6_MONTH_ALSKOM,
        ];

        if (!is_null($this->period_id)) {
            return !empty($arr[$this->period_id]) ? $arr[$this->period_id] : $this->period_id;
        }
        return $arr;
    }

    const PERIOD_6_MONTH_EA = '9848096e-cc12-4dbd-893b-41f2cdfc9a0e'; // Период страхования - 6 месяцев
    const PERIOD_12_MONTH_EA = '8465a831-850f-4445-a995-ef71195094ab'; // Период страхования - 1 год
    const PERIOD_20_DAY_EA = '0d546748-0ba6-43bc-9ce2-1b977ad9e494'; // Период страхования - 1 год

    /**
     * @param $item
     * @return array|mixed
     */
    public function getPeriodKafolat($item = null)
    {
        $arr = [
            self::PERIOD_12 => 4,
            self::PERIOD_9 => 8,
            self::PERIOD_6 => 3,
            self::PERIOD_3 => 7,
        ];

        if (!is_null($this->period)) {
            return !empty($arr[$this->period]) ? $arr[$this->period] : $this->period;
        }
        return $arr;
    }

    /**
     * @param null $status
     * @return array|mixed
     */
    public function getPeriodArrayKafolat($status = null)
    {
        $array = [
            self::PERIOD_3 => Yii::t('policy', 'на 3 месяца'),
            self::PERIOD_6 => Yii::t('policy', 'на 6 месяцев'),
            self::PERIOD_9 => Yii::t('policy', 'на 9 месяцев'),
            self::PERIOD_12 => Yii::t('policy', 'на 12 месяцев'),
        ];

        return $status === null ? $array : $array[$status];
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function getPeriodEA($item = null)
    {
        $arr = [
            self::PERIOD_12_MONTH => self::PERIOD_12_MONTH_EA,
            self::PERIOD_6_MONTH => self::PERIOD_6_MONTH_EA,
            self::PERIOD_20_DAY => self::PERIOD_20_DAY_EA,
        ];

        if (!is_null($this->period_id)) {
            return !empty($arr[$this->period_id]) ? $arr[$this->period_id] : $this->period_id;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function getPeriodNapp($item = null)
    {
        $arr = [
            self::PERIOD_12_MONTH => self::PERIOD_12_MONTH_NAPP,
            self::PERIOD_6_MONTH => self::PERIOD_6_MONTH_NAPP,
            self::PERIOD_20_DAY => self::PERIOD_20_DAY_NAPP,
        ];

        if (!is_null($this->period_id)) {
            return !empty($arr[$this->period_id]) ? $arr[$this->period_id] : $this->period_id;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function getTermConclusionIdPeriodNapp($item = null)
    {
        $arr = [
            self::PERIOD_12_MONTH => self::TERM_CONCLUSION_ID_12_MONTH_NAPP,
            self::PERIOD_6_MONTH => self::TERM_CONCLUSION_ID_SEASON_NAPP,
            self::PERIOD_20_DAY => self::TERM_CONCLUSION_ID_SEASON_NAPP,
        ];

        if (!is_null($this->period_id)) {
            return !empty($arr[$this->period_id]) ? $arr[$this->period_id] : $this->period_id;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public static function _getDiscountList($item = null)
    {
        $arr = [
            self::DISCOUNT_TYPE_NO => Yii::t('policy', 'БЕЗ ЛЬГОТ'),
            self::DISCOUNT_TYPE_PENSIONER => Yii::t('policy', 'ПЕНСИОНЕР'),
            self::DISCOUNT_TYPE_DISABLED_PERSON => Yii::t('policy', 'ИНВАЛИД'),
            self::DISCOUNT_TYPE_SECOND_WAR => Yii::t('policy', 'УЧАСТНИК ВОЙНЫ 1941-1945 ЛИБО ПРИРАВНЕННЫМИ К НИМ ЛИЦАМИ'),
            self::DISCOUNT_TYPE_VETERAN_OF_THE_LABOR_FRONT => Yii::t('policy', 'ВЕТЕРАН ТРУДОВОГО ФРОНТА 1941-1945'),
            self::DISCOUNT_TYPE_FORMER_PRISONER => Yii::t('policy', 'БЫВШИЙ УЗНИК КОНЦЕНТРАЦИОННЫХ ЛАГЕРЕЙ'),
            self::DISCOUNT_TYPE_WIDOW_PARENT_DEAD_SERVICE_SERVANT => Yii::t('policy', 'ВДОВА/РОДИТЕЛЬ ПОГИБШЕГО ВОЕННОСЛУЖАЩЕГО'),
            self::DISCOUNT_TYPE_INJURED_CHERNOBYL_NPP => Yii::t('policy', 'ПОСТРАДАВШИЙ В ЧЕРНОБОЛЬСКОЙ АЭС'),
            self::DISCOUNT_TYPE_PARTICIPANTS_AFGHAN_WAR => Yii::t('policy', 'УЧАСТНИКИ АФГАНСКОЙ ВОЙНЫ'),
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function _getDiscountListNeo($item = null)
    {
        $arr = [
            self::DISCOUNT_TYPE_NO => self::DISCOUNT_TYPE_NO,
            self::DISCOUNT_TYPE_PENSIONER => self::DISCOUNT_TYPE_PENSIONER_NEO,
            self::DISCOUNT_TYPE_DISABLED_PERSON => self::DISCOUNT_TYPE_DISABLED_PERSON_NEO,
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : null;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return float|float[]|mixed
     */
    public function _getVehicleTypesCoeffList($item = null)
    {
        // 2026 yildan boshlab yangi tariflar
        if (self::isNewRatesActive()) {
            return $this->_getVehicleTypesCoeffList2026($item);
        }

        $arr = [
            self::VEHICLE_TYPE_CAR => 0.1,
            self::VEHICLE_TYPE_TRACK => 0.12,
            self::VEHICLE_TYPE_BUS => 0.12,
            self::VEHICLE_TYPE_TRAMS => 0.04,
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function _getUseTerritoryCoeffList($item = null)
    {
        // 2026 yildan boshlab yangi tariflar
        if (self::isNewRatesActive()) {
            $isForeign = !empty($this->vehicle_owner_type) && $this->vehicle_owner_type == self::VEHICLE_OWNER_TYPE_FOREIGN;
            return $this->_getUseTerritoryCoeffList2026($item, $isForeign);
        }

        Yii::warning($item);
        $arr = [
            self::USE_TERRITORY_REGION_CITY => 1.4,
            2 => 1.4,
            self::USE_TERRITORY_REGION_DISTRICT => 1,
            4 => 1,
            5 => 1,
            6 => 1,
            7 => 1,
            8 => 1,
            9 => 1,
            10 => 1,
            11 => 1,
            12 => 1,
            13 => 1,
            14 => 1,
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return int|int[]|mixed
     */
    public function _getDriverLimitCoeffList($item = null)
    {
        // 2026 yildan boshlab yangi tariflar
        if (self::isNewRatesActive()) {
            return $this->_getDriverLimitCoeffList2026($item);
        }

        $arr = [
            self::DRIVER_UNLIMITED => 3,
            self::DRIVER_LIMITED => 1,
        ];

        if (!is_null($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    // ============================================================================
    // 2026 YILDAN BOSHLAB YANGI TARIFLAR (01.01.2026 00:00:00)
    // ============================================================================

    /**
     * Yangi tariflar boshlanganligini tekshirish
     * @return bool
     */
    public static function isNewRatesActive(): bool
    {
        return time() >= strtotime(self::NEW_RATES_START_DATE);
    }

    /**
     * Joriy sug'urta summasini qaytarish (sanaga qarab)
     * @return int
     */
    public static function getCurrentInsuranceSum(): int
    {
        return self::isNewRatesActive() ? self::INSURANCE_SUM_2026 : self::INSURANCE_SUM;
    }

    /**
     * 2026 yildan boshlab Transport vositasi turi bo'yicha yillik bazaviy stavka
     * Yengil avtomobillar: 0.2% (0.002)
     * Yuk mashinalari: 0.35% (0.0035)
     * Avtobuslar: 0.4% (0.004)
     * Mototsikllar/traktorlar: 0.075% (0.00075)
     *
     * @param $item
     * @return float|float[]|mixed
     */
    public function _getVehicleTypesCoeffList2026($item = null)
    {
        $arr = [
            self::VEHICLE_TYPE_CAR => 0.2,    // Yengil avtomobillar: 0.2%
            self::VEHICLE_TYPE_TRACK => 0.35, // Yuk mashinalari: 0.35%
            self::VEHICLE_TYPE_BUS => 0.4,    // Avtobuslar: 0.4%
            self::VEHICLE_TYPE_TRAMS => 0.075, // Mototsikllar/traktorlar: 0.075%
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    /**
     * 2026 yildan boshlab Hudud koeffitsienti
     * Toshkent va Toshkent viloyati: 1.2
     * Boshqa hududlar: 1.0
     * Xorijiy ro'yxatdan o'tgan: 2.0
     *
     * @param $item
     * @param bool $isForeign - Xorijiy transport vositasi
     * @return array|mixed
     */
    public function _getUseTerritoryCoeffList2026($item = null, $isForeign = false)
    {
        // Xorijiy transport vositasi uchun
        if ($isForeign) {
            return 2.0;
        }

        $arr = [
            self::USE_TERRITORY_REGION_CITY => 1.2, // Toshkent shahri
            2 => 1.2,                                // Toshkent viloyati
            self::USE_TERRITORY_REGION_DISTRICT => 1.0, // Boshqa hududlar
            4 => 1.0,
            5 => 1.0,
            6 => 1.0,
            7 => 1.0,
            8 => 1.0,
            9 => 1.0,
            10 => 1.0,
            11 => 1.0,
            12 => 1.0,
            13 => 1.0,
            14 => 1.0,
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : 1.0;
        }
        return $arr;
    }

    /**
     * 2026 yildan boshlab Haydovchilar soni bo'yicha koeffitsient
     * Cheklangan: 1
     * Cheklanmagan: 2
     *
     * @param $item
     * @return int|int[]|mixed
     */
    public function _getDriverLimitCoeffList2026($item = null)
    {
        $arr = [
            self::DRIVER_UNLIMITED => 2, // Cheklanmagan
            self::DRIVER_LIMITED => 1,   // Cheklangan
        ];

        if (!is_null($item)) {
            return isset($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    // ============================================================================
    // 2026 YANGI TARIFLAR TUGADI
    // ============================================================================

    /**
     * @param $item
     * @return array|mixed
     */
    public function _getPeriodCoeffList($item = null)
    {
        $arr = [
            self::PERIOD_20_DAY => 0.2,
            self::PERIOD_2_MONTH => 0.4,
            self::PERIOD_6_MONTH => 0.7,
            self::PERIOD_12_MONTH => 1,
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    /**
     * @param $item
     * @return array|mixed
     */
    public function _getDiscountCoeffList($item = null)
    {
        $arr = [
            self::DISCOUNT_TYPE_PENSIONER => 0.5,
            self::DISCOUNT_TYPE_DISABLED_PERSON => 0.5,
            self::DISCOUNT_TYPE_SECOND_WAR => 0.5,
            self::DISCOUNT_TYPE_VETERAN_OF_THE_LABOR_FRONT => 0.5,
            self::DISCOUNT_TYPE_FORMER_PRISONER => 0.5,
            self::DISCOUNT_TYPE_WIDOW_PARENT_DEAD_SERVICE_SERVANT => 0.5,
            self::DISCOUNT_TYPE_INJURED_CHERNOBYL_NPP => 0.5,
            self::DISCOUNT_TYPE_PARTICIPANTS_AFGHAN_WAR => 0.5,
        ];

        if (!empty($item)) {
            return !empty($arr[$item]) ? $arr[$item] : $item;
        }
        return $arr;
    }

    public function isOsgoLimited()
    {
        return Settings::getValueByKey(Settings::KEY_OSGO_LIMITED);
    }

    public function _isEnabledOsgoLimited()
    {
        return ((($this->driver_limit_id == self::DRIVER_LIMITED) || ($this->period_id == self::PERIOD_6_MONTH)) && $this->isOsgoLimited());
    }

    /**
     * @param $items
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */


    /**
     * @param $item
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */
    public static function _getDidoxTinData($item = null)
    {
        $response = [];
        if (self::ENABLE_CALCULATE_INS || 1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(BASE_URL_DIDOX_API);
            $handBookService->setMethod(HandBookIns::METHOD_DIDOX_GET_PROFILE . $item);

            $data = $handBookService->sendRequestIns('');

            if (!empty($data) && is_array($data)) {
                $response = $data;
            } else {
                $data = $handBookService->sendRequestIns('');
                if (!empty($data) && is_array($data)) {
                    $response = $data;
                } else {
                    $data = $handBookService->sendRequestIns('');
                    if (!empty($data) && is_array($data)) {
                        $response = $data;
                    }
                }
            }
        }

        return $response;
    }

    /**
     * @param $item
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */


    /**
     * @param $items
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */


    /**
     * @param $items
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */


    /**
     * @param $items
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */


    /**
     * @param $items
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */


    /**
     *
     */
    public function confirmPayment()
    {
        $this->sendNewPolicyInfoMessage();
        //        $this->policyAccident->savePolicy();
    }

    /**
     *
     */
    public function cancelPayment()
    {
        //        $this->sendCancelPolicyInfoMessage();
    }

    /**
     *
     */
    public function sendNewPolicyInfoMessage($only_bot = false)
    {
        $policy_pdf_link = null;
        $policy_number = !empty($this->fullPolicyNumber) ? $this->fullPolicyNumber : '<b>' . Yii::t('policy', 'Polis nomer topilmadi.') . '</b>';
        $policy_link = !empty($this->uuid_fond) ? '<a href="' . $this->downloadPolicyPdfLocalUrl . '">' . $policy_number . '</a>' : '<b>' . $policy_number . '</b>';
        $text = Yii::t('policy', "🌐 {website}.\n WEBPOLIS{buy_message}.\n Telefon: {phone}.\n Summasi: {amount_uzs} UZS.\n {payment_info}\n Polis: {policy}.\n Vaqti: {time}\n", [
            'website' => Yii::$app->name,
            'buy_message' => $only_bot ? '' : ' ' . Yii::t('policy', 'sotib olindi'),
            'phone' => '+' . clear_phone_full($this->app_phone),
            'amount_uzs' => number_format($this->amount_uzs, '0', '.', ' '),
            'payment_info' => !empty($this->policyOrder->payment_type) ? ' ' . Yii::t('policy', 'To`lov turi: {payment_type}.', [
                    'payment_type' => mb_strtoupper($this->policyOrder->payment_type),
                ]) : '',
            'policy' => $policy_link,
            'time' => date('d.m.Y H:i', $this->policyOrder->updated_at),
        ]);

        if (!empty($this->botUser->status)) {
            $policy_link_dw = !empty($this->uuid_fond) ? '<a href="' . $this->downloadPolicyPdfLocalUrl . '"><b>' . Yii::t('policy', 'Download policy') . '</b></a>' : '<a href="' . $this->downloadPolicyFondUrl . '?id=' . $this->uuid_fond . '"><b>' . Yii::t('policy', 'Download policy') . '</b></a>';
            $text_bot_user = $text;
            $bot_token = !empty(Yii::$app->params['tg.botTokenRobot']) ? Yii::$app->params['tg.botTokenRobot'] : null;
            if (!empty($policy_link_dw)) {
                $text_bot_user .= "\n💾 {$policy_link_dw}";
            }
            if (!empty($policy_pdf_link)) {
                $res = sendTelegramData('sendMessage', [
                    'chat_id' => $this->botUser->t_id,
                    'caption' => $text_bot_user,
                    'parse_mode' => 'HTML'
                ], $bot_token, 'policy_buy_osgo_bot_user');
                if (empty($res['ok']) && ($res['error_code'] == 403 || $res['error_code'] == 404)) {
                    $this->botUser->status = BotUser::STATUS_INACTIVE;
                    if (!$this->botUser->save(false)) {
                        _send_error('Policy botUser model saqlashda xatolik', json_encode(['error' => $this->botUser->errors], JSON_UNESCAPED_UNICODE));
                    }
                } elseif (!empty($res['ok'])) {
                    $modelMessage = new BotUserMessage();
                    $modelMessage->title = 'sendNewPolicyInfoMessage-' . $policy_pdf_link;
                    $modelMessage->message = $text_bot_user;
                    $modelMessage->type = BotUserMessage::TYPE_OUT;
                    $modelMessage->bot_user_id = $this->botUser->id;
                    if (!$modelMessage->save()) {
                        $title_message = 'PolicyOsgo $modelMessage not saved';
                        Yii::warning("\n\n\n$title_message\n\n");
                        Yii::warning($modelMessage->errors);
                        _send_error('PolicyOsgo $modelMessage not saved', json_encode($modelMessage->errors, JSON_UNESCAPED_UNICODE));
                    }
                }
            } else {
                $res = sendTelegramData('sendMessage', [
                    'chat_id' => $this->botUser->t_id,
                    'text' => $text_bot_user,
                    'parse_mode' => 'HTML'
                ], $bot_token, 'policy_buy_osgo_bot_user');
                if (empty($res['ok']) && ($res['error_code'] == 403 || $res['error_code'] == 404)) {
                    $this->botUser->status = BotUser::STATUS_INACTIVE;
                    if (!$this->botUser->save(false)) {
                        _send_error('Policy botUser model saqlashda xatolik', json_encode(['error' => $this->botUser->errors], JSON_UNESCAPED_UNICODE));
                    }
                } elseif (!empty($res['ok'])) {
                    $modelMessage = new BotUserMessage();
                    $modelMessage->title = 'sendNewPolicyInfoMessage';
                    $modelMessage->message = $text_bot_user;
                    $modelMessage->type = BotUserMessage::TYPE_OUT;
                    $modelMessage->bot_user_id = $this->botUser->id;
                    if (!$modelMessage->save()) {
                        $title_message = 'PolicyOsgo $modelMessage not saved';
                        _send_error('PolicyOsgo $modelMessage not saved', json_encode($modelMessage->errors, JSON_UNESCAPED_UNICODE));
                    }
                }
            }
            $_name = !empty($this->botUser->first_name) ? trim($this->botUser->first_name) : $this->botUser->t_id;
            $t_id = $this->botUser->t_id;
            $t_link = "<a href='tg://user?id={$t_id}'>{$_name}</a>";
            if (!empty($this->botUser->phone)) {
                $phone = $this->botUser->phone;
                $t_link = "<a href='https://t.me/+{$phone}'>{$_name}</a>";
            }
            $full_str = !empty($this->botUser->t_username) ? "@" . $this->botUser->t_username : $t_link;
            $text .= "\n🌐 {$full_str}";
        }

        if (!$only_bot && 0) {
            $res = sendTelegramData('sendMessage', [
                'chat_id' => $this->bot_group_chat_id,
                'text' => $text,
                'parse_mode' => 'HTML'
            ], BOT_TOKENT_SALE, 'policy_buy_osgo');
            if (empty($res['ok']) && !empty($res['error_code']) && ($res['error_code'] == 403 || $res['error_code'] == 404)) {
                $this->botUser->status = BotUser::STATUS_INACTIVE;
                if (!$this->botUser->save(false)) {
                    _send_error('Policy botUser model saqlashda xatolik', json_encode(['error' => $this->botUser->errors], JSON_UNESCAPED_UNICODE));
                }
            } elseif (!empty($res['ok'])) {
                $modelMessage = new BotUserMessage();
                $modelMessage->title = $this->bot_group_chat_id;
                $modelMessage->message = $text;
                $modelMessage->type = BotUserMessage::TYPE_OUT;
                if (!$modelMessage->save()) {
                    $title_message = 'PolicyOsgo $modelMessage not saved';
                    _send_error('PolicyOsgo $modelMessage not saved', json_encode($modelMessage->errors, JSON_UNESCAPED_UNICODE));
                }
            }
        }
    }

    /**
     *
     */
    public function sendCancelPolicyInfoMessage()
    {
        $text = Yii::t('policy', '❌ Polis to`lovi bekor qilindi. Telefon: {phone}. Summasi: {amount_uzs} UZS. To`lov turi: {payment_type}. Polis: {policy}', [
            'phone' => '+' . $this->app_phone,
            'amount_uzs' => number_format($this->amount_uzs, '0', '.', ' '),
            'payment_type' => !empty($this->policyOrder->payment_type) ? mb_strtoupper($this->policyOrder->payment_type) : 'topilmadi!!!',
            'policy' => !empty($this->fullPolicyNumber) ? '<a href="' . $this->downloadPolicyFondUrl . '?id=' . $this->uuid_fond . '">' . $this->fullPolicyNumber . '</a>' : '<b>' . Yii::t('policy', 'Xatolik!!! Polis berilmadi.') . '</b>',
        ]);

        Yii::warning("\n\n$text\n");

        $res = sendTelegramData('sendMessage', [
            'chat_id' => $this->bot_group_chat_id,
            'text' => $text,
            'parse_mode' => 'HTML'
        ], BOT_TOKENT_SALE, 'policy_buy_travel');
    }

    /**
     * @param $only_bot
     * @return false|mixed
     */
    public function sendPolicyPeriodInfoMessage($only_bot = false)
    {
        $policy_number = !empty($this->fullPolicyNumber) ? $this->fullPolicyNumber : '<b>' . Yii::t('policy', 'Polis nomer topilmadi.') . '</b>';
        $policy_link = !empty($this->uuid_fond) ? '<a href="' . $this->downloadPolicyFondUrl . '?id=' . $this->uuid_fond . '">' . $policy_number . '</a>' : '<b>' . $policy_number . '</b>';
        $policy_link_dw = !empty($this->uuid_fond) ? '<a href="' . $this->downloadPolicyFondUrl . '?id=' . $this->uuid_fond . '"><b>' . Yii::t('policy', 'Посмотреть страховой полис') . '</b></a>' : null;
        $text = Yii::t('policy', '❗️WEBPOLIS muddati tugamoqda. Polis: {policy}. Tugash sanasi: <b>{time}</b>', [
            'payment_type' => !empty($this->policyOrder->payment_type) ? mb_strtoupper($this->policyOrder->payment_type) : '<b> topilmadi!!!</b>',
            'policy' => $policy_link,
            'time' => date('d.m.Y', strtotime($this->end_date)),
        ]);

        Yii::warning("\n\n$text\n");

        if (!empty($this->botUser->status)) {
            $text_bot_user = $text;
            $bot_token = !empty(Yii::$app->params['tg.botTokenRobot']) ? Yii::$app->params['tg.botTokenRobot'] : null;
            if (!empty($policy_link_dw)) {
                $text_bot_user .= "\n💾 {$policy_link_dw}";
            }
            $res = sendTelegramData('sendMessage', [
                'chat_id' => $this->botUser->t_id,
                'text' => $text_bot_user,
                'parse_mode' => 'HTML'
            ], $bot_token, 'policy_notify_osgo_bot_user');

            if (empty($res['ok']) && ($res['error_code'] == 403 || $res['error_code'] == 404)) {
                $this->botUser->status = BotUser::STATUS_INACTIVE;
                if (!$this->botUser->save(false)) {
                    _send_error('Policy botUser model saqlashda xatolik', json_encode(['error' => $this->botUser->errors], JSON_UNESCAPED_UNICODE));
                }
            } elseif (!empty($res['ok'])) {
                $modelMessage = new BotUserMessage();
                $modelMessage->title = 'sendPolicyPeriodInfoMessage';
                $modelMessage->message = $text_bot_user;
                $modelMessage->type = BotUserMessage::TYPE_OUT;
                $modelMessage->bot_user_id = $this->botUser->id;
                if (!$modelMessage->save()) {
                    $title_message = 'PolicyOsgo $modelMessage not saved';
                    Yii::warning("\n\n\n$title_message\n\n");
                    Yii::warning($modelMessage->errors);
                    _send_error('PolicyOsgo $modelMessage not saved', json_encode($modelMessage->errors, JSON_UNESCAPED_UNICODE));
                }
            }
            return $res;
        }
        return false;
    }

    /**
     * @return bool
     * @throws BadRequestHttpException
     */
    public function saveInsAnketa()
    {
        if (empty($this->ins_anketa_id) && empty($this->policy_number)) {
            if ($this->company_id == Company::COMPANY_NEO) {
                return $this->sendAnketaNeo();
            } elseif ($this->company_id == Company::COMPANY_MY) {
                return $this->sendAnketaMy();
            } elseif ($this->company_id == Company::COMPANY_KAFOLAT) {
                return $this->sendAnketaKafolat();
            } elseif ($this->company_id == Company::COMPANY_ALSKOM) {
                return $this->sendAnketaAlskom();
            } elseif ($this->company_id == Company::COMPANY_SEMURG) {
                return $this->sendAnketaSemurg();
            } elseif ($this->company_id == Company::COMPANY_EUROASIA) {
                return $this->sendAnketaEAI();
            } elseif ($this->company_id == Company::COMPANY_GROSS) {
                return $this->sendAnketaGross();
            } else {
                return $this->sendAnketaKs();
            }
        }

        return false;
    }
    public function saveInsAnketaOsgop()
    {
        if ($this->company_id == Company::COMPANY_KS) {
            return $this->sendAnketaOsgopKs();
        } elseif ($this->company_id == Company::COMPANY_KAFOLAT) {
            return $this->saveInsAnketaOsgopKafolat();
        }
        return false;
    }

    /**
     * @return bool|void
     * @throws BadRequestHttpException
     */
    public function sendAnketaOsgopKs()
    {
        if (empty($this->ins_anketa_id) && empty($this->policy_number)) {
            $data = [
                'regnumber' => $this->vehicle_gov_number,
                'texpsery' => $this->tech_pass_series,
                'texpnumber' => $this->tech_pass_number,
                'marka' => $this->vehicle_marka_id,
                'model' => $this->vehicle_model_id,
                'vmodel' => $this->vehicle_model_name,
                'type' => $this->vehicle_type_id,
                'texpdate' => date('d.m.Y', strtotime($this->tech_pass_issue_date)),
                'year' => $this->vehicle_issue_year,
                'kuzov' => $this->vehicle_body_number,
                'dvigatel' => $this->vehicle_engine_number,
                'region_id' => $this->owner_region,
                'seats' => $this->vehicle_seats_count,
                'owner_fy' => $this->owner_fy,
                'owner_pinfl' => $this->owner_pinfl,
                'owner_birthdate' => date('d.m.Y', strtotime($this->owner_birthday)),
                'owner_pasp_sery' => $this->owner_pass_sery,
                'owner_pasp_num' => $this->owner_pass_num,
                'owner_surname' => $this->owner_last_name,
                'owner_name' => $this->owner_first_name,
                'owner_patronym' => $this->owner_middle_name,
                'owner_oblast' => $this->owner_region,
                'owner_rayon' => $this->owner_district,
                'owner_address' => $this->owner_address,
                'owner_inn' => $this->owner_inn,
                'owner_oked' => $this->owner_oked,
                'owner_orgname' => $this->owner_orgname,
                'applicant_isowner' => !empty($this->owner_is_applicant) ? 1 : 0,
                'owner_phone' => clear_phone_full($this->app_phone),
                'period' => $this->getPeriodIns(),
                'contract_begin' => date('d.m.Y', strtotime($this->start_date)),
                'dog_num' => $this->id,
                'dog_date' => date('d.m.Y', strtotime($this->start_date)),
            ];
            if (empty($this->owner_is_applicant)) {
                $applicant_info = [
                    'appl_fizyur' => '0',
                    'appl_pinfl' => $this->app_pinfl,
                    'appl_birthdate' => date('d.m.Y', strtotime($this->app_birthday)),
                    'appl_pasp_sery' => $this->app_pass_sery,
                    'appl_pasp_num' => $this->app_pass_num,
                    'appl_surname' => $this->app_last_name,
                    'appl_name' => $this->app_first_name,
                    'appl_patronym' => $this->app_middle_name,
                    'appl_oblast' => $this->app_region,
                    'appl_rayon' => $this->app_district,
                    'appl_address' => $this->app_address,
                    'appl_oked' => !empty($this->app_oked) ? $this->app_oked : '',
                    'appl_inn' => !empty($this->app_inn) ? $this->app_inn : '',
                    'appl_orgname' => !empty($this->app_orgname) ? $this->app_orgname : '',
                ];
                $data = array_merge($data, $applicant_info);
            }

            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V1);
            $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);
            $handBookService->setMethod(HandBookIns::METHOD_OSGOP_POST_CREATE_ANKETA);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);

            if (!empty($this->ins_agent_id) && (!empty(Settings::getValueByKey(Settings::KEY_REFERRAL_AGENT)))) {
                $insAgentModel = InsAgent::findOne(['id' => $this->ins_agent_id]);
                if (!empty($insAgentModel->token)) {
                    $handBookService->setBearer(trim($insAgentModel->token));
                }
            } elseif (($this->owner_is_pensioner == PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER) && (empty($this->source)) && ($filter_r = HandBookIns::filterNewData($this->app_phone, $this->driver_limit_id, $this->region_id))) {
                if (is_numeric($filter_r)) {
                    $this->ins_agent_id = intval($filter_r);
                    $insAgentModel = InsAgent::findOne(['id' => $this->ins_agent_id]);
                    if (!empty($insAgentModel->token)) {
                        $handBookService->setBearer(trim($insAgentModel->token));
                    }
                }
            }

            if (!empty($data)) {
                $handBookService->setParams($data);
                $data = $handBookService->sendRequestIns();
                if (!empty($data['result']) && !empty($data['result_message']) && ($data['result_message'] == 'Authorization incorrect')) {
                    $this->ins_agent_id = 63;
                    $insAgentModel = InsAgent::findOne(['id' => $this->ins_agent_id]);
                    if (!empty($insAgentModel->token)) {
                        $handBookService->setBearer(trim($insAgentModel->token));
                    } else {
                        $handBookService->setBearer(null);
                    }
                    $data = $handBookService->sendRequestIns();
                }
                if (!empty($data['anketa_id']) && !empty($data['uuid'])) {
                    $response = $data;
                    $this->ins_log = json_encode($data);
                    $this->ins_anketa_id = $response['anketa_id'] ?: null;
                    $this->uuid_fond = $response['uuid'] ?: null;
                    if (!empty($data['doc_anketa_id'])) {
                        $this->policyAccident->ins_anketa_id = $data['doc_anketa_id'];
                        if (!$this->policyAccident->save(false)) {
                            _send_error('Policy policyAccident model saqlashda xatolik', json_encode(['error' => $this->policyAccident->errors], JSON_UNESCAPED_UNICODE));
                            if (LOG_DEBUG_SITE) {
                                $session = Yii::$app->session;
                                if (!$session->isActive) $session->open();
                                $session->addFlash('error', _generate_error($this->policyAccident->errors));
                            }
                        }
                    }
                    if (!$this->save(false)) {
                        _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive) $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    return true;
                } elseif (!empty($data['anketa_id'])) {
                    $this->ins_log = json_encode($data);

                    if (!empty($data['doc_anketa_id'])) {
                        $this->policyAccident->ins_anketa_id = $data['doc_anketa_id'];
                        if (!$this->policyAccident->save(false)) {
                            _send_error('Policy policyAccident model saqlashda xatolik', json_encode(['error' => $this->policyAccident->errors], JSON_UNESCAPED_UNICODE));
                            if (LOG_DEBUG_SITE) {
                                $session = Yii::$app->session;
                                if (!$session->isActive) $session->open();
                                $session->addFlash('error', _generate_error($this->policyAccident->errors));
                            }
                        }
                    }
                    if (!$this->save(false)) {
                        _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive) $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik uuid bosh qaytdi');
                    $this->_tmp_message = $title;
                    _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));
                    $session = Yii::$app->session;
                    if (!$session->isActive) $session->open();
                    $session->addFlash('error', $title);
//                    throw new BadRequestHttpException($title);

                } elseif (!empty($data['error_code']) && !empty($data['error_text'])) {
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive) $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    $title = $data['error_text'];
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                    $this->_tmp_message = $title;
//                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));
                    $session = Yii::$app->session;
                    if (!$session->isActive) $session->open();
                    $session->addFlash('error', $title);

                } elseif (!empty($data['error_code']) && !empty($data['error_text'])) {
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive) $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    $title = $data['error_text'];
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                    $this->_tmp_message = $title;
//                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));
                    $session = Yii::$app->session;
                    if (!$session->isActive) $session->open();
                    $session->addFlash('error', $title);

                } else {
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                    $this->_tmp_message = $title;
                    _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));

                    $session = Yii::$app->session;
                    if (!$session->isActive) $session->open();

                    if (!empty($data['error_text']) && !empty($data['error_code'])) {
                        $session->addFlash('error', $data['error_text']);
                    } else {
                        $session->addFlash('error', $title);
                    }
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive) $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
//                    throw new BadRequestHttpException($title);

                }
            } else {
//            $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
//            _send_error($title, $title);
//            throw new BadRequestHttpException($title);
            }
        }

        return false;
    }

    public function sendAnketaKs()
    {
        $drivers = null;
        if (!empty($this->policyOsgoDrivers) && $this->driver_limit_id != self::DRIVER_UNLIMITED) {
            foreach ($this->policyOsgoDrivers as $driver) {
                $drivers[] = [
                    'surname' => $driver->last_name,
                    'name' => $driver->first_name,
                    'patronym' => $driver->middle_name,
                    'paspsery' => $driver->pass_sery,
                    'paspnumber' => $driver->pass_num,
                    'pinfl' => $driver->pinfl,
                    'datebirth' => date('d.m.Y', strtotime($driver->birthday)),
                    'licsery' => $driver->license_series,
                    'licnumber' => $driver->license_number,
                    'licdate' => date('d.m.Y', strtotime($driver->license_issue_date)),
                    'relative' => !empty($driver->relationship_id) ? $driver->relationship_id : 0,
                    'resident' => !empty($driver->resident_id) ? $driver->resident_id : PolicyOsgoDriver::DEFAULT_RESIDENT,
                ];
            }
        } elseif (empty($this->policyOsgoDrivers) && $this->driver_limit_id == self::DRIVER_LIMITED) {
            $title = Yii::t('policy', 'Ҳайдовчилар тўлдирилмаган');
            throw new BadRequestHttpException($title);
        }
        $data = [
            'renumber' => $this->vehicle_gov_number,
            'texpsery' => $this->tech_pass_series,
            'texpnumber' => $this->tech_pass_number,
            'marka' => $this->vehicle_marka_id,
            'model' => $this->vehicle_marka_id,
            'vmodel' => $this->vehicle_model_name,
            'type' => $this->vehicle_type_id,
            'texpdate' => date('d.m.Y', strtotime($this->tech_pass_issue_date)),
            'year' => $this->vehicle_issue_year ?? date('Y'),
            'kuzov' => $this->vehicle_body_number,
            'dvigatel' => $this->vehicle_engine_number,
            'use_territory' => $this->region_id,
            'owner_fy' => $this->owner_fy,
            'owner_pinfl' => $this->owner_pinfl,
            'owner_birthdate' => date('d.m.Y', strtotime($this->owner_birthday)),
            'owner_pasp_sery' => $this->owner_pass_sery,
            'owner_pasp_num' => $this->owner_pass_num,
            'owner_surname' => $this->owner_last_name,
            'owner_name' => $this->owner_first_name,
            'owner_patronym' => $this->owner_middle_name,
            'owner_isdriver' => !empty($this->owner_is_driver) ? 1 : 0,
            'owner_oblast' => $this->owner_region,
            'owner_rayon' => $this->owner_district,
            'has_benefit' => !empty($this->discount_id) && $this->discount_id > 1 ? $this->discount_id : $this->owner_is_pensioner,
            'owner_inn' => $this->owner_inn,
            'owner_orgname' => $this->owner_orgname,
            'applicant_isowner' => !empty($this->owner_is_applicant) ? 1 : 0,
            'owner_phone' => clear_phone_full($this->app_phone),
            'period' => $this->period_id,
            'driver_limit' => $this->driver_limit_id,
            'prem' => $this->amount_uzs,
            'opl_type' => (!empty($this->policyOrder->payment_type) && !empty(PaymentTransaction::getInsPaymentType($this->policyOrder->payment_type))) ? PaymentTransaction::getInsPaymentType($this->policyOrder->payment_type) : 1,
            'contract_begin' => date('d.m.Y', strtotime($this->start_date)),
            'is_renewal' => '',
            'old_polis' => '',
        ];
        if (empty($this->owner_is_applicant)) {
            $applicant_info = [
                'appl_fizyur' => '0',
                'appl_pinfl' => $this->app_pinfl,
                'appl_birthdate' => date('d.m.Y', strtotime($this->app_birthday)),
                'appl_pasp_sery' => $this->app_pass_sery,
                'appl_pasp_num' => $this->app_pass_num,
                'appl_surname' => $this->app_last_name,
                'appl_name' => $this->app_first_name,
                'appl_patronym' => $this->app_middle_name,
                'appl_oblast' => $this->app_region,
                'appl_rayon' => $this->app_district,
                'appl_inn' => !empty($this->app_inn) ? $this->app_inn : '',
                'appl_orgname' => !empty($this->app_orgname) ? $this->app_orgname : '',
            ];
            $data = array_merge($data, $applicant_info);
        }
        $data['drivers'] = $drivers;
        if ($this->is_document && !empty($this->policyAccident)) {
            $data['with_doc_ins'] = 1;
        }
        if (!empty($this->discount_id) && $this->discount_id > 1) {
            $data['discount'] = self::DISCOUNT_TYPE_PENSIONER;
        }
        $handBookService = new HandBookIns();
        $companyModel = Company::findOne($this->company_id);
        if (!empty($companyModel)) {
            $handBookService->setBaseUrl(EBASE_URL_INS_V2);
            $handBookService->setLogin($companyModel->login);
            $handBookService->setPassword($companyModel->password);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_CREATE_ANKETA_KS_V2);
        } else {
            $handBookService->setBaseUrl(EBASE_URL_INS);
            $handBookService->setBearer(EBASE_URL_INS_TOKEN);
            $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_CREATE_ANKETA);
        }
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        if (!empty($data)) {
            $requestData = $data;
            $requestUrl = $handBookService->baseUrl . $handBookService->method;
            $handBookService->setParams($data);
            $data = $handBookService->sendRequestIns();
            if (!empty($data['result']) && !empty($data['result_message']) && ($data['result_message'] == 'Authorization incorrect')) {
                $handBookService->setBearer(EBASE_URL_INS_TOKEN);
                $data = $handBookService->sendRequestIns();
            }
            if (!empty($data['anketa_id']) && !empty($data['uuid'])) {
                $response = $data;
                $this->ins_log = json_encode($data);
                $this->ins_anketa_id = $response['anketa_id'] ?: null;
                $this->amount_uzs = $response['insurance_premium'] ?: $this->amount_uzs;
                $this->uuid_fond = !empty($response['uuid']) ? $response['uuid'] : null;
                if (!empty($data['doc_ank_id'])) {
                    $this->policyAccident->ins_anketa_id = $data['doc_ank_id'];
                    $this->policyAccident->amount_uzs = $data['doc_ins_premium'];
                    if (!$this->policyAccident->save(false)) {
                        _send_error('Policy policyAccident model saqlashda xatolik', json_encode(['error' => $this->policyAccident->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->policyAccident->errors));
                        }
                    }
                }
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                return true;
            } elseif (!empty($data['anketa_id'])) {

                $this->ins_log = json_encode($data);

                if (!empty($data['doc_ank_id'])) {
                    $this->policyAccident->ins_anketa_id = $data['doc_ank_id'];
                    $this->policyAccident->amount_uzs = $data['doc_ins_premium'];
                    if (!$this->policyAccident->save(false)) {
                        _send_error('Policy policyAccident model saqlashda xatolik', json_encode(['error' => $this->policyAccident->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->policyAccident->errors));
                        }
                    }
                }
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik uuid bosh qaytdi');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                $session->addFlash('error', $title);
                //                    throw new BadRequestHttpException($title);

            } elseif (!empty($data['error_code']) && !empty($data['error_text'])) {
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = $data['error_text'];
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                $this->_tmp_message = $title;

                Provider::sendCompanyTelegramError($this->company_id, $requestUrl, $requestData, $data);

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                $session->addFlash('error', $title);
            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();

                if (!empty($data['error_text']) && !empty($data['error_code'])) {
                    $session->addFlash('error', $data['error_text']);
                } else {
                    $session->addFlash('error', $title);
                }
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
            }
        }
    }

    public function sendAnketaNeo()
    {
        $drivers = null;
        if (!empty($this->policyOsgoDrivers) && $this->driver_limit_id != self::DRIVER_UNLIMITED) {
            foreach ($this->policyOsgoDrivers as $driver) {
                $drivers[] = [
                    'passport__seria' => $driver->pass_sery,
                    'passport__number' => $driver->pass_num,
                    'driver_pinfl' => $driver->pinfl,
                    'licenseSeria' => $driver->license_series ?: '',
                    'licenseNumber' => $driver->license_number ?: '',
                    'licenseIssueDate' => !empty($driver->license_issue_date) ? date('d.m.Y', strtotime($driver->license_issue_date)) : "",
                    'relative' => !empty($driver->relationship_id) ? $driver->relationship_id : 0,
                ];
            }
        } elseif (empty($this->policyOsgoDrivers) && $this->driver_limit_id == self::DRIVER_LIMITED) {
            $title = Yii::t('policy', 'Ҳайдовчилар тўлдирилмаган');
            throw new BadRequestHttpException($title);
        }
        $data = [
            'gos_number' => $this->vehicle_gov_number,
            'tech_sery' => $this->tech_pass_series,
            'tech_number' => $this->tech_pass_number,
            'period_id' => $this->getPeriodNeo(),
            'number_drivers_id' => $this->getDriverLimitNeo(),
            'owner_inn' => $this->owner_inn,
            'owner__pass_seria' => $this->owner_pass_sery,
            'owner__pass_number' => $this->owner_pass_num,
            'owner_pinfl' => $this->owner_pinfl,
            'phone_number' => "+" . clear_phone_full($this->app_phone),
            'amount_uzs' => $this->amount_uzs,
            'startDate' => date('d.m.Y', strtotime($this->start_date)),
        ];
        if (!empty($this->discount_id) && $this->discount_id > 1) {
            $data = array_merge($data, ['discountId' => self::DISCOUNT_TYPE_PENSIONER_NEO]);
        }
        if (empty($this->owner_is_applicant)) {
            $applicant_info = [
                'applicant__pinfl' => $this->app_pinfl,
                'applicant__pass_seria' => $this->app_pass_sery,
                'applicant__pass_number' => $this->app_pass_num,
                'applicant_is_driver' => false,
            ];
            $data = array_merge($data, $applicant_info);
        }
        $data['drivers'] = $drivers;
        $handBookService = new HandBookIns();
        $companyModel = Company::findOne($this->company_id);
        if (!empty($companyModel)) {
            $handBookService->setBaseUrl($companyModel->base_url_api);
            $handBookService->setLogin($companyModel->login);
            $handBookService->setPassword($companyModel->password);
        } else {
            $handBookService->setBaseUrl(EBASE_URL_INS);
            $handBookService->setBearer(EBASE_URL_INS_TOKEN);
        }
        $handBookService->setMethod(HandBookIns::METHOD_OSGO_NEO_POST_CREATE_ANKETA);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setTimeout(HandBookIns::HTTP_CLIENT_TIMEOUT_MAX);
        $requestUrl = $handBookService->baseUrl . HandBookIns::METHOD_OSGO_NEO_POST_CREATE_ANKETA;
        if (!empty($data)) {
            $requestData = $data;
            $handBookService->setParams($data);
            $data = $handBookService->sendRequestIns();
            if (empty($data['result']) && empty($data['response'])) {
                $data = $handBookService->sendRequestIns();
            }
            if (!empty($data['response']['order_id']) && !empty($data['response']['amount_uzs'])) {
                $response = $data['response'];
                $this->ins_log = json_encode($data);
                $this->amount_uzs = $data['response']['amount_uzs'];
                $this->ins_anketa_id = $response['order_id'] ?: null;
                $this->ins_policy_id = $response['contract_id'] ?: null;
                $this->uuid_fond = !empty($response['uuid']) ? $response['uuid'] : null;
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }

                $this->policyOrder->total_amount = $this->amount_uzs;
                if (!$this->policyOrder->save(false)) {
                    $title = 'Policy osgo order save error elseif saveInsAnketaEAI';
                    _send_error($title, json_encode(['error' => $this->policyOrder->errors], JSON_UNESCAPED_UNICODE));
                }
                return true;
            } elseif (!empty($data['response']['order_id'])) {
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik uuid bosh qaytdi');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                $session->addFlash('error', $title);
                //                    throw new BadRequestHttpException($title);

                $requestUrl = $handBookService->baseUrl . $handBookService->method;
                Provider::sendCompanyTelegramError(Company::COMPANY_NEO, $requestUrl, $requestData, $data);


            } elseif (empty($data['error']) && !empty($data['message'])) {
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = $data['message'];
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                $this->_tmp_message = $title;

                Provider::sendCompanyTelegramError(Company::COMPANY_NEO, $requestUrl, $requestData, $data);

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                // Xatolikni parse qilish
                $parsed = InsuranceErrorParser::parse($data, $this->company_id);
                // O'zbekcha xabarni olish
                $session->addFlash('error', Html::decode($parsed['message']));

            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();

                if (!empty($data['message']) && !empty($data['error'])) {
                    $session->addFlash('error', $data['message']);
                } else {
                    $session->addFlash('error', $title);
                }
                $this->ins_log = json_encode($data);

                $requestUrl = $handBookService->baseUrl . $handBookService->method;
                Provider::sendCompanyTelegramError(Company::COMPANY_NEO, $requestUrl, $requestData, $data);

                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
            }
        }
        return false;
    }


    public function sendAnketaMy()
    {

        if ($this->owner_fy) {
            $applicant_info = [
                'person' => [
                    'passportData' => [
                        'pinfl' => $this->app_pinfl ?: '',
                        'seria' => $this->app_pass_sery ?: '',
                        'number' => $this->app_pass_num ?: '',
                        'issuedBy' => $this->app_pass_issued_by ?: '',
                        'issueDate' => $this->app_pass_issue_date ?: '',
                    ],
                    'fullName' => [
                        'firstname' => $this->app_first_name ?: '',
                        'lastname' => $this->app_last_name ?: '',
                        'middlename' => $this->app_middle_name ?: '',
                    ],
                    'phoneNumber' => clear_phone_full($this->app_phone) ?: '',
                    'gender' => '',
                    'birthDate' => $this->app_birthday ?: '',
                    'regionId' => $this->app_region ?: '',
                    'districtId' => $this->app_district ?: '',
                ],
                'address' => $this->app_address ?: '',
                "email" => $this->app_email ?: '',
                "residentOfUzb" => "1",
                "citizenshipId" => "210"
            ];
            $owner_info = [
                'organization' => [
                    'inn' => $this->owner_inn ?: '',
                    'name' => $this->owner_orgname ?: '',
                    'phoneNumber' => clear_phone_full($this->app_phone) ?: '',
                ],
            ];
        } else {
            $applicant_info = [
                'person' => [
                    'passportData' => [
                        'pinfl' => $this->app_pinfl ?: '',
                        'seria' => $this->app_pass_sery ?: '',
                        'number' => $this->app_pass_num ?: '',
                        'issuedBy' => $this->app_pass_issued_by ?: '',
                        'issueDate' => $this->app_pass_issue_date ?: '',
                    ],
                    'fullName' => [
                        'firstname' => $this->app_first_name ?: '',
                        'lastname' => $this->app_last_name ?: '',
                        'middlename' => $this->app_middle_name ?: '',
                    ],
                    'phoneNumber' => clear_phone_full($this->app_phone) ?: '',
                    'gender' => '',
                    'birthDate' => $this->app_birthday ?: '',
                    'regionId' => $this->app_region ?: '',
                    'districtId' => $this->app_district ?: '',
                ],
                'address' => $this->app_address ?: '',
                "email" => $this->app_email ?: '',
                "residentOfUzb" => "1",
                "citizenshipId" => "210"
            ];
            $owner_info = [
                'person' => [
                    'passportData' => [
                        'pinfl' => $this->owner_pinfl ?: '',
                        'seria' => $this->owner_pass_sery ?: '',
                        'number' => $this->owner_pass_num ?: '',
                        'issuedBy' => $this->owner_pass_issued_by ?: '',
                        'issueDate' => $this->owner_pass_issue_date ?: '',
                    ],
                    'fullName' => [
                        'firstname' => $this->owner_first_name ?: '',
                        'lastname' => $this->owner_last_name ?: '',
                        'middlename' => $this->owner_middle_name ?: '',
                    ],
                ],
                'applicantIsOwner' => (($this->owner_is_applicant)) ? true : false,
            ];
        }
        $data['applicant'] = $applicant_info;

        $data['owner'] = $owner_info;

        $details = [
            'specialNote' => '',
            'insuredActivityType' => 'OSAGO',
            'issueDate' => date('Y-m-d', ($this->updated_at ?: time())),
            'startDate' => $this->start_date ?: '',
            'endDate' => $this->end_date ?: '',
            'driverNumberRestriction' => ($this->driver_limit_id) ? true : false,
        ];
        $data['details'] = $details;

        $regionId = $this->_getCarRegionIdByNumber($this->vehicle_gov_number);

        $cost = [
            'discountId' => $this->owner_is_pensioner ?: '1',
            'discountSum' => ($this->owner_is_pensioner == self::DISCOUNT_TYPE_PENSIONER) ? ($this->amount_uzs / 2) : '0',
            'insurancePremium' => $this->amount_uzs ?: '',
            'sumInsured' => $this->amount_uzs ? PolicyOsgo::getCurrentInsuranceSum() : '',
            'useTerritoryId' => $this->_getUseTerritoryId($regionId) ?: '',
            'commission' => '0',
            'insurancePremiumPaidToInsurer' => $this->amount_uzs ?: 0,
            'contractTermConclusionId' => $this->getTermConclusionIdPeriodNapp() ?: '1',
            'seasonalInsuranceId' => $this->getPeriodNapp() ?: '',
            'foreignVehicleId' => '1',
        ];
        $data['cost'] = $cost;

        $drivers = [];
        if (!empty($this->policyOsgoDrivers) && $this->driver_limit_id != self::DRIVER_UNLIMITED) {
            foreach ($this->policyOsgoDrivers as $driver) {
                $drivers[] = [
                    'passportData' => [
                        'pinfl' => $driver->pinfl ?: '',
                        'seria' => $driver->pass_sery ?: '',
                        'number' => $driver->pass_num ?: '',
                        'issuedBy' => $driver->pass_issued_by ?: '',
                        'issueDate' => $driver->pass_issue_date ?: '',
                    ],
                    'fullName' => [
                        'lastname' => $driver->last_name ?: '',
                        'firstname' => $driver->first_name ?: '',
                        'middlename' => $driver->middle_name ?: '',
                    ],
                    'licenseNumber' => $driver->license_number ?: '',
                    'licenseSeria' => $driver->license_series ?: '',
                    'licenseIssueDate' => $driver->license_issue_date ?: '',
                    'relative' => !empty($driver->relationship_id) ? $driver->relationship_id : '0',
                    'birthDate' => $driver->birthday ?: '',
                    'residentOfUzb' => !empty($driver->resident_id) ? $driver->resident_id : PolicyOsgoDriver::DEFAULT_RESIDENT,
                ];
            }
        } elseif (empty($this->policyOsgoDrivers) && $this->driver_limit_id == self::DRIVER_LIMITED) {
            $title = Yii::t('policy', 'Ҳайдовчилар тўлдирилмаган');
            throw new BadRequestHttpException($title);
        }

        $vehicle = [
            'isJuridical' => ($this->owner_fy == PolicyOsgo::LEGAL_TYPE_YUR) ? true : false,
            'techPassport' => [
                'seria' => $this->tech_pass_series ?: '',
                'number' => $this->tech_pass_number ?: '',
                'issueDate' => $this->tech_pass_issue_date ?: '',
            ],
            'govNumber' => $this->vehicle_gov_number ?: '',
            'modelCustomName' => $this->vehicle_model_name ?: '',
            'engineNumber' => $this->vehicle_engine_number ?: '',
            'bodyNumber' => $this->vehicle_body_number ?: '',
            'typeId' => $this->vehicle_type_id ?: '',
            'issueYear' => $this->vehicle_issue_year ?: '',
            'regionId' => $this->owner_region ?: '',
        ];

        $data['vehicle'] = $vehicle;

        $data['drivers'] = $drivers;

        $handBookService = new HandBookIns();
        $companyModel = Company::findOne($this->company_id);
        if (!empty($companyModel)) {
            $handBookService->setBaseUrl($companyModel->base_url_api);
            $handBookService->setLogin($companyModel->login);
            $handBookService->setPassword($companyModel->password);
        } else {
            $handBookService->setBaseUrl(EBASE_URL_INS);
            $handBookService->setBearer(EBASE_URL_INS_TOKEN);
        }
        $handBookService->setMethod(HandBookIns::METHOD_OSGO_MY_POST_CREATE_ANKETA_2);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setTimeout(HandBookIns::HTTP_CLIENT_TIMEOUT_MAX);
        if (!empty($data)) {
            $requestData = $data;
            $handBookService->setParams($data);
            $dataResponse = $handBookService->sendRequestIns();
            if (empty($dataResponse['contract_id']) && empty($dataResponse['UUID'])) {
                $dataResponse = $handBookService->sendRequestIns();
            }
            if (!empty($dataResponse['contract_id']) && !empty($dataResponse['UUID'])) {
                $response = $dataResponse;
                $this->ins_log = json_encode($dataResponse);
                $this->amount_uzs = $dataResponse['amount'] ?: $this->amount_uzs;
                if (empty($this->ins_anketa_id)) {
                    $this->ins_anketa_id = $response['contract_id'] ?: null;
                    $this->uuid_fond = $response['UUID'] ?: null;
                }
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $this->policyOrder->total_amount = $this->amount_uzs;
                if (!$this->policyOrder->save(false)) {
                    $title = 'Policy osgo order save error elseif saveInsAnketaEAI';
                    _send_error($title, json_encode(['error' => $this->policyOrder->errors], JSON_UNESCAPED_UNICODE));
                }
                return true;
            } elseif (!empty($dataResponse['contract_id'])) {
                $this->ins_log = json_encode($dataResponse);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik uuid bosh qaytdi');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($dataResponse, JSON_UNESCAPED_UNICODE));

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                // Xatolikni parse qilish
                $parsed = InsuranceErrorParser::parse($dataResponse, $this->company_id);
                // O'zbekcha xabarni olish
                $session->addFlash('error', Html::decode($parsed['message']));
                //                    throw new BadRequestHttpException($title);

            } elseif (!empty($dataResponse['result']) && !empty($dataResponse['result_message'])) {
                $this->ins_log = json_encode($dataResponse);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = $dataResponse['result_message'];
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                $this->_tmp_message = $title;

                $requestUrl = $handBookService->baseUrl . $handBookService->method;
                Provider::sendCompanyTelegramError(Company::COMPANY_MY, $requestUrl, $requestData, $dataResponse);

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                // Xatolikni parse qilish
                $parsed = InsuranceErrorParser::parse($dataResponse, $this->company_id);
                // O'zbekcha xabarni olish
                $session->addFlash('error', Html::decode($parsed['message']));
            } elseif (!empty($dataResponse['error']) && !empty($dataResponse['error_message'])) {
                $this->ins_log = json_encode($dataResponse);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = $dataResponse['error_message'];
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                $this->_tmp_message = $title;

                if ($dataResponse['error'] != 404) {
                    $requestUrl = $handBookService->baseUrl . $handBookService->method;
                    Provider::sendCompanyTelegramError(Company::COMPANY_MY, $requestUrl, $requestData, $dataResponse);

                }
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                // Xatolikni parse qilish
                $parsed = InsuranceErrorParser::parse($dataResponse, $this->company_id);
                // O'zbekcha xabarni olish
                $session->addFlash('error', Html::decode($parsed['message']));
            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($dataResponse, JSON_UNESCAPED_UNICODE));

                $requestUrl = $handBookService->baseUrl . $handBookService->method;
                Provider::sendCompanyTelegramError(Company::COMPANY_MY, $requestUrl, $requestData, $dataResponse);

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();

                if (!empty($dataResponse['message']) && !empty($dataResponse['error'])) {
                    $session->addFlash('error', $dataResponse['message']);
                } else {
                    $session->addFlash('error', $title);
                }
                $this->ins_log = json_encode($dataResponse);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
            }
        }
        return false;
    }


    public function sendAnketaKafolat()
    {

        if ($this->owner_fy) {
            $applicant_info = [
                'person' => [
                    'passportData' => [
                        'pinfl' => $this->app_pinfl ?: '',
                        'seria' => $this->app_pass_sery ?: '',
                        'number' => $this->app_pass_num ?: '',
                        'issuedBy' => $this->app_pass_issued_by ?: '',
                        'issueDate' => $this->app_pass_issue_date ?: '',
                    ],
                    'fullName' => [
                        'firstname' => $this->app_first_name ?: '',
                        'lastname' => $this->app_last_name ?: '',
                        'middlename' => $this->app_middle_name ?: '',
                    ],
                    'phoneNumber' => clear_phone_full($this->app_phone) ?: '',
                    'gender' => '',
                    'birthDate' => $this->app_birthday ?: '',
                    'regionId' => $this->app_region ?: '',
                    'districtId' => $this->app_district ?: '',
                ],
                'address' => $this->app_address ?: '',
                "email" => $this->app_email ?: '',
                "residentOfUzb" => "1",
                "citizenshipId" => "210"
            ];

            $owner_info = [
                'organization' => [
                    'inn' => $this->owner_inn,
                    'name' => $this->owner_orgname,
                    'phoneNumber' => clear_phone_full($this->app_phone),
                ],
            ];
        } else {
            $applicant_info = [
                'person' => [
                    'passportData' => [
                        'pinfl' => $this->app_pinfl,
                        'seria' => $this->app_pass_sery,
                        'number' => $this->app_pass_num,
                        'issuedBy' => $this->app_pass_issued_by,
                        'issueDate' => $this->app_pass_issue_date,
                    ],
                    'fullName' => [
                        'firstname' => $this->app_first_name,
                        'lastname' => $this->app_last_name,
                        'middlename' => $this->app_middle_name,
                    ],
                    'phoneNumber' => clear_phone_full($this->app_phone),
                    'gender' => 'm',
                    'birthDate' => $this->app_birthday,
                    'regionId' => $this->app_region,
                    'districtId' => $this->app_district,
                ],
                'address' => $this->app_address,
                "email" => $this->app_email,
                "residentOfUzb" => 1,
                "citizenshipId" => 1
            ];
            $owner_info = [
                'person' => [
                    'passportData' => [
                        'pinfl' => $this->owner_pinfl,
                        'seria' => $this->owner_pass_sery,
                        'number' => $this->owner_pass_num,
                        'issuedBy' => $this->app_pass_issued_by,
                        'issueDate' => $this->app_pass_issue_date,
                    ],
                    'fullName' => [
                        'firstname' => $this->owner_first_name,
                        'lastname' => $this->owner_last_name,
                        'middlename' => $this->owner_middle_name,
                    ],
                ],
                'applicantIsOwner' => (($this->owner_is_applicant)) ? true : false,
            ];
        }
        $data['applicant'] = $applicant_info;

        $data['owner'] = $owner_info;

        $details = [
            'issueDate' => date('Y-m-d', ($this->updated_at)),
            'startDate' => $this->start_date,
            'endDate' => $this->end_date,
            'driverNumberRestriction' => ($this->driver_limit_id) ? true : false,
        ];
        $data['details'] = $details;

        $cost = [
            'discountId' => $this->owner_is_pensioner,
            'discountSum' => ($this->owner_is_pensioner == self::DISCOUNT_TYPE_PENSIONER) ? ($this->amount_uzs / 2) : 0,
            'insurancePremium' => $this->amount_uzs,
            'sumInsured' => PolicyOsgo::getCurrentInsuranceSum(),
            'useTerritoryId' => $this->_getUseTerritoryId(),
            'commission' => '0',
            'insurancePremiumPaidToInsurer' => $this->amount_uzs,
            'contractTermConclusionId' => $this->getTermConclusionIdPeriodNapp(),
            'seasonalInsuranceId' => $this->getPeriodNapp(),
            'foreignVehicleId' => '1',
        ];
        $data['cost'] = $cost;

        $drivers = [];
        if (!empty($this->policyOsgoDrivers) && $this->driver_limit_id != self::DRIVER_UNLIMITED) {
            foreach ($this->policyOsgoDrivers as $driver) {
                $drivers[] = [
                    'passportData' => [
                        'pinfl' => $driver->pinfl,
                        'seria' => $driver->pass_sery,
                        'number' => $driver->pass_num,
                        'issuedBy' => $driver->pass_issued_by,
                        'issueDate' => $driver->pass_issue_date,
                    ],
                    'fullName' => [
                        'lastname' => $driver->last_name,
                        'firstname' => $driver->first_name,
                        'middlename' => $driver->middle_name,
                    ],
                    'licenseNumber' => $driver->license_number,
                    'licenseSeria' => $driver->license_series,
                    'licenseIssueDate' => $driver->license_issue_date,
                    'relative' => !empty($driver->relationship_id) ? $driver->relationship_id : 0,
                    'birthDate' => $driver->birthday,
                    'residentOfUzb' => !empty($driver->resident_id) ? $driver->resident_id : PolicyOsgoDriver::DEFAULT_RESIDENT,
                ];
            }
        } elseif (empty($this->policyOsgoDrivers) && $this->driver_limit_id == self::DRIVER_LIMITED) {
            $title = Yii::t('policy', 'Ҳайдовчилар тўлдирилмаган');
            throw new BadRequestHttpException($title);
        }

        $vehicle = [
            'techPassport' => [
                'seria' => $this->tech_pass_series,
                'number' => $this->tech_pass_number,
                'issueDate' => $this->tech_pass_issue_date,
            ],
            'govNumber' => $this->vehicle_gov_number,
            'modelCustomName' => $this->vehicle_model_name,
            'engineNumber' => $this->vehicle_engine_number,
            'bodyNumber' => $this->vehicle_body_number,
            'typeId' => $this->vehicle_type_id,
            'issueYear' => $this->vehicle_issue_year ?? 0,
            'regionId' => $this->owner_region,
        ];

        $data['vehicle'] = $vehicle;

        $data['drivers'] = $drivers;

        $handBookService = new HandBookIns();
        $companyModel = Company::findOne($this->company_id);
        if (!empty($companyModel)) {
            $handBookService->setBaseUrl($companyModel->base_url_api);
            $handBookService->setLogin($companyModel->login);
            $handBookService->setPassword($companyModel->password);
        } else {
            $handBookService->setBaseUrl(EBASE_URL_INS);
            $handBookService->setBearer(EBASE_URL_INS_TOKEN);
        }
        $handBookService->setMethod(HandBookIns::METHOD_OSGO_KAFOLAT_POST_CREATE_ANKETA);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setTimeout(HandBookIns::HTTP_CLIENT_TIMEOUT_MAX);

        if (!empty($data)) {
            $requestData = $data;
            $handBookService->setParams($data);
            $data = $handBookService->sendRequestIns();
            if (empty($data['contract_id']) && empty($data['UUID'])) {
                $data = $handBookService->sendRequestIns();
            }
            if (!empty($data['contract_id']) && !empty($data['UUID'])) {
                $response = $data;
                $this->ins_log = json_encode($data);
                $this->amount_uzs = $data['amount'];

                if (empty($this->ins_anketa_id)) {
                    $this->ins_anketa_id = $response['contract_id'] ?: null;
                    $this->uuid_fond = $response['UUID'] ?: null;

                    $this->pay_link_payme = !empty($response['payme_url']) ? $response['payme_url'] : null;
                    $this->pay_link_click = !empty($response['url']) ? $response['url'] : null;
                    $this->pay_link_uzum = !empty($response['pay_link_uzum']) ? $response['pay_link_uzum'] : null;
                    $this->pay_link_paynet = !empty($response['pay_link_paynet']) ? $response['pay_link_paynet'] : null;
                }
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $this->policyOrder->total_amount = $this->amount_uzs;
                if (!$this->policyOrder->save(false)) {
                    $title = 'Policy osgo order save error elseif saveInsAnketaEAI';
                    _send_error($title, json_encode(['error' => $this->policyOrder->errors], JSON_UNESCAPED_UNICODE));
                }
                return true;
            } elseif (!empty($data['contract_id'])) {
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik uuid bosh qaytdi');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                $session->addFlash('error', $title);
                //                    throw new BadRequestHttpException($title);
                $requestUrl = $handBookService->baseUrl . $handBookService->method;
                Provider::sendCompanyTelegramError(Company::COMPANY_KAFOLAT, $requestUrl, $requestData, $data);


            } elseif (empty($data['error']) && !empty($data['message'])) {
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = $data['message'];
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                $this->_tmp_message = $title;
                //                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                // Xatolikni parse qilish
                $parsed = InsuranceErrorParser::parse($data, $this->company_id);
                // O'zbekcha xabarni olish
                $session->addFlash('error', Html::decode($parsed['message']));

                $requestUrl = $handBookService->baseUrl . $handBookService->method;
                Provider::sendCompanyTelegramError(Company::COMPANY_KAFOLAT, $requestUrl, $requestData, $data);

            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();

                if (!empty($data['message']) && !empty($data['error'])) {
                    $session->addFlash('error', $data['message']);
                } else {
                    $session->addFlash('error', $title);
                }
                $this->ins_log = json_encode($data);

                $requestUrl = $handBookService->baseUrl . $handBookService->method;
                Provider::sendCompanyTelegramError(Company::COMPANY_KAFOLAT, $requestUrl, $requestData, $data);

                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
            }
        }
        return false;
    }

    public function sendAnketaSemurg()
    {

        if ($this->owner_fy) {
            $applicant_info = [
                'organization' => [
                    'inn' => $this->owner_inn,
                    'name' => $this->owner_orgname,
                    'phoneNumber' => clear_phone_full($this->app_phone),
                ],
                "address" => $this->app_address,
                "email" => $this->app_email,
                "residentOfUzb" => 1,
                "citizenshipId" => 1
            ];
            $owner_info = [
                'organization' => [
                    'inn' => $this->owner_inn,
                    'name' => $this->owner_orgname,
                    'phoneNumber' => clear_phone_full($this->app_phone),
                ],
            ];
        } else {
            $applicant_info = [
                'person' => [
                    'passportData' => [
                        'pinfl' => $this->app_pinfl,
                        'seria' => $this->app_pass_sery,
                        'number' => $this->app_pass_num,
                        'issuedBy' => $this->app_pass_issued_by,
                        'issueDate' => $this->app_pass_issue_date,
                    ],
                    'fullName' => [
                        'firstname' => $this->app_first_name,
                        'lastname' => $this->app_last_name,
                        'middlename' => $this->app_middle_name,
                    ],
                    'phoneNumber' => clear_phone_full($this->app_phone),
                    'gender' => 'm',
                    'birthDate' => $this->app_birthday,
                    'regionId' => $this->app_region,
                    'districtId' => $this->app_district,
                ],
                'address' => $this->app_address,
                "email" => $this->app_email,
                "residentOfUzb" => 1,
                "citizenshipId" => 1
            ];
            $owner_info = [
                'person' => [
                    'passportData' => [
                        'pinfl' => $this->owner_pinfl,
                        'seria' => $this->owner_pass_sery,
                        'number' => $this->owner_pass_num,
                        'issuedBy' => $this->app_pass_issued_by,
                        'issueDate' => $this->app_pass_issue_date,
                    ],
                    'fullName' => [
                        'firstname' => $this->owner_first_name,
                        'lastname' => $this->owner_last_name,
                        'middlename' => $this->owner_middle_name,
                    ],
                ],
                'applicantIsOwner' => (($this->owner_is_applicant)) ? true : false,
            ];
        }
        $data['applicant'] = $applicant_info;

        $data['owner'] = $owner_info;

        $details = [
            'issueDate' => date('Y-m-d', ($this->updated_at)),
            'startDate' => $this->start_date,
            'endDate' => $this->end_date,
            'driverNumberRestriction' => ($this->driver_limit_id) ? true : false,
        ];
        $data['details'] = $details;

        $cost = [
            'discountId' => $this->owner_is_pensioner,
            'discountSum' => ($this->owner_is_pensioner == self::DISCOUNT_TYPE_PENSIONER) ? ($this->amount_uzs / 2) : 0,
            'insurancePremium' => $this->amount_uzs,
            'sumInsured' => PolicyOsgo::getCurrentInsuranceSum(),
            'useTerritoryId' => $this->_getUseTerritoryId(),
            'commission' => '0',
            'insurancePremiumPaidToInsurer' => $this->amount_uzs,
            'contractTermConclusionId' => $this->getTermConclusionIdPeriodNapp(),
            'seasonalInsuranceId' => $this->getPeriodNapp(),
            'foreignVehicleId' => '1',
        ];
        $data['cost'] = $cost;

        $drivers = [];
        if (!empty($this->policyOsgoDrivers) && $this->driver_limit_id != self::DRIVER_UNLIMITED) {
            foreach ($this->policyOsgoDrivers as $driver) {
                $drivers[] = [
                    'passportData' => [
                        'pinfl' => $driver->pinfl,
                        'seria' => $driver->pass_sery,
                        'number' => $driver->pass_num,
                        'issuedBy' => $driver->pass_issued_by,
                        'issueDate' => $driver->pass_issue_date,
                    ],
                    'fullName' => [
                        'lastname' => $driver->last_name,
                        'firstname' => $driver->first_name,
                        'middlename' => $driver->middle_name,
                    ],
                    'licenseNumber' => $driver->license_number,
                    'licenseSeria' => $driver->license_series,
                    'licenseIssueDate' => $driver->license_issue_date,
                    'relative' => !empty($driver->relationship_id) ? $driver->relationship_id : 0,
                    'birthDate' => $driver->birthday,
                    'residentOfUzb' => !empty($driver->resident_id) ? $driver->resident_id : PolicyOsgoDriver::DEFAULT_RESIDENT,
                ];
            }
        } elseif (empty($this->policyOsgoDrivers) && $this->driver_limit_id == self::DRIVER_LIMITED) {
            $title = Yii::t('policy', 'Ҳайдовчилар тўлдирилмаган');
            throw new BadRequestHttpException($title);
        }

        $vehicle = [
            'techPassport' => [
                'seria' => $this->tech_pass_series,
                'number' => $this->tech_pass_number,
                'issueDate' => $this->tech_pass_issue_date,
            ],
            'govNumber' => $this->vehicle_gov_number,
            'modelCustomName' => $this->vehicle_model_name,
            'engineNumber' => $this->vehicle_engine_number,
            'bodyNumber' => $this->vehicle_body_number,
            'typeId' => $this->vehicle_type_id,
            'issueYear' => $this->vehicle_issue_year ?? 0,
            'regionId' => $this->owner_region,
        ];

        $data['vehicle'] = $vehicle;

        $data['drivers'] = $drivers;

        $handBookService = new HandBookIns();
        $companyModel = Company::findOne($this->company_id);
        if (!empty($companyModel)) {
            $handBookService->setBaseUrl($companyModel->base_url_api);
            $handBookService->setLogin($companyModel->login);
            $handBookService->setPassword($companyModel->password);
        } else {
            $handBookService->setBaseUrl(EBASE_URL_INS);
            $handBookService->setBearer(EBASE_URL_INS_TOKEN);
        }
        $handBookService->setMethod(HandBookIns::METHOD_OSGO_SEMURG_POST_CREATE_ANKETA);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        if (!empty($data)) {
            $handBookService->setParams($data);
            $data = $handBookService->sendRequestIns();
            if (empty($data['contract_id']) && empty($data['UUID'])) {
                $data = $handBookService->sendRequestIns();
            }
            if (!empty($data['contract_id']) && !empty($data['UUID'])) {
                $response = $data;
                $this->ins_log = json_encode($data);
                $this->amount_uzs = $data['amount'];
                $this->ins_anketa_id = $response['contract_id'] ?: null;
                $this->uuid_fond = $response['UUID'] ?: null;
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                return true;
            } elseif (!empty($data['contract_id'])) {
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik uuid bosh qaytdi');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                $session->addFlash('error', $title);
                //                    throw new BadRequestHttpException($title);

            } elseif (empty($data['error']) && !empty($data['message'])) {
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = $data['message'];
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                $this->_tmp_message = $title;
                //                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                // Xatolikni parse qilish
                $parsed = InsuranceErrorParser::parse($data, $this->company_id);
                // O'zbekcha xabarni olish
                $session->addFlash('error', Html::decode($parsed['message']));
            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();

                if (!empty($data['message']) && !empty($data['error'])) {
                    $session->addFlash('error', $data['message']);
                } else {
                    $session->addFlash('error', $title);
                }
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
            }
        }
        return false;
    }

    public function sendAnketaAlskom()
    {

        $drivers = null;
        if (!empty($this->policyOsgoDrivers) && $this->driver_limit_id != self::DRIVER_UNLIMITED) {
            foreach ($this->policyOsgoDrivers as $driver) {
                $drivers[] = [
                    'pinfl' => $driver->pinfl,
//                    "birthdate" => $driver->birthday, // если нет pinfl — обязательное поле
                    'pass_seria' => $driver->pass_sery,
                    'pass_number' => $driver->pass_num,
                    'licenseSeria' => $driver->license_series,
                    'licenseNumber' => $driver->license_number,
                    'licenseIssueDate' => date('d.m.Y',strtotime($driver->license_issue_date)),
                    'relative' => !empty($driver->relationship_id) ? $driver->relationship_id : null,
                    'resident_of_uzb' => !empty($driver->resident_id) ? $driver->resident_id : null,
                ];
            }
        } elseif (empty($this->policyOsgoDrivers) && $this->driver_limit_id == self::DRIVER_LIMITED) {
            $title = Yii::t('policy','Ҳайдовчилар тўлдирилмаган');
            throw new BadRequestHttpException($title);
        }
        $data = [];

        $details = [
            'phone_number' => "+".clear_phone_full($this->app_phone),
            'start_date' => $this->start_date,
            'period_id' => $this->getPeriodGross(),
            'limited' => $this->driver_limit_id ?? false,
            'amount_uzs' => $this->amount_uzs,
        ];
        $data['details'] = $details;

        $techPassport = [
            'govNumber' => $this->vehicle_gov_number,
            'tech_sery' => $this->tech_pass_series,
            'tech_number' => $this->tech_pass_number,
        ];
        $data['techPassport'] = $techPassport;

        if ($this->owner_fy == self::LEGAL_TYPE_YUR) {
            $owner = [
                'organization' => [
                    'inn' => $this->owner_inn,
                    'name' => $this->owner_orgname,
                ],
            ];
        } else {
            $owner = [
                'person' => [
                    'pinfl' => $this->owner_pinfl,
//                    "birthdate" => $this->owner_birthday, // если нет pinfl — обязательное поле
                    'pass_seria' => $this->owner_pass_sery,
                    'pass_number' => $this->owner_pass_num,
                ],
            ];
        }
        $data['owner'] = $owner;

        if ($this->owner_is_applicant) {
            $applicant = [
                'pinfl' => $this->owner_pinfl,
//                "birthdate" => $this->owner_birthday, // если нет pinfl — обязательное поле
                'pass_seria' => $this->owner_pass_sery,
                'pass_number' => $this->owner_pass_num,
                'resident_of_uzb' => 1,
                "citizenship_id" => 0,
            ];
        } else {
            $applicant = [
                'pinfl' => !empty($this->app_pinfl) ? $this->app_pinfl : $this->owner_pinfl,
//                'birthdate' => !empty($this->app_birthday) ? $this->app_birthday : $this->owner_birthday, // если нет pinfl — обязательное поле
                'pass_seria' => !empty($this->app_pass_sery) ? $this->app_pass_sery : $this->owner_pass_sery,
                'pass_number' => !empty($this->app_pass_num) ? $this->app_pass_num : $this->owner_pass_num,
                'resident_of_uzb' => 1,
                "citizenship_id" => 0,
            ];
        }
        $data['applicant'] = $applicant;

        $data['drivers'] = $drivers;

        $handBookService = new HandBookIns();
        $companyModel = Company::findOne($this->company_id);
        if (!empty($companyModel)) {
            $handBookService->setBaseUrl($companyModel->base_url_api);
            $handBookService->setLogin($companyModel->login);
            $handBookService->setPassword($companyModel->password);
        } else {
            $handBookService->setBaseUrl(EBASE_URL_INS);
            $handBookService->setBearer(EBASE_URL_INS_TOKEN);
        }
        $handBookService->setMethod(HandBookIns::METHOD_OSGO_ALSKOM_POST_CREATE_ANKETA);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setTimeout(HandBookIns::HTTP_CLIENT_TIMEOUT_MAX);

        if (!empty($data)) {

            $requestData = $data;
            $requestUrl = $handBookService->baseUrl . $handBookService->method;
            $handBookService->setParams($data);
            $responseData = $handBookService->sendRequestIns();

            // Retry once if failed

            if (empty($responseData['result']) && empty($responseData['response'])) {
                $responseData = $handBookService->sendRequestIns();
            }
            if (!empty($responseData['response']['order_id']) && !empty($responseData['response']['amount_uzs'])) {
                $response = $responseData['response'];
                $this->ins_log = json_encode($responseData);
                $this->ins_anketa_id = $response['order_id'] ?: null;
                $this->uuid_fond = !empty($response['uuid']) ? $response['uuid'] : null;
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive) $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }

                return true;
            } elseif (!empty($responseData['response']['order_id'])) {
                $this->ins_log = json_encode($responseData);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive) $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik uuid bosh qaytdi');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($responseData,JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive) $session->open();
                $session->addFlash('error', $title);
//                    throw new BadRequestHttpException($title);

                Provider::sendCompanyTelegramError($this->company_id, $requestUrl, $requestData, $responseData);

                // Xatolikni parse qilish
                $parsed = InsuranceErrorParser::parse($responseData, $this->company_id);

                // O'zbekcha xabarni olish
                $session->addFlash('error', Html::decode($parsed['message']));

            } elseif (empty($responseData['error']) && !empty($responseData['message'])) {
                $this->ins_log = json_encode($responseData);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive) $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = $responseData['message'];
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                $this->_tmp_message = $title;
//                    _send_error($titleLog, json_encode($responseData,JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive) $session->open();
                $session->addFlash('error', $title);

                Provider::sendCompanyTelegramError($this->company_id, $requestUrl, $requestData, $responseData);

                // Xatolikni parse qilish
                $parsed = InsuranceErrorParser::parse($responseData, $this->company_id);

                // O'zbekcha xabarni olish
                $session->addFlash('error', Html::decode($parsed['message']));

            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($responseData,JSON_UNESCAPED_UNICODE));

                $session = Yii::$app->session;
                if (!$session->isActive) $session->open();

                if (!empty($responseData['message']) && !empty($responseData['error'])) {
                    $session->addFlash('error', $responseData['message']);
                } else {
                    $session->addFlash('error', $title);
                }
                $this->ins_log = json_encode($responseData);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive) $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
            }
        }
        return false;
    }


    public function sendAnketaEAI()
    {

        $drivers = [];
        if (!empty($this->policyOsgoDrivers) && $this->driver_limit_id != self::DRIVER_UNLIMITED) {
            foreach ($this->policyOsgoDrivers as $driver) {
                $tmp_driver = [
                    'passport_birthdate' => $driver->birthday,
                    'passport_series' => $driver->pass_sery,
                    'passport_number' => $driver->pass_num,
                    'relative_id' => !empty($driver->relationship_id) ? $driver->_getRelationListEA() : PolicyOsgoDriver::RELATION_NOT_EA,
                ];
                $drivers[] = $tmp_driver;
            }
        } elseif (empty($this->policyOsgoDrivers) && $this->driver_limit_id == self::DRIVER_LIMITED) {
            $title = Yii::t('policy', 'Ҳайдовчилар тўлдирилмаган');
            throw new BadRequestHttpException($title);
        }

        $details = [
            'driver_restriction' => ($this->driver_limit_id) ? true : false,
            'start_at' => $this->start_date,
            'seasonal_insurance_id' => $this->getPeriodEA(),
            'drivers' => $drivers,
        ];
        $data['details'] = $details;

        if ($this->owner_fy) {
            $applicant_info = [
                "district_id" => $this->appRegion->eai_uuid, //TODO change district ID
                'organization' => [
                    'inn' => $this->owner_inn,
                ],
                'phone_number' => clear_phone_full($this->app_phone),
                "type" => 'organization',
            ];
            $owner_info = [
                'is_insurant' => (($this->owner_is_applicant)) ? true : false,
                'organization' => [
                    'inn' => $this->owner_inn,
                ],
                "type" => 'organization',
            ];
        } else {
            $applicant_info = [
                "district_id" => $this->appDistrict->eai_uuid, //TODO change district ID
                'person' => [
                    'passport_birthdate' => $this->app_birthday,
                    'passport_number' => $this->app_pass_num,
                    'passport_series' => $this->app_pass_sery,
                ],
                'phone_number' => clear_phone_full($this->app_phone),
                "type" => 'person',
            ];
            $owner_info = [
                'is_insurant' => (($this->owner_is_applicant)) ? true : false,
                'person' => [
                    'passport_series' => $this->owner_pass_sery,
                    'passport_number' => $this->owner_pass_num,
                ],
                "type" => 'person',
            ];
        }
        $data['insurant'] = $applicant_info;

        $data['owner'] = $owner_info;

        $vehicle = [
            'license_number' => $this->vehicle_gov_number,
            'tech_passport_series' => $this->tech_pass_series,
            'tech_passport_number' => $this->tech_pass_number,
        ];

        $data['vehicle'] = $vehicle;

        $handBookService = new HandBookIns();
        $companyModel = Company::findOne($this->company_id);
        if (!empty($companyModel)) {
            $handBookService->setBaseUrl($companyModel->base_url_api);
            $handBookService->setHeaders([
                ['key' => 'Authorization', 'value' => $companyModel->token],
            ]);
        } else {
            $handBookService->setBaseUrl(EBASE_URL_INS);
            $handBookService->setBearer(EBASE_URL_INS_TOKEN);
        }
        $handBookService->setMethod(HandBookIns::METHOD_OSGO_EAI_POST_CREATE_ANKETA);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setTimeout(HandBookIns::HTTP_CLIENT_TIMEOUT_MAX);
        if (!empty($data)) {
//            dd($handBookService);
            $handBookService->setParams($data);
            $dataResponse = $handBookService->sendRequestIns();
            if (empty($dataResponse['data']['contract_id'])) {
                $dataResponse = $handBookService->sendRequestIns();
            }
            if (!empty($dataResponse['data']['contract_id']) && !empty($dataResponse['data']['policy_id'])) {
                $response = $dataResponse['data'];
                $this->ins_log = json_encode($dataResponse);

                if (empty($this->ins_anketa_id)) {
                    $this->ins_anketa_id = $response['policy_id'] ?: null;
                    $this->ins_policy_id = $response['policy_id'] ?: null;
                }

                if ($companyModel->id == Company::COMPANY_EUROASIA) {
                    $params = [
                        'gateway' => PaymentTransaction::PAYMENT_TYPE_PAYME,
                    ];
                    $handBookService->setParams($params);
                    $method = HandBookIns::METHOD_POST_OSGO_EAI_GET_INVOICE_LINK . '/' . $this->ins_policy_id . '/payments';
                    $handBookService->setMethod($method);
                    $dataResponseMc1 = $handBookService->sendRequestIns();

                    $params = [
                        'gateway' => PaymentTransaction::PAYMENT_TYPE_CLICK,
                    ];
                    $handBookService->setParams($params);
                    $dataResponseMc2 = $handBookService->sendRequestIns();

                    if (!empty($dataResponseMc1['data']['amount']['amount'])) {
                        $this->amount_uzs = $dataResponseMc1['data']['amount']['amount'] ?: $this->amount_uzs;
                    }
                    if (!empty($dataResponseMc2['data']['amount']['amount'])) {
                        $this->amount_uzs = $dataResponseMc2['data']['amount']['amount'] ?: $this->amount_uzs;
                    }
                }
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                    return false;
                }
                $this->policyOrder->total_amount = $this->amount_uzs;
                if (!$this->policyOrder->save(false)) {
                    $title = 'Policy osgo order save error elseif saveInsAnketaEAI';
                    _send_error($title, json_encode(['error' => $this->policyOrder->errors], JSON_UNESCAPED_UNICODE));
                }
                return true;
            } elseif (!empty($dataResponse['data']['contract_id'])) {
                $this->ins_log = json_encode($dataResponse);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik uuid bosh qaytdi');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($dataResponse, JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                $session->addFlash('error', $title);
                //                    throw new BadRequestHttpException($title);

                $requestUrl = $handBookService->baseUrl . $handBookService->method;
                Provider::sendCompanyTelegramError(Company::COMPANY_EUROASIA, $requestUrl, $data, $dataResponse);


            } elseif (empty($dataResponse['success']) && !empty($dataResponse['message'])) {
                $this->ins_log = json_encode($dataResponse);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = $dataResponse['message'];
                $title .= !empty($dataResponse['status']['errors'][0]) ? '<br>' . $dataResponse['status']['errors'][0] : '';
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                $this->_tmp_message = $title;

                $requestUrl = $handBookService->baseUrl . HandBookIns::METHOD_OSGO_EAI_POST_CREATE_ANKETA;
                Provider::sendCompanyTelegramError(Company::COMPANY_EUROASIA, $requestUrl, $data, $dataResponse);

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();

                // Xatolikni parse qilish
                $parsed = InsuranceErrorParser::parse($dataResponse, $this->company_id);

                // O'zbekcha xabarni olish
                $session->addFlash('error', Html::decode($parsed['message']));

                $requestUrl = $handBookService->baseUrl . $handBookService->method;
                Provider::sendCompanyTelegramError(Company::COMPANY_EUROASIA, $requestUrl, $data, $dataResponse);

            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();

                if (!empty($dataResponse['message']) && empty($dataResponse['success'])) {
                    $session->addFlash('error', $dataResponse['message']);
                } else {
                    $session->addFlash('error', $title);
                }
                $this->ins_log = json_encode($dataResponse);

                $requestUrl = $handBookService->baseUrl . $handBookService->method;
                Provider::sendCompanyTelegramError(Company::COMPANY_EUROASIA, $requestUrl, $data, $dataResponse);

                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
            }
        }
        return false;
    }

    /**
     * Send Anketa to GROSS Insurance Company
     * @return bool
     * @throws BadRequestHttpException
     */
    public function sendAnketaGross()
    {
        // Build tech_passport data
        $techPassport = [
            'govNumber' => mb_strtoupper($this->vehicle_gov_number),
            'tech_pass_sery' => mb_strtoupper($this->tech_pass_series),
            'tech_pass_number' => $this->tech_pass_number,
        ];

        // Build owner data
        if ($this->owner_fy == self::LEGAL_TYPE_YUR) {
            // Legal entity (YUR) - use INN
            $owner = [
                'inn' => $this->owner_inn,
            ];
        } else {
            // Physical person (FIZ) - use PINFL and passport
            $owner = [
                'pinfl' => (int)$this->owner_pinfl,
                'pass_sery' => mb_strtoupper($this->owner_pass_sery),
                'pass_number' => $this->owner_pass_num,
            ];
        }

        // Build applicant data (if owner is not applicant)
        $applicant = null;
        if (empty($this->owner_is_applicant)) {
            $applicant = [
                'pinfl' => (string)$this->app_pinfl,
                'pass_sery' => mb_strtoupper($this->app_pass_sery),
                'pass_number' => $this->app_pass_num,
            ];
        } else {
            $applicant = [
                'pinfl' => (int)$this->owner_pinfl,
                'pass_sery' => mb_strtoupper($this->owner_pass_sery),
                'pass_number' => $this->owner_pass_num,
            ];
        }

        // Build final payload
        $data = [
            'step' => 1,
            'payload' => [
                'tech_passport' => $techPassport,
                'owner' => $owner,
            ],
        ];

        // Add applicant if not owner
        if (!empty($applicant)) {
            $data['payload']['applicant'] = $applicant;
        }

        $drivers = null;
        if (!empty($this->policyOsgoDrivers) && $this->driver_limit_id != self::DRIVER_UNLIMITED) {
            foreach ($this->policyOsgoDrivers as $driver) {
                $tmp_driver = [
                    'pinfl' => $driver->pinfl,
                    'pass_seria' => $driver->pass_sery,
                    'pass_number' => $driver->pass_num,
                    'relative' => !empty($driver->relationship_id) ? $driver->relationship_id : null,
                ];

                if (!empty($driver->license_series)) {
                    $tmp_driver['licenseSeria'] = $driver->license_series;
                }

                if (!empty($driver->license_number)) {
                    $tmp_driver['licenseNumber'] = $driver->license_number;
                }

                if (!empty($driver->license_issue_date)) {
                    $tmp_driver['licenseIssueDate'] = date('d.m.Y', strtotime($driver->license_issue_date));
                }

                $drivers[] = $tmp_driver;
            }
        } elseif (empty($this->policyOsgoDrivers) && $this->driver_limit_id == self::DRIVER_LIMITED) {
            $title = Yii::t('policy', 'Ҳайдовчилар тўлдирилмаган');
            throw new BadRequestHttpException($title);
        }

        $handBookService = new HandBookIns();
        $companyModel = Company::findOne($this->company_id);
        if (!empty($companyModel)) {
            $handBookService->setBaseUrl($companyModel->base_url_api);
            $handBookService->setLogin($companyModel->login);
            $handBookService->setPassword($companyModel->password);
        } else {
            $handBookService->setBaseUrl(EBASE_URL_INS);
            $handBookService->setBearer(EBASE_URL_INS_TOKEN);
        }
        $handBookService->setMethod(HandBookIns::METHOD_OSGO_GROSS_POST_CREATE_ANKETA);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setTimeout(HandBookIns::HTTP_CLIENT_TIMEOUT_MAX);

        if (!empty($data)) {
            $handBookService->setParams($data);
            $responseData = $handBookService->sendRequestIns();

            // Retry once if failed
            if (empty($responseData['data'])) {
                $responseData = $handBookService->sendRequestIns();
            }

            // Check for successful response
            if (!empty($responseData['data']['order_id'])) {
                $response = $responseData['data'];
                $this->ins_log = json_encode($responseData);
                $this->ins_anketa_id = $response['order_id'] ?: null;
                $this->ins_policy_id = $response['contract_id'] ?? null;
                $this->uuid_fond = $response['uuid'] ?? null;

                if (!$this->save(false)) {
                    _send_error('Policy Osgo GROSS model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }

                // Step 2: Send payment data after successful step 1
                $step2Data = [
                    'step' => 2,
                    'payload' => [
                        'order_id' => (int)$this->ins_anketa_id,
                        'phone' => clear_phone_full($this->app_phone),
                        'period' => $this->getPeriodGross(),
                        'start_date' => $this->start_date,
                        'redirect_url' => $this->getRedirectUrl(),
                    ],
                ];

                $handBookService->setParams($step2Data);
                $step2Response = $handBookService->sendRequestIns();

                // Retry once if failed
                if (empty($step2Response['data']['response'])) {
                    $step2Response = $handBookService->sendRequestIns();
                }

                // Update amount_uzs from step 2 response
                if (!empty($step2Response['data']['response']['amount_uzs'])) {
                    $this->amount_uzs = $step2Response['data']['response']['amount_uzs'];
                    $this->ins_log = json_encode($step2Response);

                    if (!empty($step2Response['data']['response']['click']['url'])) {
                        $this->pay_link_click = $step2Response['data']['response']['click']['url'];
                    }
                    if (!empty($step2Response['data']['response']['payme']['url'])) {
                        $this->pay_link_payme = $step2Response['data']['response']['payme']['url'];
                    }

                    // Update policyOrder total_amount
                    if (!empty($this->policyOrder)) {
                        $this->policyOrder->total_amount = $this->amount_uzs;
                        $this->policyOrder->save(false);
                    }

                    if (!$this->save(false)) {
                        _send_error('Policy Osgo GROSS step 2 model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    }
                } elseif (!empty($step2Response['error']) && !empty($step2Response['message'])) {
                    $this->ins_log = json_encode($step2Response);
                    $this->save(false);
                    $session = Yii::$app->session;
                    if (!$session->isActive)
                        $session->open();
                    // Xatolikni parse qilish
                    $parsed = InsuranceErrorParser::parse($step2Response, $this->company_id);
                    // O'zbekcha xabarni olish
                    $session->addFlash('error', Html::decode($parsed['message']));

                    $requestUrl = $handBookService->baseUrl . $handBookService->method;
                    Provider::sendCompanyTelegramError(Company::COMPANY_GROSS, $requestUrl, $data, $step2Response);

                    return false;
                }

                return true;
            } elseif (!empty($responseData['error']) && !empty($responseData['message'])) {
                $this->ins_log = json_encode($responseData);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo GROSS model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                }
                $title = $responseData['message'];
                $this->_tmp_message = $title;
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();

                // Xatolikni parse qilish
                $parsed = InsuranceErrorParser::parse($responseData, $this->company_id);
                // O'zbekcha xabarni olish
                $session->addFlash('error', Html::decode($parsed['message']));

                $requestUrl = $handBookService->baseUrl . $handBookService->method;
                Provider::sendCompanyTelegramError(Company::COMPANY_GROSS, $requestUrl, $data, $responseData);

            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns GROSS Anketa saqlashda xatolik');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($responseData, JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                if (!empty($responseData['message']) && empty($responseData['success'])) {
                    $session->addFlash('error', $responseData['message']);
                } else {
                    $session->addFlash('error', $title);
                }
                $this->ins_log = json_encode($responseData);

                $requestUrl = $handBookService->baseUrl . $handBookService->method;
                Provider::sendCompanyTelegramError(Company::COMPANY_GROSS, $requestUrl, $data, $responseData);

                if (!$this->save(false)) {
                    _send_error('Policy Osgo GROSS model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                }
            }
        }
        return false;
    }


    public function sendAnketaUniversal()
    {

        if ($this->owner_fy) {
            $applicant_info = [
                'person' => null,
                'organization' => [
                    'inn' => $this->owner_inn,
                ],
            ];
            $owner_info = [
                'person' => null,
                'organization' => [
                    'inn' => $this->owner_inn,
                ],
            ];
        } else {
            $applicant_info = [
                'organization' => null,
                'person' => [
                    'pinfl' => $this->owner_pinfl,
                    'pass_seria' => $this->owner_pass_sery,
                    'pass_number' => $this->owner_pass_num,
                ],
            ];
            $owner_info = [
                'organization' => null,
                'person' => [
                    'pinfl' => $this->owner_pinfl,
                    'pass_seria' => $this->owner_pass_sery,
                    'pass_number' => $this->owner_pass_num,
                ],
            ];
        }
        $data['applicant'] = $applicant_info;

        $data['owner'] = $owner_info;

        $details = [
            'start_date' => $this->start_date ?: date('Y-m-d', time()),
            'period_id' => $this->getPeriodNapp() ?: 1,
            'limited' => ($this->driver_limit_id) ? true : false,
            'phone_number' => clear_phone_full($this->app_phone),
            'amount_uzs' => $this->amount_uzs,
        ];
        $data['details'] = $details;

        $drivers = [];
        if (!empty($this->policyOsgoDrivers) && $this->driver_limit_id != self::DRIVER_UNLIMITED) {
            foreach ($this->policyOsgoDrivers as $driver) {
                $drivers[] = [
                    'pass_seria' => $driver->pass_sery,
                    'pass_number' => $driver->pass_num,
                    'pinfl' => $driver->pinfl,
                    'licenseSeria' => $driver->license_series ?: null,
                    'licenseNumber' => $driver->license_number ?: null,
                    'licenseIssueDate' => $driver->license_issue_date ?: null,
                    'relative' => !empty($driver->relationship_id) ? $driver->relationship_id : '0',
                ];
            }
        } elseif (empty($this->policyOsgoDrivers) && $this->driver_limit_id == self::DRIVER_LIMITED) {
            $title = Yii::t('policy', 'Ҳайдовчилар тўлдирилмаган');
            throw new BadRequestHttpException($title);
        }

        $vehicle = [
            'tech_sery' => $this->tech_pass_series ?: '',
            'tech_number' => $this->tech_pass_number ?: '',
            'govNumber' => $this->vehicle_gov_number ?: '',
        ];

        $data['techPassport'] = $vehicle;

        $data['drivers'] = $drivers;

        $handBookService = new HandBookIns();
        $companyModel = Company::findOne($this->company_id);
        if (!empty($companyModel)) {
            $handBookService->setBaseUrl($companyModel->base_url_api);
            $handBookService->setLogin($companyModel->login);
            $handBookService->setPassword($companyModel->password);
        } else {
            $handBookService->setBaseUrl(EBASE_URL_INS);
            $handBookService->setBearer(EBASE_URL_INS_TOKEN);
        }
        $handBookService->setMethod(HandBookIns::METHOD_OSGO_MY_POST_CREATE_ANKETA);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        if (!empty($data)) {
            $handBookService->setParams($data);
            $data = $handBookService->sendRequestIns();
            if (empty($data['order_id']) && empty($data['UUID'])) {
                $data = $handBookService->sendRequestIns();
            }
            if (!empty($data['order_id']) && !empty($data['UUID'])) {
                $response = $data['response'];
                $this->ins_log = json_encode($data);
                $this->amount_uzs = !empty($response['amount_uzs']) ? $response['amount_uzs'] : $this->amount_uzs;
                $this->ins_anketa_id = !empty($response['order_id']) ? $response['order_id'] : null;
                $this->uuid_fond = !empty($response['UUID']) ? $response['UUID'] : null;
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $this->policyOrder->total_amount = $this->amount_uzs;
                if (!$this->policyOrder->save(false)) {
                    $title = 'Policy osgo order save error elseif saveInsAnketaUniversal';
                    _send_error($title, json_encode(['error' => $this->policyOrder->errors], JSON_UNESCAPED_UNICODE));
                }
                return true;
            } elseif (!empty($data['order_id'])) {
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik uuid bosh qaytdi');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                $session->addFlash('error', $title);
                //                    throw new BadRequestHttpException($title);

            } elseif (!empty($data['result']) && !empty($data['message'])) {
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = $data['message'];
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                $this->_tmp_message = $title;
                //                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                $session->addFlash('error', $title);
            } elseif (!empty($data['error']) && !empty($data['error_message'])) {
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = $data['error_message'];
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                $this->_tmp_message = $title;
                //                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();
                $session->addFlash('error', $title);
            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();

                if (!empty($data['message']) && !empty($data['error'])) {
                    $session->addFlash('error', $data['message']);
                } else {
                    $session->addFlash('error', $title);
                }
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
            }
        }
        return false;
    }


    public function saveInsAnketaGas()
    {
        if (empty($this->ins_anketa_id) && empty($this->policy_number)) {
            $data = [
                'autoRegnumber' => mb_strtoupper($this->vehicle_gov_number),
                'autoTexpsery' => mb_strtoupper($this->tech_pass_series),
                'autoTexpnumber' => $this->tech_pass_number,
                'autoModel' => $this->vehicle_model_name,
                'autoTexpdate' => !empty($this->tech_pass_issue_date) ? date('d.m.Y', strtotime($this->tech_pass_issue_date)) : '',
                'autoYear' => $this->vehicle_issue_year,
                'autoKuzov' => $this->vehicle_body_number,
                'autoDvigatel' => $this->vehicle_engine_number,
                'ownFy' => $this->owner_fy,
                'ownSurname' => $this->owner_last_name,
                'ownFirstname' => $this->owner_first_name,
                'ownPatronym' => $this->owner_middle_name,
                'ownDateBirth' => !empty($this->owner_birthday) ? date('d.m.Y', strtotime($this->owner_birthday)) : '',
                'ownPinfl' => $this->owner_pinfl,
                'ownPassSery' => mb_strtoupper($this->owner_pass_sery),
                'ownPassNum' => $this->owner_pass_num,
                'ownInn' => $this->owner_inn,
                'ownOrgname' => $this->owner_orgname,
                'ownAddress' => $this->owner_address,
                'ownRegion' => $this->owner_region,
                'ownDistrict' => $this->owner_district,
                'ownPhone' => clear_phone_full($this->app_phone),
                'appIsOwner' => !empty($this->owner_is_applicant) ? "1" : "0",
                'dogStartDate' => !empty($this->start_date) ? date('d.m.Y', strtotime($this->start_date)) : '',
                'dogEndDate' => !empty($this->end_date) ? date('d.m.Y', strtotime($this->end_date)) : '',
            ];
            if (empty($this->owner_is_applicant)) {
                $applicant_info = [
                    'appFy' => '0',
                    'appSurname' => $this->app_last_name,
                    'appFirstname' => $this->app_first_name,
                    'appPatronym' => $this->app_middle_name,
                    'appDateBirth' => !empty($this->app_birthday) ? date('d.m.Y', strtotime($this->app_birthday)) : '',
                    'appPinfl' => $this->app_pinfl,
                    'appPassSery' => mb_strtoupper($this->app_pass_sery),
                    'appPassNum' => $this->app_pass_num,
                    'appInn' => !empty($this->app_inn) ? $this->app_inn : '',
                    'appOrgname' => !empty($this->app_orgname) ? $this->app_orgname : '',
                    'appAddress' => $this->app_address,
                    'appRegion' => $this->app_region,
                    'appDistrict' => $this->app_district,
                ];
                $data = array_merge($data, $applicant_info);
            }
            $handBookService = new HandBookIns();
            $handBookService->setMethod(HandBookIns::METHOD_GAS_POST_CREATE_ANKETA);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);

            $companyModel = Company::findOne(Company::COMPANY_KS);
            if (!empty($companyModel)) {
                $handBookService->setBaseUrl(EBASE_URL_INS_V1);
                $handBookService->setBearer($companyModel->token);
            }

            $handBookService->setParams($data);
            $data = $handBookService->sendRequestIns();

            if (empty($data['result']) && !empty($data['anketa_id']) && !empty($data['insurance_premium'])) {
                $response = $data;
                $this->ins_log = json_encode($data);
                $this->ins_anketa_id = $response['anketa_id'] ?: null;
                if (!$this->save(false)) {
                    _send_error('Policy GAS model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive) $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                return true;
            } elseif (!empty($data['result'])) {
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy GAS model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive) $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
                $title = $data['result_message'];
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                $this->_tmp_message = $title;
//                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));
                $session = Yii::$app->session;
                if (!$session->isActive) $session->open();
                $session->addFlash('error', $title);

            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                $this->_tmp_message = $title;
                _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));

                $session = Yii::$app->session;
                if (!$session->isActive) $session->open();

                if (!empty($data['result_message']) && !empty($data['result'])) {
                    $session->addFlash('error', $data['result_message']);
                } else {
                    $session->addFlash('error', $title);
                }
                $this->ins_log = json_encode($data);
                if (!$this->save(false)) {
                    _send_error('Policy GAS model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                    if (LOG_DEBUG_SITE) {
                        $session = Yii::$app->session;
                        if (!$session->isActive) $session->open();
                        $session->addFlash('error', _generate_error($this->errors));
                    }
                }
//                    throw new BadRequestHttpException($title);
            }
        }
        return false;
    }

    public function generateAccidentForm()
    {
        $handBookDocType = HandbookDocType::findOne(['ins_id' => 4]);
        $modelAccident = new PolicyAccident();
        $modelAccident->start_date = date('Y-m-d', strtotime($this->start_date));
        $modelAccident->setEndDate();
        $modelAccident->type = PolicyAccident::TYPE_DOCUMENT;
        $modelAccident->amount_uzs = $handBookDocType->insurance_prem;
        $modelAccident->amount_otv_uzs = $handBookDocType->insurance_sum;
        $modelAccident->company_id = $this->company_id;
        $modelAccident->region_id = $this->app_region;
        $modelAccident->district_id = $this->app_district;
        $modelAccident->app_first_name = $this->app_first_name;
        $modelAccident->app_last_name = $this->app_last_name;
        $modelAccident->app_middle_name = $this->app_middle_name;
        $modelAccident->app_birthday = $this->app_birthday;
        $modelAccident->app_pinfl = $this->app_pinfl;
        $modelAccident->app_pass_sery = $this->app_pass_sery;
        $modelAccident->app_pass_num = $this->app_pass_num;
        $modelAccident->app_phone = $this->app_phone;
        $modelAccident->app_address = $this->app_address;
        $modelAccident->source = $this->source;
        $modelAccident->bot_user_id = $this->bot_user_id;
        $modelAccident->ins_agent_id = $this->ins_agent_id;
        $modelAccident->osgo_id = $this->id;

        if ($modelAccident->save(false)) {
            $this->accident_id = $modelAccident->id;

            if (!$this->save(false)) {
                Yii::warning("\n\nOSGO ACCIDENT ID SAVE ERRORS AFTER POST actionConfirm\n\n");
                Yii::warning($this->errors);
                _send_error('OSGO ACCIDENT ID SAVE FORM SAVE VALIDATION actionConfirm', json_encode($this->errors));
            }
        } else {
            Yii::warning("\n\nOSGO ERRORS AFTER POST actionConfirm\n\n");
            Yii::warning($this->errors);
            _send_error('OSGO FORM SAVE VALIDATION actionConfirm', json_encode($this->errors));
        }

        return false;
    }

    /**
     * @inheritdoc
     */
public function beforeSave($insert)
{
    if (!parent::beforeSave($insert)) {
        return false;
    }

    // --- TELEFON RAQAMNI TOZALASH MANTIQI ---
    // Agar bu yangilash (update) bo'lsa va agent raqamni kiritmasdan bo'sh qoldirgan bo'lsa
    if (!$insert && empty($this->app_phone)) {
        // Bazadagi eski raqamni saqlab qolamiz, o'chib ketmasligi uchun
        $this->app_phone = $this->getOldAttribute('app_phone');
    }
    // ---------------------------------------

    $this->vehicle_gov_number = preg_replace('/\s+/', '', $this->vehicle_gov_number);
    if (!empty($this->owner_inn)) {
        $this->owner_inn = preg_replace('/\s+/', '', $this->owner_inn);
    }
    if (!empty($this->app_inn)) {
        $this->app_inn = preg_replace('/\s+/', '', $this->app_inn);
    }

    if ($insert && empty($this->ref_user_id)) {
        // REFERRAL USERNI ANIQLASH
        $session = Yii::$app->session;
        $cookie = Yii::$app->request->cookies->get('source_promo_id');
        if (!empty($session['source_promo_id']['number'])) {
            $this->ref_user_id = $session['source_promo_id']['number'];
        } elseif ($cookie !== null) {
            $this->ref_user_id = $cookie->value;
        } elseif (!empty($this->bot_user_id)) {
            // BotUser modelini topamiz
            $botUser = BotUser::findOne($this->bot_user_id);
            if (!empty($botUser->ref_user_id)) {
                // Bot user referral bo'lsa uni ref user ga beramiz
                $this->ref_user_id = $botUser->ref_user_id;
            }
        }
        // REFERRAL USER END
    }

    return true;
}


    /**
     * @inheritdoc
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);
        $this->savePolicyOrder();
        Yii::$app->queue->priority(15000)->push(new SyncOsgoJob([
            'policyOsgoId' => $this->id,
        ]));

        return true;
    }

    public function savePolicyOrder($force = false)
    {
        $parent_user_id = $this->created_by;
        $user_id = $this->created_by;
        if (!empty($this->refUser->user_id)) {
            $parent_user_id = $this->refUser->user_id;
            $user_id = $this->ref_user_id;
        } elseif (!empty($this->ref_user_id)) {
            $parent_user_id = $this->createdBy->user_id;
            $user_id = $this->ref_user_id;
        } elseif (!empty($this->createdBy->user_id)) {
            $parent_user_id = $this->createdBy->user_id;
        }

        if (empty($this->policyOrder)) {
            $model = new PolicyOrder([
                'parent_user_id' => $parent_user_id,
                'user_id' => $user_id,
                'revision_id' => $this->primaryKey,
                'revision_model' => $this->formName(),
                'first_name' => $this->owner_orgname ?: $this->appFullName,
                'phone' => clear_phone_full($this->app_phone),
                'total_amount' => $this->amount_uzs,
                'company_id' => $this->company_id,
                'created_at' => $this->created_at,
                'updated_at' => $this->updated_at,
            ]);
            if ($this->status == self::STATUS_GIVEN && !empty($this->policy_series)) {
                $model->payment_status = PaymentTransaction::STATUS_PAYMENT_PAID;
            }

            $type = null;
            switch ($this->product_type) {

                case self::PRODUCT_TYPE_OSGOR:
                    $type = PolicyOrder::PRODUCT_TYPE_OSGOR;
                    break;

                case self::PRODUCT_TYPE_OSGOP:
                    $type = PolicyOrder::PRODUCT_TYPE_OSGOP;
                    break;

                case PolicyOrder::PRODUCT_TYPE_OSGO:
                    if ($this->driver_limit_id == self::DRIVER_LIMITED) {
                        $type = PolicyOrder::PRODUCT_TYPE_OSGO_LIMIT;
                    } else {
                        $type = PolicyOrder::PRODUCT_TYPE_OSGO;
                    }
            }

            $model->region_id = $this->region_id;

            if ($type) {
                $model->type = $type;
            }


            if (!$model->save(false)) {
                $title = 'Policy osgo order save error';
                _send_error($title, json_encode(['error' => $model->errors], JSON_UNESCAPED_UNICODE));
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                throw new BadRequestHttpException($title);
            }
        } elseif (!empty($this->policyOrder) && $force) {
            $model = $this->policyOrder;

            $model->user_id = $user_id;
            $model->parent_user_id = $parent_user_id;

            if ($this->status == self::STATUS_GIVEN && !empty($this->policy_series)) {
                $model->payment_status = PaymentTransaction::STATUS_PAYMENT_PAID;
            }

            $type = null;
            switch ($this->product_type) {

                case self::PRODUCT_TYPE_OSGOR:
                    $type = PolicyOrder::PRODUCT_TYPE_OSGOR;
                    break;

                case self::PRODUCT_TYPE_OSGOP:
                    $type = PolicyOrder::PRODUCT_TYPE_OSGOP;
                    break;

                case PolicyOrder::PRODUCT_TYPE_OSGO:
                    if ($this->driver_limit_id == self::DRIVER_LIMITED) {
                        $type = PolicyOrder::PRODUCT_TYPE_OSGO_LIMIT;
                    } else {
                        $type = PolicyOrder::PRODUCT_TYPE_OSGO;
                    }
            }

            if ($type) {
                $model->type = $type;
            }


            if (!$model->save(false)) {
                $title = 'Policy osgo order save error';
                _send_error($title, json_encode(['error' => $model->errors], JSON_UNESCAPED_UNICODE));
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                throw new BadRequestHttpException($title);
            }
            //            else {
            //                $title = 'Policy osgo attributes';
            //                Yii::warning("\n\n\n$title\n\n");
            //                Yii::warning($model->attributes);
            //            }
        } elseif (!empty($this->policyOrder) && $this->policyOrder->total_amount !== $this->amount_uzs) {
            $this->policyOrder->total_amount = $this->amount_uzs;
            if (!$this->policyOrder->save(false)) {
                $title = 'Policy osgo order save error';
                _send_error($title, json_encode(['error' => $this->policyOrder->errors], JSON_UNESCAPED_UNICODE));
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                throw new BadRequestHttpException($title);
            }
        }
        //        else {
        //            $title = 'Policy osgo attributes';
        //            Yii::warning("\n\n\n$title\n\n");
        //            Yii::warning($this->policyOrder->attributes);
        //            Yii::warning("\n\n\n$force\n\n");
        //        }
        Yii::warning([
            'user_id' => $user_id,
            'parent_user_id' => $parent_user_id,
        ], 'policy_order_debug');

        return true;
    }

    /**
     * Status
     */
    const STATUS_DELETED = -1;
    const STATUS_NEW = 10;
    const STATUS_ACTIVE = 1;
    const STATUS_GIVEN = 2;
    const STATUS_BRACKED = 3;
    const STATUS_WAITING = 10;
    const STATUS_LOST = 4;
    const STATUS_DUPLICATE = 5;
    const STATUS_CONFIRMED = 6;
    const STATUS_NOT_CONFIRMED = 7;
    const STATUS_DISCONTINUED = 8;
    const STATUS_REPLACEMENT = 9;
    const STATUS_CANCELED = 10;

    /**
     * Status Array
     * @param integer|null $status
     * @return array|string
     */
    public static function getStatusArray($status = null)
    {
        $array = [
            self::STATUS_NEW => Yii::t('policy', 'New'),
            self::STATUS_GIVEN => Yii::t('policy', 'Given'),
            self::STATUS_BRACKED => Yii::t('policy', 'Bracked'),
        ];
        if (Yii::$app->user->can('administrator')) {
            $array[self::STATUS_DELETED] = Yii::t('policy', 'Deleted');
        }

        return $status === null ? $array : $array[$status];
    }

    /**
     * Status Name
     * @return string
     */
    public function getStatusName()
    {
        $array = [
            self::STATUS_NEW => '<span class="text-bold text-warning">' . self::getStatusArray(self::STATUS_NEW) . '</span>',
            self::STATUS_GIVEN => '<span class="text-bold text-green">' . self::getStatusArray(self::STATUS_GIVEN) . '</span>',
            self::STATUS_BRACKED => '<span class="text-bold text-red">' . self::getStatusArray(self::STATUS_BRACKED) . '</span>',
        ];

        if (Yii::$app->user->can('administrator')) {
            $array[self::STATUS_DELETED] = '<span class="text-bold text-red">' . self::getStatusArray(self::STATUS_DELETED) . '</span>';
        }

        return isset($array[$this->status]) ? $array[$this->status] : $this->status;
    }


    /**
     * @return ActiveDataProvider
     */
    public function getDriversDataProvider()
    {
        $query = new ActiveDataProvider([
            'query' => PolicyOsgoDriver::find()->where([
                'policy_osgo_id' => $this->id,
            ])->orderBy(['id' => SORT_ASC]),
            'sort' => false,
        ]);
        return $query;
    }

    const UPLOAD_POLICY_FOLDER = '/policy/osgo/';
    const UPLOAD_POLICY_EXT = 'pdf';


    /**
     * @return string|null
     * @throws \yii\base\Exception
     */
    public function generatePolicyFolderFile()
    {
        //        $file = tmpfile();
        $folder = self::UPLOAD_POLICY_FOLDER;
        $folder .= date('Y-m-d', $this->created_at) . '/';
        $ext = self::UPLOAD_POLICY_EXT;
        $directory = Yii::getAlias('@uploadsPath' . $folder);
        if (!is_dir($directory)) {
            \yii\helpers\FileHelper::createDirectory($directory);
        }
        $h = str_replace(' ', '-', $this->fullFileName);
        $generateName = $h . ".{$ext}";
        $path = Yii::getAlias('@uploadsPath') . $folder . $generateName;

        $path_tmp = Yii::getAlias('@uploadsUrl') . $folder . $generateName;
        if ($out = fopen($path, 'w+')) {
            return $out;
        }
        return null;
    }


    public function getDownloadPolicyFondUrl()
    {
        return ($this->updated_at < strtotime('2025-04-01' . ' 00:00:00')) ? 'http://polis.e-osgo.uz/site/export-to-pdf' : 'https://ersp.e-osgo.uz/site/export-to-pdf';
    }


    /**
     * @return string|null
     */
    public function getDownloadPolicyFondUrlView()
    {
        if ($this->uuid_fond && $this->status == self::STATUS_GIVEN) {

            $baseUrl = $this->downloadPolicyFondUrl;
            $params = [
                'id' => $this->uuid_fond
            ];
            $baseUrl .= "?" . http_build_query($params);

            return $baseUrl;
        }
        return null;
    }

    /**
     * @return string
     */
    public function getDownloadPolicyLocalUrlFile()
    {
        $h = str_replace(' ', '-', $this->fullFileName);
        $folder = self::UPLOAD_POLICY_FOLDER;
        $folder .= date('Y-m-d', $this->created_at) . '/';
        $ext = self::UPLOAD_POLICY_EXT;
        $generateName = $h . ".{$ext}";
        $path = Yii::getAlias('@uploadsPath') . $folder . $generateName;
        $path_file = Yii::getAlias('@uploadsUrl') . $folder . $generateName;
        // 1. Agar fayl allaqachon mavjud bo‘lsa, to‘g‘ridan-to‘g‘ri qaytar
        if (is_file($path) && filesize($path) > 1) {
            return $path_file;
        }
        return $this->downloadPolicyFondUrlView;
    }


    /**
     * @return string
     * @throws \yii\base\Exception
     */
    public function getDownloadedPolicyPdf()
    {
        $h = str_replace(' ', '-', $this->fullFileName);
        $folder = self::UPLOAD_POLICY_FOLDER;
        $folder .= date('Y-m-d', $this->created_at) . '/';
        $ext = self::UPLOAD_POLICY_EXT;
        $generateName = $h . ".{$ext}";
        $path = Yii::getAlias('@uploadsPath') . $folder . $generateName;


        // Maksimal ruxsat etilgan hajm: 285 KB (baytda)
        $maxSizeInBytes = PolicyOsgo::PDF_MAX_SIZE;

        // 1. Agar fayl mavjud bo'lsa, tekshiramiz
        if (is_file($path)) {
            $fileSize = filesize($path);

            // 2. Agar fayl hajmi ruxsat etilgan chegaradan oshib ketsa (>= 285 KB)
            if ($fileSize >= $maxSizeInBytes) {

                // Faylni o'chirish
                if (@unlink($path)) {
                    Yii::warning("Policy PDF size exceeded (>=285Kb). File deleted: {$path}", 'queue');
                } else {
                    Yii::error("Could not delete Policy PDF with exceeded size: {$path}", 'queue');
                }

                // Fayl o'chirilganligi sababli, pastga o'tib null qaytaramiz (yoki keyingi if sharti bajarilmaydi)
            } // 3. Agar fayl mavjud bo'lsa VA hajmi 1 baytdan katta va cheklangan hajmga yetmasa (ya'ni, yaroqli bo'lsa)
            elseif ($fileSize > 1) {
                return $path; // Yaroqli fayl manzilini qaytaramiz
            }
            // Agar fayl mavjud bo'lsa, lekin hajmi 1 bayt yoki undan kichik bo'lsa, bu yerda ham null qaytadi.
        }

        return null;
    }

    /**
     * @return string
     * @throws \yii\base\Exception
     */
    public function getDownloadPolicyPdf()
    {
        $h = str_replace(' ', '-', $this->fullFileName);
        $folder = self::UPLOAD_POLICY_FOLDER;
        $folder .= date('Y-m-d', $this->created_at) . '/';
        $ext = self::UPLOAD_POLICY_EXT;
        $generateName = $h . ".{$ext}";
        $path = Yii::getAlias('@uploadsPath') . $folder . $generateName;
        $path_file = Yii::getAlias('@uploadsUrl') . $folder . $generateName;

        // Maksimal ruxsat etilgan hajm: 285 KB (baytda)
        $maxSizeInBytes = PolicyOsgo::PDF_MAX_SIZE;

        // 1. Agar fayl mavjud bo'lsa, tekshiramiz
        if (is_file($path)) {
            $fileSize = filesize($path);

            // 2. Agar fayl hajmi ruxsat etilgan chegaradan oshib ketsa (>= 285 KB)
            if ($fileSize >= $maxSizeInBytes) {

                // Faylni o'chirish
                if (@unlink($path)) {
                    Yii::warning("Policy PDF size exceeded (>=285Kb). File deleted: {$path}", 'queue');
                } else {
                    Yii::error("Could not delete Policy PDF with exceeded size: {$path}", 'queue');
                }

                // Fayl o'chirilganligi sababli, pastga o'tib null qaytaramiz (yoki keyingi if sharti bajarilmaydi)
            } // 3. Agar fayl mavjud bo'lsa VA hajmi 1 baytdan katta va cheklangan hajmga yetmasa (ya'ni, yaroqli bo'lsa)
            elseif ($fileSize > 1) {
                return $path; // Yaroqli fayl manzilini qaytaramiz
            }
            // Agar fayl mavjud bo'lsa, lekin hajmi 1 bayt yoki undan kichik bo'lsa, bu yerda ham null qaytadi.
        }


        $this->generatePolicyFolderFile();

        $baseUrl = $this->downloadPolicyFondUrl;
        $params = [
            'id' => $this->uuid_fond
        ];
        $baseUrl .= "?" . http_build_query($params);

        // 3. Faqat bitta HTTP so‘rov qilish
        $context = stream_context_create([
            'http' => [
                'timeout' => 25 // tarmoq sekin bo‘lsa kutishni cheklash
            ]
        ]);

        $fileContent = @file_get_contents($baseUrl, false, $context);

        // Agar kontent bo‘lsa va saqlash muvaffaqiyatli bo‘lsa
        if ($fileContent !== false && strlen($fileContent) > 1 && file_put_contents($path, $fileContent)) {

            $mpdf = new Mpdf([
                'marginLeft' => 5,
                'marginRight' => 5,
                'marginTop' => 2,
                'marginBottom' => 2,
                'filename' => $generateName,
                'options' => ['title' => $generateName],
            ]);

            $webroot = Yii::getAlias('@baseRootPath');
            $basePath = $webroot . $path_file;

            if (!file_exists($basePath)) {
                throw new NotFoundHttpException(Yii::t('app', 'PDF file topilmadi !!!'));
            }

            $pageCount = $mpdf->setSourceFile($basePath);
            // Har bir sahifani o'qib, o'zgartirish
            for ($i = 1; $i <= $pageCount; $i++) {
                // import page i
                $tplIdx = $mpdf->importPage($i);

                $mpdf->AddPage(); // Yangi sahifani qo'shish
                $mpdf->useTemplate($tplIdx, 0, 0, 205, 275);

                // Agar mavjud bo'lsa o'ziga mos watermark, bo'lmasa defaultini oladi
                $watermarkImage = Yii::$app->params['watermark'][$i] ?? Yii::$app->params['watermark'][2];
                // Har bir sahifaga alohida watermark rasm qo‘yish
                if (!empty($watermarkImage)) {
                    if ($i == 1) {
                        $mpdf->Image(
                            $watermarkImage, // rasm manzili
                            10,   // X koordinata
                            250,  // Y koordinata
                            180,  // kenglik
                            45,   // balandlik
                            'jpg', // format
                            '',    // link yo'q
                            true,  // transparency
                            false  // no padding
                        );
                    } else {

                        $mpdf->Image(
                            $watermarkImage, // rasm manzili
                            10,   // X koordinata
                            205,  // Y koordinata
                            190,  // kenglik
                            90,   // balandlik
                            'jpg', // format
                            '',    // link yo'q
                            true,  // transparency
                            false  // no padding
                        );
                    }
                }
            }

            $mpdf->Output($path, \Mpdf\Output\Destination::FILE);

            return $path;
        }

        // Agar yuklab bo‘lmadi
        return $baseUrl;
    }

    /**
     * @return int|string
     * @throws \yii\base\Exception
     */
    public function getDownloadPolicyPdfLocalUrl($is_mobile = false)
    {
        if ($this->product_type == self::PRODUCT_MINIKASKO && !empty($this->download_url)) {
            return $this->download_url;
        }

        if (!empty($this->policy_series) && !empty($this->policy_series)) {
            if ($is_mobile) {
                $path = Url::to(['/policy/check/downloadp', 'h' => $this->uuid_fond]);
            } else {
                $path = Url::to(['/policy/check/downloadp', 'h' => $this->uuid_fond], 'https');
            }
            return $path;
        }
        return $this->getDownloadUrl();
    }

    public function checkDiscountNeo(): bool
    {
        $result = false;
        $company = Company::findOne(Company::COMPANY_NEO);
        if (!empty($company)) {
            $handbook = new HandBookIns();
            $handbook->setBaseUrl($company->base_url_api);
            $handbook->setLogin($company->login);
            $handbook->setPassword($company->password);
            $handbook->setMethod(HandBookIns::METHOD_CHECK_DISCOUNT_NEO);
            $handbook->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handbook->setParams([
                'passportSeries' => $this->app_pass_sery,
                'passportNumber' => $this->app_pass_num,
                'pinfl' => $this->app_pinfl,
                'govnomber' => $this->vehicle_gov_number,
            ]);

            $data = $handbook->sendRequestIns();
            if (is_array($data) && empty($data['error']) && ($data['discountId'] > PolicyOsgo::DEFAULT_DISCOUNT)) {
                $result = true;
                $this->discount_id = $data['discountId'];
                $this->owner_is_pensioner = $data['discountId'];
            }
        }
        return $result;
    }

    /**
     * @return array|mixed
     * @throws BadRequestHttpException
     */
    public function calculatePremPriceOsgor()
    {
        $response = [];
        if (1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V1);
            $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGOR_POST_CALC_PREM);
            $this->owner_inn = preg_replace('/\D/', '', $this->owner_inn);
            $this->org_annual_salary = preg_replace('/\D/', '', $this->org_annual_salary);
            if (!empty($this->org_okonx) && !empty($this->org_annual_salary)) {
                $handBookService->setParams([
                    'fot' => $this->org_annual_salary,
                    'okonx' => $this->org_okonx,
                ]);
                $data = $handBookService->sendRequestIns();
                if (!empty($data['prem'])) {
                    $response = $data;
                    $this->_policy_price_uzs = !empty($data['prem']) ? $data['prem'] : 0;
                    $this->amount_uzs = !empty($data['prem']) ? $data['prem'] : 0;
                    $this->_policy_price_usd = 0;
                } else {
                    $this->_policy_price_usd = 0;
                    $this->_policy_price_uzs = 0;
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $this->_tmp_message = $title;
                    _send_error($title, json_encode($data, JSON_UNESCAPED_UNICODE));
                }
                $this->setEndDate();
                $this->end_date = date('d.m.Y', strtotime($this->end_date));
                $response['end_date'] = $this->end_date;
                $this->_ins_amount = self::getCurrentInsuranceSum();
            } else {
                $this->_policy_price_usd = 0;
                $this->_policy_price_uzs = 0;
            }
            if (!empty($response['prem'])) {
                $response['prem'] = number_format($response['prem'], 2, '.', ' ');
            }
        }

        return $response;
    }

    public function _calculatePrepPriceOsgorAlskom()
    {
        $response = [];
        $company = Company::findOne(Company::COMPANY_ALSKOM);

        if (!$company) {
            $response['ERROR'] = 404;
            $response['ERROR_MESSAGE'] = Yii::t('policy', 'Компания маълумотлари топилмади');
            return $response;
        }

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl($company->base_url_api);
        $handBookService->setLogin($company->login);
        $handBookService->setPassword($company->password);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setMethod(HandBookIns::METHOD_OSGOR_POST_CALC_PREM_ALSKOM);
        $this->owner_inn = preg_replace('/\D/', '', $this->owner_inn);
        $this->org_annual_salary = preg_replace('/\D/', '', $this->org_annual_salary);
        $param_start_date = DateTime::createFromFormat('d.m.Y', $this->start_date)->format('Y-m-d');
        $param_end_date = DateTime::createFromFormat('d.m.Y', $this->end_date)->format('Y-m-d');


        if (!empty($this->org_okonx) && !empty($this->org_annual_salary)) {
            $handBookService->setParams([
                'startDate' => $param_start_date,
                'endDate' => $param_end_date,
                'fot' => $this->org_annual_salary,
                'okonx' => $this->org_okonx,
            ]);
            $data = $handBookService->sendRequestIns();
            if (!empty($data['data']) && !empty($data['data']['premium'])) {
                $data = $data['data'];
                $this->_policy_price_uzs = !empty($data['premium']) ? $data['premium'] : 0;
                $this->amount_uzs = !empty($data['premium']) ? $data['premium'] : 0;
                $this->_policy_price_usd = 0;
                $response['prem'] = number_format($data['premium'], 2, '.', ' ');
            } else {
                $this->_policy_price_usd = 0;
                $this->_policy_price_uzs = 0;
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                _send_error($title, json_encode($data, JSON_UNESCAPED_UNICODE));
            }
            $this->setEndDate();
            $this->end_date = date('d.m.Y', strtotime($this->end_date));
            $response['end_date'] = $this->end_date;
            $this->_ins_amount = self::getCurrentInsuranceSum();
        } else {
            $this->_policy_price_usd = 0;
            $this->_policy_price_uzs = 0;
        }

        return $response;
    }

    public static function _getOkonxData($item = null)
    {
        $response = [];
        if (self::ENABLE_CALCULATE_INS || 1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V1);
            $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);
            $handBookService->setMethod(HandBookIns::METHOD_OSGOR_GET_OKONX_LIST);
            $handBookService->setParams($item);
            $handBookService->setLanguage('ru');
            $data = $handBookService->sendRequestIns();

            if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
                $response = $data;
                $response['ERROR'] = 0;
            } elseif (!empty($data['ERROR'])) {
                $response['ERROR'] = $data['ERROR'];
                $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy', 'Data not found by pinfl');
            } else {
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                _send_error("_getOkonxData - " . $title, json_encode($data, JSON_UNESCAPED_UNICODE));
                $response['ERROR'] = 422;
                $response['ERROR_MESSAGE'] = $title;
            }
        }

        return $response;
    }

    /**
     * @return bool
     */
    public function saveInsAnketaOsgorr()
    {
        if (empty($this->ins_anketa_id) && empty($this->policy_number)) {
            $data = [
                'inn' => $this->owner_inn,
                'orgname' => $this->owner_orgname,
                'oked' => $this->owner_oked,
                'okonx' => $this->org_okonx,
                'oblast' => $this->owner_region,
                'rayon' => $this->owner_district,
                'address' => $this->owner_address,
                'phone' => clear_phone_full($this->app_phone),
                'dog_num' => $this->id,
                'contract_begin' => date('d.m.Y', strtotime($this->start_date)),
                'fot' => round($this->org_annual_salary),
            ];

            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V1);
            $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);
            $handBookService->setMethod(HandBookIns::METHOD_OSGOR_POST_CREATE_ANKETA);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);

            if (!empty($this->ins_agent_id) && (!empty(Settings::getValueByKey(Settings::KEY_REFERRAL_AGENT)))) {
                $insAgentModel = InsAgent::findOne(['id' => $this->ins_agent_id]);
                if (!empty($insAgentModel->token)) {
                    $handBookService->setBearer(trim($insAgentModel->token));
                }
            } elseif (($this->owner_is_pensioner == PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER) && (empty($this->source)) && ($filter_r = HandBookIns::filterNewData($this->app_phone, $this->driver_limit_id, $this->region_id))) {
                if (is_numeric($filter_r)) {
                    $this->ins_agent_id = intval($filter_r);
                    $insAgentModel = InsAgent::findOne(['id' => $this->ins_agent_id]);
                    if (!empty($insAgentModel->token)) {
                        $handBookService->setBearer(trim($insAgentModel->token));
                    }
                }
            }

            if (!empty($data)) {
                $handBookService->setParams($data);
                $data = $handBookService->sendRequestIns();
                dd($data);
                if (!empty($data['result']) && !empty($data['result_message']) && ($data['result_message'] == 'Authorization incorrect')) {
                    $this->ins_agent_id = 63;
                    $insAgentModel = InsAgent::findOne(['id' => $this->ins_agent_id]);
                    if (!empty($insAgentModel->token)) {
                        $handBookService->setBearer(trim($insAgentModel->token));
                    } else {
                        $handBookService->setBearer(null);
                    }
                    $data = $handBookService->sendRequestIns();
                }
                if (!empty($data['anketa_id']) && !empty($data['uuid'])) {
                    $response = $data;
                    $this->ins_log = json_encode($data);
                    $this->ins_anketa_id = $response['anketa_id'] ?: null;
                    $this->uuid_fond = $response['uuid'] ?: null;
                    if (!$this->save(false)) {
                        _send_error('Policy Osgor model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    return true;
                } elseif (!empty($data['anketa_id'])) {
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgor model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik uuid bosh qaytdi');
                    $this->_tmp_message = $title;
                    _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));
                    $session = Yii::$app->session;
                    if (!$session->isActive)
                        $session->open();
                    $session->addFlash('error', $title);
                    //                    throw new BadRequestHttpException($title);

                } elseif (!empty($data['error_code']) && !empty($data['error_text'])) {
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    $title = $data['error_text'];
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                    $this->_tmp_message = $title;
                    //                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));
                    $session = Yii::$app->session;
                    if (!$session->isActive)
                        $session->open();
                    $session->addFlash('error', $title);
                } elseif (!empty($data['error_code']) && !empty($data['error_text'])) {
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    $title = $data['error_text'];
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                    $this->_tmp_message = $title;
                    //                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));
                    $session = Yii::$app->session;
                    if (!$session->isActive)
                        $session->open();
                    $session->addFlash('error', $title);
                } else {
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                    $this->_tmp_message = $title;
                    _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));

                    $session = Yii::$app->session;
                    if (!$session->isActive)
                        $session->open();

                    if (!empty($data['error_text']) && !empty($data['error_code'])) {
                        $session->addFlash('error', $data['error_text']);
                    } else {
                        $session->addFlash('error', $title);
                    }
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                }
            }
        }

        return false;
    }
    public function saveInsAnketaOsgor()
    {
        if (empty($this->ins_anketa_id) && empty($this->policy_number)) {
            $data = [
                'insurant' => [
                    'organization' => [
                        'inn' => $this->owner_inn,
                        'name' => $this->owner_orgname,
                        'representativeName' => $this->owner_orgname,
                        'position' => 'direktor',
                        'checkingAccount' => '2016854657895123458',
                        'email' => 'sdf@sdf.com',
                        'oked' => $this->owner_oked,
                        'address' => $this->owner_address,
                        'phone' => clear_phone_full($this->app_phone),
                        'regionId' => $this->owner_region,
                        'ownershipFormId' => '1',
                    ],
                ],
                'details' => [
                    'startDate' => $this->start_date,
                    'endDate' => $this->end_date,
                    'fot' => round($this->org_annual_salary),
                    'okonx' => intval($this->org_okonx),
                ]
            ];
            $company = Company::findOne(Company::COMPANY_ALSKOM);

            if (!$company) {
                $response['ERROR'] = 404;
                $response['ERROR_MESSAGE'] = Yii::t('policy', 'Компания маълумотлари топилмади');
                return $response;
            }

            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl($company->base_url_api);
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
            $handBookService->setMethod(HandBookIns::METHOD_OSGOR_POST_CREATE_ANKETA_ALSKOM);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);

            if (!empty($data)) {
                $handBookService->setParams($data);
                $data = $handBookService->sendRequestIns();
                $data = $data['data'];

                if (!empty($data['contractID']) && !empty($data['contractUUID'])) {
                    $response = $data;
                    $this->uuid_fond = $response['contractUUID'] ?: null;
                    $this->ins_anketa_id = $response['contractID'] ?: null;
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgor model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    return true;
                } elseif (!empty($data['contractID'])) {
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgor model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik uuid bosh qaytdi');
                    $this->_tmp_message = $title;
                    _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));
                    $session = Yii::$app->session;
                    if (!$session->isActive)
                        $session->open();
                    $session->addFlash('error', $title);
                    //                    throw new BadRequestHttpException($title);

                } elseif (!empty($data['status']) && !empty($data['status']['errors'])) {
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgor model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    $title = $data['error_text'];
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                    $this->_tmp_message = $title;
                    //                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));
                    $session = Yii::$app->session;
                    if (!$session->isActive)
                        $session->open();
                    $session->addFlash('error', $title);
                } else {
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                    $this->_tmp_message = $title;
                    _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));

                    $session = Yii::$app->session;
                    if (!$session->isActive)
                        $session->open();

                    if (!empty($data['error_text']) && !empty($data['error_code'])) {
                        $session->addFlash('error', $data['error_text']);
                    } else {
                        $session->addFlash('error', $title);
                    }
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                }
            }
        }

        return false;
    }


    /**
     * @return bool
     * @throws BadRequestHttpException
     */
    public function sendAnketaOsgopAlskom()
    {
        if (empty($this->ins_anketa_id) && empty($this->policy_number)) {
            $data = [
                'insurant' => [
                    'person' => [
                        'passportData' => [
                            'pinfl' => $this->app_pinfl,
                            'seria' => $this->app_pass_sery,
                            'number' => $this->app_pass_num,
                            'issuedBy' => $this->app_pass_issued_by,
                            'issueDate' => $this->app_pass_issue_date,
                        ],
                        'fullName' => [
                            'firstname' => $this->app_first_name,
                            'lastname' => $this->app_last_name,
                            'middlename' => $this->app_middle_name,
                        ],
                        'phoneNumber' => clear_phone_full($this->app_phone),
                        'gender' => 1,
                        'birthDate' => $this->app_birthday,
                    ],
                    'regionId' => $this->app_region,
                    'districtId' => $this->app_district,
                ],
                'license' => [
                    'number' => $this->license_number,
                    'series' => $this->license_seria,
                    'category' => $this->license_typecode,
                    'beginDate' => date('Y-m-d', strtotime($this->license_begindate)),
                    'endDate' => date('Y-m-d', strtotime($this->license_enddate)),
                ],
                'details' => [
                    'startDate' => $this->start_date,
                    'period' => intval($this->period),
                ]
            ];

            $vehicle = [
                'techPassport' => [
                    'seria' => $this->tech_pass_series,
                    'number' => $this->tech_pass_number,
                    'issueDate' => $this->tech_pass_issue_date,
                ],
                'numberOfSeats' => $this->vehicle_seats_count,
                'modelName' => $this->vehicle_model_name,
                'markaId' => $this->vehicle_marka_id,
                'modelId' => $this->vehicle_model_id,
                'engineNumber' => $this->vehicle_engine_number,
                'typeId' => $this->vehicle_type_id,
                'issueYear' => $this->vehicle_issue_year,
                'govNumber' => $this->vehicle_gov_number,
                'bodyNumber' => $this->vehicle_body_number,
            ];

            $data['vehicle'] = $vehicle;

            $owner_info = [
                'person' => [
                    'passportData' => [
                        'pinfl' => $this->owner_pinfl,
                        'seria' => $this->owner_pass_sery,
                        'number' => $this->owner_pass_num,
                        'issuedBy' => $this->app_pass_issued_by,
                        'issueDate' => $this->app_pass_issue_date,
                    ],
                    'fullName' => [
                        'firstname' => $this->owner_first_name,
                        'lastname' => $this->owner_last_name,
                        'middlename' => $this->owner_middle_name,
                    ],
                    'phoneNumber' => clear_phone_full($this->app_phone),
                    'gender' => 1,
                    'birthDate' => $this->owner_birthday,
                ],
                'regionId' => $this->owner_region,
                'districtId' => $this->owner_district,
                'address' => $this->owner_address,
                'insurantIsOwner' => (($this->owner_is_applicant)) ? true : false,
            ];

            $data['owner'] = $owner_info;

            $company = Company::findOne(Company::COMPANY_ALSKOM);

            if (!$company) {
                $response['ERROR'] = 404;
                $response['ERROR_MESSAGE'] = Yii::t('policy', 'Компания маълумотлари топилмади');
                return $response;
            }

            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl($company->base_url_api);
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
            $handBookService->setMethod(HandBookIns::METHOD_OSGOP_POST_CREATE_ANKETA_ALSKOM);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);

            if (!empty($data)) {
                $handBookService->setParams($data);
                $data = $handBookService->sendRequestIns();
                dd($data);
                $data = $data['data'];

                if (!empty($data['contractID']) && !empty($data['contractUUID'])) {
                    $response = $data;
                    $this->uuid_fond = $response['contractUUID'] ?: null;
                    $this->ins_anketa_id = $response['contractID'] ?: null;
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgor model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    return true;
                } elseif (!empty($data['contractID'])) {
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgor model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik uuid bosh qaytdi');
                    $this->_tmp_message = $title;
                    _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));
                    $session = Yii::$app->session;
                    if (!$session->isActive)
                        $session->open();
                    $session->addFlash('error', $title);
                    //                    throw new BadRequestHttpException($title);

                } elseif (!empty($data['status']) && !empty($data['status']['errors'])) {
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgor model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    $title = $data['error_text'];
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik error_message bor');
                    $this->_tmp_message = $title;
                    //                    _send_error($titleLog, json_encode($data,JSON_UNESCAPED_UNICODE));
                    $session = Yii::$app->session;
                    if (!$session->isActive)
                        $session->open();
                    $session->addFlash('error', $title);
                } else {
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa saqlashda xatolik');
                    $this->_tmp_message = $title;
                    _send_error($titleLog, json_encode($data, JSON_UNESCAPED_UNICODE));

                    $session = Yii::$app->session;
                    if (!$session->isActive)
                        $session->open();

                    if (!empty($data['error_text']) && !empty($data['error_code'])) {
                        $session->addFlash('error', $data['error_text']);
                    } else {
                        $session->addFlash('error', $title);
                    }
                    $this->ins_log = json_encode($data);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgo model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                }
            }
        }

        return false;
    }

    public function saveInsAnketaOsgopKafolat()
    {
        if (empty($this->ins_anketa_id) && empty($this->policy_number)) {
            $termId = $this->getPeriodKafolat();

            $data = [
                'details' => [
                    'start_date' => date('Y-m-d', strtotime($this->start_date)),
                    'period_id' => $termId,
                    'phone_number' => clear_phone_full($this->app_phone)
                ],
                'techPassport' => [
                    'govNumber' => $this->vehicle_gov_number,
                    'tech_sery' => $this->tech_pass_series,
                    'tech_number' => $this->tech_pass_number,
                    'vehicleTypeId' => $this->kafolat_vehicle_type_id,
                    'numberOfSeats' => $this->vehicle_seats_count
                ],
                'owner' => [
                    'person' => [
                        'pinfl' => $this->owner_pinfl,
                        'pass_seria' => $this->owner_pass_sery,
                        'pass_number' => $this->owner_pass_num
                    ]
                ]
            ];

            if (empty($this->owner_is_applicant)) {
                $applicant_info = [
                    'applicant' => [
                        'pinfl' => $this->app_pinfl,
                        'pass_seria' => $this->app_pass_sery,
                        'pass_number' => $this->app_pass_num
                    ]
                ];
                $data = array_merge($data, $applicant_info);
            } else {
                $data['applicant'] = [
                    'pinfl' => $this->owner_pinfl,
                    'pass_seria' => $this->owner_pass_sery,
                    'pass_number' => $this->owner_pass_num
                ];
            }

            $handBookService = new HandBookIns();
            $companyModel = Company::findOne($this->company_id);
            if (!empty($companyModel)) {
                $handBookService->setBaseUrl(HandBookIns::BASE_URL_KAFOLAT);
                $handBookService->setLogin($companyModel->login);
                $handBookService->setPassword($companyModel->password);
                $handBookService->setMethod(HandBookIns::METHOD_OSGOP_KAFOLAT_POST_CREATE_ANKETA);
            }

            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setTimeout(HandBookIns::HTTP_CLIENT_TIMEOUT_MAX);

            if (!empty($data)) {
                $requestData = $data;
                $requestUrl = $handBookService->baseUrl . $handBookService->method;
                $handBookService->setParams($data);
                $response = $handBookService->sendRequestIns();

                if (isset($response['result']) && $response['result'] == 0 && !empty($response['contract_id'])) {
                    $this->ins_log = json_encode($response);
                    $this->ins_anketa_id = $response['contract_id'] ?: null;

                    if (!empty($response['amount'])) {
                        $this->amount_uzs = $response['amount'];
                    }

                    $this->pay_link_payme = !empty($response['payme_url']) ? $response['payme_url'] : null;
                    $this->pay_link_click = !empty($response['click_url']) ? $response['click_url'] : null;
                    $this->uuid_fond = !empty($response['uuid']) ? $response['uuid'] : null;

                    if (!$this->save(false)) {
                        _send_error('Policy Osgo Kafolat model saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                    return true;
                } else {
                    $title = Yii::t('policy', 'Ozgina xatolik yuz berdi biz o\'zdan so\'ng qayta urinib ko\'ring');
                    $titleLog = Yii::t('policy', 'sendRequestIns Anketa Kafolat saqlashda xatolik');
                    $this->_tmp_message = $title;
                    _send_error($titleLog, json_encode($response, JSON_UNESCAPED_UNICODE));

                    $session = Yii::$app->session;
                    if (!$session->isActive)
                        $session->open();

                    if (!empty($response['result_message'])) {
                        $session->addFlash('error', $response['result_message']);
                    } else {
                        $session->addFlash('error', $title);
                    }
                    $this->ins_log = json_encode($response);
                    if (!$this->save(false)) {
                        _send_error('Policy Osgo model Kafolat saqlashda xatolik', json_encode(['error' => $this->errors], JSON_UNESCAPED_UNICODE));
                        if (LOG_DEBUG_SITE) {
                            $session = Yii::$app->session;
                            if (!$session->isActive)
                                $session->open();
                            $session->addFlash('error', _generate_error($this->errors));
                        }
                    }
                }
            }
        }

        return false;
    }


    /**
     * @return string
     */
    public function getBaseDownloadUrl()
    {
        switch ($this->product_type) {
            case self::PRODUCT_TYPE_OSGOP:
                $type = "🚕 E-OSGOP";
                $policy_download_url = self::POLICY_DOWNLOAD_URL_OSGOP;
                break;
            case self::PRODUCT_TYPE_OSGOR:
                $type = "💼 E-OSGOR";
                $policy_download_url = self::POLICY_DOWNLOAD_URL_OSGOR;
                break;
            default:
                $type = '🚖 E-OSGO';
                $policy_download_url = $this->downloadPolicyFondUrl;
        }
        return $policy_download_url;
    }
    public function calculatePremPriceOsgop(){
        if ($this->company_id == Company::COMPANY_KAFOLAT) {
            return $this->calculatePremPriceOsgopKafolat();
        }
        return $this->calculatePremPriceOsgopKs();
    }

    /**
     * @return array|mixed
     */
    public function calculatePremPriceOsgopKafolat()
    {
        $response = [];
        $company = Company::findOne(Company::COMPANY_KAFOLAT);

        if (!$company) {
            $response['ERROR'] = 404;
            $response['ERROR_MESSAGE'] = Yii::t('policy', 'Компания маълумотлари топилмади');
            return $response;
        }

        if (1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(HandBookIns::BASE_URL_KAFOLAT);
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGOP_KAFOLAT_POST_CALC_PREM);

            if (!empty($this->kafolat_vehicle_type_id) && !empty($this->vehicle_seats_count) && !is_null($this->period)) {
                $termId = $this->getPeriodKafolat();

                $handBookService->setParams([
                    'policies' => [
                        [
                            'insuranceTermId' => $termId,
                            'objects' => [
                                [
                                    'vehicle' => [
                                        'vehicleTypeId' => $this->kafolat_vehicle_type_id,
                                        'numberOfSeats' => $this->vehicle_seats_count,
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]);

                $data = $handBookService->sendRequestIns();

                if (isset($data['result']) && $data['result'] == 0 && !empty($data['policies'][0]['insurancePremium'])) {
                    $response = $data;
                    $prem = $data['policies'][0]['insurancePremium'];
                    $response['prem'] = $prem;
                    $this->_policy_price_uzs = $prem;
                    $this->amount_uzs = $prem;
                    $this->_policy_price_usd = 0;
                } else {
                    $this->_policy_price_usd = 0;
                    $this->_policy_price_uzs = 0;
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $this->_tmp_message = $title;
                    _send_error($title, json_encode($data, JSON_UNESCAPED_UNICODE));
                }
                $this->setEndDate();
                $this->end_date = date('d.m.Y', strtotime($this->end_date));
                $response['end_date'] = $this->end_date;
                $response['period_name'] = $this->getPeriodName();
                $this->_ins_amount = self::getCurrentInsuranceSum();
            } else {
                $this->_policy_price_usd = 0;
                $this->_policy_price_uzs = 0;
            }
        }
        return $response;
    }

    /**
     * @return array|mixed
     * @throws BadRequestHttpException
     */
    public function calculatePremPriceOsgopKs()
    {
        $response = [];
        if (1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V1);
            $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGOP_POST_CALC_PREM);
            if (!empty($this->vehicle_type_id) && !empty($this->vehicle_seats_count) && !is_null($this->period)) {
                $handBookService->setParams([
                    'vehicle' => $this->vehicle_type_id,
                    'period' => $this->getPeriodIns(),
                    'seats' => $this->vehicle_seats_count,
                ]);
                $data = $handBookService->sendRequestIns();
                if (!empty($data['prem'])) {
                    $response = $data;
                    $this->_policy_price_uzs = !empty($data['prem']) ? $data['prem'] : 0;
                    $this->amount_uzs = !empty($data['prem']) ? $data['prem'] : 0;
                    $this->_policy_price_usd = 0;
                } else {
                    $this->_policy_price_usd = 0;
                    $this->_policy_price_uzs = 0;
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    $this->_tmp_message = $title;
                    _send_error($title, json_encode($data, JSON_UNESCAPED_UNICODE));
                }
                $this->setEndDate();
                $this->end_date = date('d.m.Y', strtotime($this->end_date));
                $response['end_date'] = $this->end_date;
                $response['period_name'] = $this->getPeriodName();
                $this->_ins_amount = self::getCurrentInsuranceSum();
            } else {
                $this->_policy_price_usd = 0;
                $this->_policy_price_uzs = 0;
            }
        }
        return $response;
    }

    /**
     * @return array|mixed
     * @throws BadRequestHttpException
     */
    public function calculatePremPriceOsgopAlskom()
    {
        $response = [];
        $response = [];
        $company = Company::findOne(Company::COMPANY_ALSKOM);

        if (!$company) {
            $response['ERROR'] = 404;
            $response['ERROR_MESSAGE'] = Yii::t('policy', 'Компания маълумотлари топилмади');
            return $response;
        }

        if (1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl($company->base_url_api);
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGOP_POST_CALC_PREM_ALSKOM);

            if (!empty($this->vehicle_type_id) && !empty($this->vehicle_seats_count) && !is_null($this->period)) {
                $handBookService->setParams([
                    'vehicleTypeId' => intval($this->vehicle_type_id),
                    'numberOfSeats' => intval($this->vehicle_seats_count),
                    'period' => intval($this->period),
                ]);
                $data = $handBookService->sendRequestIns();
                if (!empty($data['data']) && !empty($data['data']['premium'])) {
                    $data = $data['data'];
                    $this->_policy_price_uzs = !empty($data['premium']) ? $data['premium'] : 0;
                    $this->amount_uzs = !empty($data['premium']) ? $data['premium'] : 0;
                    $this->_policy_price_usd = 0;
                    $response['prem'] = number_format($data['premium'], 2, '.', ' ');
                } else {
                    $this->_policy_price_usd = 0;
                    $this->_policy_price_uzs = 0;
                    $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                    _send_error($title, json_encode($data, JSON_UNESCAPED_UNICODE));
                }
                $this->setEndDate();
                $this->end_date = date('d.m.Y', strtotime($this->end_date));
                $response['end_date'] = $this->end_date;
                $response['period_name'] = $this->getPeriodName();
                $this->_ins_amount = self::getCurrentInsuranceSum();
            } else {
                $this->_policy_price_usd = 0;
                $this->_policy_price_uzs = 0;
            }
        }
        return $response;
    }

    /**
     * @param null $item
     * @return array
     * @throws BadRequestHttpException
     */
    public function getVehicleTypesListOsgop($item = null)
    {
        $response = [];
        if (self::ENABLE_CALCULATE_INS) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V1);
            $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);
            $handBookService->setMethod(HandBookIns::METHOD_OSGOP_GET_VEHICLE_TYPES);

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data)) {
                $name_field_default = 'name';
                $name_field = 'name';
                $name_field .= '_' . _lang();
                $name_field = mb_strtoupper($name_field);
                $name_field_default = mb_strtoupper($name_field_default);
                foreach ($data as $dataItem) {
                    //                dd($dataItem);
                    if (!empty($dataItem['ID'])) {
                        $response[$dataItem['ID']] = !empty($dataItem[$name_field]) ? $dataItem[$name_field] : $dataItem[$name_field_default];
                        if ($dataItem['ID'] == self::DEFAULT_VEHICLE_TYPE) {
                            if ($this->vehicle_type_id == null) {
                                $this->vehicle_type_id = $dataItem['ID'];
                            }
                        }
                    }
                }
            } else {
                $this->vehicle_type_id = self::DEFAULT_VEHICLE_TYPE;
                $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $this->_tmp_message = $title;
                _send_error($title, json_encode($data, JSON_UNESCAPED_UNICODE));
                throw new BadRequestHttpException($title);
            }
        } else {
            $response = [
                self::VEHICLE_TYPE_OSGOP_CAR => Yii::t('policy', 'Легковые автомобили'),
                self::VEHICLE_TYPE_OSGOP_BUS_MIN => Yii::t('policy', 'Микроавтобусы'),
                self::VEHICLE_TYPE_OSGOP_BUS => Yii::t('policy', 'Автобусы'),
                self::VEHICLE_TYPE_OSGOP_TROLLEY => Yii::t('policy', 'Троллейбусы'),
                self::VEHICLE_TYPE_OSGOP_TRAMS => Yii::t('policy', 'Трамваи'),
                self::VEHICLE_TYPE_OSGOP_METRO => Yii::t('policy', 'Метрополитен'),
                self::VEHICLE_TYPE_OSGOP_RAILWAY => Yii::t('policy', 'Железнодорожный транспорт'),
                self::VEHICLE_TYPE_OSGOP_AIR => Yii::t('policy', 'Воздушный транспорт'),
                self::VEHICLE_TYPE_OSGOP_OTHERS => Yii::t('policy', 'Другие транспортные средства'),
            ];
        }

        if (!empty($item)) {
            return !empty($response[$item]) ? $response[$item] : $item;
        }
        return $response;
    }

    /**
     * Status Array
     * @param integer|null $status
     * @return array|string
     */
    public static function getPeriodArray($status = null)
    {
        $array = [
            self::PERIOD_3 => Yii::t('policy', 'на 3 месяца'),
            self::PERIOD_6 => Yii::t('policy', 'на 6 месяцев'),
            self::PERIOD_12 => Yii::t('policy', 'на 12 месяцев'),
        ];

        return $status === null ? $array : $array[$status];
    }

    /**
     * @param $items
     * @return array|mixed|string|string[]
     * @throws BadRequestHttpException
     */
    public static function _getTechPassDataOsgop($items = null, PolicyOsgo $model = null)
    {
        $response = [];
        if (self::ENABLE_CALCULATE_INS || 1) {
            $handBookService = new HandBookIns();
            $handBookService->setBaseUrl(EBASE_URL_INS_V1);
            $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);
            $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
            $handBookService->setMethod(HandBookIns::METHOD_OSGOP_POST_VEHICLE);

            $handBookService->setParams([
                'techPassportSeria' => !empty($items['tech_pass_series']) ? $items['tech_pass_series'] : '',
                'techPassportNumber' => !empty($items['tech_pass_number']) ? $items['tech_pass_number'] : '',
                'govNumber' => !empty($items['vehicle_gov_number']) ? $items['vehicle_gov_number'] : '',
            ]);

            $car_number_prefix = _getCarAutoNumberPrefix($items['vehicle_gov_number']);
            $region_list_info = HandbookFondRegion::_getAllModelsList();

            $_use_territory_id_by_car_number = null;
            $_region_id = null;
            $_district_id = null;
            $_region_name = null;
            if (!empty($model->region_id) || PolicyOsgo::CALC_TYPE_SECOND) {
                foreach ($region_list_info as $_key => $region) {
                    if (in_array($car_number_prefix, explode(',', $region->car_number_prefixes))) {
                        $_use_territory_id_by_car_number = $region->territory_id;
                        $_region_id = $region->ins_id;
                        if (!empty($model->region_id) && PolicyOsgo::CALC_TYPE_SECOND) {
                            $model->region_id = $region->territory_id; /*Setting region id by car number*/
                        }
                        $_region_name = $region->shortName;
                        $_district_id = !empty($region->handbookFondRegion->ins_id) ? $region->handbookFondRegion->ins_id : null;
                        break;
                    }
                }
            }

            $data = $handBookService->sendRequestIns();
            if (!empty($data) && is_array($data) && empty($data['ERROR'])) {
                $modelOsgo = empty($model) ? new PolicyOsgo() : $model;
                if (!empty($model->vehicle_type_id) && !empty($data['VEHICLE_TYPE_ID']) && PolicyOsgo::CALC_TYPE_SECOND) {
                    $modelOsgo->vehicle_type_id = $data['VEHICLE_TYPE_ID'];
                }

                $data['PINFL'] = (!empty($data['PINFL']) && strlen($data['PINFL']) > 10) ? $data['PINFL'] : null;
                $response = $data;
                $response['VEHICLE_TYPE_NAME'] = $modelOsgo->getVehicleTypesListOsgop($data['VEHICLE_TYPE_ID']);
                $response['VEHICLE_TERRITORY_ID'] = $_use_territory_id_by_car_number;
                $response['REGION_NAME'] = $_region_name;
                $response['PASSPORT_SERIES'] = null;
                $response['PASSPORT_NUMBER'] = null;
                $response['PASSPORT_ISSUED_BY'] = null;
                $response['PASSPORT_ISSUE_DATE'] = null;
                $response['BIRTHDAY'] = null;
                $response['ADDRESS'] = null;
                $didox_tin = null;
                if (!empty($data['PINFL'])) {
                    $didox_tin = trim($data['PINFL']);
                    $response['BIRTHDAY'] = _getBirthdayFromPinfl(trim($data['PINFL']));
                } elseif (!empty($data['INN'])) {
                    $didox_tin = trim($data['INN']);
                }
                if (!empty($didox_tin)) {
                    $didox_data = self::_getDidoxTinData($didox_tin);
                    if (!empty($didox_data['address'])) {
                        $response['ADDRESS'] = trim(mb_strtoupper($didox_data['address']));
                    }
                    if (!empty($didox_data['oked'])) {
                        $response['OKED'] = trim(mb_strtoupper($didox_data['oked']));
                    }
                    if ((!is_null($data['FY']) && $data['FY'] == 0) && !empty($didox_data['passSeries']) && !empty($didox_data['passNumber'])) {
                        $response['PASSPORT_SERIES'] = trim(mb_strtoupper($didox_data['passSeries']));
                        $response['PASSPORT_NUMBER'] = trim(mb_strtoupper($didox_data['passNumber']));
                        $response['PASSPORT_ISSUED_BY'] = trim(mb_strtoupper($didox_data['passOrg']));
                        $response['PASSPORT_ISSUE_DATE'] = trim(mb_strtoupper($didox_data['passIssueDate']));
                        $response['ADDRESS'] = trim(mb_strtoupper($didox_data['address']));
                    }
                }
                if (!empty($response['PINFL']) && !empty($response['PASSPORT_SERIES']) && !empty($response['PASSPORT_NUMBER'])) {
                    $items_pinfl = [
                        'pinfl' => !empty($response['PINFL']) ? trim($response['PINFL']) : '',
                        'pass_series' => !empty($response['PASSPORT_SERIES']) ? trim($response['PASSPORT_SERIES']) : '',
                        'pass_number' => !empty($response['PASSPORT_NUMBER']) ? trim($response['PASSPORT_NUMBER']) : '',
                    ];
                    $pinfl_data = self::_getPassPersonalIDData($items_pinfl);
                    if (!empty($pinfl_data['LAST_NAME_LATIN']) && !empty($pinfl_data['FIRST_NAME_LATIN'])) {
                        $response['REGION_ID'] = !empty($pinfl_data['OBLAST']) ? $pinfl_data['OBLAST'] : $_region_id;
                        $response['DISTRICT_ID'] = !empty($pinfl_data['RAYON']) ? $pinfl_data['RAYON'] : $_district_id;
                        $response['BIRTHDAY'] = !empty($pinfl_data['BIRTH_DATE']) ? $pinfl_data['BIRTH_DATE'] : $response['BIRTHDAY'];
                        $response['ISPENSIONER'] = !is_null($pinfl_data['ISPENSIONER']) ? $pinfl_data['ISPENSIONER'] : PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER;
                        $items_discount = [
                            'pinfl' => !empty($response['PINFL']) ? trim($response['PINFL']) : '',
                            'govNumber' => !empty($items['vehicle_gov_number']) ? $items['vehicle_gov_number'] : '',
                        ];
                        if ($response['ISPENSIONER'] != self::DEFAULT_OWNER_IS_PENSIONER) {
                            $discount_data = self::_getProvidedDiscountsData($items_discount);
                            if (!empty($discount_data['POLICY']) && !empty($discount_data['GOVNUMBER'])) {
                                $response['ISPENSIONER'] = PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER;
                                $response['ERROR_MESSAGE'] = Yii::t('policy', 'Sizda siylov mavjud, lekin foydalana olmaysiz! Sababi {policy} raqamli polisni {car_number} avtomoshina uchun ishlatgansiz', [
                                    'policy' => $discount_data['POLICY'],
                                    'car_number' => $discount_data['GOVNUMBER'],
                                ]);
                            }
                        }
                    } else {
                        $response['ERROR'] = $pinfl_data['ERROR'];
                        $response['ERROR_MESSAGE'] = $pinfl_data['ERROR_MESSAGE'];
                    }
                }
            } else {
                $response = $data;
            }
        }

        if (!empty($item)) {
            return !empty($response[$item]) ? $response[$item] : $item;
        }
        return $response;
    }

    /**
     * Status Name
     * @return string
     */
    public function getPeriodIns()
    {
        $array = [
            self::PERIOD_3 => self::PERIOD_INS_3,
            self::PERIOD_6 => self::PERIOD_INS_6,
            self::PERIOD_12 => self::PERIOD_INS_12,
        ];

        return isset($array[$this->period]) ? $array[$this->period] : $this->period;
    }

    /**
     * Status Name
     * @return string
     */
    public function getPeriodName()
    {
        if ($this->company_id == Company::COMPANY_KAFOLAT) {
            $array = [
                self::PERIOD_3 => '<span class="">' . $this->getPeriodArrayKafolat(self::PERIOD_3) . '</span>',
                self::PERIOD_6 => '<span class="">' . $this->getPeriodArrayKafolat(self::PERIOD_6) . '</span>',
                self::PERIOD_9 => '<span class="">' . $this->getPeriodArrayKafolat(self::PERIOD_9) . '</span>',
                self::PERIOD_12 => '<span class="">' . $this->getPeriodArrayKafolat(self::PERIOD_12) . '</span>',
            ];
        } else {
            $array = [
                self::PERIOD_3 => '<span class="">' . self::getPeriodArray(self::PERIOD_3) . '</span>',
                self::PERIOD_6 => '<span class="">' . self::getPeriodArray(self::PERIOD_6) . '</span>',
                self::PERIOD_12 => '<span class="">' . self::getPeriodArray(self::PERIOD_12) . '</span>',
            ];
        }

        return isset($array[$this->period]) ? $array[$this->period] : $this->period;
    }


    const VEHICLE_OWNER_TYPE_LBG_SP = 1;
    const VEHICLE_OWNER_TYPE_FOREIGN = 2;
    const VEHICLE_OWNER_TYPE_SPECIAL = 3;

    /**
     * @param $type
     * @return array|mixed
     */
    public static function getVehicleOwnerTypeList($type = null)
    {
        $data = [
            self::VEHICLE_OWNER_TYPE_SPECIAL => Yii::t('policy', "Maxsus texnika"),
            //            self::VEHICLE_OWNER_TYPE_LBG_SP => Yii::t('policy', "СП, ЛБП, ИП ёки посольство"),
//            self::VEHICLE_OWNER_TYPE_FOREIGN => Yii::t('policy', "Chet el transporti"),
        ];

        if (!empty($type)) {
            return !empty($data[$type]) ? $data[$type] : $type;
        }

        return $data;
    }

    /**
     * @param $type
     * @return array|int|mixed
     */
    public function getVehicleOwnerTypeName($type = null)
    {
        $data = [
            self::VEHICLE_OWNER_TYPE_SPECIAL => Yii::t('policy', "Maxsus texnika"),
            self::VEHICLE_OWNER_TYPE_LBG_SP => Yii::t('policy', "СП, ЛБП, ИП ёки посольство"),
            self::VEHICLE_OWNER_TYPE_FOREIGN => Yii::t('policy', "чет эл ёки мудофа"),
        ];

        if (!empty($this->vehicle_owner_type)) {
            return !empty($data[$this->vehicle_owner_type]) ? $data[$this->vehicle_owner_type] : $this->vehicle_owner_type;
        }

        return $data;
    }

    /**
     * @return int
     * @throws BadRequestHttpException
     */
    public static function checkOrders()
    {
        $policyOsgos = PolicyOsgo::find()
            ->where(['IS NOT', 'policy_number', null])
            ->andWhere(['IS NOT', 'policy_series', null])
            ->andWhere(['IS NOT', 'created_by', null])
            ->andWhere(['status' => PolicyOsgo::STATUS_GIVEN])
            ->andWhere([
                'EXISTS',
                PolicyOrder::find()
                    ->where('policy_order.revision_id = policy_osgo.id')
                    ->andWhere(['policy_order.revision_model' => 'PolicyOsgo'])
                    ->andWhere(['IS', 'policy_order.user_id', null])
            ])
            ->orderBy(['id' => SORT_ASC])
            ->limit(100)
            ->all();
        $countrer = 0;
        if (!empty($policyOsgos)) {
            /* @var PolicyOsgo $osgo */
            foreach ($policyOsgos as $osgo) {
                if ($osgo->savePolicyOrder(true)) {
                    $countrer++;
                }
            }
        }
        return $countrer;
    }


    /**
     * @param $params
     * @return array
     * @throws BadRequestHttpException
     */
    public static function loadValuesFromApi($params)
    {
        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        $data = [];

        $data['company_id'] = Company::COMPANY_KS;
        $data['owner_is_applicant'] = self::DEFAULT_OWNER_IS_APPLICANT;
        $data['driver_limit_id'] = $params['driver_limit'] ?? null;
        $data['app_phone'] = $params['owner_phone'] ?? null;
        $data['period_id'] = PolicyOsgo::PERIOD_12_MONTH;
        $data['start_date'] = date('d.m.Y');
        $data['opl_type'] = $params['opl_type'] ?? null;
        $data['discount_id'] = self::DISCOUNT_TYPE_NO;

        if (!empty($params['texpsery']) && !empty($params['texpnumber']) && !empty($params['renumber'])) {

            $items = [
                'tech_pass_series' => mb_strtoupper($params['texpsery']),
                'tech_pass_number' => mb_strtoupper($params['texpnumber']),
                'vehicle_gov_number' => mb_strtoupper($params['renumber']),
            ];

            $out = Provider::_getTechPassData($items, null, self::MODEL_CAR_VALIDATE);
            if (!empty($out) && is_array($out) && empty($out['ERROR'])) {

                $session_osgo_vehicle = [
                    'region_id' => !empty($out['USE_TERRITORY']) ? $out['USE_TERRITORY'] : null,
                    'owner_orgname' => !empty($out['ORGNAME']) ? $out['ORGNAME'] : null,
                    'owner_first_name' => !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null,
                    'owner_last_name' => !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null,
                    'owner_middle_name' => !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null,
                    'owner_pass_issued_by' => !empty($out['PASSPORT_ISSUED_BY']) ? $out['PASSPORT_ISSUED_BY'] : null,
                    'owner_pass_issue_date' => !empty($out['PASSPORT_ISSUED_DATE']) ? date('Y-m-d', strtotime($out['PASSPORT_ISSUED_DATE'])) : null,
                    'owner_pinfl' => !empty($out['PINFL']) ? $out['PINFL'] : null,
                    'owner_inn' => !empty($out['INN']) ? $out['INN'] : null,
                    'owner_fy' => !is_null($out['FY']) ? $out['FY'] : null,
                    'owner_is_pensioner' => !empty($out['ISPENSIONER']) ? $out['ISPENSIONER'] : PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER,
                    'tech_pass_issue_date' => !empty($out['TECH_PASSPORT_ISSUE_DATE']) ? date('Y-m-d', strtotime($out['TECH_PASSPORT_ISSUE_DATE'])) : null,
                    'vehicle_gov_number' => !empty($items['vehicle_gov_number']) ? $items['vehicle_gov_number'] : null,
                    'tech_pass_series' => !empty($items['tech_pass_series']) ? $items['tech_pass_series'] : null,
                    'tech_pass_number' => !empty($items['tech_pass_number']) ? $items['tech_pass_number'] : null,
                    'vehicle_model_name' => !empty($out['MODEL_NAME']) ? $out['MODEL_NAME'] : null,
                    'vehicle_marka_id' => !empty($out['MARKA_ID']) ? $out['MARKA_ID'] : null,
                    'vehicle_model_id' => !empty($out['MODEL_ID']) ? $out['MODEL_ID'] : null,
                    'vehicle_type_id' => !empty($out['VEHICLE_TYPE_ID']) ? $out['VEHICLE_TYPE_ID'] : null,
                    'vehicle_issue_year' => !empty($out['ISSUE_YEAR']) ? $out['ISSUE_YEAR'] : null,
                    'vehicle_body_number' => !empty($out['BODY_NUMBER']) ? $out['BODY_NUMBER'] : null,
                    'vehicle_engine_number' => !empty($out['ENGINE_NUMBER']) ? $out['ENGINE_NUMBER'] : null,
                ];
                if (!empty($data['BIRTHDAY'])) {
                    $session_osgo_vehicle['owner_birthday'] = $data['BIRTHDAY'];
                } elseif (!empty($data['PINFL'])) {
                    $session_osgo_vehicle['owner_birthday'] = _getBirthdayFromPinfl($data['PINFL']);
                }
                if (!empty($data['PASSPORT_SERIES'])) {
                    $session_osgo_vehicle['owner_pass_sery'] = $data['PASSPORT_SERIES'];
                }
                if (!empty($data['PASSPORT_NUMBER'])) {
                    $session_osgo_vehicle['owner_pass_num'] = $data['PASSPORT_NUMBER'];
                }
                if (!empty($data['USE_TERRITORY'])) {
                    $session_osgo_vehicle['owner_region'] = $data['USE_TERRITORY'];
                }
                if (!empty($data['DISTRICT_ID'])) {
                    $session_osgo_vehicle['owner_district'] = $data['DISTRICT_ID'];
                }
                $data = array_merge($data, $session_osgo_vehicle);
            } else {
                $message = !empty($out['ERROR_MESSAGE']) ? stringShorter($out['ERROR_MESSAGE']) : Yii::t('frontend', 'Проверьте еще раз');
                if ($out['ERROR'] == 404) {
                    $data['error'] = $out['ERROR'];
                    $data['error_message'] = $message;
                }
            }
        }

        if (!empty($params['owner_birthdate']) && !empty($params['owner_pasp_sery']) && !empty($params['owner_pasp_num'])) {

            $items = [
                'birthday' => $params['owner_birthdate'],
                'pass_series' => mb_strtoupper($params['owner_pasp_sery']),
                'pass_number' => mb_strtoupper($params['owner_pasp_num']),
                'driver_id' => null,
            ];
            $out = Provider::_getPassBirthdayData($items);

            if (!empty($out) && is_array($out) && empty($out['ERROR'])) {

                if (isset($out['ISPENSIONER'])) {
                    $data['owner_is_pensioner'] = $out['ISPENSIONER'];
                }
                if (!empty($out['BIRTH_DATE'])) {
                    $data['owner_birthday'] = $out['BIRTH_DATE'];
                } elseif (!empty($out['PINFL'])) {
                    $data['owner_birthday'] = _getBirthdayFromPinfl($out['PINFL']);
                }
                if (!empty($out['FIRST_NAME_LATIN'])) {
                    $data['owner_first_name'] = $out['FIRST_NAME_LATIN'];
                }
                if (!empty($out['LAST_NAME_LATIN'])) {
                    $data['owner_last_name'] = $out['LAST_NAME_LATIN'];
                }
                if (!empty($out['MIDDLE_NAME_LATIN'])) {
                    $data['owner_middle_name'] = $out['MIDDLE_NAME_LATIN'];
                }
                if (!empty($out['PASSPORT_SERIES'])) {
                    $data['owner_pass_sery'] = $out['PASSPORT_SERIES'];
                } else {
                    $data['owner_pass_sery'] = mb_strtoupper($params['owner_pasp_sery']);
                }
                if (!empty($out['PASSPORT_NUMBER'])) {
                    $data['owner_pass_num'] = $out['PASSPORT_NUMBER'];
                } else {
                    $data['owner_pass_num'] = mb_strtoupper($params['owner_pasp_num']);
                }
                if (!empty($out['PASSPORT_ISSUED_BY'])) {
                    $data['owner_pass_issued_by'] = $out['PASSPORT_ISSUED_BY'];
                }
                if (!empty($out['PASSPORT_ISSUE_DATE'])) {
                    $data['owner_pass_issue_date'] = $out['PASSPORT_ISSUE_DATE'];
                }
                if (!empty($out['OBLAST'])) {
                    $data['owner_region'] = $out['OBLAST'];
                }
                if (!empty($out['RAYON'])) {
                    $data['owner_district'] = $out['RAYON'];
                }
            } elseif (!empty($out['ERROR'])) {
                $message = !empty($out['ERROR_MESSAGE']) ? stringShorter($out['ERROR_MESSAGE']) : Yii::t('frontend', 'Проверьте еще раз');
                $data['error'] = $out['ERROR'];
                $data['error_message'] = $message;
            }
        }

        if (!empty($params['drivers'])) {
            foreach ($params['drivers'] as $driver_id => $driver) {
                if (!empty($driver['datebirth']) && !empty($driver['paspsery']) && !empty($driver['paspnumber'])) {
                    $items = [
                        'birthday' => $driver['datebirth'],
                        'pass_series' => mb_strtoupper($driver['paspsery']),
                        'pass_number' => mb_strtoupper($driver['paspnumber']),
                        'driver_id' => $driver_id,
                    ];
                    //                    debuggerTelegram("Webpolis: v1 test osago birthday",$items,[]);
                    $out = Provider::_getPassBirthdayData($items);

                    if (!empty($out) && is_array($out) && empty($out['ERROR']) && !is_null($items['driver_id'])) {
                        $data['drivers'][$items['driver_id']] = [
                            'first_name' => !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null,
                            'last_name' => !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null,
                            'middle_name' => !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null,
                            'birthday' => !empty($items['birthday']) ? date('Y-m-d', strtotime($items['birthday'])) : null,
                            'pass_sery' => !empty($items['pass_series']) ? $items['pass_series'] : null,
                            'pass_num' => !empty($items['pass_number']) ? $items['pass_number'] : null,
                            'relationship_id' => !empty($driver['relative']) ? $driver['relative'] : null,
                        ];
                        if (!empty($out['PINFL'])) {
                            $data['drivers'][$items['driver_id']]['pinfl'] = $out['PINFL'];
                        }
                        if (!empty($out['LICENSE_SERIA'])) {
                            $data['drivers'][$items['driver_id']]['license_series'] = $out['LICENSE_SERIA'];
                        }
                        if (!empty($out['LICENSE_NUMBER'])) {
                            $data['drivers'][$items['driver_id']]['license_number'] = $out['LICENSE_NUMBER'];
                        }
                        if (!empty($out['ISSUE_DATE'])) {
                            $data['drivers'][$items['driver_id']]['license_issue_date'] = date('Y-m-d', strtotime($out['ISSUE_DATE']));
                        }
                    } elseif (!empty($out['ERROR'])) {
                        $message = !empty($out['ERROR_MESSAGE']) ? stringShorter($out['ERROR_MESSAGE']) : Yii::t('frontend', 'Проверьте еще раз');
                        $data['error'] = $out['ERROR'];
                        $data['error_message'] = $message;
                    }
                }
            }
        }
        return $data;
    }

    public static function loadValuesApi($params)
    {
        return [
            'company_id' => Company::COMPANY_KS,
            'tech_pass_series' => $params['texpsery'] ?? null,
            'tech_pass_number' => $params['texpnumber'] ?? null,
            'vehicle_gov_number' => $params['renumber'] ?? null,
            'policy_series' => $params['policy_seria'] ?? null,
            'policy_number' => $params['policy_number'] ?? null,
            'vehicle_marka_id' => $params['marka'] ?? null,
            'vehicle_model_id' => $params['model'] ?? null,
            'vehicle_model_name' => $params['vmodel'] ?? null,
            'vehicle_type_id' => $params['type'] ?? null,
            'tech_pass_issue_date' => !empty($params['texpdate']) ? date('Y-m-d', strtotime($params['texpdate'])) : null,
            'vehicle_issue_year' => $params['year'] ?? null,
            'vehicle_body_number' => $params['kuzov'] ?? null,
            'vehicle_engine_number' => $params['dvigatel'] ?? null,
            'region_id' => $params['use_territory'] ?? null,
            'owner_fy' => $params['owner_fy'] ?? null,
            'owner_pinfl' => $params['owner_pinfl'] ?? null,
            'owner_birthday' => !empty($params['owner_birthdate']) ? date('Y-m-d', strtotime($params['owner_birthdate'])) : null,
            'owner_pass_sery' => !empty($params['owner_pasp_sery']) ? mb_strtoupper($params['owner_pasp_sery']) : null,
            'owner_pass_num' => $params['owner_pasp_num'] ?? null,
            'owner_last_name' => !empty($params['owner_surname']) ? mb_strtoupper($params['owner_surname']) : null,
            'owner_first_name' => !empty($params['owner_name']) ? mb_strtoupper($params['owner_name']) : null,
            'owner_middle_name' => !empty($params['owner_patronym']) ? mb_strtoupper($params['owner_patronym']) : null,
            'owner_region' => $params['owner_oblast'] ?? null,
            'owner_is_driver' => $params['owner_isdriver'] ?? null,
            'owner_district' => $params['owner_rayon'] ?? null,
            'owner_is_pensioner' => $params['has_benefit'] ?? self::DISCOUNT_TYPE_NO,
            'owner_inn' => $params['owner_inn'] ?? null,
            'owner_orgname' => !empty($params['owner_orgname']) ? mb_strtoupper($params['owner_orgname']) : null,
            'owner_is_applicant' => !empty($params['applicant_isowner']) ? 1 : 0,
            'app_pinfl' => $params['appl_pinfl'] ?? null,
            'app_birthday' => !empty($params['appl_birthdate']) ? date('Y-m-d', strtotime($params['appl_birthdate'])) : null,
            'app_pass_sery' => !empty($params['appl_pasp_sery']) ? mb_strtoupper($params['appl_pasp_sery']) : null,
            'app_pass_num' => $params['appl_pasp_num'] ?? null,
            'app_last_name' => !empty($params['appl_surname']) ? mb_strtoupper($params['appl_surname']) : null,
            'app_first_name' => !empty($params['appl_name']) ? mb_strtoupper($params['appl_name']) : null,
            'app_middle_name' => !empty($params['appl_patronym']) ? mb_strtoupper($params['appl_patronym']) : null,
            'app_region' => $params['appl_oblast'] ?? null,
            'app_district' => $params['appl_rayon'] ?? null,
            'driver_limit_id' => $params['driver_limit'] ?? null,
            'app_phone' => $params['owner_phone'] ?? null,
            'period_id' => PolicyOsgo::PERIOD_12_MONTH,
            'start_date' => !empty($params['contract_begin']) ? date('d.m.Y', strtotime($params['contract_begin'])) : null,
            'opl_type' => $params['opl_type'] ?? null,
            'discount_id' => self::DISCOUNT_TYPE_NO,
        ];
    }


    public static function loadValuesApiV2($params)
    {
        return [
            'company_id' => $params['company_id'] ?? null,
            'tech_pass_series' => $params['texpsery'] ?? null,
            'tech_pass_number' => $params['texpnumber'] ?? null,
            'policy_series' => $params['policy_seria'] ?? null,
            'policy_number' => $params['policy_number'] ?? null,
            'vehicle_marka_id' => $params['marka'] ?? null,
            'vehicle_model_id' => $params['model'] ?? null,
            'vehicle_model_name' => $params['vmodel'] ?? null,
            'vehicle_gov_number' => $params['renumber'] ?? null,
            'vehicle_type_id' => $params['type'] ?? null,
            'tech_pass_issue_date' => !empty($params['texpdate']) ? date('Y-m-d', strtotime($params['texpdate'])) : null,
            'vehicle_issue_year' => $params['year'] ?? null,
            'vehicle_body_number' => $params['kuzov'] ?? null,
            'vehicle_engine_number' => $params['dvigatel'] ?? null,
            'region_id' => $params['use_territory'] ?? null,
            'owner_fy' => $params['owner_fy'] ?? null,
            'owner_pinfl' => $params['owner_pinfl'] ?? null,
            'owner_birthday' => !empty($params['owner_birthdate']) ? date('Y-m-d', strtotime($params['owner_birthdate'])) : null,
            'owner_pass_sery' => !empty($params['owner_pasp_sery']) ? mb_strtoupper($params['owner_pasp_sery']) : null,
            'owner_pass_num' => $params['owner_pasp_num'] ?? null,
            'owner_last_name' => !empty($params['owner_surname']) ? mb_strtoupper($params['owner_surname']) : null,
            'owner_first_name' => !empty($params['owner_name']) ? mb_strtoupper($params['owner_name']) : null,
            'owner_middle_name' => !empty($params['owner_patronym']) ? mb_strtoupper($params['owner_patronym']) : null,
            'owner_region' => $params['owner_oblast'] ?? null,
            'owner_district' => $params['owner_rayon'] ?? null,
            'owner_is_driver' => $params['owner_isdriver'] ?? null,
            'owner_is_pensioner' => $params['has_benefit'] ?? null,
            'owner_inn' => $params['owner_inn'] ?? null,
            'owner_orgname' => !empty($params['owner_orgname']) ? mb_strtoupper($params['owner_orgname']) : null,
            'owner_is_applicant' => !empty($params['applicant_isowner']) ? 1 : 0,
            'app_pinfl' => (!empty($params['appl_pinfl'])) ? $params['appl_pinfl'] : $params['owner_pinfl'],
            'app_birthday' => !empty($params['appl_birthdate']) ? date('Y-m-d', strtotime($params['appl_birthdate'])) : date('Y-m-d', strtotime($params['owner_birthdate'])),
            'app_pass_sery' => !empty($params['appl_pasp_sery']) ? mb_strtoupper($params['appl_pasp_sery']) : mb_strtoupper($params['owner_pasp_sery']),
            'app_pass_num' => !empty($params['appl_pasp_num']) ? mb_strtoupper($params['appl_pasp_num']) : mb_strtoupper($params['owner_pasp_num']),
            'app_last_name' => !empty($params['appl_surname']) ? mb_strtoupper($params['appl_surname']) : mb_strtoupper($params['owner_surname']),
            'app_first_name' => !empty($params['appl_name']) ? mb_strtoupper($params['appl_name']) : mb_strtoupper($params['owner_name']),
            'app_middle_name' => !empty($params['appl_patronym']) ? mb_strtoupper($params['appl_patronym']) : mb_strtoupper($params['owner_patronym']),
            'app_region' => !empty($params['appl_oblast']) ? mb_strtoupper($params['appl_oblast']) : mb_strtoupper($params['owner_oblast']),
            'app_district' => !empty($params['appl_rayon']) ? mb_strtoupper($params['appl_rayon']) : mb_strtoupper($params['owner_rayon']),
            'driver_limit_id' => $params['driver_limit'] ?? self::DRIVER_UNLIMITED,
            'period_id' => $params['period_id'] ?? self::PERIOD_12_MONTH,
            'app_phone' => $params['owner_phone'] ?? null,
            'start_date' => !empty($params['contract_begin']) ? date('d.m.Y', strtotime($params['contract_begin'])) : null,
            'opl_type' => $params['opl_type'] ?? null,
            'discount_id' => $params['discount'] ?? self::DEFAULT_DISCOUNT,
        ];
    }


    public static function loadValuesShortApi(array $params): array
    {
        $details      = $params['details']      ?? [];
        $tech         = $params['techPassport'] ?? [];
        $ownerPerson  = $params['owner']['person'] ?? [];
        $applicant    = $params['applicant']    ?? [];

        // Applicant, agar ma'lumot kelsa, yoki owner ma'lumotlaridan olinadi
        $appBirthday  = !empty($applicant['birthdate'])   ? $applicant['birthdate']   : ($ownerPerson['birthdate']   ?? null);
        $appPassSery  = !empty($applicant['pass_seria'])  ? $applicant['pass_seria']  : ($ownerPerson['pass_seria']  ?? null);
        $appPassNum   = !empty($applicant['pass_number']) ? $applicant['pass_number'] : ($ownerPerson['pass_number'] ?? null);

        // Haydovchilar soni: number_drivers_id → driver_limit_id
        // Agar null yoki kelmaganda DRIVER_UNLIMITED
        $driverLimitId = isset($details['number_drivers_id'])
            ? (int)$details['number_drivers_id']
            : self::DRIVER_UNLIMITED;

        // start_date: d.m.Y yoki Y-m-d formatlarni qabul qiladi
        $rawStartDate = $details['start_date'] ?? null;
        $startDate    = null;
        if (!empty($rawStartDate)) {
            $ts        = strtotime($rawStartDate);
            $startDate = ($ts !== false) ? date('Y-m-d', $ts) : null;
        }

        return [
            // Kompaniya
            'company_id'         => $details['company_id'] ?? null,

            // Mashina
            'vehicle_gov_number' => !empty($tech['govNumber'])   ? mb_strtoupper($tech['govNumber'])   : null,
            'tech_pass_series'   => !empty($tech['tech_sery'])   ? mb_strtoupper($tech['tech_sery'])   : null,
            'tech_pass_number'   => $tech['tech_number']         ?? null,

            // Egasi (owner) — faqat passport ma'lumotlari
            'owner_birthday'     => !empty($ownerPerson['birthdate'])
                ? date('Y-m-d', strtotime($ownerPerson['birthdate']))
                : null,
            'owner_pass_sery'    => !empty($ownerPerson['pass_seria'])
                ? mb_strtoupper($ownerPerson['pass_seria'])
                : null,
            'owner_pass_num'     => $ownerPerson['pass_number'] ?? null,

            // owner_first/last/middle_name - provayderdan keladi, shuning uchun null
            'owner_first_name'   => null,
            'owner_last_name'    => null,
            'owner_middle_name'  => null,
            'owner_pinfl'        => null,
            'owner_fy'           => self::LEGAL_TYPE_FIZ, // default: jismoniy shaxs
            'owner_region'       => null,
            'owner_district'     => null,
            'owner_is_pensioner' => self::DISCOUNT_TYPE_NO,

            // is_applicant - applicant owner bilan bir xilmi?
            'owner_is_applicant' => (
                $appPassSery  === ($ownerPerson['pass_seria']  ?? null) &&
                $appPassNum   === ($ownerPerson['pass_number'] ?? null)
            ) ? 1 : 0,

            // Ariza beruvchi (applicant)
            'app_birthday'       => !empty($appBirthday)
                ? date('Y-m-d', strtotime($appBirthday))
                : null,
            'app_pass_sery'      => !empty($appPassSery) ? mb_strtoupper($appPassSery) : null,
            'app_pass_num'       => $appPassNum,
            'app_first_name'     => null,
            'app_last_name'      => null,
            'app_middle_name'    => null,
            'app_pinfl'          => null,
            'app_region'         => null,
            'app_district'       => null,
            'app_phone'          => !empty($details['phone_number'])
                ? clear_phone_full($details['phone_number'])
                : null,

            // Polisning asosiy ma'lumotlari
            'start_date'         => $startDate,
            'period_id'          => $details['period_id']  ?? self::PERIOD_12_MONTH,
            'driver_limit_id'    => $driverLimitId,
            'amount_uzs'         => $details['amount_uzs'] ?? null,
            'discount_id'        => self::DEFAULT_DISCOUNT,

            // Mashina identifikatori sahifalardan avtomatik keladi — null
            'vehicle_marka_id'   => null,
            'vehicle_model_id'   => null,
            'vehicle_model_name' => null,
            'vehicle_type_id'    => null,
            'vehicle_issue_year' => null,
            'region_id'          => null,
        ];
    }


    /**
     * Short API uchun: driver modellarini saqlash va saveInsAnketa() ga yuborish.
     *
     * @param PolicyOsgoDriver[] $driverModels  — tayyor, load qilingan driver modellari
     * @param array              $params         — original so'rov (log uchun)
     * @return array { success: bool, error_message?: mixed, error_code?: string }
     * @throws \yii\db\Exception
     */
    public function _saveForApiShort(array $driverModels = [], array $params = []): array
    {
        $transaction = Yii::$app->db->beginTransaction();

        // 1. Vaqt va narxni hisoblash
        $this->setEndDate();

        // 2. Validate PolicyOsgo
        if (!$this->validate()) {
            debuggerTelegram(
                'short osago create validate error',
                $this->attributes,
                $this->errors
            );
            return [
                'success'       => false,
                'error_message' => $this->errors,
                'error_code'    => 'osgo',
            ];
        }

        // 3. start_date ni Y-m-d ga keltirish
        if (!empty($this->start_date)) {
            $this->start_date = date('Y-m-d', strtotime($this->start_date));
        }

        // 4. PolicyOsgo saqlash
        if (!$this->save(false)) {
            debuggerTelegram(
                'short osago save error',
                $this->attributes,
                $this->errors
            );
            $transaction->rollBack();
            return [
                'success'       => false,
                'error_message' => $this->errors,
                'error_code'    => 'osgo',
            ];
        }

        // 5. Cheklangan polis uchun haydovchi talab qilinadi
        if (empty($driverModels) && $this->driver_limit_id == self::DRIVER_LIMITED) {
            $transaction->rollBack();
            return [
                'success'       => false,
                'error_message' => Yii::t('policy', 'Drivers must be required for limited policy'),
                'error_code'    => 'osgo',
            ];
        }

        // 6. Driver modellarini validate va saqlash
        $flag    = true;
        $errMess = [];
        foreach ($driverModels as $driverModel) {
            /** @var PolicyOsgoDriver $driverModel */
            $driverModel->policy_osgo_id = $this->id;

            if (!$driverModel->validate()) {
                debuggerTelegram(
                    'short osago driver validate error',
                    $driverModel->attributes,
                    $driverModel->errors
                );
                $flag    = false;
                $errMess = $driverModel->errors;
                break;
            }

            if (!$driverModel->save(false)) {
                debuggerTelegram(
                    'short osago driver save error',
                    $driverModel->attributes,
                    $driverModel->errors
                );
                $flag    = false;
                $errMess = $driverModel->errors;
                break;
            }
        }

        if (!$flag) {
            $transaction->rollBack();
            return [
                'success'       => false,
                'error_message' => $errMess,
                'error_code'    => 'driver',
            ];
        }

        // 7. saveInsAnketa — provayderga yuborish
        $this->refresh();
        if ($this->saveInsAnketa()) {
            $transaction->commit();
            return ['success' => true];
        }

        $transaction->rollBack();
        return [
            'success'       => false,
            'error_message' => Yii::t('policy', 'Xatolik yuz berdi, qayta urinib ko\'ring'),
            'error_code'    => 'handbook',
        ];
    }

    /**
     * @throws Exception
     * @throws BadRequestHttpException
     */
    public function _saveForApi(?array $drivers = [], $params = []): array
    {
        $flag = false;
        $transaction = Yii::$app->db->beginTransaction();
        $err_mess = [];
        $this->calculatePremPrice();
        $this->setEndDate();
        if (!$this->validate()) {
            debuggerTelegram("Webpolis: v2 osago create validate section", $this->attributes, $this->errors);
            return [
                'success' => false,
                'error_message' => $this->errors,
                'error_code' => 'osgo',
            ];
        }
        $this->start_date = !empty($this->start_date) ? date('Y-m-d', strtotime($this->start_date)) : null;
        if (!$this->save(false)) {
            debuggerTelegram("Webpolis: v2 osago create save section", $this->attributes, $this->errors);
            $transaction->rollBack();
            return [
                'success' => false,
                'error_message' => $this->errors,
                'error_code' => 'osgo',
            ];
        } else {
            $flag = true;
        }
        if (!empty($drivers)) {
            foreach ($drivers as $driver) {
                $data = new PolicyOsgoDriver(['scenario' => PolicyOsgoDriver::SCENARIO_API]);
                $params = PolicyOsgoDriver::loadValuesApi($driver);
                $data->policy_osgo_id = $this->id;
                if ($data->load($params, '') && $data->save()) {
                    $flag = true;
                } else {
                    debuggerTelegram("Webpolis: v2 osago create driver save section", $driver, $data->errors);
                    $flag = false;
                    $err_mess = $data->errors;
                    break;
                }
            }
        } elseif (empty($drivers) && ($this->driver_limit_id == self::DRIVER_LIMITED)) {
            debuggerTelegram("Webpolis: v2 osago create save section drivers is empty for limited policy", $this->attributes, $this->errors);
            $transaction->rollBack();
            return [
                'success' => false,
                'error_message' => Yii::t('policy', "Drivers must be required for limited policy"),
                'error_code' => 'osgo',
            ];
        }
        if ($flag) {
            $this->refresh();
            //            if ($this->_isEnabledOsgoLimited()) {
            //                $this->generateAccidentForm();
            //                $this->refresh();
            //            }
            if ($this->saveInsAnketa()) {
                $transaction->commit();
                return [
                    'success' => true,
                ];
            } else {
                $transaction->rollBack();
                return [
                    'success' => false,
                    'error_message' => 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг',
                    'error_code' => 'handbook',
                ];
            }
        } else {
            $transaction->rollBack();
            return [
                'success' => false,
                'error_message' => $err_mess,
                'error_code' => 'drivers',
            ];
        }
    }

    /**
     * @param $item
     * @return int|mixed|null
     */
    public function getUseTerritoryIdByGovNum($item = null)
    {
        if ($this->vehicle_owner_type == self::VEHICLE_OWNER_TYPE_FOREIGN) {
            return $this->region_id ? $this->region_id : self::DEFAULT_USE_TERRITORY_REGION;
        }
        if (empty($item)) {
            $item = $this->vehicle_gov_number;
        }
        $car_number_prefix = (!empty($item) && $this->vehicle_owner_type != self::VEHICLE_OWNER_TYPE_FOREIGN) ? _getCarAutoNumberPrefix($item) : 0;
        $region_list_info = HandbookFondRegion::_getAllModelsList();

        $_use_territory_id_by_car_number = null;
        if (PolicyOsgo::CALC_TYPE_SECOND) {
            foreach ($region_list_info as $_key => $region) {
                if (in_array($car_number_prefix, explode(',', $region->car_number_prefixes))) {
                    $_use_territory_id_by_car_number = $region->territory_id;
                    break;
                }
            }
        }

        return $_use_territory_id_by_car_number ?? $this->region_id;
    }

    /**
     * @param $item
     * @return int|mixed|null
     */


    public function getDownloadLink(): ?string
    {
        $policy_number = !empty($this->fullPolicyNumber) ? $this->fullPolicyNumber : '<b>' . Yii::t('policy', 'Polis nomer topilmadi.') . '</b>';
        if (!empty($this->uuid_fond)) {
            return '<a target="_blank" href="' . $this->getDownloadUrl() . '">' . $policy_number . '</a>';
        }
        return null;
    }

    public function getDownloadUrl(): ?string
    {
        if (!empty($this->uuid_fond)) {
            return ($this->updated_at < strtotime('2025-04-01' . ' 00:00:00')) ? 'http://polis.e-osgo.uz/site/export-to-pdf?id=' . $this->uuid_fond : 'https://ersp.e-osgo.uz/site/export-to-pdf?id=' . $this->uuid_fond;
        }
        return null;
    }

    public function getPayLink(): string
    {
        $h = _model_encrypt($this);
        return '/policy/osgo/approve?h=' . $h;
    }

    public static function cancelledPolicyStatusList(): array
    {
        return [
            self::STATUS_DISCONTINUED,
            self::STATUS_CANCELED,
            self::STATUS_BRACKED,
            self::STATUS_NOT_CONFIRMED
        ];
    }

    public static function activePolicyStatus(): array
    {
        return [
            self::STATUS_GIVEN,
            self::STATUS_CONFIRMED,
            self::STATUS_REPLACEMENT
        ];
    }

    public function isActiveSaveButton()
    {
        return $this->owner_pass_sery && $this->owner_pass_num && $this->owner_pinfl;
    }

    public function isPolicyActive(): bool
    {
        if (!empty($this->end_date)) {
            return (strtotime($this->end_date) > time() && $this->status == self::STATUS_GIVEN);
        }
        return false;
    }

    public function isPolicyPeriodActive(): bool
    {
        if (!empty($this->end_date)) {
            return (strtotime($this->end_date) > time());
        }
        return false;
    }

    public function getCarNumberWithoutRegionNumber(): ?string
    {
        if (empty($this->vehicle_gov_number))
            return null;
        $number = mb_substr(str_replace(' ', '', $this->vehicle_gov_number), -6);
        $letters = str_split($number);
        if (!is_numeric($letters[0])) {
            return mb_substr($number, 0, 1) . ' ' . mb_substr($number, 1, 3) . ' ' . mb_substr($number, -2);
        } else {
            return mb_substr($number, 0, 3) . ' ' . mb_substr($number, -3);
        }
    }

    public function getPolicyLeftDay()
    {
        return (!empty($this->end_date) && ($leftDay = strtotime($this->end_date) - time()) > 0) ? round($leftDay / (60 * 60 * 24)) : 0;
    }

    public function getCarRegionPrefix(): string
    {
        return mb_substr(str_replace(' ', '', $this->vehicle_gov_number), 0, 2);
    }

    public function getLinkForPay(): string
    {
        return Url::to(['policy/osgo/pay', 'd' => _data_encrypt($this->id)]);
    }


    public function fields()
    {
        /** @var $policy PolicyOsgo */
        $policy = $this;
        $image = ($policy['company']['logo'] ?? Company::COMPANY_DEFAULT_LOGO);
        $uuid = $policy['id'];
        $hash = _model_encrypt(null, ['id' => $uuid, 'formName' => 'PolicyOsgo']);
        return [
            'id' => function () {
                return $this->id;
            },
            'status' => function () {
                return $this['status'];
            },
            'showHomePage' => function () {
                return !empty($this->is_show_home) ?: false;
            },
            'policy_type' => function () {
                return HandBookIns::TYPE_OSGO;
            },
            'anketa_id' => function () {
                return (string)$this['ins_anketa_id'] ?: '';
            },
            'payment_sum' => function () {
                return (string)$this['amount_uzs'];
            },
            'app_full_name' => function () {
                return (string)$this->appFullName ?: '';
            },
            'insurance_sum' => function () {
                return (string)PolicyOsgo::getCurrentInsuranceSum();
            },
            'policy' => function () {
                return $this['policy_series'] . $this['policy_number'];
            },
            'links' => function () {
                return !empty($this->getDownloadPolicyPdfLocalUrl()) ? $this->getDownloadPolicyPdfLocalUrl(true) : $this->getDownloadUrl();
            },
            'start_date' => function () {
                return date('d.m.Y', strtotime($this['start_date']));
            },
            'end_date' => function () {
                return date('d.m.Y', strtotime($this['end_date']));
            },
            'marka' => function () {
                return $this['vehicle_model_name'] ?: '';
            },
            'gov_number' => function () {
                return $this['vehicle_gov_number'] ?: '';
            },
            'drivers' => function () {
                return !empty($this->policyOsgoDriversApiInfo) ? $this->policyOsgoDriversApiInfo : [];
            },
            'company' => function () use ($image) {
                return [
                    'company_id' => $this['company_id'] ?? 0,
                    'company_name' => (string)$this['company']['name'] ?? $this['company_name'],
                    'company_image' => (string)substr($image, 1),
                ];
            },
            'created_at' => function () {
                return !empty($this['created_at']) ? date('Y-m-d H:i:s', $this['created_at']) : '';
            }
        ];
    }

    public function extraFields()
    {
        return ['company'];
    }
    /**
     * @return array
     */
    public function loadPolicyData()
    {
        /** @var $policy PolicyOsgo */
        $policy = $this;
        $image = ($policy['company']['logo'] ?? Company::COMPANY_DEFAULT_LOGO);
        $uuid = $policy['id'];
        $hash = _model_encrypt(null, ['id' => $uuid, 'formName' => 'PolicyOsgo']);
        return [
            'id' => $uuid,
            'status' => $policy['status'],
            'showHomePage' => (bool)$policy->is_show_home ?: false,
            'policy_type' => HandBookIns::TYPE_OSGO,
            'anketa_id' => (string)$policy['ins_anketa_id'] ?: '',
            'payment_sum' => (string)$policy['amount_uzs'],
            'app_full_name' => (string)$policy->appFullName ?: '',
            'insurance_sum' => (string)PolicyOsgo::getCurrentInsuranceSum(),
            'policy' => $policy['policy_series'] . $policy['policy_number'],
            'company' => [
                'company_id' => $policy['company_id'] ?? 0,
                'company_name' => (string)$policy['company']['name'] ?? $policy['company_name'],
                'company_image' => (string)substr($image, 1),
            ],
            'links' => !empty($policy->getDownloadPolicyPdfLocalUrl()) ? $policy->getDownloadPolicyPdfLocalUrl() : Url::base(true),
            'start_date' => date('d.m.Y', strtotime($policy['start_date'])),
            'end_date' => date('d.m.Y', strtotime($policy['end_date'])),
            'marka' => $policy['vehicle_model_name'] ?: '',
            'gov_number' => $policy['vehicle_gov_number'] ?: '',
            'drivers' => !empty($policy->policyOsgoDriversApiInfo) ? $policy->policyOsgoDriversApiInfo : [],
            'created_at' => !empty($policy['created_at']) ? date('Y-m-d H:i:s', $policy['created_at']) : ''
        ];
    }

    public function getRedirectUrl()
    {
        $returnURL = Url::to(['/policy/check/status', 'h' => _model_encrypt($this)], true);
        return $returnURL;
    }
    public static function getNeoMiniKaskoTariffs()
    {
        // DB-first: serve from cache if populated by nightly cron job
        $dbCount = PolicyMinikaskoTariff::find()->where(['status' => 1])->count();
        if ($dbCount > 0) {
            return PolicyMinikaskoTariff::getAllActive();
        }

        // Fallback: fetch from Neo API and sync to DB
        $company = Company::findOne(Company::COMPANY_NEO);
        if (!$company || empty($company->base_url_api)) {
            return [];
        }

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl($company->base_url_api);
        $handBookService->setMethod(HandBookIns::METHOD_MINIKASKO_GET_TARIFFS);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);

        if (!empty($company->login)) {
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
        }

        $data = $handBookService->sendRequestIns();
        $tariffs = [];
        if (!empty($data) && is_array($data)) {
            $tariffs = $data['tariffs'] ?? ($data['items'] ?? $data);
        }

        // Sync to DB for next requests
        if (!empty($tariffs) && is_array($tariffs)) {
            $weight = 0;
            $apiIds = [];
            foreach ($tariffs as $t) {
                $apiId = (int)($t['id'] ?? 0);
                $apiIds[] = $apiId;

                $model = PolicyMinikaskoTariff::findOne(['api_id' => $apiId]);
                if (!$model) {
                    $model = new PolicyMinikaskoTariff();
                    $model->api_id = $apiId;
                }
                $model->name           = $t['name'] ?? null;
                $model->color          = $t['color'] ?? null;
                $model->price          = (int)($t['price'] ?? 0);
                $model->liability      = (int)($t['liability'] ?? 0);
                $model->description_uz = $t['description_uz'] ?? null;
                $model->description_ru = $t['description_ru'] ?? null;
                $model->description_en = $t['description_en'] ?? null;
                $model->weight         = ++$weight;
                $model->status         = 1;
                $model->save(false);
            }
            // Deactivate items no longer in API
            if (!empty($apiIds)) {
                PolicyMinikaskoTariff::updateAll(['status' => 0], ['not in', 'api_id', $apiIds]);
            }
        }

        return $tariffs;
    }

    public function calculatePremPriceNeoMiniKasko()
    {
        if (!isset($this->tariff_id)) {
            return [
                'supported' => false,
            ];
        }

        $tariffs = self::getNeoMiniKaskoTariffs();
        foreach ($tariffs as $t) {
            if ($t['id'] == $this->tariff_id) {
                return [
                    'prem' => $t['price'],
                    'sum' => $t['liability'],
                    'supported' => true,
                ];
            }
        }

        return [
            'supported' => false,
        ];
    }

    public function saveInsAnketaMinikasko()
    {
        $company = Company::findOne(Company::COMPANY_NEO);
        if (!$company || empty($company->base_url_api)) {
            return false;
        }

        $this->company_id = Company::COMPANY_NEO;

        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl($company->base_url_api);
        $handBookService->setMethod(HandBookIns::METHOD_MINIKASKO_CREATE_POLICY);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setTimeout(HandBookIns::HTTP_CLIENT_TIMEOUT_MAX);

        if (!empty($company->login)) {
            $handBookService->setLogin($company->login);
            $handBookService->setPassword($company->password);
        }

        $payload = [
            'begin_date' => date('d.m.Y', strtotime($this->start_date)),
            'gos_number' => $this->vehicle_gov_number,
            'tech_sery' => $this->tech_pass_series,
            'tech_number' => $this->tech_pass_number,
            'phone_number' => clear_phone_full($this->app_phone),
            'applicant_pass_seria' => $this->app_pass_sery,
            'applicant_pass_number' => $this->app_pass_num,
            'applicant_birthday' => !empty($this->app_birthday) ? date('d.m.Y', strtotime($this->app_birthday)) : "null",
            'program_id' => $this->tariff_id,
            'premium' => (int)$this->amount_uzs,
            'liability' => (int)$this->amount_uzs_otv,
        ];

        $handBookService->setParams($payload);
        $data = $handBookService->sendRequestIns();

        // agar JSON string bo‘lsa — arrayga o‘tkazamiz
        if (!is_array($data)) {
            $decoded = json_decode($data, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $data = $decoded;
            }
        }

        if (!empty($data) && is_array($data) && !empty($data['contract_id'])) {
            $this->ins_anketa_id = (string)$data['contract_id'];
            
            if (!empty($data['order_id'])) {
                $this->ins_policy_id = (string)$data['order_id'];
                $this->pay_link_payme = !empty($data['payme']) ? $data['payme'] : null;
                $this->pay_link_click = !empty($data['click']) ? $data['click'] : null;
                $this->pay_link_uzum = !empty($data['pay_link_uzum']) ? $data['pay_link_uzum'] : null;
                $this->pay_link_paynet = !empty($data['pay_link_paynet']) ? $data['pay_link_paynet'] : null;
            }

            $this->ins_log = json_encode($data);
            return $this->save(false);
        }

        if (!empty($data)) {
            $this->ins_log = is_array($data) ? json_encode($data) : (string)$data;
            $this->save(false);
        }

        return false;
    }
}
