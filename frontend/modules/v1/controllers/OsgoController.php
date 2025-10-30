<?php

namespace frontend\modules\v1\controllers;

use backend\modules\policy\models\CheckPolicy;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\HandBookIns;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\PolicyOsgoDriver;
use backend\modules\policy\models\PolicyTravel;
use backend\modules\policy\models\Provider;
use common\library\payment\models\PaymentTransaction;
use common\models\Notification;
use common\models\Settings;
use frontend\modules\payment\controllers\ClickController;
use frontend\modules\payment\controllers\PaymeController;
use frontend\modules\policy\controllers\CheckController;
use Yii;
use yii\base\InvalidConfigException;
use yii\db\Exception;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\Cors;
use yii\rest\ActiveController;
use yii\web\BadRequestHttpException;
use yii\web\Response;

class OsgoController extends ActiveController
{
    public $modelClass = 'backend\modules\policy\models\PolicyOsgo';

    /**
     * @throws InvalidConfigException
     */
    public function init()
    {
        parent::init();
        \Yii::$app->user->enableSession = false;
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

    public function behaviors(): array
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
            'class' => HttpBearerAuth::class
        ];

        return $behaviors;
    }

    protected function verbs(): array
    {
        return [
            'create' => ['POST'],
            'check-payment' => ['POST'],
        ];
    }


    /**
     * @throws Exception
     * @throws BadRequestHttpException
     */
    public function actionCreate(): array
    {
        $model = new PolicyOsgo(['scenario' => PolicyOsgo::SCENARIO_SITE_API, 'source' => _check_user_agent()]);
        $params = json_decode(\Yii::$app->request->getRawBody(),true);
        $data = PolicyOsgo::loadValuesApiV2($params);
        $isLoad = $model->load($data,'');
        $saved = $model->_saveForApi($params['drivers'], $params);
        $isSaved = $saved['success'];
        $err_mess = $saved['error_message'] ?? [];

        if (LOG_DEBUG_SITE) {
            set_history($params, $saved,'api_v2_osgo_actionCreate_req');
        }
        if ($isLoad && $isSaved)
        {
            $paymentSystemsList = [];
            $paymentList = PaymentTransaction::getPaymentTypeImgArray(null, $model->company_id);
            foreach ($paymentList as $type => $system) {
                switch ($type) {
                    case PaymentTransaction::PAYMENT_TYPE_PAYME:
                        $paymentSystemsList[] = [
                            $type => [
                                'name' => $type,
                                'link' => $model->policyOrder->getPaymentPaymeLink(),
                                'image' => PaymentTransaction::getPaymentTypeImgSourceList($type, $model->company_id),
                            ]
                        ];
                        break;
                    case PaymentTransaction::PAYMENT_TYPE_CLICK:
                        $paymentSystemsList[] = [
                            $type => [
                                'name' => $type,
                                'link' => $model->policyOrder->getPaymentClickLink(),
                                'image' => PaymentTransaction::getPaymentTypeImgSourceList($type, $model->company_id),
                            ],
                        ];
                        break;
                    case PaymentTransaction::PAYMENT_TYPE_PAYNET:
                        $paymentSystemsList[] = [
                            $type => [
                                'name' => $type,
                                'link' => $model->policyOrder->getPaymentPaynetLink(),
                                'image' => PaymentTransaction::getPaymentTypeImgSourceList($type, $model->company_id),
                            ],
                        ];
                        break;
                    case PaymentTransaction::PAYMENT_TYPE_UZUM:
                        $paymentSystemsList[] = [
                            $type => [
                                'name' => $type,
                                'link' => $model->policyOrder->getPaymentUzumLink(),
                                'image' => PaymentTransaction::getPaymentTypeImgSourceList($type, $model->company_id),
                            ],
                        ];
                        break;
                }
            }

            Yii::warning($paymentList);
            Yii::warning($paymentSystemsList);
            $response = [
                'order_id' => intval($model->ins_anketa_id),
                'payment_summa' => intval($model->policyOrder->totalAmountPolicy),
                'payment_systems_list' => $paymentSystemsList,
            ];
            if (LOG_DEBUG_SITE) {
                set_history($params, $response,'api_v1_osgo_actionCreate_res_saved');
            }
            $model->refresh();
            return _response_out('Create Anketa',$response);
        }else{
            debuggerTelegram("v2 osago create  ".\Yii::$app->name,$params,$err_mess);
            return _response_out(is_array($err_mess) ? getFirstErrorMessage($err_mess) : $err_mess,$err_mess,false,422);
        }
    }
    /**
     *
     *
     * Check Policy Payment Status according to ins_anketa_id
     * @return array
     *
     */
    public function actionCheckPayment(): array
    {
        /** @var $policy PolicyOsgo */
        $userID = \Yii::$app->user->id; // current user id
        $params = json_decode(\Yii::$app->request->getRawBody(),true); // anketa_id, policy_type
        $anketaID = $params['anketa_id'];
        $policyType = !empty($params['policy_type']) ? $params['policy_type'] : null;
        switch ($policyType){
            case HandBookIns::TYPE_OSGO:
                $osgo = PolicyOsgo::find()->andWhere(['ins_anketa_id'=>$params['anketa_id']])->limit(1)->one();
                $h = _model_encrypt($osgo);
                $order = $osgo['policyOrder'];
                $res_tm = CheckPolicy::_checkPayment($h);
                $response['POLICY_SERY'] = $res_tm['POLICY_SERY'];
                $response['POLICY_NUMBER'] = $res_tm['POLICY_NUMBER'];
                $response['URL'] = $res_tm['UUID'];
                // TODO
                $response['URL2'] = 'test';
                $response['STATUS_PAYMENT'] = (string)$res_tm['STATUS_PAYMENT'];
                if (!empty($order))
                {
                    return _response_out('POLICY OSGO PAYMENT INFORMATION',$response);
                }else{
                    return _response_out('OSGO ANKETA ID DOES NOT MATCH',[],false,422);
                }
            case HandBookIns::TYPE_TRAVEL:
                $travel = PolicyTravel::find()->andWhere(['ins_anketa_id'=>$anketaID])->limit(1)->one();
                $h = _model_encrypt($travel);
                $res_tm = CheckPolicy::_checkPayment($h);
                $response['POLICY_SERY'] = $res_tm['POLICY_SERY'];
                $response['POLICY_NUMBER'] = $res_tm['POLICY_NUMBER'];
                $response['URL'] = !empty($travel) && !empty($travel->getDownloadUrl()) ? $travel->getDownloadUrl() : '';
                $response['URL2'] = 'test';
                $response['STATUS_PAYMENT'] = (string)$res_tm['STATUS_PAYMENT'];
                if (!empty($h))
                {
                    return _response_out('POLICY TRAVEL PAYMENT INFORMATION',$response);
                }else{
                    return _response_out('TRAVEL ANKETA ID DOES NOT MATCH',[],false,422);
                }
            default:
                $osgo = PolicyOsgo::find()->andWhere(['ins_anketa_id'=>$params['anketa_id']])->limit(1)->one();
                $h = _model_encrypt($osgo);
                $order = $osgo['policyOrder'];
                $res_tm = CheckPolicy::_checkPayment($h);
                $response['POLICY_SERY'] = $res_tm['POLICY_SERY'];
                $response['POLICY_NUMBER'] = $res_tm['POLICY_NUMBER'];
                $response['URL'] = $res_tm['UUID'];
                // TODO
                $response['URL2'] = 'test';
                $response['STATUS_PAYMENT'] = (string)$res_tm['STATUS_PAYMENT'];
                if (!empty($order))
                {
                    return _response_out('POLICY OSGO PAYMENT INFORMATION',$response);
                }else{
                    return _response_out('OSGO ANKETA ID DOES NOT MATCH',[],false,422);
                }
        }
    }

    public function actionDriverLimit(): array
    {
        $response = [];
        $model = new PolicyOsgo();
        $data = $model->_getDriverLimitList();
        foreach ($data ?: [] as $key => $name)
        {
            $response[] = [
                'ID' => $key,
                'NAME' => $name
            ];
        }
        if (!empty($response))
        {
            return _response_out('Policy Osgo Driver Limit',$response);
        }else{
            return _response_out(Yii::t('policy','Internal server error'),[],false,500);
        }
    }

    public function actionResidence(): array
    {
        $response = [];
        foreach (PolicyOsgoDriver::_getResidentList() ?: [] as $key => $name)
        {
            $response[] = [
                'ID' => $key,
                'NAME' => $name
            ];
        }
        if (!empty($response))
        {
            return _response_out('Policy Osgo Residence',$response);
        }else{
            return _response_out(Yii::t('policy','Internal server error'),[],false,500);
        }
    }

    public function actionRelations(): array
    {
        $response = [];
        foreach (PolicyOsgoDriver::_getRelationList() ?: [] as $key => $name)
        {
            $response[] = [
                'ID' => $key,
                'NAME' => $name
            ];
        }
        if (!empty($response))
        {
            return _response_out('Policy Osgo Relations',$response);
        }else{
            return _response_out(Yii::t('policy','Internal server error'),[],false,500);
        }
    }

    /**
     *
     * Get driver summary from api
     * @return array
     */
    public function actionDriverSummary(): array
    {
        $params = json_decode(\Yii::$app->request->getRawBody(),true);
        $_params = [
            'pinfl' => $params['pinfl'],
            'pass_series' => $params['passportSeries'],
            'pass_number' => $params['passportNumber'],
        ];
        $data = Provider::_getDriverSummaryDataKSV2($_params);
        if (empty($data['ERROR_MESSAGE']) && !($data['ERROR'] > 0) && !empty($data['LAST_NAME_LATIN']) && !empty($data['FIRST_NAME_LATIN']) && !empty($data['MIDDLE_NAME_LATIN']))
        {
            foreach ($data as &$value) {
                $value = (string) $value;
            }
            return _response_out('Driver Summary',$data);
        }
        return _response_out(Yii::t('policy','Something went wrong'),[],false,403);
    }

    /**
     *
     * Get passport pinfl from api
     * @return array
     */
    public function actionPassportPinfl(): array
    {
        $params = json_decode(\Yii::$app->request->getRawBody(),true);
        $_params = [
            'pinfl' => $params['pinfl'],
            'pass_series' => $params['passportSeries'],
            'pass_number' => $params['passportNumber'],
        ];
        $data = Provider::_getPassPersonalIDDataKSV2($_params);
        if (empty($data['ERROR_MESSAGE']) && !($data['ERROR'] > 0) && !empty($data['LAST_NAME_LATIN']) && !empty($data['FIRST_NAME_LATIN']) && !empty($data['MIDDLE_NAME_LATIN']))
        {
            foreach ($data as &$value) {
                $value = (string) $value;
            }
            return _response_out(Yii::t('policy','Passport pinfl'),$data);
        }
        return _response_out(Yii::t('policy','Something went wrong'),[],false,403);
    }


    /**
     * Osgo Calculator
     * @return array
     */
    public function actionCalculate(): array
    {
        $company = Company::findOne(['id' => Company::COMPANY_KS]);
        $params = json_decode(\Yii::$app->request->getRawBody(),true);
        $companies = Company::getCompanyList(PolicyOsgo::_getUseTerritoryIdStatic($params['use_territory']), $params['driver_limit']);
        $handBookService = new HandBookIns();
        $handBookService->setBaseUrl(EBASE_URL_INS_V2);
        $handBookService->setLogin($company->login);
        $handBookService->setPassword($company->password);
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_CALC_PREM_KS_V1);
        $handBookService->setParams($params);

        $data = $handBookService->sendRequestIns();
        if(!empty($data['prem']))
        {
            $response = [];
            foreach ($companies as $company)
            {
                $response[] = $this->prepareCalculateDate($company,$data['prem'],$params);
            }
            return _response_out('Osgo Calculate',$response);
        }
        return _response_out(Yii::t('policy','Something went wrong'),[],false,500);
    }

    protected function prepareCalculateDate(Company $company,$prem,$params): array
    {
        return [
            'prem' => $prem,
            'id' => $company->id,
            'logo' => !empty($company->logo) ? removeFirstSlash($company->logo) : '',
            'short_name' => $company->name ?? '',
            'full_name' => $company->full_name ?? ''
        ];
    }


    public function actionPassportBirthDate()
    {
        $params = json_decode(\Yii::$app->request->getRawBody(),true);
        $_params = [
            'birthday' => $params['birthDate'],
            'pass_series' => $params['passportSeries'],
            'pass_number' => $params['passportNumber'],
        ];
        $data = Provider::_getPassBirthdayData($_params);
        if(empty($data['ERROR_MESSAGE']) && $data['ERROR'] == 0 && $data['LAST_NAME'] && $data['FIRST_NAME'] && $data['MIDDLE_NAME'] && $data['PINFL'])
        {
            foreach ($data as &$value) {
                $value = (string) $value;
            }
            return _response_out('BIRTHDAY INFORMATION',$data);
        }
        return _response_out(Yii::t('policy','Something went wrong'),[],false,500);
    }

    /**
     * @throws BadRequestHttpException
     */
    public function actionVehicle()
    {
        $params = json_decode(\Yii::$app->request->getRawBody(),true);
        $_params = [
            'tech_pass_series' => $params['techPassportSeria'],
            'tech_pass_number' => $params['techPassportNumber'],
            'vehicle_gov_number' => $params['govNumber'],
        ];
        $data = Provider::_getTechPassData($_params);
        if (!empty($data) && is_array($data) && empty($data['ERROR']))
        {
            foreach ($data as &$value) {
                $value = (string) $value;
            }
            return _response_out('BIRTHDAY INFORMATION',$data);
        }
        return _response_out(Yii::t('policy','Something went wrong'),[],false,500);
    }

    public function actionDriverSummary2(): array
    {
        $response = [];
        $params = json_decode(\Yii::$app->request->getRawBody(),true);
        $_params = [
            'birthday' => $params['birthDate'],
            'pass_series' => $params['passportSeries'],
            'pass_number' => $params['passportNumber'],
        ];
        $data = Provider::_getPassBirthdayData($_params);
        if(empty($data['ERROR_MESSAGE']) && $data['ERROR'] == 0 && $data['LAST_NAME'] && $data['FIRST_NAME'] && $data['MIDDLE_NAME'] && $data['PINFL'])
        {
            $response = [
                'ERROR_MESSAGE' => '',
                'ERROR' => '0',
                'LAST_NAME_LATIN' => !empty($data['LAST_NAME']) ? $data['LAST_NAME'] : '',
                'FIRST_NAME_LATIN' => !empty($data['FIRST_NAME']) ? $data['FIRST_NAME'] : '',
                'MIDDLE_NAME_LATIN' => !empty($data['MIDDLE_NAME']) ? $data['MIDDLE_NAME'] : '',
                'BIRTH_DATE' => !empty($params['birthDate']) ? $params['birthDate'] : '',
                'PINFL' => !empty($data['PINFL']) ? (string)$data['PINFL'] : '',
            ];
            $_params2 = [
                'pinfl' => $data['PINFL'],
                'pass_series' => $params['passportSeries'],
                'pass_number' => $params['passportNumber'],
            ];

            $data2 = Provider::_getPassPersonalIDDataKSV2($_params2);
            if (empty($data2['ERROR_MESSAGE']) && !($data2['ERROR'] > 0) && !empty($data2['LAST_NAME_LATIN']) && !empty($data2['FIRST_NAME_LATIN']) && !empty($data2['MIDDLE_NAME_LATIN']))
            {
                $response = array_merge($response,[
                    'OBLAST' => !empty($data2['OBLAST']) ? (string)$data2['OBLAST'] : '',
                    'RAYON' => !empty($data2['RAYON']) ? (string)$data2['RAYON'] : '',
                    'ISPENSIONER' => !empty($data2['ISPENSIONER']) ? (string)$data2['ISPENSIONER'] : '',
                    'ADDRESS' => !empty($data2['ADDRESS']) ? $data2['ADDRESS'] : '',
                ]);
                $data3 = Provider::_getDriverLicenseDataKSV2($_params2);
                if (empty($data3['ERROR_MESSAGE']) && !($data3['ERROR'] > 0) && !empty($data3['LICENSE_SERIA']) && !empty($data3['LICENSE_NUMBER']) && !empty($data3['ISSUE_DATE']))
                {
                    $response = array_merge($response,[
                        'LICENSE_SERIA' => $data3['LICENSE_SERIA'],
                        'LICENSE_NUMBER' => (string)$data3['LICENSE_NUMBER'],
                        'ISSUE_DATE' => $data3['ISSUE_DATE'],
                        'error' => false
                    ]);
                }else{
                    $response = array_merge($response,[
                        'DRIVER_LICENCE' => ''
                    ]);
                }
                return _response_out('Diver Summary 2',$response);
            }
        }
        return _response_out(Yii::t('policy','Something went wrong'),[],false,503);
    }
}