<?php

namespace frontend\assets;

use Yii;
use yii\web\AssetBundle;

/**
 * BusinessTaxAsset bundle for the Theme BusinessTax css and js files.
 */
class V1AgentAsset extends V1Asset
{
    public function init()
    {
        parent::init();

        // Remove specific files from the V1Asset bundle
        $this->css = array_filter($this->css, function ($file) {
            return strpos($file, 'datepicker') === false;  // Remove datepicker CSS
        });

        $this->js = array_filter($this->js, function ($file) {
            return strpos($file, 'datepicker') === false;  // Remove datepicker JS
        });
    }

}
