<?php

if (!function_exists('is_mobile_app')) {
    function is_mobile_app() {
        // Hozircha false qaytaramiz, sayt ishlashi uchun
        return false;
    }
}

/**
 * Hozirgi vaqtni qaytaruvchi funksiya
 */
if (!function_exists('_date_current')) {
    function _date_current() {
        return date('Y-m-d H:i:s');
    }
}
define("MAIN_DOMAIN_NAME", "WEBPOLIS.uz");
define("LOCAL_DOMAIN_NAME", "webpolisi.lc");

define("CAR_NUMBER_PATTERN_FIZ", "/[0-9]{2}[A-Za-z]{1}[0-9]{3}[A-Za-z]{2}/");

define("BASE_URL_INS", "http://api.insonline.uz/");
define("BASE_URL_DIDOX_API", "https://api.goodsign.biz/");
define("BASE_URL_CUS_API", "https://extimei.customs.uz/route-imei/get-data-v3/pin/");
define("EBASE_URL_INS_TOKEN", "5551f321a6a308a4748a11b6c308cdbf");
define("EBASE_URL_INS_TOKEN_DD", "16adcc517fcab01de8065167471d8f02");

define("BOT_TOKENT_SALE", "5200097983:AAHMt6jSaVdWarnKMHKieLF2XUCOx9_MJ5k");

define("CHAT_ID_ME", "-4161745862"); // -5262783065 Webpolis Support
define("CHAT_ID_GROUP_SALE", "127566656");

