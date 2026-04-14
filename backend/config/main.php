<?php
$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

return [
    'id' => 'app-backend',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'backend\controllers',
    'language' => 'uz-UZ',
    'bootstrap' => [
        'log',
        'languagepicker',
    ],
    'modules' => [
        'admin' => [
            'class' => 'mdm\admin\Module',
            'controllerMap' => [
                'assignment' => [
                    'class' => 'mdm\admin\controllers\AssignmentController',
                    'idField' => 'id',
                    'usernameField' => 'username',
                ],
            ],
            'mainLayout' => '@app/views/layouts/main.php',
        ],
        'translatemanager' => [
            'class' => 'backend\modules\translatemanager\Module',
            'allowedIPs' => ['*',],
            'ignoredCategories' => [
                'yii',
                'language',
                'rbac-admin',
                'kvbase',
                'kvselect',
            ],
        ],
        'handbook' => [
            'class' => 'backend\modules\handbook\Module',
        ],
        'policy' => [
            'class' => 'backend\modules\policy\Module',
        ],
        'payment' => [
            'class' => 'backend\modules\payment\Module',
        ],
        'telegram' => [
            'class' => 'backend\modules\telegram\Module',
        ],
        'gridview' => [
            'class' => 'kartik\grid\Module',
        ],
        'user' => [
            'class' => 'backend\modules\user\Module',
        ],
    ],
    'components' => [
        'request' => [
            'csrfParam' => '_csrf-backend',
            'baseUrl' => '/mypanel',
        ],
        'user' => [
            'identityClass' => 'common\models\User',
            'enableAutoLogin' => true,
            'identityCookie' => [
                'name' => '_identity-backend',
                'httpOnly' => true,
                'path' => '/mypanel', // faqat mypanel uchun
            ],
        ],
        'session' => [
            // this is the name of the session cookie used for login on the backend
            'name' => 'advanced-backend',
            'cookieParams' => [
                'httpOnly' => true,
                'path' => '/mypanel', // mypanel sessiya cookie faqat shu yo‘lda ishlasin
            ],
            'timeout' => 3600 * 24 * 1, //session expire 7 days
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
            'keyPrefix' => 'advanced_backend_cache', // qo‘shib qo‘yish kerak
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['info', 'warning', 'error'],
                    'categories' => ['coin-system'],
                    'logFile' => '@runtime/logs/coin-system.log',
                    'maxFileSize' => 1024 * 10, // 10MB
                    'maxLogFiles' => 5,
                ],
                // Balance payment logs — catches Payme/Click webhook and CheckPolicy cron saves
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['info', 'warning', 'error'],
                    'categories' => ['balance-payment'],
                    'logFile' => '@runtime/logs/balance-payment.log',
                    'maxFileSize' => 1024 * 10, // 10MB
                    'maxLogFiles' => 5,
                    'logVars' => [],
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
        'urlManager' => [
            'scriptUrl' => '/mypanel/index.php',
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [],
        ],
        'assetManager' => [
            'bundles' => [
                'backend\extensions\adminlte\assets\AdminLteAsset' => [
                    'skin' => 'skin-blue',
                ],
                'yii\web\JqueryAsset' => [
                    'sourcePath' => '@webroot/themes/v1',
                    'js' => [
                        'assets/script/jquery-3.6.3.js',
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
    'as access' => [
        'class' => 'mdm\admin\components\AccessControl',
        'allowActions' => [
            'site/login',
            'site/logout',
            'site/error',
            'site/request-password-reset-sms',
            'site/reset-password-sms',
            'telegram/handler/index',
        ]
    ],
    'params' => $params,
    'controllerMap' => [
        'elfinder' => [
            'class' => 'mihaildev\elfinder\PathController',
            'access' => ['@'],
            'plugin' => [
                [
                    'class' => '\mihaildev\elfinder\plugin\Sluggable',
                    'lowercase' => true,
                    'replacement' => '-'
                ]
            ],
            'root' => [
                'baseUrl' => '@uploadsUrl',
                'basePath' => '@uploadsPath',
                'path' => '/',
                'name' => 'Files'
            ],
            'watermark' => [
                'source' => __DIR__ . '/logo.png', // Path to Water mark image
                'marginRight' => 5,          // Margin right pixel
                'marginBottom' => 5,          // Margin bottom pixel
                'quality' => 95,         // JPEG image save quality
                'transparency' => 70,         // Water mark image transparency ( other than PNG )
                'targetType' => IMG_GIF | IMG_JPG | IMG_PNG | IMG_WBMP, // Target image formats ( bit-field )
                'targetMinPixel' => 200         // Target image minimum pixel size
            ]
        ]
    ],
];
