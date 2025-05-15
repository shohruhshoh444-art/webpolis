<?php

namespace backend\modules\policy\assets;
use Yii;
use yii\web\AssetBundle;

class OsgoAsset extends AssetBundle
{

    public $sourcePath = '@backend/modules/policy/public';
    public $css = ['css/osgo.css'];
    public $js = ['js/osgo.js'];


    public $depends = [
        'backend\modules\policy\assets\PolicyModuleAsset',
    ];


    public function init()
    {
        parent::init();

        $v = '?v=0.0.1';
        foreach ($this->css as $key => $path) {
            $file_path = Yii::getAlias("{$this->sourcePath}/".$path);
            if (file_exists($file_path)) {
                $v = '?v=' . filemtime($file_path);
            }
            $this->css[$key] = $path.$v;
        }
        foreach ($this->js as $key => $path) {
            $file_path = Yii::getAlias("{$this->sourcePath}/".$path);
            if (file_exists($file_path)) {
                $v = '?v=' . filemtime($file_path);
            }
            $this->js[$key] = $path.$v;
        }
    }

}