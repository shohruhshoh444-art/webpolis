<?php
$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

return [
    'id' => 'app-console',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'console\controllers',
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
    ],
    'controllerMap' => [
        'fixture' => [
            'class' => 'yii\console\controllers\FixtureController',
            'namespace' => 'common\fixtures',
        ],
        'migrate' => [
            'class' => 'yii\console\controllers\MigrateController',
            'migrationNamespaces' => [
                'common\library\request_logger\migrations',
                'common\library\currency\currency_cbu\migrations',
                'common\library\payment\migrations',
                'backend\modules\handbook\migrations',
                'backend\modules\policy\migrations',
                'backend\modules\telegram\migrations',
                'frontend\modules\sms\migrations'
            ],
        ],
    ],
    'components' => [
        'cache' => [
            'class' => 'yii\caching\FileCache',
            'keyPrefix' => 'advanced_console_wp_cache', // qo‘shib qo‘yish kerak
        ],
        'log' => [
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning', 'info'],
                    'except' => [
                        'yii\db\Command::query',
                        'yii\db\Command::execute',
                        'yii\db\Connection::*',
                    ],
                ],
                // Balance payment logs — catches ledger backfill and cron-triggered saves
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
        'urlManager' => [
            'class' => yii\web\UrlManager::class,
            'hostInfo' => 'https://webpolis.uz',
            'baseUrl' => '/',
            'enablePrettyUrl' => true,
            'showScriptName' => false,
        ],
    ],
    'params' => $params,
];
