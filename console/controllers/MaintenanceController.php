<?php

namespace console\controllers;

use yii\console\Controller;

class MaintenanceController extends Controller
{
    public function actionEnable()
    {
        $file = \Yii::getAlias('@app/runtime/maintenance.lock');
        touch($file);
        echo "Maintenance mode enabled.\n";
    }

    public function actionDisable()
    {
        $file = \Yii::getAlias('@app/runtime/maintenance.lock');
        if (file_exists($file)) {
            unlink($file);
            echo "Maintenance mode disabled.\n";
        } else {
            echo "Maintenance mode was not enabled.\n";
        }
    }
}
