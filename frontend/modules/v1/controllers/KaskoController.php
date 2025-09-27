<?php

namespace frontend\modules\v1\controllers;


use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyAddedCar;
use backend\modules\policy\models\PolicyKaskoRisk;
use backend\modules\policy\models\Provider;
use common\models\Notification;
use Yii;
use backend\modules\policy\models\HandBookIns;
use backend\modules\policy\models\PolicyKasko;
use backend\modules\policy\models\PolicyKaskoToTariff;
use backend\models\post\PostCategories;
use backend\modules\policy\models\PolicyKaskoTariff;
use yii\db\Exception;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\Cors;
use yii\helpers\ArrayHelper;
use yii\rest\ActiveController;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Default controller for the `v1` module
 */
class KaskoController extends ActiveController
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
//            'except' => ['kasko-service']
        ];

        return $behaviors;
    }

    protected function verbs()
    {
        return [
            'create-anketa' => ['POST'],
        ];
    }


    public function actionKaskoService(): array
    {
        $checkAccess = Yii::$app->user->can(PolicyKasko::POLICY_ACCESS_KASKO);
        $isAccess = true;
        $response = [];
        $kasko_tariff = PolicyKaskoTariff::find()->alias('p')->joinWith(['policyKaskoTariffToRisks as ps'])
            ->andWhere(['p.status'=>PolicyKaskoTariff::STATUS_ACTIVE])
            ->orderBy(['p.weight' => SORT_ASC])
            ->all();

        $notes = PostCategories::getItemByKey(PostCategories::KEY_LITRO_SERVICES_NOTE);
        if (!empty($kasko_tariff))
        {
            foreach ($kasko_tariff as $key => $item)
            {
                if (!empty($item)){
                    $response[$key]['id'] = $item['id'];
                    $response[$key]['name'] = $item['name'];
                    $response[$key]['icon'] = (string)$item['img'];
                    if ($item['calc_type'] === PolicyKaskoTariff::KASKO_TARIFF_PREMIUM){
                        $isAccess = $checkAccess;
                    }
                    $response[$key]['is_access'] = $isAccess;
                    $response[$key]['info'] = (string)$item['info'];
                    $response[$key]['bonus_price'] = (float)$item['price'];
                    $response[$key]['total_price'] = floatval($item['insurance_premium']);
                    if (!empty($item['policyKaskoTariffToRisks']) && is_array($item['policyKaskoTariffToRisks'])){
                        $related = [];
                        $tm = [];
                        foreach ($item['policyKaskoTariffToRisks'] as $index => $data) {
                            if ($data['related'] === true)
                            {
                                if (floatval($data['price']) > 0)
                                {
                                    $related['price'] = intval($data['price']);
                                }
                                $related['list'][] = [
                                    'name' => checkAndGet($data['name']) ?? '',
                                    'info' => checkAndGet($data['description']) ?? '',
                                    'description' => '',
                                    'icon_svg' => removeFirstSlash(checkAndGet($data['icon_svg'])),
                                ];
                            }elseif($data['related'] === false){
                                $tm[] = [
                                    'price' => intval($data['price']),
                                    'list' => [[
                                        'name' => checkAndGet($data['name']) ?? '',
                                        'info' => checkAndGet($data['description']) ?? '',
                                        'description' => '',
                                        'icon_svg' => removeFirstSlash(checkAndGet($data['icon_svg'])),
//                                        'icon_svg' => ''
                                    ]]
                                ];
                            }
                        }
                        if ($item['policyKaskoTariffToRisks'][0]['related'])
                        {
                            $response[$key]['type'][] = $related;
                        }else{
                            $response[$key]['type'] = $tm;
                            $response[$key]['type'][] = $related;
                        }
                    }
                }
            }
        }
        return _response_out('',$response);
    }

    /**
     *
     *  Get notes
     * @return array
     */
    public function actionGetNotes(): array
    {
        $notes = PostCategories::getNotesApi();
        return _response_out('Notes for Litro Services',$notes);
    }


    /**
     * @throws Exception
     * @throws NotFoundHttpException
     * @throws BadRequestHttpException
     */
    public function actionCreateAnketa()
    {
        $response = [];
        $flag = false;
        $model = new PolicyKasko(['scenario' => PolicyKasko::SCENARIO_API, 'source' => _check_user_agent()]);
        $model->type = PolicyKasko::TYPE_CASCO;
        $params = json_decode(Yii::$app->request->getRawBody(),true);
        $params['vehicle_name'] = !empty($params['MODEL_NAME']) ? $params['MODEL_NAME'] : 'Model Name';
        $params['tech_pass_issue_date'] = !empty($params['TECH_PASSPORT_ISSUE_DATE']) ? $params['TECH_PASSPORT_ISSUE_DATE'] : null;
        Yii::warning("\n\n\nPARAMS\n\n");
        Yii::warning($params);
        $model->_loadApi($params,'');
        $policy_kasko_tariff_id = !empty($params['tariff_id']) ? $params['tariff_id'] : null;
        $policy_kasko = KaskoController::findPolicyKaskoTariff($policy_kasko_tariff_id);
        if (is_null($policy_kasko_tariff_id) || empty($policy_kasko))
        {
            return _response_out(Yii::t('policy','Incorrect tariff_id'),[],false,404);
        }
        $model->policy_kasko_tariff_id = $policy_kasko['id'];
        $model->policy_kasko_tariff_name = $policy_kasko['name'];
        $model->policy_kasko_tariff_bonus = number_format(intval($policy_kasko['price']),0,' ',' ');
        $model->policy_kasko_tariff_indemnity_limit = number_format($policy_kasko['insurance_premium'],0,' ',' ');
        $model->amount_uzs = (int)trim(str_replace(' ','',$model->policy_kasko_tariff_bonus));
        $model->app_phone =$model->apiFormatPhone($model->app_phone);
        $model->setEndDate();

        $_items = [
            'tech_pass_series' => $params['tech_pass_series'],
            'tech_pass_number' => $params['tech_pass_number'],
            'vehicle_gov_number' => $params['vehicle_gov_number'],
        ];
        $_appItems = [
            'birthday' => $params['app_birthday'],
            'pass_series' => $params['app_pass_sery'],
            'pass_number' => $params['app_pass_num'],
        ];
        $_data = Provider::_getTechPassData($_items);
        $model->tech_pass_issue_date = !empty($_data['TECH_PASSPORT_ISSUE_DATE']) ? date('d-m-Y',$_data['TECH_PASSPORT_ISSUE_DATE']) : $model->tech_pass_issue_date;
        $model->vehicle_issue_year = $_data['ISSUE_YEAR'];
        $model->vehicle_body_number = $_data['BODY_NUMBER'];
        $model->vehicle_engine_number = $_data['ENGINE_NUMBER'];
        $_appData = Provider::_getPassBirthdayData($_appItems);
        if (empty($_appData['ERROR']) && !empty($_appData['FIRST_NAME']))
        {
            $model->app_middle_name = $_appData['MIDDLE_NAME'];
            $model->app_pinfl = $_appData['PINFL'];
            $model->app_address = $_appData['ADDRESS'];
        }
        $transaction = Yii::$app->db->beginTransaction();
        if ($model->save()) {
            $model->refresh();
            if ($model->saveInsAnketa()){
                $flag = true;

                $params_car = [
                    'GOV_NUMBER' => $params['vehicle_gov_number'] ?: null,
                    'TECH_SERIYA' => $params['tech_pass_series'] ?: null,
                    'TECH_NUMBER' => $params['tech_pass_number'] ?: null,
                ];
                $params_car = array_merge($params_car, $params);
                if (isset($params['isMyCar']) && $params['isMyCar']) {
                    $result = PolicyAddedCar::_save($params_car);
                    if ($result['status'] != 200) {
                        debuggerTelegram("v1 litro create policy added car save section",$params_car,$result);
                    }
                }

                if (!PolicyKaskoToTariff::findOne(['policy_kasko_id' => $model->id])) {
                    if (!PolicyKaskoToTariff::_save($model->id, $policy_kasko['id'], $model->amount_uzs, $model->policy_kasko_tariff_indemnity_limit)) {
                        Yii::warning(['Policy Kasko To Tariff saqlanmadi !', $model->id, $policy_kasko['id'], $model->amount_uzs, 0, 0, $this->action->controller->id]);
                    }
                }
                if ($policy_kasko['calc_type'] === PolicyKaskoTariff::KASKO_TARIFF_PREMIUM && !Yii::$app->user->can('accessKasko') && !in_array($model->status,[PolicyKasko::STATUS_CONFIRMED]))
                {
                    $response = [
                        'order_id' => $model->ins_anketa_id,
                        'payment_summa' => floatval($model->amount_uzs),
                        'payme_generate_link' => '',
                        'click_generate_link' => '',
                    ];
                }else{
                    $response = [
                        'order_id' => $model->ins_anketa_id,
                        'payment_summa' => floatval($model->amount_uzs),
                        'payme_generate_link' => PolicyKasko::generatePaymeLink($model),
                        'click_generate_link' => PolicyKasko::generateClickLink($model)
                    ];
                }
                $tmResponse = _response_out('Create Anketa',$response);
            }else{
                $tmResponse = _response_out(Yii::t('policy','Ko\'zda tutilmagan xatolik, iltimos birozdan so\'ng qaytadan urinib ko\'ring'),$response,false,422);
            }
        }else{
            $tmResponse = _response_out(getFirstErrorMessage($model->errors),$model->errors,false,422);
        }
        if ($flag){
            Notification::setNotificationForPolisCreateAnketa('Kasko',$model->id,$model->formName(),$model->policyOrder->id);
            $transaction->commit();
        }else{
            $transaction->rollBack();
        }
        return $tmResponse;
    }


    public static function findPolicyKaskoTariff($kasko_id = null)
    {
        return PolicyKaskoTariff::find()->alias('p')->joinWith('policyKaskoTariffToRisks as ps')->andWhere(['p.status'=>PolicyKaskoTariff::STATUS_ACTIVE])->andWhere(['p.id' => $kasko_id])->asArray()->one();
    }

    public function actionOrderPremium()
    {
        $params = json_decode(Yii::$app->request->getRawBody(),true); //program_id, phone_number, full_name
        $tariff = PolicyKaskoTariff::find()->andWhere(['status' => PolicyKaskoTariff::STATUS_ACTIVE,'id' => $params['program_id']])->one();
        if (empty($tariff))
            return _response_out(Yii::t('policy','POLICY KASKO ID NOT FOUND'),[],false,404);
        if ($tariff->calc_type === PolicyKaskoTariff::KASKO_TARIFF_SIMPLE)
            return _response_out(Yii::t('policy','THIS PROGRAM IS NOT IN PREMIUM'),[],false,404);
        $model = new PolicyKasko(['scenario' => PolicyKasko::SCENARIO_PREMIUM, 'source' => _check_user_agent()]);
        $model->type = PolicyKasko::TYPE_CASCO;
        $model->status = PolicyKasko::STATUS_NEW;
        $model->app_phone = clear_phone($params['phone_number']);
        $model->policy_kasko_tariff_id = $params['program_id'];
        $model->start_date = date('Y-m-d');
        $model->amount_uzs = $tariff->price;
        $model->setEndDate();
        if (!empty($params['full_name']))
        {
            $fullName = explode(' ',$params['full_name']);
            $model->app_last_name = !empty($fullName[0]) ? $fullName[0] : null;
            $model->app_first_name = !empty($fullName[1]) ? $fullName[1] : null;
            $model->app_middle_name = !empty($fullName[2]) ? $fullName[2] : null;
        }
        if ($model->save())
        {
            $model->refresh();
            $data = new PolicyKaskoToTariff();
            $data->policy_kasko_id = $model->id;
            $data->policy_kasko_tariff_id = $model->policy_kasko_tariff_id;
            $data->price = $model->amount_uzs;
            $data->save(false);
            return _response_out(Yii::t('policy','Successfully saved'),[]);
        }
        return _response_out(Yii::t('policy','Validation Error'),$model->errors,false,422);
    }
}