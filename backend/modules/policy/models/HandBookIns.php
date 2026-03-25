<?php
namespace backend\modules\policy\models;

use common\models\Settings;
use Yii;
use yii\base\Model;
use yii\helpers\BaseUrl;
use yii\helpers\Url;
use yii\httpclient\Client;

/**
 * Password reset form
 *
 * @property string $policy_series
 * @property string $policy_number
 *
 */
class HandBookIns extends Model
{
    const SENDER_PINFL = "30101995750028";
    const API_ON_MAINTENANCE = false;
    const APP_VERSION = '0.0.1';
    const APP_VERSION_ANDROID = '1.0.0';
    const APP_VERSION_IOS = '1.0.0';
    const APP_VERSION_UPDATED = false;
    const APP_VERSION_UPDATE_REQUIRED = false;

    const TYPE_OSGO = 201;
    const TYPE_TRAVEL = 202;
    const TYPE_KASKO = 203;

    const TRAVEL_DEFAULT_PURPOSE = 0;
    const TRAVEL_DEFAULT_PROGRAM = 1;

    const SIGNIFICANCE = 1000;

    const HTTP_CLIENT_TIMEOUT_MAX = 30;
    const HTTP_CLIENT_TIMEOUT = 10;
    const METHOD_REQUEST_GET = 'GET';
    const METHOD_REQUEST_POST = 'POST';
    // ACCIDENT METHODS
    const METHOD_GET_ACCIDENT_SPORT_PROGRAM = 'product/accident/reference/sport-program';
    const METHOD_GET_ACCIDENT_SPORT_LIST = 'product/accident/reference/sport-list';
    const METHOD_GET_ACCIDENT_SPORT_RATE = 'product/accident/reference/sport-rate';

    // OSGOP METHODS
    const METHOD_OSGOP_GET_VEHICLE_TYPES = 'product/osgop/vehicle-types';
    const METHOD_OSGOP_POST_CALC_PREM = 'product/osgop/calculate';
    const METHOD_OSGOP_POST_VEHICLE = 'product/osgop/vehicle';

    const METHOD_OSGOP_POST_CREATE_ANKETA = 'product/osgop/create';

    // OSGOP METHODS
    const METHOD_OSGOR_GET_OKED_LIST = 'product/osgor/oked';
    const METHOD_OSGOR_GET_OKONX_LIST = 'product/osgor/okonx';
    const METHOD_OSGOR_POST_CALC_PREM = 'product/osgor/calculate';
    const METHOD_OSGOR_POST_CALC_PREM_ALSKOM = 'v1/osgor/calculator';
    const METHOD_OSGOP_POST_CALC_PREM_ALSKOM = 'v1/osgop/calculator';

    const METHOD_OSGOR_POST_CREATE_ANKETA = 'product/osgor/create';
    const METHOD_OSGOR_POST_CREATE_ANKETA_ALSKOM = 'v1/osgor/contract/create';
    const METHOD_OSGOP_POST_CREATE_ANKETA_ALSKOM = 'v1/osgop/contract';
    const METHOD_OSGOP_KAFOLAT_POST_CREATE_ANKETA = 'osgop/sale';
    const METHOD_OSGOP_KAFOLAT_POST_CALC_PREM = 'osgop/calc';
    const BASE_URL_KAFOLAT = 'https://online.kafolat.uz/online/ins/website/';


    public $policy_series;
    public $policy_number;

    public $lang = 'ru';

    private $username = null;
    private $password = null;
    private $http_client_timeout = self::HTTP_CLIENT_TIMEOUT;

    private $url = '';

    public $baseUrl = BASE_URL_INS;
    public $bearer_token = null;
    public $method = '';
    public $methodRequest = self::METHOD_REQUEST_GET;
    public $params = null;
    public $headers = null;

    const SOURCE_DEFAULT = 'webpolis';
    const SOURCE_SITE = 'site';
    const SOURCE_API = 'api';
    const SOURCE_APP = 'app_android';
    const SOURCE_APP_IOS = 'app_ios';