$domainName = !empty($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : null;
if ($domainName == MAIN_DOMAIN_NAME) {
    define("EBASE_URL_INS", "http://api.insonline.uz/");
    define("EBASE_URL_INS_V2", "https://openapi.ksc.uz/api/");
} else {
    define("EBASE_URL_INS", "http://api.insonline.uz/");
    define("EBASE_URL_INS_V2", "https://openapi.ksc.uz/api/");
}
define("EBASE_URL_INS_V1", "https://api.ksc.uz/");
define("EBASE_URL_INS_V1_TOKEN", "c71c355bdf78958df561854763a300ce");
define('EBASE_URL_MYINSURANCE', 'http://online.myinsurance.uz:7223/online/ins/');

if ($domainName == LOCAL_DOMAIN_NAME) {
    define("LOCAL_DOMAIN", true);
} else {
    define("LOCAL_DOMAIN", false);
}

define("HEADER_APP_PARAM", "MobileAgent");
define("LOG_DEBUG_SITE", true);

use backend\modules\policy\models\HandBookIns;
use backend\modules\telegram\models\BotUser;
use common\library\request_logger\models\RequestHistory;
use common\models\User;
use yii\httpclient\Client;
use yii\web\Cookie;

if (!function_exists('d')) {

    /**
     * Debug function
     * d($var);
     */
    function d($var, $caller = null)
    {
        if (!isset($caller)) {
            $debug_backtrace = debug_backtrace(1);
            $caller = array_shift($debug_backtrace);
        }
        echo '<code>File: ' . $caller['file'] . ' / Line: ' . $caller['line'] . '</code>';
        echo '<pre>';
        yii\helpers\VarDumper::dump($var, 10, true);
        echo '</pre>';
    }
}

if (!function_exists('is_console')) {
    function is_console(): bool
    {
        return \Yii::$app instanceof \yii\console\Application;
    }
}

if (!function_exists('dd')) {

    /**
     * Debug function with die() after
     * dd($var);
     */
    function dd($var)
    {
        $debug_backtrace = debug_backtrace(1);
        $caller = array_shift($debug_backtrace);
        d($var, $caller);
        die();
    }
}

if (!function_exists('_lang')) {

    /**
     * @return mixed
     */
    function _lang()
    {
        $lang = explode('-', Yii::$app->language);
        return $lang[0];
    }
}

if (!function_exists('_blackWords')) {

    /**
     * @param $force
     * @return string[]
     */
    function _blackWords($force = false)
    {
        $blackWords = ['YandexBot', 'Eric', 'TwitterBot', 'apple-touch-icon', 'We need money to survive'];

        return $blackWords;
    }
}


if (!function_exists('_check_user_agent')) {

    /**
     * @param $force
     * @return string
     */
    function _check_user_agent($force = false)
    {
        $platform = Yii::$app->request->headers->get('platform');
        //        Yii::warning("\n\n\nuserAgent\n\n");
        //        Yii::warning($platform);
        //        Yii::warning("\n\n\nuserAgent END\n\n");
        if (stripos($platform, 'ios') !== false || stripos($platform, 'iPad') !== false) {
            $platform = HandBookIns::SOURCE_APP_IOS;
        } else {
            $platform = HandBookIns::SOURCE_APP;
        }
        //        Yii::warning("\n\n\nuserAgent\n\n");
        //        Yii::warning($platform);
        //        Yii::warning("\n\n\nuserAgent END\n\n");
        return $platform;
    }
}


if (!function_exists('_response_out')) {

    function _response_out($message = 'Success', $response = null, $code = false, $status = 200)
    {
        Yii::$app->response->statusCode = $status;
        if ($status !== 200) {
            if (!empty($response) && is_array($response)) {
                foreach ($response as $key => $value) {
                    Yii::$app->response->statusText = is_array($value) ? $message : $value;
                    break;
                }
            } else {
                Yii::$app->response->statusText = $message;
            }
        }
        return [
            'status' => $status,
            'code' => $code,
            'message' => $message,
            'response' => $response,
        ];
    }
}

if (!function_exists('_getBirthdayFromPinfl')) {

    /**
     * PINFL dan tug'ilgan sanani chiqaradi va uning mavjudligini tekshiradi.
     * @param string $pinfl 14 xonali PINFL
     * @return string|null Agar sana to'g'ri bo'lsa DD.MM.YYYY, aks holda NULL.
     */
    function _getBirthdayFromPinfl($pinfl)
    {
        // PINFL uzunligi 14 xona ekanligini tekshirish
        if (strlen($pinfl) !== 14 || !is_numeric($pinfl)) {
            return null;
        }

        $chars = str_split($pinfl);
        $year_prefix = '20';

        // Asrni aniqlash
        // 1, 2 = 18xx (Eski), 3, 4 = 19xx (Hozirgi kattalar), 5, 6 = 20xx (Bolalar/Yoshlar)
        // 3/4 = 19xx, 5/6 = 20xx
        if (in_array($chars[0], ['3', '4'])) {
            $year_prefix = '19';
        } elseif (in_array($chars[0], ['1', '2'])) {
            $year_prefix = '18'; // Agar 18xx larni qo'shsangiz
        }

        // Sananing qismlarini ajratish
        $day = $chars[1] . $chars[2];
        $month = $chars[3] . $chars[4];
        $year = $year_prefix . $chars[5] . $chars[6];

        // --- ASOSIY TEKSHIRUV: Sananing haqiqatdan ham mavjudligini tekshirish ---
        // checkdate(oy, kun, yil) funksiyasidan foydalanamiz
        if (!checkdate($month, $day, $year)) {
            // Agar sana mavjud bo'lmasa (masalan, 30-fevral, yoki noto'g'ri oy)
            \Yii::warning("PINFL $pinfl dan olingan sana $day.$month.$year noto'g'ri (checkdate failed).", 'pinfl_parser');
            return null;
        }

        // Agar sana to'g'ri bo'lsa, formatlangan stringni qaytaramiz
        return "$day.$month.$year";
    }
}


if (!function_exists('explodePolicyNumber')) {

    /**
     * @param $str
     * @return array
     */
    function explodePolicyNumber($str)
    {
        $data = [
            'POLICY_SERY' => $str,
            'POLICY_NUMBER' => null,
        ];
        $chars = explode(' ', $str);
        if (!empty($chars[0])) {
            $data['POLICY_SERY'] = trim($chars[0]);
        }
        if (!empty($chars[1])) {
            $data['POLICY_NUMBER'] = trim($chars[1]);
        }
        return $data;
    }
}

if (!function_exists('explodePolicyNumberEAI')) {

    /**
     * Stringni POLICY_SERY va POLICY_NUMBER ga ajratadi
     *
     * Masalan:
     *  EEIL1234567 => ['POLICY_SERY' => 'EEIL', 'POLICY_NUMBER' => '1234567']
     *
     * @param string $str
     * @return array
     */
    function explodePolicyNumberEAI($str)
    {
        $data = [
            'POLICY_SERY' => null,
            'POLICY_NUMBER' => null,
        ];

        if (preg_match('/^([A-Za-z]+)(\d+)$/', trim($str), $matches)) {
            $data['POLICY_SERY'] = $matches[1];
            $data['POLICY_NUMBER'] = $matches[2];
        } else {
            // Agar format mos kelmasa, butun stringni sery sifatida saqlaymiz
            $data['POLICY_SERY'] = trim($str);
        }

        return $data;
    }
}

if (!function_exists('explodeUuid')) {

    /**
     * @param $str
     * @return array
     */
    function explodeUuid($str)
    {
        $data = $str;
        $chars = explode('id=', $str);
        if (!empty($chars[1])) {
            $data = trim($chars[1]);
        }
        return $data;
    }
}

if (!function_exists('explodePassport')) {

    /**
     * @param $str
     * @return array
     */
    function explodePassport($str)
    {
        $letters = substr($str, 0, 2);   // birinchi 2 ta belgisi
        $numbers = substr($str, 2);      // qolgan raqamlar

        return [$letters, $numbers];
    }
}

if (!function_exists('_getCarAutoNumberPrefix')) {

    /**
     * @param $auto_number
     * @return int
     */
    function _getCarAutoNumberPrefix($auto_number)
    {
        return intval(mb_substr($auto_number, 0, 2));
    }
}


if (!function_exists('_getRegionInfoList')) {

    /**
     * @return array[]
     */
    function _getRegionInfoList()
    {
        return [
            1 => [
                'name' => Yii::t('policy', 'Toshkent shahri'),
                'auto_numbers' => [1, 2, 3, 4, 5, 6, 7, 8, 9],
            ],
            2 => [
                'name' => Yii::t('policy', 'Toshkent viloyati'),
                'auto_numbers' => [10, 11, 12, 13, 14, 15, 16, 17, 18, 19],
            ],
            3 => [
                'name' => Yii::t('policy', 'Andijon viloyati'),
                'auto_numbers' => [60, 61, 62, 63, 64, 65, 66, 67, 68, 69],
            ],
            4 => [
                'name' => Yii::t('policy', 'Buxoro viloyati'),
                'auto_numbers' => [80, 81, 82, 83, 84],
            ],
            5 => [
                'name' => Yii::t('policy', 'Jizzax viloyati'),
                'auto_numbers' => [25, 26, 27, 28, 29],
            ],
            6 => [
                'name' => Yii::t('policy', 'Qashqadaryo viloyati'),
                'auto_numbers' => [70, 71, 72, 73, 74],
            ],
            7 => [
                'name' => Yii::t('policy', 'Qoraqalpog`iston Respublikasi'),
                'auto_numbers' => [95, 96, 97, 98, 99],
            ],
            8 => [
                'name' => Yii::t('policy', 'Navoiy viloyati'),
                'auto_numbers' => [85, 86, 87, 88, 89],
            ],
            9 => [
                'name' => Yii::t('policy', 'Namangan viloyati'),
                'auto_numbers' => [50, 51, 52, 53, 54, 55, 56, 57, 58, 59],
            ],
            10 => [
                'name' => Yii::t('policy', 'Samarqand viloyati'),
                'auto_numbers' => [30, 31, 32, 33, 34, 35, 36, 37, 38, 39],
            ],
            11 => [
                'name' => Yii::t('policy', 'Sirdaryo viloyati'),
                'auto_numbers' => [20, 21, 22, 23, 24],
            ],
            12 => [
                'name' => Yii::t('policy', 'Surxondaryo viloyati'),
                'auto_numbers' => [75, 76, 77, 78, 79],
            ],
            13 => [
                'name' => Yii::t('policy', 'Farg`ona viloyati'),
                'auto_numbers' => [40, 41, 42, 43, 44, 45, 46, 47, 48, 49],
            ],
            14 => [
                'name' => Yii::t('policy', 'Xorazm viloyati'),
                'auto_numbers' => [90, 91, 92, 93, 94],
            ],
        ];
    }
}

if (!function_exists('_checkRegionByUseTerritory')) {

    /**
     * @param $id
     * @return array|int[]
     */
    function _checkRegionByUseTerritory($id)
    {
        $ar = [
            1 => [1, 2],
            3 => [3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14],
        ];
        return !empty($ar[$id]) ? $ar[$id] : [];
    }
}

if (!function_exists('_langFull')) {

    /**
     * @return mixed
     */
    function _langFull()
    {
        return Yii::$app->language;
    }
}

if (!function_exists('fullLangList')) {
    function fullLangList(): array
    {
        return ['uz-UZ', 'ru-RU',];
    }
}

if (!function_exists('_date_current')) {

    /**
     * @param bool $short
     * @return false|string
     */
    function _date_current($short = false)
    {
        $date = date('Y-m-d H:i:s');
        if ($short) {
            $date = date('Y-m-d');
        }
        return $date;
    }
}

if (!function_exists('is_mobile_app')) {

    /**
     * @return bool
     */
    function is_mobile_app()
    {
        $headers = Yii::$app->request->getHeaders();
        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();
        if (!empty(Yii::$app->request->get('telegram_bot')) && Yii::$app->request->get('telegram_bot') == 'telegram_bot') {
            $session->set('is_telegram_bot', 'is_telegram_bot');
        }
        if (!empty(Yii::$app->request->get('b_u_id')) && Yii::$app->request->get('b_u_id')) {
            $session->set('b_u_id', Yii::$app->request->get('b_u_id'));
        }

        if (!empty(Yii::$app->request->get('s_p_id')) && Yii::$app->request->get('s_p_id')) {
            $sid = Yii::$app->request->get('s_p_id');
            $session['source_promo_id'] = [
                'number' => $sid,
                'lifetime' => 3600 * 24 * 365,
            ];
            $cookie = new Cookie([
                'name' => 'source_promo_id',
                'domain' => '',
                'value' => $sid,
                'expire' => time() + 86400 * 365
            ]);
            Yii::$app->response->cookies->add($cookie);
        }

        if ($headers->get(HEADER_APP_PARAM) == HEADER_APP_PARAM || $session->get('is_mobile_app') || $session->get('is_telegram_bot')) {
            Yii::warning("is_mobile_app");
            Yii::warning($headers->toArray());
            $session->set('is_mobile_app', 'is_mobile_app');
            if (!Yii::$app->user->isGuest) {
                $session->set('mobile_app_user_id', Yii::$app->user->id);
            } else {
                if (!empty($headers) && $headers->get('Authorization')) {
                    $user = User::find()->where(['access_token' => getBearerToken($headers->get('Authorization'))])->andWhere(['status' => User::STATUS_ACTIVE])->one();
                    if (!empty($user)) {
                        Yii::$app->user->login($user, 1 ? 3600 * 24 * 1 : 0);
                        $session->set('mobile_app_user_id', $user->id);
                    }
                } elseif ($session->get('b_u_id')) {
                    $botUserModel = BotUser::findOne($session->get('b_u_id'));
                    if (!empty($botUserModel->phone)) {
                        $user = User::find()->where(['username' => clear_phone_full($botUserModel->phone)])->andWhere(['status' => User::STATUS_ACTIVE])->one();
                        if (!empty($user)) {
                            Yii::$app->user->login($user, 1 ? 3600 * 24 * 1 : 0);
                            $session->set('mobile_app_user_id', $user->id);
                        }
                    }
                }
            }
            return true;
        }
        return false;
    }
}

if (!function_exists('getBearerToken')) {
    /**
     * get access token from header
     * */
    function getBearerToken($HTTP_AUTHORIZATION)
    {
        $headers = trim($HTTP_AUTHORIZATION);
        // HEADER: Get the access token from the header
        if (!empty($headers)) {
            if (preg_match('/Bearer\s(\S+)/', $headers, $matches)) {
                return $matches[1];
            }
        }
        return null;
    }
}

if (!function_exists('set_history')) {

    /**
     * @param $request
     * @param $response
     */
    function set_history($request, $response, $method = 'api', $params = null)
    {
        try {
            $user = !empty(Yii::$app->user->identity) ? Yii::$app->user->identity : null;
            $model = new RequestHistory();
            $model->method = $method;
            $model->params = !empty($params) ? json_encode($params, JSON_UNESCAPED_UNICODE) : null;
            $model->user_id = !empty($user['id']) ? $user['id'] : null;
            $model->request = json_encode($request, JSON_UNESCAPED_UNICODE);
            $model->response = json_encode($response, JSON_UNESCAPED_UNICODE);
            if (!$model->save()) {
                Yii::warning($model->errors);
                _send_error('helpers set_history model error', json_encode($model->errors, JSON_UNESCAPED_UNICODE));
            }
            $model->save();
        } catch (\Exception $e) {
            dd($e);
            $title = $e->getMessage();
            $message = "Code: " . $e->getCode();
            $message .= "\nFile: " . $e->getFile();
            $message .= "\nLine: " . $e->getLine();
            _send_error($title, $message, $e);

            $message = [
                $title,
                Yii::t('frontend', 'Пожалуйста попробуйте позже'),
            ];
            Yii::$app->session->setFlash('error', $message);
        }
    }
}


if (!function_exists('sendTelegramData')) {
    /**
     * @param string $route
     * @param array $params
     * @param string $method
     */
    function sendTelegramData($route = '', $params = [], $bot_token = BOT_TOKENT_SALE, $method = 'POST', $return = false)
    {
        try {
            $base_url = 'https://api.telegram.org/bot' . $bot_token . '/' . $route;

            set_history($base_url, [], $method.'_before_send_tg',$params);

            // 🔹 Queue orqali asinxron jo‘natamiz
            if (Yii::$app->has('queue') && empty($return)) {
                Yii::$app->queue->priority(200)->push(new \console\jobs\SendTelegramJob([
                    'route' => $route,
                    'params' => $params,
                    'bot_token' => $bot_token,
                ]));
            } else {

                $client = new Client(['baseUrl' => $base_url]);

                $request = $client->createRequest()
                    ->setFormat(Client::FORMAT_JSON)
                    ->setMethod('POST')
                    ->addHeaders([
                        'Content-type' => 'application/json',
                        'Accept' => 'application/json',
                    ])
                    ->setData($params);

                $response = $request->send();

                if (empty($response->data['ok'])) {
                    _send_error('sendTelegramData not Send message', json_encode(['params' => $params, 'response' => $response->data]));
                    if (LOG_DEBUG_SITE) {
                        Yii::warning("\n\n\nsendTelegramData not Send message");
                        Yii::warning($params);
                        Yii::warning($response->data);
                    }
                }
                //        set_history($request, $response->data, $method.'_after_send', $params);
                return $response->data;
            }

        } catch (\Throwable $e) {
            Yii::error("sendTelegramData queue error: " . $e->getMessage(), 'queue');
        }

        // Faqat Queue ishlaganda hech narsa qaytarmaydi
        return true;
    }
}

if (!function_exists('_sendNewPolisInfo')) {

    /**
     * @param array $chat_ids
     * @param $text
     * @param string $bot_token
     * @param null $contoller_name
     * @param null $product_code
     */
    function _sendNewPolisInfo($text, $bot_token = BOT_TOKENT_SALE, $product_code = null)
    {

        //127566656 Shohrux
        //125708395 Sardor
        //144528462 Hikmat
        //138759338 Azamat aka
        //636771019 Gulrux
        //600439260 Bunyod
        //93708862 Nargiz
        //437177217 Yodgor
        //-365754054 smart and online insurance department
        //612621295 Smart sugurta

        $chat_ids = [
            127566656,
            144528462,
            93708862,
            636771019,
            437177217,
            165393178,
        ];

        $contoller_name = Yii::$app->controller->id;

        foreach ($chat_ids as $chat_id) {
            sendTelegramData('sendMessage', [
                'chat_id' => $chat_id,
                'text' => $text,
                'parse_mode' => 'HTML'
            ], $bot_token, 'POLIS_' . $contoller_name . '_' . $product_code . '_' . $chat_id);
        }
    }
}

if (!function_exists('my_mb_ucfirst')) {

    /**
     * @param $str
     * @return string
     */
    function my_mb_ucfirst($str)
    {
        $fc = mb_strtoupper(mb_substr($str, 0, 1));
        return $fc . mb_substr($str, 1);
    }
}

if (!function_exists('my_tag_decoder')) {

    /**
     * @param $str
     * @return array|null
     */
    function my_tag_decoder($str)
    {
        $fc = explode(',', $str);
        return $fc;
    }
}

if (!function_exists('is_front')) {

    function is_front()
    {
        return (Yii::$app->controller->id == 'site' && Yii::$app->controller->action->id == 'index');
    }
}

if (!function_exists('_slug_generate')) {

    /**
     * @param $string
     * @return string
     */
    function _slug_generate($string)
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '_', $string)));
        return $slug;
    }
}


