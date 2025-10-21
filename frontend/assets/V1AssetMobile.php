<?php

namespace frontend\assets;

use Yii;
use yii\web\AssetBundle;

/**
 * BusinessTaxAsset bundle for the Theme BusinessTax css and js files.
 */
class V1AssetMobile extends AssetBundle
{
    public $basePath = '@webroot/themes/v1';
    public $baseUrl = '@web/themes/v1';
    public $css = [
        'assets/styles/main.css',
        'assets/css/seasons.css',
//        'assets/css/santaRoot.css',
//        'assets/css/santa.css',
        'assets/css/snow.css',
        'assets/css/rain.css',
        'assets/styles/bootstrap.min.css',
        'assets/styles/root.css',
        'assets/styles/style.css',
        'assets/styles/swiper-bundle.min.css',
    ];
    public $js = [
        'datepicker/dist/datepicker.js',

        'assets/js/bootstrap.bundle.min.js',

        'assets/js/TweenMax.min.js',
        'assets/js/seasons.js',
        'assets/js/santa.js',

//        'assets/js/bird.min.js',
//        'assets/js/bird2.min.js',
//        'assets/js/bird3.min.js',
//        'assets/js/bird4.min.js',
        'assets/js/main.js',
        'assets/script/main.js',
        'assets/js/swiper-bundle.min.js',
//        'assets/js/santa.js',

    ];
    public $depends = [
        'yii\web\YiiAsset',
        'yii\bootstrap\BootstrapAsset',
    ];

    public function init()
    {
        parent::init();

        $v = '?v=0.0.1';
        foreach ($this->css as $key => $path) {
            $file_path = Yii::getAlias('@webroot/themes/v1/' . $path);
            if (file_exists($file_path)) {
                $v = '?v=' . filemtime($file_path);
            }
            $this->css[$key] = $path . $v;
        }
        foreach ($this->js as $key => $path) {
            $file_path = Yii::getAlias('@webroot/themes/v1/' . $path);
            if (file_exists($file_path)) {
                $v = '?v=' . filemtime($file_path);
            }
            $this->js[$key] = $path . $v;
        }
    }

}
