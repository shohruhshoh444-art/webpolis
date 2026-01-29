<?php

use himiklab\sitemap\behaviors\SitemapBehavior;

$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

return [
    'id' => 'app-frontend',
    'basePath' => dirname(__DIR__),
    'language' => 'uz-UZ',
    'bootstrap' => [
        'log',
        'languagepicker',
    ],
    'controllerNamespace' => 'frontend\controllers',
    'homeUrl' => '/',
    'modules' => [
        'sitemap' => [
            'class' => 'himiklab\sitemap\Sitemap',
            'urls' => [
                [
                    'loc' => '/',
                    'priority' => 1,
                ],
                [
                    'loc' => '/policy/osgo/calculate',
                    'priority' => 0.9,
                    'changefreq' => SitemapBehavior::CHANGEFREQ_DAILY,
                    'lastmod' => time(),
                ],
                [
                    'loc' => '/policy/travel/calculate',
                    'priority' => 0.9,
                    'changefreq' => SitemapBehavior::CHANGEFREQ_DAILY,
                    'lastmod' => time(),
                ],
                [
                    'loc' => '/policy/sport/calculate',
                    'priority' => 0.9,
                    'changefreq' => SitemapBehavior::CHANGEFREQ_DAILY,
                    'lastmod' => time(),
                ],
                [
                    'loc' => '/policy/accident/calculate',
                    'priority' => 0.9,
                    'changefreq' => SitemapBehavior::CHANGEFREQ_DAILY,
                    'lastmod' => time(),
                ],
                [
                    'loc' => '/policy/osgop/calculate',
                    'priority' => 0.9,
                    'changefreq' => SitemapBehavior::CHANGEFREQ_DAILY,
                    'lastmod' => time(),
                ],
                [
                    'loc' => '/policy/osgor/calculate',
                    'priority' => 0.9,
                    'changefreq' => SitemapBehavior::CHANGEFREQ_DAILY,
                    'lastmod' => time(),
                ],
            ],
        ],
        'policy' => [
            'class' => 'frontend\modules\policy\Module',
        ],
        'agent' => [
            'class' => 'frontend\modules\agent\Module',
        ],
        'payment' => [
            'class' => 'frontend\modules\payment\Module',
        ],
        'sms' => [
            'class' => 'frontend\modules\sms\Module',
        ],
        'v1' => [
            'class' => 'frontend\modules\v1\Module',
        ],
        'gridview' => [
            'class' => 'kartik\grid\Module',
        ],
    ],
    'components' => [
        'request' => [
//            'hostInfo' => 'https://webpolis.uz',
            'csrfParam' => '_csrf-frontend-web',
            'baseUrl' => '',
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ]
        ],
        'user' => [
            'identityClass' => 'common\models\User',
            'enableAutoLogin' => true,
            'identityCookie' => [
                'name' => '_identity-frontend-web',
                'httpOnly' => true,
                'path' => '/', // faqat frontend uchun
            ],
            'loginUrl' => ['/customer/login'], // Set your custom login URL here
            'on afterLogin' => function ($event) {
                Yii::warning("User #{$event->identity->id} login qildi", 'auth');
                Yii::$app->session->regenerateID(true); // eski sessiyani buzadi
            },
            'on afterLogout' => function ($event) {
                // eski sessiyani butunlay yo‘qotish
                Yii::warning("User #{$event->identity->id} logout qildi", 'auth');
                Yii::$app->session->destroy();
            },
        ],
        'session' => [
            // this is the name of the session cookie used for login on the frontend
            'name' => 'advanced-frontend-web',
            'cookieParams' => [
                'httpOnly' => true,
                'path' => '/', // frontend sessiya cookie faqat shu yo‘lda ishlasin
            ],
            'timeout' => 3600 * 24 * 1, //session expire 7 days
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
            'keyPrefix' => 'advanced_frontend_web_cache', // qo‘shib qo‘yish kerak
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
                // Coin system logs (predictions and awards)
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['info', 'warning', 'error'],
                    'categories' => ['coin-system'],
                    'logFile' => '@runtime/logs/coin-system.log',
                    'maxFileSize' => 1024 * 10, // 10MB
                    'maxLogFiles' => 5,
                ],
                // Balance payment logs
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['info', 'warning', 'error'],
                    'categories' => ['balance-payment'],
                    'logFile' => '@runtime/logs/balance-payment.log',
                    'maxFileSize' => 1024 * 10, // 10MB
                    'maxLogFiles' => 5,
                    'logVars' => [], // Disable logging of global vars like $_SERVER, $_POST etc to keep it clean
                ],
            ],
        ],
        'languagepicker' => [
            'class' => 'common\components\languagepicker\Component',
            'languages' => function () {
                return \backend\modules\translatemanager\models\Language::getLanguageNames(true);
            }
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'view' => [
            'theme' => [
                'basePath' => '@app/themes/v1',
                'baseUrl' => '@web/themes/v1',
                'pathMap' => [
                    '@app/views' => '@app/themes/v1',
                ],
            ],
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                '/maintenance' => 'site/maintenance',
                '<module:policy>/<controller:\w+>/<action:[\w\-]+>' => '<module>/<controller>/<action>',
                '<module:agent>/<controller:\w+>/<action:[\w\-]+>' => '<module>/<controller>/<action>',
                '<module:payment>/<controller:\w+>/<action:\w+>' => '<module>/<controller>/<action>',
                '<module:v1>/<controller:\w+>/<action:\w+>' => '<module>/<controller>/<action>',
                '<controller:\w+>/<action:\w+>/<slug:\w+>' => '<controller>/<action>',
                '<controller:\w+>/<action:\w+>/<id:\d+>' => '<controller>/<action>',
                '<controller:\w+>/<action:\w+>' => '<controller>/<action>',
                '<controller:a>/<code:[^/]+>' => '<controller>/index',
                '<controller:p>/<p:[^/]+>' => '<controller>/index',
                '<controller:rules>/<slug:[^/]+>' => '<controller>/view',
                ['pattern' => 'sitemap', 'route' => 'sitemap/default/index', 'suffix' => '.xml'],
                'request-password-reset-sms' => 'site/request-password-reset-sms',
                'reset-password-sms/<phone:\d+>' => 'site/reset-password-sms',
            ],
        ],
        'assetManager' => [
            'bundles' => [
                'yii\web\JqueryAsset' => [
                    'sourcePath' => '@webroot/themes/v1',
                    'js' => [
//                        'assets/script/jquery-3.6.3.js',
                        'https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js',
                        'https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js',
                    ]
                ],
                'yii\bootstrap\BootstrapAsset' => [
                    'sourcePath' => '@webroot/themes/v1',
                    'css' => [
                        'assets/styles/bootstrap.min.css'
                    ],
                    'js' => [
                        'assets/script/bootstrap.bundle.min.js'
                    ],
                ],
                'yii\bootstrap\BootstrapPluginAsset' => [
                    'sourcePath' => '@webroot/themes/v1',
                    'css' => [
                        'assets/styles/bootstrap.min.css'
                    ],
                    'js' => [
                        //                        'assets/script/bootstrap.bundle.min.js'
                    ],
                ],
                'yii\bootstrap4\BootstrapAsset' => [
                    'sourcePath' => '@webroot/themes/v1',
                    'css' => [
                        'assets/styles/bootstrap.min.css'
                    ],
                    'js' => [
                        'assets/script/bootstrap.bundle.min.js'
                    ],
                ],
                'yii\bootstrap4\BootstrapPluginAsset' => [
                    'sourcePath' => '@webroot/themes/v1',
                    'css' => [
                        'assets/styles/bootstrap.min.css'
                    ],
                    'js' => [
                        'assets/script/bootstrap.bundle.min.js'
                    ],
                ],
            ],
        ],
    ],
    'params' => $params,
    'on beforeRequest' => function ($event) {
        if (!empty(Yii::$app->params['maintenance']) && (Yii::$app->request->pathInfo !== 'site/maintenance')) {
            Yii::$app->response->redirect(['/site/maintenance'])->send();
            Yii::$app->end();
        }
    },

];