    // TRAVEL METHODS
    const METHOD_GET_POLICY_INFO = 'check/polis';
    const METHOD_GET_COUNTRIES = 'online/ins/site/countries';
    const METHOD_GET_TRAVEL_ACTIVITY = 'online/ins/site/travelactivity';
    const METHOD_GET_TRAVEL_PROGRAMS = 'online/ins/site/travelprograms';
    const METHOD_GET_TRAVEL_CALCULATE_INITIAL_PRICE = 'online/ins/site/travel-initial-price';
    const METHOD_GET_TRAVEL_CALCULATE_FULL_PRICE = 'online/ins/site/travel-full-price';

    const METHOD_POST_TRAVEL_SAVE = 'travel/save/create';
    const METHOD_GAS_POST_CREATE_ANKETA = 'product/autogas/create';

    // OSGO METHODS
    const METHOD_OSGO_GET_VEHICLE_TYPES = 'osgo/reference/vehicle-types';
    const METHOD_OSGO_GET_USE_TERRITORY_REGIONS = 'osgo/reference/use-territory-regions';
    const METHOD_OSGO_GET_DISCOUNTS = 'osgo/reference/discounts';
    const METHOD_OSGO_GET_RESIDENT = 'osgo/reference/resident';
    const METHOD_OSGO_GET_RELATIVES = 'osgo/reference/relatives';
    const METHOD_OSGO_GET_REGIONS = 'osgo/reference/regions';
    const METHOD_OSGO_GET_DISTRICTS = 'osgo/reference/districts';

    const METHOD_OSGO_POST_CALC_PREM = 'osgo/provider/calc-prem';
    const METHOD_OSGO_POST_CALC_PREM_KS_V1 = 'osgo/calc-prem';
    const METHOD_OSGO_POST_CALC_PREM_KS_V2 = 'osgo/v2/calc-prem';
    const METHOD_OSGO_POST_VEHICLE = 'osgo/provider/vehicle';
    const METHOD_OSGO_POST_PASSPORT_BIRTH_DATE = 'osgo/provider/passport-birth-date';
    const METHOD_OSGO_POST_PASSPORT_PERSONAL_ID = 'osgo/provider/passport-pinfl';
    const METHOD_OSGO_POST_IS_PENSIONER = 'osgo/provider/is-pensioner';
    const METHOD_OSGO_POST_PROVIDED_DISCOUNTS = 'osgo/provider/provided-discounts';
    const METHOD_OSGO_POST_DRIVER_SUMMARY = 'osgo/provider/driver-summary';
    const METHOD_OSGO_POST_DRIVER_LICENSE = 'osgo/provider/driver-license';

    const METHOD_OSGO_POST_CREATE_ANKETA = 'osgo/create/create';
    const METHOD_OSGO_NEO_POST_CREATE_ANKETA = 'osago-neo/save-policy/v2';
    const METHOD_OSGO_MY_POST_CREATE_ANKETA = 'online/ins/osago/create';
    const METHOD_OSGO_MY_POST_CREATE_ANKETA_2 = 'online/ins/osago/duccreate2';
    const METHOD_OSGO_KAFOLAT_POST_CREATE_ANKETA = 'online/ins/osago2026/duccreate2';
    const METHOD_OSGO_ALSKOM_POST_CREATE_ANKETA = 'v2/rd/osago/save-policy';
    const METHOD_OSGO_SEMURG_POST_CREATE_ANKETA = 'ords/ins/osago/create';
    const METHOD_OSGO_GROSS_POST_CREATE_ANKETA = 'v1/osago/save-policy';
    const METHOD_OSGO_GROSS_POST_CHECK_ANKETA_STATUS = 'osago-gross/get-policy-status';

//    const METHOD_OSGO_POST_CHECK_ANKETA_STATUS = 'osgo/check/payment';
    const METHOD_OSGO_POST_CHECK_ANKETA_STATUS = 'payments/check';
    const METHOD_OSGO_NEO_POST_CHECK_ANKETA_STATUS = 'osago-neo/confirm-check';

