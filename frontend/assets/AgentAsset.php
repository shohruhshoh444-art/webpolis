<?php

namespace frontend\assets;

use Yii;
use yii\web\AssetBundle;

/**
 * Main frontend application asset bundle.
 */
class AgentAsset extends AssetBundle
{
    public $basePath = '@webroot/themes/v1/agent';
    public $baseUrl = '@web/themes/v1/agent';
    public $css = [
        'css/sidebars.css',
        'css/dashboard.css',
        'css/lightbox.css',
    ];
    public $js = [
        'js/sidebars.js',
        'js/lightbox.js',
    ];
    public $depends = [
        'frontend\assets\V1AgentAsset',
    ];

    public function init()
    {
        parent::init();

        $v = '?v=0.0.1';
        foreach ($this->css as $key => $path) {
            $file_path = Yii::getAlias('@webroot/themes/v1/agent/'.$path);
            if (file_exists($file_path)) {
                $v = '?v=' . filemtime($file_path);
            }
            $this->css[$key] = $path.$v;
        }
        foreach ($this->js as $key => $path) {
            $file_path = Yii::getAlias('@webroot/themes/v1/agent/'.$path);
            if (file_exists($file_path)) {
                $v = '?v=' . filemtime($file_path);
            }
            $this->js[$key] = $path.$v;
        }
    }

}