if (!function_exists('randomString')) {

    /**
     * @param $length
     * @return false|string
     */
    function randomString($length = 5)
    {
        // Set the chars
        $chars = '123456789ABCDEFGHIJKLMNPQRSTUVWXYZ';

        // Count the total chars
        $totalChars = strlen($chars);

        // Get the total repeat
        $totalRepeat = ceil($length / $totalChars);

        // Repeat the string
        $repeatString = str_repeat($chars, $totalRepeat);

        // Shuffle the string result
        $shuffleString = str_shuffle($repeatString);

        // get the result random string
        return substr($shuffleString, 1, $length);
    }
}

if (!function_exists('encrypt_decrypt')) {

    /**
     * @param $string
     * @param string $action
     * @return false|string
     */
    function encrypt_decrypt($string, $action = 'encrypt')
    {
        $encrypt_method = "AES-256-CBC"; // !!! DO NoT CHANGE THIS METHOD
        $secret_key = 'AA74CDCC2BBRT935136HH7B63CWP'; // user define private key !!! DO NoT CHANGE THIS KEY
        $secret_iv = '5fgw5HJ5gwP'; // user define secret key !!! DO NoT CHANGE THIS IV
        $key = hash('sha256', $secret_key);
        $iv = substr(hash('sha256', $secret_iv), 0, 16); // sha256 is hash_hmac_algo
        if ($action == 'encrypt') {
            $output = openssl_encrypt($string, $encrypt_method, $key, 0, $iv);
            $output = base64_encode($output);
        } else if ($action == 'decrypt') {
            $output = openssl_decrypt(base64_decode($string), $encrypt_method, $key, 0, $iv);
        }
        return $output;
    }
}

