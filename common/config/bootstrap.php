<?php

Yii::setAlias('@common', dirname(__DIR__));
Yii::setAlias('@frontend', dirname(dirname(__DIR__)) . '/frontend');
Yii::setAlias('@backend', dirname(dirname(__DIR__)) . '/backend');
Yii::setAlias('@console', dirname(dirname(__DIR__)) . '/console');

if (!defined('YII_ENV_DOMAIN')) define('YII_ENV_DOMAIN', 'frontend');
if (!defined('CHAT_ID_ME')) define('CHAT_ID_ME', '123456789');
if (!defined('LOCAL_DOMAIN')) define('LOCAL_DOMAIN', false);

if (!function_exists('is_front')) {
    function is_front() {
        return Yii::$app->controller->id === 'site' && Yii::$app->controller->action->id === 'index';
    }
}


//language
if (!function_exists('_lang')) {
    function _lang() {
        return isset(Yii::$app->language) ? substr(Yii::$app->language, 0, 2) : 'uz';
    }
}

if (!function_exists('is_mobile_app')) {
    function is_mobile_app() { return false; }
}

if (!function_exists('_date_current')) {
    function _date_current() { return date('Y-m-d H:i:s'); }
}

if (!function_exists('clear_phone_full')) {
    function clear_phone_full($phone) {
        return preg_replace('/[^0-9]/', '', (string)$phone);
    }
}
