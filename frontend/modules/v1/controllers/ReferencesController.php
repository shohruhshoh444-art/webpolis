<?php

namespace frontend\modules\v1\controllers;

use backend\models\page\Pages;
use backend\models\post\PostCategories;
use backend\models\review\Contact;
use backend\modules\policy\models\CheckPolicy;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\HandBookIns;
use Yii;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\Cors;
use yii\rest\ActiveController;
use yii\web\Controller;
use yii\web\Response;

/**
 * Default controller for the `v1` module
 */
class ReferencesController extends ActiveController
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
            'class' => Cors::className(),
            'cors' => [
                'Origin' => ['*'],
                'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
                'Access-Control-Request-Headers' => ['*'],
                'Access-Control-Allow-Credentials' => true,
            ],
        ];

        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::className(),
            'optional' => ['get-api-info','get-webview-links','get-latest-news','get-policy-series','get-offices','get-clients','get-partners','get-faq','get-oferta','get-public-offers','get-page','check-policy','check-policy','online-support',],
        ];

        return $behaviors;
    }

    protected function verbs()
    {
        return [
            'check-policy' => ['POST'],
            'online-support' => ['POST'],
        ];
    }

    /**
     *  Payment Company Lists
     * @return array
     */
    public function actionCompanyList(): array
    {
        $response = [];
        $params = json_decode(Yii::$app->request->getRawBody(), true); // policy types
        $policyTypes = !empty($params['policy_type']) ? $params['policy_type'] : '';
        switch ($policyTypes){
            case HandBookIns::TYPE_OSGO:
                $company = Company::find()->andWhere(['status'=>Company::STATUS_ACTIVE,'status_m' => Company::STATUS_ACTIVE])->orderBy(['id' => SORT_ASC])->all();
                $response = $this->prepareCompanyInformationForProducts($company);
                break;
            case HandBookIns::TYPE_KASKO:
                $company = Company::find()->andWhere(['status'=>Company::STATUS_ACTIVE,'status_k' => Company::STATUS_ACTIVE])->orderBy(['id' => SORT_ASC])->all();
                $response = $this->prepareCompanyInformationForProducts($company);
                break;
            case HandBookIns::TYPE_TRAVEL:
                $company = Company::find()->andWhere(['status'=>Company::STATUS_ACTIVE,'status_t' => Company::STATUS_ACTIVE])->orderBy(['id' => SORT_ASC])->all();
                $response = $this->prepareCompanyInformationForProducts($company);
                break;
        }
        if (!empty($response))
        {
            return _response_out('Company list',$response);
        }
        return _response_out(Yii::t('policy','No Company Found'),$response);
    }


    /**
     * @return array
     */
    public function actionGetPolicySeries()
    {
        $response = HandBookIns::getPolicySeriesList();
        return _response_out('Policy Series List',$response);
    }

    /**
     * @return array
     */
    public function actionGetApiInfo()
    {
        $response = HandBookIns::getApiInfo();
        return _response_out('Api info',$response);
    }

    /**
     * @return array
     */
    public function actionGetWebviewLinks()
    {
        $response = HandBookIns::getWebviewLinks();
        return _response_out('Webview Links',$response);
    }

    /**
     * @return array
     */
    public function actionGetOffices()
    {
        $response = PostCategories::getItemByKey(PostCategories::KEY_BRANCHES);
        $response = !empty($response) ? $response->getActivePostListBranchesAsArray() : null;
        return _response_out('Offices List',$response);
    }

    /**
     * @return array
     */
    public function actionGetLatestNews()
    {
        $response = PostCategories::getItemByKey(PostCategories::KEY_NEWS);
        $response = !empty($response) ? $response->getActivePostListNewsAsArray(5) : null;
        return _response_out('Latest news list',$response);
    }

    /**
     * @return array
     */
    public function actionGetPartners()
    {
        $model = PostCategories::getItemByKey(PostCategories::KEY_PARTNERS);
        $responseInsurance = !empty($model) ? $model->getActivePostListPartnersAsArray(20) : null;
        $model = PostCategories::getItemByKey(PostCategories::KEY_CLIENTS);
        $responseInsuranceTechnology = !empty($model) ? $model->getActivePostListPartnersAsArray(20) : null;
        return _response_out('Partners list',[
            'insurancePartner' => $responseInsurance,
            'technologicalPartner' => $responseInsuranceTechnology,
            ]);
    }

    /**
     * @return array
     */
    public function actionGetClients()
    {
        $response = PostCategories::getItemByKey(PostCategories::KEY_CLIENTS);
        $response = !empty($response) ? $response->getActivePostListPartnersAsArray(20) : null;
        return _response_out('Clients list',$response);
    }

    /**
     * Get frequently asked questions
     * @return array
     */
    public function actionGetFaq(): array
    {
        $response = PostCategories::getItemByKey(PostCategories::KEY_FAQ);
        $response = !empty($response) ? $response->getFAQAsArray() : null;
        return _response_out('Clients list',$response);
    }


    /**
     * @return array
     */
    public function actionCheckPolicy()
    {
        $model = new CheckPolicy();
        $params = json_decode(Yii::$app->request->getRawBody(), true);
        if ($model->load($params, '') && $model->validate()) {
            $response = $model->getPolicyInfo() ?: null;
            if (empty($response)) {
                return _response_out(Yii::t('user','Not found policy'), $response, false, 404);
            }
        } else {
            return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
        }
        return _response_out('Check Policy',$response);
    }
    /**
     * @return array
     */
    public function actionGetPublicOffers()
    {
        $response = PostCategories::getItemByKey(PostCategories::KEY_PUBLIC_OFFERS);
        $response = !empty($response) ? $response->getActivePostListOffersAsArray(20) : null;
        return _response_out('Public offers list',$response);
    }

    public function actionGetOferta()
    {
        /** @var Pages  $data */
        $params = Yii::$app->request->get();
        switch ($params['type']){
            case HandBookIns::TYPE_KASKO:
                $data = Pages::find()->andWhere(['url' => 'kasko_privacy', 'status' => Pages::STATUS_ACTIVE])->one();
                break;
            default:
                $data = Pages::find()->andWhere(['url' => 'privacy', 'status' => Pages::STATUS_ACTIVE])->one();
        }
        if (!empty($data->body)) {
            return _response_out('Oferta',$data->body);
        }
        return _response_out('Oferta','');
    }

    public function actionGetPage($slug = 'about')
    {
        /**@var $data Pages */
        $data = Pages::find()->andWhere(['url' => $slug, 'status' => Pages::STATUS_ACTIVE])->one();
        if (!empty($data->id)) {
            return _response_out($data->name,$data->body);
        } else {
            return _response_out(Yii::t('frontend','Slug not found'), Yii::t('frontend','Slug not found'), false, 404);
        }
    }

    /**
     * @return array
     */
    public function actionOnlineSupport()
    {
        $response = null;
        $params = json_decode(Yii::$app->request->getRawBody(), true);
        $model = new Contact(['scenario' => Contact::SCENARIO_FEEDBACK_APP,'type' => Contact::TYPE_FEEDBACK_APP]);
        if (!empty($params['lat']) && !empty($params['lng'])) {
//            $model->message = (!empty($params['lat']) && !empty($params['lng'])) ? "Location: ".$params['lat'].', '.$params['lng'] : Yii::t('frontend','SOS message from client APP');
            unset($params['lat'],$params['lng']);
        }
        if ($model->load($params, '') && $model->validate()) {
            if ($model->save()) {
                return _response_out(Yii::t('frontend','Successfully send'),$response);
            } else {
                return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
            }
        } else {
            return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
        }
    }

    protected function prepareCompanyInformationForProducts($company = []): array
    {
        $response = [];
        foreach ($company as $item)
        {
            $response[] =[
                'id' => $item['id'],
                'logo' => removeFirstSlash($item['logo']),
                'short_name' => $item['name'],
                'full_name' => $item['full_name'],
            ];
        }
        return $response;
    }

//    public function actionCheckReferral()
//    {
//        /**@var $data ReferralCode */
//        $params = json_decode(Yii::$app->request->getRawBody(), true);
//        if(!empty($params['code'])){
//            $code = trim($params['code']);
//            $data = ReferralCode::find()
//                ->where(['=', new \yii\db\Expression('UPPER(code)'), mb_strtoupper($code)])
//                ->one();
//            if (!empty($data->id)) {
//                return _response_out($data->name,['id' => $data->id]);
//            } else {
//                return _response_out(Yii::t('frontend','Code is incorrect'), ['code' => Yii::t('frontend','Code is incorrect')], false, 404);
//            }
//        }
//        return _response_out(Yii::t('frontend','Code is incorrect'), ['code' => Yii::t('frontend','Code is incorrect')], false, 404);
//    }

}