if (!function_exists('_model_encrypt')) {

    /**
     * Returns an encrypted & utf8-encoded
     */
    function _model_encrypt($model = null, $params = null)
    {
        if (!empty($model)) {
            $hashStr = $model->id . '|' . $model->formName();
        } else {
            $hashStr = $params['id'] . '|' . $params['formName'];
        }
        return encrypt_decrypt($hashStr);
    }
}

if (!function_exists('getPaymentLink'))
{
    function getPaymentLink($payment)
    {
        if ($payment['status'] === 1)
        {
            return $payment['url'] ?: null;
        }
        return null;
    }
}

if(!function_exists('_data_encrypt')) {
    function _data_encrypt($data = null)
    {
        return encrypt_decrypt($data);
    }
}

if(!function_exists('_data_decrypt'))
{
    function _data_decrypt($data)
    {
        return encrypt_decrypt($data,'decrypt');
    }
}

if (!function_exists('_model_decrypt')) {

    /**
     * Returns an encrypted & utf8-encoded
     */
    function _model_decrypt($string)
    {
        $string = encrypt_decrypt($string, 'decrypt');
        $result = explode('|', $string);
        return [
            'id' => $result[0] ?: null,
            'formName' => !empty($result[1]) ? $result[1] : null,
        ];
    }
}

if (!function_exists('_getFileType')) {

    /**
     * @param $extension
     * @return int|string
     */
    function _getFileType($extension)
    {
        $type = 'other';
        $files = [
            'image' => [
                'jpg',
                'jpeg',
                'png',
                'gif',
                'svg',
                'bmp',
            ],
            'video' => [
                'avi',
                '3gp',
                'mp4',
                'mov',
                'flv',
                'wmv',
                'mpeg',
            ],
            'office' => [
                'doc',
                'docx',
                'xls',
                'xlsx',
                'ppt',
                'pptx',
                'odt',
                'rtf',
            ],
            'gdocs' => [
                'tif',
                'ai',
                'eps',
            ],
            'pdf' => [
                'pdf',
            ],
            'text' => [
                'txt',
            ],
            'html' => [
                'html',
            ],
            'xml' => [
                'xml',
            ],
            'document' => [
                'zip',
                'gz',
                'odp',
                'ods',
                'bz2',
                'dmg',
                'gz',
                'jar',
                'rar',
                'sit',
            ]
        ];
        foreach ($files as $type => $formats) {
            if (in_array($extension, $formats))
                return $type;
        }
        return $type;
    }
}