    const METHOD_OSGO_MY_POST_CHECK_ANKETA_STATUS = 'online/ins/osago/get_polis_info';
    const METHOD_OSGO_MY_GET_CHECK_ANKETA_STATUS = 'online/ins/osago/get_polis';
    const METHOD_OSGO_MY_POST_PAYMENT_ANKETA = 'online/ins/osago/payment';
    const METHOD_ACCIDENT_MY_POST_CHECK_ANKETA_STATUS = 'website/get';
    const METHOD_MINIKASKO_GET_TARIFFS = 'mini-casco/getTariffs';
    const METHOD_MINIKASKO_CREATE_POLICY = 'mini-casco/createPolicy';
    const METHOD_MINIKASKO_GET_POLICY = 'mini-casco/getPolicy';

    const METHOD_OSGO_KAFOLAT_GET_CHECK_ANKETA_STATUS = 'online/ins/osago/get_polis';
    const METHOD_OSGO_ALSKOM_GET_CHECK_ANKETA_STATUS = 'v1/osago/contract/policy-check';
    const METHOD_OSGO_SEMURG_GET_CHECK_ANKETA_STATUS = 'ords/ins/osago/get_polis';

    // ACCIDENT
    const METHOD_ACCIDENT_POST_CREATE_ANKETA = 'product/accident/create';
    const METHOD_ACCIDENT_POST_CREATE_ANKETA_KS = 'v1/accident/create';
    const METHOD_ACCIDENT_POST_SALE = 'website/accident/sale'; // For second company
    const METHOD_ACCIDENT_GET_PRODUCTS = 'website/accident/products'; // For second company (MY)
    const METHOD_ACCIDENT_POST_CALC = 'website/accident/calc'; // For second company (MY)

    const METHOD_ACCIDENT_POST_CREATE_POLICY = '/product/accident/polis';
    const METHOD_CHECK_DISCOUNT_NEO = 'osago-neo/check-discount';

    // GNK PINFL/INN
    const METHOD_DIDOX_GET_PROFILE = 'v1/profile/';

    const METHOD_OSGO_POST_CREATE_ANKETA_KS_V2 = 'osgo/create';
    const METHOD_OSGO_POST_VEHICLE_KS_V2 = 'provider/v2/vehicle';
    const METHOD_OSGO_POST_VEHICLE_MYINSURANCE = '/api/provider/osago/vehicle';
    const METHOD_OSGO_POST_PASSPORT_BIRTH_DATE_MYINSURANCE = '/api/provider/passport-birth-date-v2';
    const METHOD_OSGO_POST_DRIVER_LICENSE_MYINSURANCE = '/api/provider/driver-license';
    const METHOD_OSGO_POST_PROVIDED_DISCOUNTS_MYINSURANCE = '/api/provider/provided-discounts';
    const METHOD_OSGO_POST_PASSPORT_PERSONAL_ID_MYINSURANCE = '/api/provider/pinfl-v2';
    const METHOD_OSGO_POST_DRIVER_SUMMARY_MYINSURANCE = '/api/provider/driver-summary-v2';
    const METHOD_OSGO_POST_IS_PENSIONER_MYINSURANCE = '/api/provider/is-pensioner';
    const METHOD_OSGO_POST_PROXY_MYINSURANCE = 'osago/proxy';
    const METHOD_OSGO_POST_PASSPORT_BIRTH_DATE_KS_V2 = 'provider/v2/passport-birth-date';
    const METHOD_OSGO_POST_PASSPORT_PERSONAL_ID_KS_V2 = 'provider/v2/passport-pinfl';
    const METHOD_OSGO_POST_IS_PENSIONER_KS_V2 = 'provider/v2/is-pensioner';
    const METHOD_OSGO_POST_PROVIDED_DISCOUNTS_KS_V2 = 'provider/v2/provided-discounts';
    const METHOD_OSGO_POST_DRIVER_SUMMARY_KS_V2 = 'provider/v2/driver-summary';
    const METHOD_OSGO_POST_DRIVER_LICENSE_KS_V2 = 'provider/v2/driver-license';

