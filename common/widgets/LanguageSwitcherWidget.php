<?php
namespace common\widgets;
/**
 * Created by PhpStorm.
 * User: Shohrux Haqberdiyev
 * Date: 20.05.2022
 * Time: 0:11
 */

use backend\modules\translatemanager\models\Language;
use yii\base\Widget;
use Yii;

class LanguageSwitcherWidget extends Widget
{
    public $languages;
    public $native = true;
    public $short = true;
    public $flag = true;
    public $container_tag = 'li';
    public $container_class = null;
    public $is_front = false;
    public $is_mobile = false;
    public $anchor_class = "";

    public function init()
    {
        parent::init();
        if ($this->languages === null) {
            $cache_db = !empty(Yii::$app->params['cache']['db.language']) ? Yii::$app->params['cache']['db.language'] : null;
            if ($cache_db) {
                $languages_ = Language::getDb()->cache(function ($db) {
                    return Language::find()
                        ->select(['language','language_id','name_ascii as name','name as native'])
                        ->where(['status'=>Language::STATUS_ACTIVE])
                        ->orderBy('country')
                        ->indexBy('language')
                        ->asArray()
                        ->all();
                },$cache_db);
            } else {
                $languages_ = Language::find()
                    ->select(['language','language_id','name_ascii as name','name as native'])
                    ->where(['status'=>Language::STATUS_ACTIVE])
                    ->orderBy('country')
                    ->indexBy('language')
                    ->asArray()
                    ->all();
            }

            $this->languages = $languages_;
        }

    }

    public function run()
    {
        return $this->render('language',[
            'languages' => $this->languages,
            'short' => $this->short,
            'native' => $this->native,
            'flag' => $this->flag,
            'is_front' => $this->is_front,
            'is_mobile' => $this->is_mobile,
            'container_tag' => $this->container_tag,
            'container_class' => $this->container_class,
            'anchor_class' => $this->anchor_class,  // You can add your custom class for anchor tag  // example: 'nav-link-sm d-flex align-items-center fw-bold column-gap-2 dropdown-toggle dropdown-toggle-not pe-3'  // example: 'nav-link-sm d-flex align-items-center fw-bold column-gap-2 dropdown-toggle dropdown-toggle-not pe-3'

        ]);
    }

}