if (!function_exists('_uploadFile')) {
    /**
     * @param null $file
     * @param string $type
     * @param string $module
     * @param null $order
     * @param bool $miniOrig
     * @return array
     * @throws \yii\base\Exception
     */
    function _uploadFile($file = null, $type = 'image', $module = 'file', $order = null, $miniOrig = false)
    {
        $_file = [
            'name' => null,
            'path' => null,
            'size' => null,
            'mime' => null,
            'extension' => null,
            'type' => null,
        ];
        $prefix = '/' . $module . '/' . $type;
        $directory = Yii::getAlias('@uploads' . $prefix) . DIRECTORY_SEPARATOR;
        if (!is_dir($directory)) {
            \yii\helpers\FileHelper::createDirectory($directory);
        }
        $path = null;
        if ($file) {
            $uid = uniqid();
            $order_prefix = !empty($order) ? $order . '_' : '';
            $fileName = $order_prefix . $uid . '.' . $file->extension;
            $filePath = $directory . $fileName;
            $fileSize = $file->size;
            $fileExtension = $file->extension;
            $fileType = $file->type;
            $path = $prefix . '/' . $fileName;
            if ($file->saveAs($filePath)) {
                if ($miniOrig && $type === 'image') {
                    $image = \yii\imagine\Image::getImagine();
                    $img = $image->open($filePath);
                    $size = $img->getSize();
                    $orig_width = $size->getWidth();
                    $orig_height = $size->getHeight();
                    $delimer = 2;
                    $delimer_min = 3;
                    if ($orig_width > 1000 && $orig_width < 2000) {
                        $delimer = 3;
                        $delimer_min = 4;
                    } elseif ($orig_width >= 2000 && $orig_width < 4000) {
                        $delimer = 4;
                        $delimer_min = 5;
                    } elseif ($orig_width < 1000) {
                        $delimer = 1;
                        $delimer_min = 1.5;
                    }

                    $width = intval($orig_width / $delimer);
                    $height = intval($orig_height / $delimer);
                    $f1 = "m_" . $fileName;
                    $f2 = "o_" . $fileName;
                    $mini_width = intval($orig_width / $delimer_min);
                    $mini_height = intval($orig_height / $delimer_min);

                    //                \yii\imagine\Image::thumbnail("@webroot{$path}", $orig_width, $orig_height)
                    //                    ->save($directory.$f2, ['quality' => 90]);

                    \yii\imagine\Image::thumbnail("@uploads{$path}", $width, $height)
                        ->save($directory . $fileName, ['quality' => 90]);

                    \yii\imagine\Image::thumbnail("@uploads{$path}", $mini_width, $mini_height)
                        ->save($directory . $f1, ['quality' => 90]);
                }
                $_file['name'] = $fileName;
                $_file['path'] = $path;
                $_file['size'] = $fileSize;
                $_file['mime'] = $fileType;
                $_file['extension'] = $fileExtension;
                $_file['type'] = _getFileType($fileExtension);
            }
        }

        return $_file;
    }
}

if (!function_exists('deleteFile')) {

    /**
     * @param $path
     * @return bool
     */
    function deleteFile($path)
    {
        $deleted = false;

        $directory = Yii::getAlias('@uploads');

        $file_path = $directory . $path;
        if (file_exists($file_path)) {
            $deleted = unlink($file_path);
        }
        if ($deleted) {
            return true;
        } else {
            return false;
        }
    }
}

if (!function_exists('is_dir_empty')) {

    /**
     * @param $dir
     * @return bool
     */
    function is_dir_empty($dir)
    {
        if (!is_readable($dir)) return NULL;
        return (count(scandir($dir)) == 2);
    }
}


if (!function_exists('_cache_file')) {

    function _cache_file($force = false)
    {
        $current = _lang();
        //        $sourcePathes = [
        //            'backend',
        //            'frontend',
        //        ];

        $f = Yii::getAlias("@runtime/cache/lang.txt");
        if (file_exists($f)) {
            $langfile_ = file_get_contents($f);
            if ($langfile_ != $current || $force) {
                $fp = fopen($f, 'w+');
                fwrite($fp, $current);
            }
        } else {
            $fp = fopen($f, 'w+');
            fwrite($fp, $current);
        }
    }
}

if (!function_exists('_cache_clear_expired')) {

    /**
     * @param bool $force
     * @throws \yii\base\ErrorException
     */
    function _cache_clear_expired($force = false)
    {
        $sourcePathes = [
            'backend',
            'frontend',
        ];
        $message_all = '';
        $message_tmp = '';
        foreach ($sourcePathes as $sourcePath) {
            $folder = Yii::getAlias("@{$sourcePath}/runtime/cache");
            $dirs = glob($folder . '/*');
            $dateFormat = "D d M Y H:i:s";
            foreach ($dirs as $dir) {
                $dir_is_empty = false;
                if (is_dir($dir)) {
                    $files = \yii\helpers\FileHelper::findFiles($dir);
                    if (!empty($files)) {
                        foreach ($files as $file) {
                            $file_path = $file;
                            $time = time();
                            if (file_exists($file_path)) {
                                $atime = fileatime($file_path);
                                $mtime = filemtime($file_path);
                                $ctime = filectime($file_path);
                                $removed_time = $time - 2 * 60 * 60;
                                if ($removed_time > $mtime || $force) {
                                    $deleted = unlink($file_path);
                                    $message = Yii::t('frontend', 'Cache cleared');
                                } else {
                                    $message = Yii::t('frontend', 'Cache modified: ') . date($dateFormat, $mtime);
                                }
                            }
                        }
                        $files_ = \yii\helpers\FileHelper::findFiles($dir);
                        if (empty($files_) && is_dir_empty($dir)) {
                            if (!file_exists($dir)) {
                                $dir_is_empty = true;
                            }
                        }
                    } else {
                        $dir_is_empty = true;
                    }
                    if ($dir_is_empty) {
                        $message = Yii::t('frontend', 'Cache folders cleared');
                        $dirRemoved = \yii\helpers\FileHelper::removeDirectory($dir);
                    }
                }
            }
            $date = date($dateFormat);
            $message_tmp .= "in <b>{$sourcePath}</b> at: <b>{$date}</b>\n";
        }
        $url = Yii::$app->request->absoluteUrl;
        if (!Yii::$app->user->isGuest) {
            $user_id = Yii::$app->user->identity['id'];
            $user_name = Yii::$app->user->identity['username'];
            $user_info = "<i>id:</i> <b>{$user_id}</b> <i>username:</i> <b>{$user_name}</b>";
        } else {
            $user_info = "<b>Guest</b>\n";
        }
        $message_all .= $message . "\n" . $message_tmp;
        $ip = Yii::$app->request->userIP;
        $method = Yii::$app->request->method;
        $message_all .= "\nUser: " . $user_info . "\n";
        $message_all .= "Method: <code>{$method}</code>" . "\n";
        $message_all .= "Ip: <code>{$ip}</code>" . "\n";
        $message_all .= '<a href="' . $url . '">' . $url . '</a>' . "\n";

        //        sendTelegramData('sendMessage', [
        //            'chat_id' => 127566656,
        //            'text' => $message_all,
        //            'parse_mode' => 'HTML'
        //        ]);

        return true;
    }
}

if (!function_exists('_send_error')) {

    function _send_error($title, $message, $exception = [], $app = null)
    {
        Yii::warning("\n\n_send_error\n\n");
        Yii::warning($title);
        Yii::warning($message);
        Yii::warning($exception);
//        d(['title' => $title, 'message' => $message, 'exception' => $exception]);
        return true;
    }
}

if (!function_exists('jsonPrettyPrint')) {
    function jsonPrettyPrint($data = [])
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}


if (!function_exists('encrypt_date')) {

    /**
     * Custom encrypt function
     * return string;
     */
    function encrypt_date()
    {

        $year = intval(date('y'));
        $day = date('z');

        $prefix = ($year * 1000);
        $prefix += $day;

        return $prefix;
    }
}