    // travel openapi
    const METHOD_GET_TRAVEL_MULTI_DAYS = 'reference/multi-days';
    const METHOD_GET_TRAVEL_ABROAD_TYPE = 'reference/abroad-type';
    const METHOD_GET_TRAVEL_ABROAD_ACTIVITY = 'reference/abroad-activity';
    const METHOD_POST_TRAVEL_PROGRAMS = 'reference/abroad-program';
    const METHOD_GET_TRAVEL_COUNTRIES = 'reference/abroad-country';

    const METHOD_POST_TRAVEL_PROVIDER_PASSPORT = 'provider/v2/passport-birth-date';

    const METHOD_POST_TRAVEL_CALCULATE_FULL_PRICE = 'travel/price/total';
    const METHOD_POST_TRAVEL_CALCULATE_INITIAL_PRICE = 'travel/price/initial';


//    EAI METHODS
    const METHOD_POST_LOOKUP_REGIONS = 'v1/insurance/lookups/regions';
    const METHOD_POST_LOOKUP_DISTRICTS = 'v1/insurance/lookups/districts';
    const METHOD_POST_OSGO_EAI_GET_INVOICE_LINK = 'v1/insurance/policies/';
    const METHOD_OSGO_EAI_POST_CREATE_ANKETA = 'v1/insurance/osago/create';
    const METHOD_OSGO_EAI_GET_CHECK_ANKETA_STATUS = 'v1/insurance/policies';

// MY Travel METHODS
    const METHOD_POST_TRAVEL_CALCULATE_FULL_PRICE_MY = 'website/travel/calc';
    const METHOD_POST_TRAVEL_SAVE_MY = 'website/travel/sale';
    const METHOD_GET_TRAVEL_COUNTRIES_MY = 'website/reference/countries';
    const METHOD_GET_TRAVEL_MULTI_DAYS_MY = 'website/reference/multi_days';
    const METHOD_GET_TRAVEL_ABROAD_TYPE_MY = 'website/reference/policy_type';
    const METHOD_GET_TRAVEL_ABROAD_ACTIVITY_MY = 'website/reference/trip_purpose';
    const METHOD_POST_TRAVEL_PROGRAMS_MY = 'website/reference/programs';



