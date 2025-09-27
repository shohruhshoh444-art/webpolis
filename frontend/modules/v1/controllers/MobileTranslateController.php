<?php

namespace frontend\modules\v1\controllers;

use backend\modules\translatemanager\models\LanguageSource;
use backend\modules\translatemanager\models\LanguageTranslate;
use common\models\Settings;
use Yii;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\Cors;
use yii\rest\ActiveController;
use yii\web\Response;

class MobileTranslateController extends ActiveController
{
    public $modelClass = 'backend\models\post\Posts';

    public function init()
    {
        parent::init();
        Yii::$app->user->enableSession = false;
    }

    public function actions()
    {
        $action = parent::actions();
        unset($action['index']);
        unset($action['create']);
        unset($action['view']);
        unset($action['update']);
        unset($action['delete']);
    }

    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_JSON;
        $behaviors['contentNegotiator']['languages'] = fullLangList();
        $behaviors['corsFilter'] = [
            'class' => Cors::class,
            'cors' => [
                'Origin' => ['*'],
                'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
                'Access-Control-Request-Headers' => ['*'],
                'Access-Control-Allow-Credentials' => true,
            ],
        ];

        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
            'except' => ['get-all-text','full-text',]
        ];

        return $behaviors;
    }

    public function actionGetAllText(): array
    {
        $text = [];
        $textVersion = Settings::getValueByKey(Settings::KEY_MOBILE_TEXT_VERSION);
        $languageSources = LanguageSource::find()->andWhere(['category' => LanguageSource::CATEGORY_MOBILE_APP])->all();
        foreach ($languageSources as $languageSource){
            /**@var LanguageSource $languageSource */
            $key = $languageSource->message;
            $value = !empty($languageSource->languageTranslateByLang->translation) ? $languageSource->languageTranslateByLang->translation : $key;
            $text = array_merge($text,[$key => $value]);
        }
        $response = [
            'text_version' => (int)$textVersion,
            'text' => $text
        ];
        return _response_out(Yii::t('policy','Get All Text'),$response);
    }
    public function actionFullText(): array
    {
        $text_uz = [];
        $text_ru = [];
        $textVersion = Settings::getValueByKey(Settings::KEY_MOBILE_TEXT_VERSION);
        $languageSources = LanguageSource::find()->andWhere(['category' => LanguageSource::CATEGORY_MOBILE_APP])->all();
        foreach ($languageSources as $languageSource){
            /**@var LanguageSource $languageSource */
            $key = $languageSource->message;
            $value_uz = !empty($languageSource->languageTranslateByUz->translation) ? $languageSource->languageTranslateByUz->translation : $key;
            $value_ru = !empty($languageSource->languageTranslateByRu->translation) ? $languageSource->languageTranslateByRu->translation : $key;
            $text_uz = array_merge($text_uz,[$key => $value_uz]);
            $text_ru = array_merge($text_ru,[$key => $value_ru]);
        }
        $response = [
            'text_version' => (int)$textVersion,
            'text_uz' => !empty($text_uz) ? $text_uz : null,
            'text_ru' => !empty($text_ru) ? $text_ru : null,
        ];
        return _response_out(Yii::t('policy','Get All Text'),$response);
    }

    public function actionSave(): array
    {
        $sendMessage = "";
        $languageSourceCounter = 0;
        $languageTranslateCounter = 0;
        $params = json_decode(Yii::$app->request->getRawBody(),true); // language, text
        $language = !empty($params['language']) ? $params['language'] : null;
        $text = (is_array($params['text']) && !empty($params['text'])) ? $params['text'] : null;
        if (empty($params) || empty($text) || empty($language) || !in_array($language,fullLangList())){
            return _response_out(Yii::t('policy','Parameterni tekshirib, qaytadan urinib ko\'ring.'),[],false,503);
        }
        foreach ($text as $message => $translation){
            $condition = ['category' => LanguageSource::CATEGORY_MOBILE_APP,'message' => $message];
            $languageSource =  LanguageSource::findOne($condition) ?:
                new LanguageSource($condition);
            if ($languageSource->isNewRecord){
                if (!$languageSource->save()){
                    _send_error('Mobile translate language source has not saved',json_encode($languageSource->errors,JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                    continue;
                }else{
                    $languageSourceCounter++;
                }
                $languageSource->refresh();
            }
            $conditionTranslate = ['id' => $languageSource->id,'language' => $language];
            $languageTranslate = LanguageTranslate::findOne($conditionTranslate) ?:
                new LanguageTranslate($conditionTranslate);
            $languageTranslate->translation = $translation;
            if ($languageTranslate->isNewRecord || $languageTranslate->isAttributeChanged('translation')){
                if (!$languageTranslate->save()){
                    _send_error('Mobile translate language translate has not saved',json_encode($languageTranslate->errors,JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                }else{
                    $languageTranslateCounter++;
                }
            }
        }
        if (!empty($languageSourceCounter)){
            $sendMessage .= "Language Source Updated: ".$languageSourceCounter."<br>";
        }
        if (!empty($languageTranslateCounter)){
            $sendMessage .= "Language Translate Updated: ".$languageTranslateCounter."<br>";
        }
        return _response_out($sendMessage,[]);
    }
}