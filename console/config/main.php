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
        '@npm'   => '@vendor/npm-asset',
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
        'log' => [
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning', 'info'],
                ],
                // Console target
                [
                    'class' => 'yii\log\ConsoleTarget',
                    'levels' => ['error', 'warning', 'info'],
                    'exportInterval' => 1, // har bir logni tezda chiqarish
                ],
            ],
        ],
    ],
    'params' => $params,
];
