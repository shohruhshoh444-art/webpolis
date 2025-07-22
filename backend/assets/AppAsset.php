<?php

namespace backend\assets;

use Yii;
use yii\web\AssetBundle;

/**
 * Main backend application asset bundle.
 */
class AppAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'datepicker/dist/datepicker.css',
        'css/site.css',
        'themes/v1/assets/styles/main.css',
    ];
    public $js = [
        'datepicker/dist/datepicker.js',
        'js/jquery.mask.min.js',
        'js/main.js',
        'themes/v1/assets/script/main.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',
        'backend\extensions\adminlte\assets\AdminLteAsset'
    ];

    public function init()
    {
        parent::init();

        $v = '?v=0.0.1';
        foreach ($this->css as $key => $path) {
            $file_path = Yii::getAlias('@webroot/'.$path);
            if (file_exists($file_path)) {
                $v = '?v=' . filemtime($file_path);
            }
            $this->css[$key] = $path.$v;
        }
        foreach ($this->js as $key => $path) {
            $file_path = Yii::getAlias('@webroot/'.$path);
            if (file_exists($file_path)) {
                $v = '?v=' . filemtime($file_path);
            }
            $this->js[$key] = $path.$v;
        }
    }

}