    public function __construct($token = null, $config = [])
    {
        $this->lang = _lang();
        parent::__construct($config);
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['policy_series', 'policy_number'], 'required', 'message' => Yii::t('validation','Необходимо заполнить')],
            ['policy_series', 'in', 'range' => self::getPolicySeriesList()],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'policy_series' => Yii::t('policy','Policy series'),
            'policy_number' => Yii::t('policy','Policy number'),
        ];
    }

    const POLICY_SERIES_EKSL = 'EKSL';
    const POLICY_SERIES_EKSU = 'EKSU';
    const POLICY_SERIES_KSL = 'KSL';
    const POLICY_SERIES_KSU = 'KSU';

    /**
     * @return string[]
     */
    public static function getPolicySeriesList ()
    {
        $array = [
            self::POLICY_SERIES_EKSL,
        ];
        return $array;
    }

    /**
     * @return array
     */
    public static function getApiInfo ()
    {
        $androidVersion = Settings::getValueByKey(Settings::KEY_ANDROID_VERSION);
        $iphoneVersion = Settings::getValueByKey(Settings::KEY_IPHONE_VERSION);
        $mobileTextVersion = Settings::getValueByKey(Settings::KEY_MOBILE_TEXT_VERSION);
        $array = [
            'API_ON_MAINTENANCE' => self::API_ON_MAINTENANCE,
            'APP_VERSION_UPDATE_REQUIRED' => self::APP_VERSION_UPDATE_REQUIRED,
            'APP_VERSION_ANDROID' => !empty($androidVersion) ?  $androidVersion : self::APP_VERSION_ANDROID,
            'APP_VERSION_IOS' => !empty($iphoneVersion) ? $iphoneVersion : self::APP_VERSION_IOS,
            'MOBILE_TEXT_VERSION' => (int)$mobileTextVersion ?? 0,
        ];
        return $array;
    }

    /**
     * @return array
     */
    public static function getWebviewLinks ()
    {
        $array = [
            'products' => [
                'travel' => null,
                'osago' => null,
                'kasko' => Url::to(['/policy/kasko/calculate']),
                'health' => null,
                'house' => null,
            ],
            'pages' => [
                'news' => Url::to(['/site/newslist']),
                'online-consultant' => Url::to(['/site/online-consultant']),
            ]
        ];
        return $array;
    }

    const FOND_ERROR_DEFAULT = 503;
    const FOND_ERROR_503 = 503;
    const FOND_ERROR_404 = 404;
    const FOND_ERROR_422 = 422;
    const FOND_ERROR_423 = 423;

    /**
     * @return array
     */
    public static function getFondErrorList()
    {
        $array = [
            self::FOND_ERROR_503 => Yii::t('policy', 'У провайдера данных случилась непредвиденная ошибка'),
            self::FOND_ERROR_404 => Yii::t('policy', 'Данных по предоставленным параметрам не найдено'),
            self::FOND_ERROR_422 => Yii::t('policy', 'Государственный номер автомобиля не соответствует выбранному региону!'),
            self::FOND_ERROR_423 => Yii::t('policy', 'Вид транспортного средства не соответствует выбранному типу!'),
        ];
        return $array;
    }

    /**
     * @return array
     */
    public static function getFondError($error=null)
    {
        $error = !empty(self::getFondErrorList()[$error]) ? self::getFondErrorList()[$error] : self::getFondErrorList()[self::FOND_ERROR_DEFAULT];
        return $error;
    }

    /**
     * @param $base_url
     */
    public function setBaseUrl($base_url)
    {
        $this->baseUrl = $base_url;
    }

    /**
     * @param $lang
     */
    public function setLanguage($lang)
    {
        $this->lang = $lang;
    }

    /**
     * @param $lang
     */
    public function setLogin($login)
    {
        $this->username = $login;
    }

    /**
     * @param $lang
     */
    public function setPassword($data)
    {
        $this->password = $data;
    }

    /**
     * @param $method
     */
    public function setMethod($method)
    {
        $this->method = $method;
    }

    /**
     * @param $method
     */
    public function setMethodRequest($methodRequest)
    {
        $this->methodRequest = $methodRequest;
    }

    /**
     * @param $params
     */
    public function setParams($params)
    {
        $this->params = $params;
    }

    /**
     * @param $params
     */
    public function setBearer($token)
    {
        $this->bearer_token = $token;
    }

    /**
     * @param $headers
     */
    public function setHeaders($headers)
    {
        $this->headers = $headers;
    }

    /**
     * @param $time
     */
    public function setTimeout($time)
    {
        $this->http_client_timeout = $time;
    }

    /**
     * @return array
     */
    public function sendRequestIns($suffix='')
    {
        $responseReturn = [
            'status' => false,
            'response' => null,
        ];

        $baseUrl = $this->baseUrl.$this->method.$suffix;
        $client = new Client(['baseUrl' => $baseUrl,
            'transport' => 'yii\httpclient\CurlTransport',]);
        $lang = $this->lang;
        if ($this->methodRequest == HandBookIns::METHOD_REQUEST_POST) {

            $request = $client->createRequest()
                ->setMethod($this->methodRequest)
                ->setOptions([
                    'timeout' => $this->http_client_timeout,
                ])
                ->addHeaders(['Accept' => 'application/json'])
                ->addHeaders(['Content-type' => 'application/json'])
                ->addHeaders(['Accept-Language' => $lang])
                ->setData($this->params)
                ->setContent(json_encode($this->params));

        } else {
            if (!empty($this->params)) {
                $baseUrl .= "?" . http_build_query($this->params);
            }
            $client = new Client(['baseUrl' => $baseUrl,
                'transport' => 'yii\httpclient\CurlTransport',]);
            $request = $client->createRequest()
                ->setOptions([
                    'timeout' => $this->http_client_timeout,
                ])
                ->addHeaders(['Accept' => 'application/json'])
                ->addHeaders(['Content-type' => 'application/json'])
                ->addHeaders(['Accept-Language' => $lang]);

        }

        if (empty($this->username) && empty($this->password) && !empty($this->bearer_token)) {
            $token = $this->bearer_token ?: EBASE_URL_INS_TOKEN;
            $request->addHeaders([
                'Authorization' => 'Bearer ' . $token,
            ]);
        } elseif(!empty($this->username)) {
            $request->headers->set('Authorization', 'Basic ' . base64_encode("$this->username:$this->password"));
        }

        if (!empty($this->headers)) {
            foreach ($this->headers as $header) {
                $request->addHeaders([
                    $header['key'] => $header['value'],
                ]);
            }
        }
        // Set Request history
        try {
            $response = $request->send();
            if ($response->statusCode == 200) {
                if (LOG_DEBUG_SITE) {
                    set_history($request, $response->data,'Handbook_sendRequestIns_try_'.$this->method.'_'.$response->statusCode, $this->params);
                }
                $responseReturn = $response->data;
            } elseif ($response->content != 'null') {
                if (LOG_DEBUG_SITE) {
//                    set_history($request, $response->content,'Handbook_sendRequestIns_try_'.$this->method.'_'.$response->statusCode, $this->params);
                    set_history($request, $response->data,'Handbook_sendRequestIns_try_'.$this->method.'_'.$response->statusCode, $this->params);
                }
                $responseReturn = $response->data;
            } else {
                if (LOG_DEBUG_SITE) {
                    set_history($request, $response->content,'Handbook_sendRequestIns_try_'.$this->method.'_'.$response->statusCode, $this->params);
                }
                $responseReturn = $response->content;
            }
        } catch (\Exception $e) {
            Yii::error($e);
            $title = $e->getMessage();
            $message = "Code: " . $e->getCode();
            $message .= "\nFile: " . $e->getFile();
            $message .= "\nLine: " . $e->getLine();
//            _send_error($title, $message, $e);
            if (LOG_DEBUG_SITE) {
                set_history($request, [$title, $message],'Handbook_sendRequestIns_catch_'.$this->method, $this->params);
            }

            $responseReturn['headers'] = $this->headers;
            $responseReturn['ERROR'] = 504; // 504 Gateway Timeout
            $responseReturn['ERROR_MESSAGE'] = Yii::t('policy','Пожалуйста попробуйте позже');

        }

        return $responseReturn;
    }


    /**
     * @param $number
     * @param int $significance
     * @return float|int
     */
    public static function ceiling($number, $significance = 1)
    {
        return (is_numeric($number) && is_numeric($significance)) ? (ceil($number/$significance)*$significance) : 0;
    }


    /**
     * @param $phone
     * @param $limit
     * @param $region
     * @return bool
     */
    public static function filterNewData($phone, $limit = 1, $region = null)
    {
        $boolean = false;
        $black_list_phone = _black_list_phone();
        if (in_array($phone, $black_list_phone)) {
            return false;
        }

        $settings = Settings::findOne(['key' => Settings::KEY_OSGO_COUNT_ORDER]);
        $settingsFilter = Settings::findOne(['key' => Settings::KEY_OSGO_FILTER_ORDER]);

        if (!$boolean && (!empty($settings->id)) && !empty($settingsFilter->value)) {
            if (!empty($settings->id)) {

                $tmp_id = null;
                $_region_list = _region_list();
                foreach ($_region_list as $a_id => $regions) {
                    if (in_array($region, $regions)) {
                        $boolean = $a_id;
                    }
                    $tmp_id = $a_id;
                }
                $value = intval($settings->value);
                $count = !empty($settingsFilter->value) ? intval($settingsFilter->value) : 0;
                if (($value >= 2 && $value <= $count)) {
                    $value += 1;
                } elseif($boolean) {
                    $value = '2';
                    $boolean = $tmp_id;
                } else {
                    $value += 1;
                }
                $settings->value = "$value";
                if (!$settings->save()) {
                    $title = 'Settings boolean filter save error';
                    _send_error($title,json_encode(['error' => $settings->errors],JSON_UNESCAPED_UNICODE));
                }
            }
        }
        return $boolean;

    }
}
