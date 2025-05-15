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
        'styles/nice-select2.css',
        'styles/swiper-bundle.min.css',
        'styles/box-icons.min.css',
        'styles/self/pretty-checkbox.css',
        'styles/self/icon.css',
        'styles/self/aos.css',
        'assets/styles/main.css',
        'assets/styles/breakpoints.css',
        'styles/select2.min.css',
//        'styles/self/additionalClasses.css',
    ];
    public $js = [
        'datepicker/dist/datepicker.js',
        /*'scripts/components/main.js',*/
        'scripts/self/swiper-bundle.min.js',
        'scripts/box-icons.min.js',
        'scripts/nice-select2.js',
        'js/jquery.mask.min.js',
        'js/bootstrap-notify.min.js',
        'scripts/self/lottie-player.js',
        'assets/script/main.js',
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
