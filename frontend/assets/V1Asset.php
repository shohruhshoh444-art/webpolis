<?php

namespace frontend\assets;

use Yii;
use yii\web\AssetBundle;

/**
 * BusinessTaxAsset bundle for the Theme BusinessTax css and js files.
 */
class V1Asset extends AssetBundle
{
    public $basePath = '@webroot/themes/v1';
    public $baseUrl = '@web/themes/v1';
    public $css = [
        'datepicker/dist/datepicker.css',
        'styles/swiper-bundle.min.css',
        'assets/styles/bootstrap.min.css',
        'assets/styles/main.css',
        'assets/styles/root.css',
        'assets/styles/style.css',
        'assets/styles/swiper-bundle.min.css',
        'assets/css/seasons.css',
//        'assets/css/santaRoot.css',
//        'assets/css/santa.css',
        'assets/css/snow.css',
        'assets/css/rain.css',

    ];
    public $js = [
        'datepicker/dist/datepicker.js',
        /*'scripts/components/main.js',*/
        'scripts/self/swiper-bundle.min.js',
        'scripts/box-icons.min.js',
        'assets/js/TweenMax.min.js',
        'assets/js/seasons.js',
        'scripts/nice-select2.js',
        'js/jquery.mask.min.js',
        'js/bootstrap-notify.min.js',
        'scripts/self/lottie-player.js',
        'assets/script/main.js',
//        'assets/js/seasons.js',
//        'assets/js/bird.min.js',
//        'assets/js/bird2.min.js',
//        'assets/js/bird3.min.js',
//        'assets/js/bird4.min.js',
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
            $file_path = Yii::getAlias('@webroot/themes/v1/'.$path);
            if (file_exists($file_path)) {
                $v = '?v=' . filemtime($file_path);
            }
            $this->css[$key] = $path.$v;
        }
        foreach ($this->js as $key => $path) {
            $file_path = Yii::getAlias('@webroot/themes/v1/'.$path);
            if (file_exists($file_path)) {
                $v = '?v=' . filemtime($file_path);
            }
            $this->js[$key] = $path.$v;
        }
    }

}