if (!function_exists('encrypt_unique_number')) {

    /**
     * @param int $a
     * @param null $b
     * @return mixed|null|string|string[]
     */
    function encrypt_unique_number($a = 0, $b = null)
    {

        if (empty($b)) {
            $b = encrypt_date();
        }
        $_1 = ($a + $b);
        $_2 = ($a + $b + 1);
        $_3 = ($_1 * $_2);
        $_4 = ($_3 / 2);
        $result = $_4 + $b;
        $base_convert_32 = base_convert($result, 10, 32);
        $base_convert_32 = mb_strtoupper($base_convert_32);
        return $base_convert_32;
    }
}

if (!function_exists('encrypt_unique_number')) {

    /**
     * @param $number
     * @return array
     */
    function decrypt_unique_number($number)
    {

        $result = [
            'a' => null,
            'b' => null,
        ];

        $base_convert_32 = mb_strtolower($number);
        $number = base_convert($base_convert_32, 32, 10);

        $_1 = (8 * $number);
        $_2 = sqrt($_1 + 1);
        $_3 = ($_2 - 1);
        $_4 = floor($_3 / 2);

        $_5 = ($_4 + 1);
        $_6 = ($_4 * $_5);
        $_7 = ($_6 / 2);
        $_8 = ($number - $_7);

        $_9 = ($_4 - $_8);
        $result['a'] = $_9;
        $result['b'] = $_8;

        return $result;
    }
}

if (!function_exists('clear_phone')) {
    /**
     * @param $phone
     * @return bool|string
     */
    function clear_phone($phone)
    {
        $number = preg_replace('/\D/', '', $phone);
        if (strlen($number) < 9)
            return false;
        return substr($number, -9);
    }
}

if (!function_exists('clear_phone_full')) {
    /**
     * @param $phone
     * @return bool|string
     */
    function clear_phone_full($phone)
    {
        $number = preg_replace('/\D/', '', $phone);

        if ($number && ctype_digit($number) && strlen($number) === 9) {
            $number = '998' . $number;
        }

        if (!$number) return null;

        // Agar 12 xonadan uzun bo‘lsa — oxirgi 12 tasini olamiz
        if (strlen($number) > 12) {
            $number = substr($number, -12);
        }

        // Agar 9 xonali bo‘lsa → 998 qo‘shamiz
        if (strlen($number) === 9) {
            $number = '998' . $number;
        }

        // Agar hali ham 12 xonali bo‘lmasa → noto‘g‘ri
        if (strlen($number) !== 12) {
            return $number;
        }

        return $number;
    }
}

if (!function_exists('clear_card')) {
    /**
     * @param $phone
     * @return bool|string
     */
    function clear_card($phone)
    {
        $number = preg_replace('/\D/', '', $phone);
        if (strlen($number) < 16)
            return false;
        return substr($number, -16);
    }
}

if (!function_exists('clear_card_expire')) {
    /**
     * @param $card_expire
     * @return bool|string
     */
    function clear_card_expire($card_expire)
    {
        $card_expire = preg_replace('/\D/', '', $card_expire);
        if (strlen($card_expire) < 4)
            return false;
        return substr($card_expire, -4);
    }
}

if (!function_exists('_generate_error')) {

    /**
     * @param $errors
     * @return array|string
     */
    function _generate_error($errors = [])
    {
        $flash_errors = null;
        $index = 0;
        if (is_array($errors)) {
            foreach ($errors as $model_error) {
                if (is_array($model_error)) {
                    foreach ($model_error as $error) {
                        if (is_array($error)) {
                            foreach ($error as $error_in) {
                                $flash_errors[$index++] = $error_in;
                            }
                        } else {
                            $flash_errors[$index++] = $error;
                        }
                    }
                } else {
                    $flash_errors[$index++] = $model_error;
                }
            }
        } else {
            $flash_errors = [$errors];
        }
        if (is_array($flash_errors)) {
            return implode(", ", $flash_errors);
        }
        return $flash_errors;
    }
}

if (!function_exists('str_split_unicode')) {

    function str_split_unicode($str, $l = 0)
    {
        if ($l > 0) {
            $ret = array();
            $len = mb_strlen($str, "UTF-8");
            for ($i = 0; $i < $len; $i += $l) {
                $ret[] = mb_substr($str, $i, $l, "UTF-8");
            }
            return $ret;
        }
        return preg_split("//u", $str, -1, PREG_SPLIT_NO_EMPTY);
    }
}

if (!function_exists('translit')) {

    /**
     * Translit UZ-RU RU-UZ
     *
     * @param  string $text
     * @param  string $lang
     * @return string
     */
    function translit($text, $lang = 'uz')
    {

        $rus = array('Ю', 'Я', 'Ч', 'Ш', 'Щ', 'А', 'Б', 'В', 'Г', 'Д', ' Е', 'Е', 'Ё', 'Ж', 'З', 'И', 'Й', 'К', 'Л', 'М', 'Н', 'О', 'П', 'Р', 'С', 'Т', 'У', 'Ф', 'Х', ' Ц', 'Ц', 'Ъ', 'Ы', 'Ь', 'Э', 'ч', 'ш', 'щ', 'ю', 'я', 'а', 'б', 'в', 'г', 'д', ' е', 'е', 'ё', 'ж', 'з', 'и', 'й', 'к', 'л', 'м', 'н', 'о', 'п', 'р', 'с', 'т', 'у', 'ф', 'х', ' ц', 'ц', 'ъ', 'ы', 'ь', 'э', 'Ҳ', 'ҳ', 'Қ', 'қ', 'Ғ', 'ғ', 'Ў', 'ў');

        $lat = array('Yu', 'Ya', 'Ch', 'Sh', 'Sh', 'A', 'B', 'V', 'G', 'D', ' Ye', 'E', 'Yo', 'J', 'Z', 'I', 'Y', 'K', 'L', 'M', 'N', 'O', 'P', 'R', 'S', 'T', 'U', 'F', 'X', ' S', 'Ts', '’', 'I', '', 'E', 'ch', 'sh', 'sch', 'yu', 'ya', 'a', 'b', 'v', 'g', 'd', ' ye', 'e', 'yo', 'j', 'z', 'i', 'y', 'k', 'l', 'm', 'n', 'o', 'p', 'r', 's', 't', 'u', 'f', 'x', ' s', 'ts', '’', 'i', '', 'e', 'H', 'h', 'Q', 'q', 'G’', 'g’', 'O’', 'o’');

        if ($lang == 'uz') {
            return str_replace($rus, $lat, $text);
        } else if ($lang == 'ru') {
            return str_replace($lat, $rus, $text);
        }

        return $text;
    }
}

