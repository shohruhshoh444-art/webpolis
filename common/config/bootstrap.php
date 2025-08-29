<?php
Yii::setAlias('@common', dirname(__DIR__));
Yii::setAlias('@frontend', dirname(dirname(__DIR__)) . '/frontend');
Yii::setAlias('@backend', dirname(dirname(__DIR__)) . '/backend');
Yii::setAlias('@console', dirname(dirname(__DIR__)) . '/console');

Yii::setAlias('@rootDir', dirname(dirname(__DIR__)));
Yii::setAlias('@uploadsUrl', '/uploads');
Yii::setAlias('@uploadsPath', dirname(dirname(__DIR__)) . Yii::getAlias('@uploadsUrl'));
Yii::setAlias('@baseRootPath', dirname(__DIR__, 2));

if (isset($_SERVER['HTTP_HOST'])) {
    $host = $_SERVER['HTTP_HOST'];

    if (strpos($host, 'admin.') === 0) {
        // Admin subdomain uchun
        define('YII_ENV_DOMAIN', 'backend');
    } elseif (strpos($host, 'agent.') === 0) {
        // Agent subdomain uchun
        define('YII_ENV_DOMAIN', 'agent');
    } else {
        // Default frontend
        define('YII_ENV_DOMAIN', 'frontend');
    }
}