if (!function_exists('ceiling_custom')) {


    /**
     * @param $number
     * @param $significance
     * @return false|float|int
     */
    function ceiling_custom($number, $significance = 1)
    {
        return (is_numeric($number) && is_numeric($significance)) ? (ceil($number / $significance) * $significance) : false;
    }
}


if (!function_exists('mask_to_phone_format')) {


    /**
     * @param $phoneNumber
     * @return array|string|string[]|null
     */
    function mask_to_phone_format($phoneNumber)
    {
        $phoneNumber = clear_phone_full($phoneNumber);
        $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber);

        if (strlen($phoneNumber) > 10) {
            $countryCode = substr($phoneNumber, 0, strlen($phoneNumber) - 9);
            $areaCode = substr($phoneNumber, -9, 2);
            $nextThree = substr($phoneNumber, -7, 3);
            $lastFour = substr($phoneNumber, -4, 4);

            $phoneNumber = '+' . $countryCode . '(' . $areaCode . ')' . $nextThree . '-' . $lastFour;
        } else if (strlen($phoneNumber) == 10) {
            $areaCode = substr($phoneNumber, 0, 3);
            $nextThree = substr($phoneNumber, 3, 3);
            $lastFour = substr($phoneNumber, 6, 4);

            $phoneNumber = '(' . $areaCode . ') ' . $nextThree . '-' . $lastFour;
        } else if (strlen($phoneNumber) == 7) {
            $nextThree = substr($phoneNumber, 0, 3);
            $lastFour = substr($phoneNumber, 3, 4);

            $phoneNumber = $nextThree . '-' . $lastFour;
        }
        return $phoneNumber;
    }
}


if (!function_exists('_is_target')) {

    /**
     * @param $link
     * @return string|null
     */
    function _is_target($link)
    {
        $target = null;
        if (substr($link, 0, 4) === "http") {
            $target = "_blank";
        }

        return $target;
    }
}

if (!function_exists('post')) {
    function post($params = null)
    {
        return !is_null($params) ? Yii::$app->request->post($params) : Yii::$app->request->post();
    }
}

if (!function_exists('_black_list_phone')) {

    /**
     * @param $force
     * @return string[]
     */
    function _black_list_phone($force = false)
    {
        $black_list_phone = [
            '998111111111',
            '998777777777',
            '998000000000',
            '998900000000',
            '998930000000',
            '998931800000',
            '998942228008',
            '998940000000',
            '998332802002',
            '998909151811',
            '998946744422',
            '998977071102',
            '998900004994',
            '998942244401',
            '998990701515',
            '998977008850',

        ];

        return $black_list_phone;
    }
}

if (!function_exists('_region_list')) {

    /**
     * @param $force
     * @return string[][]
     */
    function _region_list($force = false)
    {
        $_region_list = [
            '248' => [
                '5',
                '10',
                '11',
                //                '12',
            ],
        ];

        return $_region_list;
    }
}



if (!function_exists('debuggerTelegram')) {
    function debuggerTelegram($debugTitle, $params, $errors)
    {
        $text = "\n\n";
        $text .= "$debugTitle\n\n";
        $text .= "Params:\n";
        $text .= "```\n" . jsonPrettyPrint($params) . "\n```\n";
        $text .= "Response:\n";
        $text .= "```\n" . jsonPrettyPrint($errors) . "\n```\n";
        sendTelegramData('sendMessage', [
            'chat_id' => CHAT_ID_ME,
            'text' => $text,
            'parse_mode' => 'Markdown'
        ]);
    }
}




if (!function_exists('isPost')) {
    function isPost()
    {
        return Yii::$app->request->isPost;
    }
}


if (!function_exists('isGet')) {
    function isGet()
    {
        return Yii::$app->request->isGet;
    }
}

if (!function_exists('get')) {
    function get($params = null)
    {
        return !is_null($params) ? Yii::$app->request->get($params) : Yii::$app->request->get();
    }
}


if (!function_exists('checkAndGet')) {
    function checkAndGet($data, $default = null)
    {
        return !empty($data) ? $data : $default;
    }
}

if (!function_exists('removeFirstSlash')) {
    function removeFirstSlash(string $item, $subject = '')
    {
        if (empty($item)) {
            return null;
        }
        return preg_replace('/^\//', $subject, $item);
    }
}

if (!function_exists('formatDate')) {
    function formatDate(string $format, $date, bool $unixTimeStamp = false)
    {
        if (empty($format)) {
            return null;
        }
        if (!$unixTimeStamp) {
            return date($format, strtotime($date));
        }
        return date($format, $date);
    }
}

if (!function_exists('formatSum')) {
    function formatSum($number): ?string
    {
        if (!empty($number))
            return number_format($number, 0, ' ', ' ');
        return null;
    }
}





if (!function_exists('match_pattern_phone_format')) {
    function matchPatternPhoneFormat($phone): ?string
    {
        if (strlen($phone) !== 12 && !is_numeric($phone)) {
            return null;
        } // 998991234567
        return '+' . substr($phone, 0, 3) . ' (' . substr($phone, 3, 2) . ') ' . substr($phone, 5, 3) . '-' . substr($phone, 8, 2) . '-' . substr($phone, 10, 2);
    }
}





if (!function_exists('stringShorter')) {
    function stringShorter($text, $length = 40)
    {
        if (!is_string($text))
            return $text;
        if (mb_strlen($text) > $length) {
            return mb_substr($text, 0, 40) . '...';
        }
        return $text;
    }
}

function _is_target($link)
{
    $target = null;
    if (substr($link, 0, 4) === "http") {
        $target = "_blank";
    }

    return $target;
}



if (!function_exists('getFirstErrorMessage')) {
    function getFirstErrorMessage(array $errors)
    {
        $message = '';
        if (empty($errors))
            return '';
        foreach ($errors as $error) {
            if (!empty($error[0])) {
                $message = $error[0];
                break;
            }
        }
        return $message;
    }
}


if (!function_exists('replaceBrRemoveTag'))
{
    function replaceBrRemoveTag(string $string)
    {
        if (!empty($string))
        {
            $data = str_replace('<p>','',$string);
            $data = str_replace('</p>','',$data);
            $data = str_replace('</b>','',$data);
            $data = str_replace('<b>','',$data);
            return str_replace('<br>', "\n", $data);
        }
        return '';
    }
}

if (!function_exists('decodePhoneNumber'))
{
    function decodePhoneNUmber($phone)
    {
        if (!is_numeric($phone))
            return $phone;
        $data = '998'.$phone;
        return matchPatternPhoneFormat($data);
    }
}

if (!function_exists('_getUserPhoneNumberForForm'))
{
    function _getUserPhoneNumberForForm()
    {
        $phone = Yii::$app->user->identity->username;
        if (is_numeric($phone))
        {
            return '+'.$phone;
        }
        return '+998';
    }
}
if (!function_exists('getFirstNonZeroValueFromArray')){
    function getFirstNonZeroValueFromArray($data)
    {
        $nonZeroValue = null;

        foreach ($data as $value) {
            if ($value !== 0) {
                $nonZeroValue = $value;
                break; // Exit the loop once a non-zero value is found
            }
        }

        return $nonZeroValue;
    }
}

if (!function_exists('detectOwnerTypeSmart')){

    function detectOwnerTypeSmart(?string $pinfl, ?string $inn, ?string $gov)
    {
        $FIZ = \backend\modules\policy\models\PolicyOsgo::LEGAL_TYPE_FIZ; // physical
        $YUR = \backend\modules\policy\models\PolicyOsgo::LEGAL_TYPE_YUR; // legal

        // 1) PINFL 14 xonali bo‘lsa → 100% fiz
        $pinfl = preg_replace('/\D/', '', (string)$pinfl);
        if ($pinfl && strlen($pinfl) === 14) return $FIZ;

        $gov = strtoupper(trim((string)$gov));

        // 2) gov_number patternlari
        if (preg_match('/^[0-9]{2}[A-Z][0-9]{3}[A-Z]{2}$/', $gov)) return $FIZ;
        if (preg_match('/^[0-9]{5}[A-Z]{3}$/', $gov)) return $YUR;
        if (preg_match('/^[A-Z]{3}[0-9]{3}$/', $gov)) return $YUR;

        if (preg_match('/^[0-9]{2}[A-Z][0-9]{6}$/', $gov)) {
            $third = substr($gov, 2, 1);
            if ($third == 'M') return $YUR;
            if ($third == 'H') return $FIZ;
            if ($inn) return $YUR;
            return $FIZ;
        }

        // 3) INN bo‘lsa → yuridik
        if ($inn) return $YUR;


        // default
        return $FIZ;
    }

}


if (!function_exists('extractPrefix')){
    function extractPrefix($govNumber)
    {
        if (!$govNumber) return null;
        if (preg_match('/^(\d{2})/', $govNumber, $m)) {
            return (int)$m[1];
        }
        return null;
    }
}


if (!function_exists('getRegionTerritoryByPrefix')){

    /**
     * Get region/territory by prefix using cache and DB fallback
     */
    function getRegionTerritoryByPrefix($prefix)
    {
        if ($prefix === null) return null;
        $cacheKey = 'prefix_map_' . $prefix;
        $cached = Yii::$app->cache->get($cacheKey);
        if ($cached !== false) return $cached;

        $row = (new \yii\db\Query())
            ->from('{{%region_prefix_map}}')
            ->where(['prefix' => $prefix])
            ->one();

        Yii::$app->cache->set($cacheKey, $row ?: null, 86400);
        return $row;
    }
}


if (!function_exists('buildFullName')){
    /**
     * @param $last
     * @param $first
     * @param $middle
     * @return string|null
     */
    function buildFullName($last, $first, $middle)
    {
        $parts = array_filter([
            trim($last ?? ''),
            trim($first ?? ''),
            trim($middle ?? '')
        ]);

        if (empty($parts)) {
            return null;
        }

        return implode(' ', $parts);
    }
}

if (!function_exists('check_valid_date')) {
    /**
     * Checks if the given date string is valid in DD.MM.YYYY format
     * Oracle equivalent: check_valid_date
     *
     * @param string $date Date string in DD.MM.YYYY format
     * @return string Returns the date if valid, '0' if invalid
     */
    function check_valid_date($date)
    {
        try {
            if (empty($date)) {
                return '0';
            }

            // Parse the date in DD.MM.YYYY format
            $parts = explode('.', $date);
            if (count($parts) !== 3) {
                return '0';
            }

            $day = (int)$parts[0];
            $month = (int)$parts[1];
            $year = (int)$parts[2];

            // Validate using checkdate (month, day, year)
            if (checkdate($month, $day, $year)) {
                return $date;
            }

            return '0';
        } catch (\Exception $e) {
            return '0';
        }
    }
}

if (!function_exists('check_pinfl')) {
    /**
     * Validates PINFL (Personal Identification Number)
     * Oracle equivalent: check_pinfl (improved version)
     *
     * PINFL structure (14 digits):
     * - Position 1: Century/Gender code (1-2 = 18xx, 3-4 = 19xx, 5-6 = 20xx)
     * - Positions 2-3: Day of birth
     * - Positions 4-5: Month of birth
     * - Positions 6-7: Year of birth (last 2 digits)
     * - Positions 8-13: Serial number
     * - Position 14: Check digit
     *
     * @param string $pinfl 14-digit PINFL
     * @return int Returns 1 if valid, 0 if invalid
     */
    function check_pinfl($pinfl)
    {
        try {
            $result = 0;

            // Check if PINFL is exactly 14 characters and numeric
            if (strlen($pinfl) !== 14 || !is_numeric($pinfl)) {
                return 0;
            }

            // Get first digit to determine century
            $firstDigit = (int)substr($pinfl, 0, 1);

            // Check if first digit is valid (1-6)
            if ($firstDigit < 1 || $firstDigit > 6) {
                return 0;
            }

            // Determine century based on first digit
            $yearPrefix = '20'; // Default for 5, 6
            if (in_array($firstDigit, [3, 4])) {
                $yearPrefix = '19';
            } elseif (in_array($firstDigit, [1, 2])) {
                $yearPrefix = '18';
            }

            // Extract date parts
            $day = substr($pinfl, 1, 2);
            $month = substr($pinfl, 3, 2);
            $year = substr($pinfl, 5, 2);

            // Construct full date with correct century prefix
            $fullDate = $day . '.' . $month . '.' . $yearPrefix . $year;

            // Validate the date
            if (check_valid_date($fullDate) === '0') {
                return 0;
            }

            // Calculate checksum
            // Weights: [7, 3, 1, 7, 3, 1, 7, 3, 1, 7, 3, 1, 7]
            $weights = [7, 3, 1, 7, 3, 1, 7, 3, 1, 7, 3, 1, 7];
            $sum = 0;

            for ($i = 0; $i < 13; $i++) {
                $digit = (int)substr($pinfl, $i, 1);
                $sum += $digit * $weights[$i];
            }

            // Oracle formula: mod((sum/10), 1) * 10 = check_digit
            // This is equivalent to: sum % 10
            $checkDigit = (int)substr($pinfl, 13, 1);
            $calculatedCheck = $sum % 10;

            if ($calculatedCheck === $checkDigit) {
                $result = 1;
            }

            return $result;
        } catch (\Exception $e) {
            return 0;
        }
    }
}


