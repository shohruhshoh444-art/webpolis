<?php

namespace backend\modules\policy\models;

use backend\modules\policy\models\HandBookIns;
use backend\modules\policy\models\PolicyOsgo;
use common\library\payment\models\PaymentTransaction;
use Yii;
use yii\base\InvalidConfigException;
use yii\base\Model;
use yii\helpers\BaseUrl;
use yii\httpclient\Client;
use yii\web\BadRequestHttpException;

/**
 * Password reset form
 *
 * @property string $policy_series
 * @property string $policy_number
 *
 */
class CheckPolicy extends Model
{
    const SCENARIO_SITE = 'scenario_site';

    public $policy_series;
    public $policy_number;

    public $verifyCode;
    public $reCaptcha;

    public function __construct($token = null, $config = [])
    {
        parent::__construct($config);
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['policy_series', 'policy_number'], 'required', 'message' => Yii::t('validation', 'Необходимо заполнить')],
            //            ['policy_series', 'in', 'range' => self::getPolicySeriesList()],
            [
                ['reCaptcha'],
                \himiklab\yii2\recaptcha\ReCaptchaValidator3::className(),
                'secret' => '6LciwvQcAAAAAGwkAIfZLdXzHYwPmkwIhf5pjHOp', // unnecessary if reСaptcha is already configured
                'threshold' => 0.5,
                'action' => 'homepage',
                'on' => self::SCENARIO_SITE,
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'policy_series' => Yii::t('policy', 'Policy series'),
            'policy_number' => Yii::t('policy', 'Policy number'),
        ];
    }

    /**
     * @return string[]
     */
    public static function getPolicySeriesList()
    {
        $result = [];
        $array = HandBookIns::getPolicySeriesList();
        if (!empty($array)) {
            foreach ($array as $item) {
                $result[$item] = $item;
            }
        } else {
            $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
            _send_error($title, json_encode($result, JSON_UNESCAPED_UNICODE));
            throw new BadRequestHttpException($title);
        }
        return $result;
    }

    /**
     * @return array
     */
    public function getPolicyInfo()
    {
        $this->policy_series = mb_strtoupper($this->policy_series);

        $handBookService = new HandBookIns();
        $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
        $handBookService->setMethod(HandBookIns::METHOD_GET_POLICY_INFO);
        $handBookService->setBaseUrl(EBASE_URL_INS);

        $handBookService->setParams([
            'sery' => $this->policy_series,
            'number' => intval($this->policy_number),
        ]);
        $responseReturn = $handBookService->sendRequestIns();
        if (empty($responseReturn)) {
            $title = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
            _send_error($title, json_encode([$responseReturn], JSON_UNESCAPED_UNICODE));
            throw new BadRequestHttpException($title);
        }

        return $responseReturn;
    }


    public static function _checkPayment($h)
    {
        $response = [
            'status' => false,
            'message' => Yii::t('frontend', 'Transaction not found'),
        ];
        $model_id = null;

        if (!empty($h)) {
            $_h = $h;
            $id_model = _model_decrypt($_h);
            if (!empty($id_model['id']) && !empty($id_model['formName'])) {
                $modelClassName = 'backend\modules\policy\models\\' . $id_model['formName'];
                $model = $modelClassName::findOne($id_model['id']);
                /* @var $model PolicyOsgo */
                if ((!empty($model->policyOrder) && ($model->policyOrder->payment_status != PaymentTransaction::STATUS_PAYMENT_PAID)) || empty($model->policy_series)) {
                    if ($id_model['formName'] == "PolicyOsgo"  || $id_model['formName'] == "PolicyAccident" || $id_model['formName'] == "PolicyTravel") {
                        if ($model->company_id == Company::COMPANY_NEO) {
                            if ($model instanceof PolicyOsgo && $model->product_type == PolicyOsgo::PRODUCT_MINIKASKO) {
                                $response = self::_checkPaymentNeoMinikasko($model);
                            } else {
                                $response = self::_checkPaymentNeo($model);
                            }
                        } elseif ($model->company_id == Company::COMPANY_KS) {
                            $response = self::_checkPaymentKs($model);
                        } elseif ($model->company_id == Company::COMPANY_KAFOLAT) {
                            $response = self::_checkPaymentKafolat($model);
                        } elseif ($model->company_id == Company::COMPANY_MY) {
                            $response = self::_checkPaymentMy($model);
                        } elseif ($model->company_id == Company::COMPANY_ALSKOM) {
                            $response = self::_checkPaymentAlskom($model);
                        } elseif ($model->company_id == Company::COMPANY_SEMURG) {
                            $response = self::_checkPaymentSemurg($model);
                        } elseif ($model->company_id == Company::COMPANY_EUROASIA) {
                            $response = self::_checkPaymentEAI($model);
                        }  elseif ($model->company_id == Company::COMPANY_GROSS) {
                            $response = self::_checkPaymentGross($model);
                        } else {
                            $response = self::_checkPaymentKs($model);
                        }
                    }
                } elseif (!empty($model->policyOrder) && ($model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID)) {
                    $response['status'] = true;
                    $response['message'] = Yii::t('frontend', 'Transaction success');
                }
            }

            if (!empty($response['status']) && !empty($id_model['formName']) && ($id_model['formName'] == "PolicyOsgo")) {
                $model_id = $id_model['id'] ?? 0;
                \console\jobs\DownloadPolicyPdfJob::pushUnique($model_id);
            }
        }


        return $response;
    }

    public static function _checkPaymentKs($model)
    {
        $response = [
            'status' => false,
            'message' => Yii::t('frontend', 'Transaction not found'),
        ];

        if (!empty($model)) {
            /* @var $model PolicyOsgo */
            if (!empty($model->policyAccident)) {
                $response = self::_checkPaymentKs($model->policyAccident);
            }
            if (!empty($model->policyOrder)) {
                if ($model->formName() == "PolicyOsgo"  || $model->formName() == "PolicyAccident" || $model->formName() == "PolicyTravel") {

                    $handBookService = new HandBookIns();
                    $companyModel = Company::findOne($model->company_id);
                    if (!empty($companyModel)) {
                        $handBookService->setBaseUrl(EBASE_URL_INS_V2);
                        $handBookService->setLogin($companyModel->login);
                        $handBookService->setPassword($companyModel->password);
                        $handBookService->setBearer($companyModel->token);
                        $params = ['contractId' => $model->ins_anketa_id];
                    } else {
                        $handBookService->setBaseUrl(EBASE_URL_INS_V1);
                        $handBookService->setBearer(EBASE_URL_INS_V1_TOKEN);
                        $params = ['anketa_id' => !empty($model->ins_anketa_id) ? $model->ins_anketa_id : null];
                    }
                    $handBookService->setMethod(HandBookIns::METHOD_OSGO_POST_CHECK_ANKETA_STATUS);
                    $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);

                    $handBookService->setParams($params);

                    $data = $handBookService->sendRequestIns();
                    if (!empty($data) && is_array($data) && (empty($data['ERROR']) || empty($data['result']))) {
                        $data = array_change_key_case($data, CASE_UPPER);
                        if (!empty($data['POLICY_SERY']) && !empty($data['POLICY_NUMBER'])) {
                            $model->ins_policy_id = !empty($data['POLICY_ID']) ? trim($data['POLICY_ID']) : $model->ins_policy_id;
                            $model->policy_series = trim($data['POLICY_SERY']);
                            $model->policy_number = trim($data['POLICY_NUMBER']);
                            if (!empty($data['URL'])) {
                                $model->download_url = trim($data['URL']);
                            }
                        } elseif (!empty($data['STATUS_PAYMENT']) && $data['STATUS_PAYMENT'] == PaymentTransaction::STATUS_PAYMENT_PAID && empty($data['POLICY_SERY'])) {
                            sleep(10);
                            $data = $handBookService->sendRequestIns();
                            if (!empty($data) && is_array($data)) {
                                $data = array_change_key_case($data, CASE_UPPER);
                            }
                            if (!empty($data['POLICY_SERY']) && !empty($data['POLICY_NUMBER'])) {
                                $model->ins_policy_id = !empty($data['POLICY_ID']) ? trim($data['POLICY_ID']) : $model->ins_policy_id;
                                $model->policy_series = trim($data['POLICY_SERY']);
                                $model->policy_number = trim($data['POLICY_NUMBER']);
                                if (!empty($data['URL'])) {
                                    $model->download_url = trim($data['URL']);
                                }
                            }
 elseif (!empty($data['STATUS_PAYMENT']) && $data['STATUS_PAYMENT'] == PaymentTransaction::STATUS_PAYMENT_PAID && ($data['STATUS_POLICY'] == PolicyOsgo::STATUS_GIVEN) && empty($data['POLICY_SERY'])) {
                                $title = "CheckController actionCheckPayment policy number is EMPTY";
                                Yii::warning("\n\n\n{$title}");
                                Yii::warning($data);
                                //                                    _send_error($title,json_encode($data, JSON_UNESCAPED_UNICODE));
                            }
                        }
                        $model->ins_log = json_encode($data);
                        if (!empty($data['STATUS_POLICY'])) {
                            $model->status = $data['STATUS_POLICY'];
                        }
                        if (!$model->save(false)) {
                            $title = "CheckController actionCheckPayment modelPolicy policy number not saved";
                            Yii::warning("\n\n\n{$title}");
                            Yii::warning($model->errors);
                            _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        }
                        if (!empty($data['STATUS_PAYMENT']) && ($data['STATUS_PAYMENT'] != $model->policyOrder->payment_status) && !empty($data['STATUS_POLICY'])) {
                            $model->policyOrder->payment_status = $data['STATUS_PAYMENT'];
                            if (!empty($data['PAYMENT_TYPE'])) {
                                $model->policyOrder->payment_type = PaymentTransaction::getPaymentTypeFromInsType($data['PAYMENT_TYPE']);
                            }
                            if (!$model->policyOrder->save()) {
                                $title = "CheckController actionCheckPayment order status not saved";
                                Yii::warning("\n\n\n{$title}");
                                Yii::warning($model->policyOrder->errors);
                                _send_error($title, json_encode($model->policyOrder->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                        if ($model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $response['status'] = true;
                            $response['message'] = Yii::t('frontend', 'Transaction success');
                        }
                    } elseif (!empty($data['ERROR'])) {
                        $response['ERROR'] = $data['ERROR'];
                        $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy', 'Data not found by pinfl');
                    } elseif (!empty($data['result'])) {
                        $response['ERROR'] = $data['result'];
                        $response['ERROR_MESSAGE'] = !empty($data['result_message']) ? $data['result_message'] : Yii::t('policy', 'Data not found by pinfl');
                    }
                }
            }
        }

        return $response;
    }

    public static function _checkPaymentNeo($model)
    {
        $response = [
            'status' => false,
            'message' => Yii::t('frontend', 'Transaction not found'),
        ];

        if (!empty($model)) {
            /* @var $model PolicyOsgo */
            if (!empty($model->policyOrder)) {
                if ($model->formName() == "PolicyOsgo"  || $model->formName() == "PolicyAccident") {

                    $handBookService = new HandBookIns();
                    $companyModel = Company::findOne($model->company_id);
                    if (!empty($companyModel)) {
                        $handBookService->setBaseUrl($companyModel->base_url_api);
                        $handBookService->setLogin($companyModel->login);
                        $handBookService->setPassword($companyModel->password);
                        $handBookService->setMethod(HandBookIns::METHOD_OSGO_NEO_POST_CHECK_ANKETA_STATUS);
                    } else {
                        $handBookService->setBaseUrl(EBASE_URL_INS);
                        $handBookService->setBearer(EBASE_URL_INS_TOKEN);
                    }

                    $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);

                    $handBookService->setParams([
                        'order_id' => !empty($model->ins_anketa_id) ? $model->ins_anketa_id : null,
                    ]);

                    $data = $handBookService->sendRequestIns();
                    if (!empty($data) && is_array($data) && !empty($data['result'])) {
                        $data_result = $data['result'];
                        if (!empty($data_result['policy_number'])) {
                            $uuid = !empty($data_result['pdf_url']) ? explodeUuid($data_result['pdf_url']) : null;
                            $model->uuid_fond = $uuid;
                            $model->status = PolicyOsgo::STATUS_GIVEN;
                            $model->ins_policy_id = !empty($data_result['POLICY_ID']) ? trim($data_result['POLICY_ID']) : $model->ins_policy_id;

                            $policy_info = explodePolicyNumber($data_result['policy_number']);
                            $model->policy_series = trim($policy_info['POLICY_SERY']);
                            $model->policy_number = trim($policy_info['POLICY_NUMBER']);
                        }
                        $model->ins_log = json_encode($data);
                        if (!$model->save(false)) {
                            $title = "CheckController actionCheckPayment modelPolicy policy number not saved";
                            Yii::warning("\n\n\n{$title}");
                            Yii::warning($model->errors);
                            _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        } else {
                            $model->policyOrder->payment_status = PaymentTransaction::STATUS_PAYMENT_PAID;
                            if (!empty($data_result['PAYMENT_TYPE'])) {
                                $model->policyOrder->payment_type = PaymentTransaction::getPaymentTypeFromInsType($data_result['PAYMENT_TYPE']);
                            }
                            if (!$model->policyOrder->save()) {
                                $title = "CheckController actionCheckPayment order status not saved";
                                Yii::warning("\n\n\n{$title}");
                                Yii::warning($model->policyOrder->errors);
                                _send_error($title, json_encode($model->policyOrder->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                        if ($model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $response['status'] = true;
                            $response['message'] = Yii::t('frontend', 'Transaction success');
                        }
                    } elseif (!empty($data['ERROR'])) {
                        $response['ERROR'] = $data['ERROR'];
                        $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy', 'Data not found by pinfl');
                    }
                }
            }
        }

        return $response;
    }

    public static function _checkPaymentNeoMinikasko($model)
    {
        $response = [
            'status' => false,
            'message' => Yii::t('frontend', 'Transaction not found'),
        ];

        if (!empty($model)) {
            /* @var $model PolicyOsgo */
            if (!empty($model->policyOrder)) {
                if ($model->formName() == "PolicyOsgo") {

                    $handBookService = new HandBookIns();
                    $companyModel = Company::findOne($model->company_id);
                    if (!empty($companyModel)) {
                        $handBookService->setBaseUrl($companyModel->base_url_api);
                        $handBookService->setLogin($companyModel->login);
                        $handBookService->setPassword($companyModel->password);
                        $handBookService->setMethod(HandBookIns::METHOD_MINIKASKO_GET_POLICY);
                    } else {
                        $handBookService->setBaseUrl(EBASE_URL_INS);
                        $handBookService->setBearer(EBASE_URL_INS_TOKEN);
                    }

                    $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);

                    $handBookService->setParams([
                        'order_id' => !empty($model->ins_policy_id) ? intval($model->ins_policy_id) : 0,
                    ]);

                    $data = $handBookService->sendRequestIns();
                    if (!empty($data) && is_array($data) && isset($data['error']) && $data['error'] == 0 && !empty($data['message']) && $data['message'] == 'PAID' && !empty($data['result'])) {
                        $data_result = $data['result'];
                        if (!empty($data_result['policy_number'])) {
                            $model->policy_series = trim($data_result['policy_seria'] ?? '');
                            $model->policy_number = trim($data_result['policy_number']);
                            $model->status = PolicyOsgo::STATUS_GIVEN;
                        }
                        if (!empty($data_result['pdf_url'])) {
                            $model->download_url = trim($data_result['pdf_url']);
                        }
                        $model->ins_log = json_encode($data);
                        if (!$model->save(false)) {
                            $title = "CheckController actionCheckPayment modelPolicy policy number not saved";
                            Yii::warning("\n\n\n{$title}");
                            Yii::warning($model->errors);
                            _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        } else {
                            $model->policyOrder->payment_status = PaymentTransaction::STATUS_PAYMENT_PAID;
                            if (!empty($data_result['PAYMENT_TYPE'])) {
                                $model->policyOrder->payment_type = PaymentTransaction::getPaymentTypeFromInsType($data_result['PAYMENT_TYPE']);
                            }
                            if (!$model->policyOrder->save()) {
                                $title = "CheckController actionCheckPayment order status not saved";
                                Yii::warning("\n\n\n{$title}");
                                Yii::warning($model->policyOrder->errors);
                                _send_error($title, json_encode($model->policyOrder->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                        if ($model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $response['status'] = true;
                            $response['message'] = Yii::t('frontend', 'Transaction success');
                        }
                    } elseif (!empty($data['ERROR'])) {
                        $response['ERROR'] = $data['ERROR'];
                        $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy', 'Data not found by pinfl');
                    }
                }
            }
        }

        return $response;
    }

    public static function _checkPaymentMy($model)
    {
        $response = [
            'status' => false,
            'message' => Yii::t('frontend', 'Transaction not found'),
        ];

        if (!empty($model)) {
            /* @var $model PolicyOsgo */
            if (!empty($model->policyOrder)) {
                // Handle PolicyAccident and PolicyTravel separately
                if ($model->formName() == "PolicyAccident" || $model->formName() == "PolicyTravel") {
                    $handBookService = new HandBookIns();
                    $handBookService->setBaseUrl(EBASE_URL_MYINSURANCE);
                    $handBookService->setLogin(Yii::$app->params['myInsuranceLogin']);
                    $handBookService->setPassword(Yii::$app->params['myInsurancePassword']);
                    $handBookService->setMethod(HandBookIns::METHOD_ACCIDENT_MY_POST_CHECK_ANKETA_STATUS);
                    $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);
                    
                    // Prepare request parameters - use contract_id for PolicyAccident and PolicyTravel
                    $params = [
                        'contract_id' => !empty($model->ins_anketa_id) ? intval($model->ins_anketa_id) : 0,
                    ];
                    
                    $handBookService->setParams($params);
                    $data = $handBookService->sendRequestIns();
                    
                    if (!empty($data) && is_array($data) && !empty($data['polis']) && is_array($data['polis'])) {
                        // Get the first policy from the array
                        $polis_data = $data['polis'][0];
                        
                        if (!empty($polis_data['polis_sery']) && !empty($polis_data['polis_number'])) {
                            $model->policy_series = trim($polis_data['polis_sery']);
                            $model->policy_number = trim($polis_data['polis_number']);
                            $model->status = PolicyOsgo::STATUS_GIVEN;
                            
                            // Store download URL if available
                            if (!empty($polis_data['polis_url'])) {
                                $model->download_url = trim($polis_data['polis_url']);
                            }
                        }
                        
                        $model->ins_log = json_encode($data);
                        if (!$model->save(false)) {
                            $title = "CheckController actionCheckPayment modelPolicy policy number not saved";
                            Yii::warning("\n\n\n{$title}");
                            Yii::warning($model->errors);
                            _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        } else {
                            $model->policyOrder->payment_status = PaymentTransaction::STATUS_PAYMENT_PAID;
                            if (!$model->policyOrder->save()) {
                                $title = "CheckController actionCheckPayment order status not saved";
                                Yii::warning("\n\n\n{$title}");
                                Yii::warning($model->policyOrder->errors);
                                _send_error($title, json_encode($model->policyOrder->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                        
                        if ($model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $response['status'] = true;
                            $response['message'] = Yii::t('frontend', 'Transaction success');
                        }
                    } elseif (!empty($data['result']) && $data['result'] != 0) {
                        $response['ERROR'] = $data['result'];
                        $response['ERROR_MESSAGE'] = !empty($data['result_message']) ? $data['result_message'] : Yii::t('policy', 'Data not found');
                    }
                } 
                elseif ($model->formName() == "PolicyOsgo") {
                    $handBookService = new HandBookIns();
                    $companyModel = Company::findOne($model->company_id);
                    if (!empty($companyModel)) {
                        $handBookService->setBaseUrl($companyModel->base_url_api);
                        $handBookService->setLogin($companyModel->login);
                        $handBookService->setPassword($companyModel->password);
                        $method = HandBookIns::METHOD_OSGO_MY_GET_CHECK_ANKETA_STATUS . '/' . $model->uuid_fond;
                        $handBookService->setMethod($method);
                    } else {
                        $handBookService->setBaseUrl(EBASE_URL_INS);
                        $handBookService->setBearer(EBASE_URL_INS_TOKEN);
                    }

                    $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);

                    $data = $handBookService->sendRequestIns();
                    if (!empty($data) && is_array($data) && !empty($data['result']['details'])) {
                        $data_result = $data['result']['details'];
                        if (!empty($data_result['policy_number'])) {
                            $policy_info = !empty($data_result['policy_number']) ? explodePolicyNumber($data_result['policy_number']) : null;
                            $model->status = PolicyOsgo::STATUS_GIVEN;
                            $model->ins_policy_id = !empty($data_result['POLICY_ID']) ? trim($data_result['POLICY_ID']) : $model->ins_policy_id;
                            $model->policy_series = trim($data_result['seria']);
                            $model->policy_number = trim($data_result['number']);
                        }
                        if (!empty($data_result['seria'])) {
                            $model->status = PolicyOsgo::STATUS_GIVEN;
                            $model->ins_policy_id = !empty($data_result['POLICY_ID']) ? trim($data_result['POLICY_ID']) : $model->ins_policy_id;
                            $model->policy_series = trim($data_result['seria']);
                            $model->policy_number = trim($data_result['number']);
                        }
                        $model->ins_log = json_encode($data);
                        if (!$model->save(false)) {
                            $title = "CheckController actionCheckPayment modelPolicy policy number not saved";
                            Yii::warning("\n\n\n{$title}");
                            Yii::warning($model->errors);
                            _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        } else {
                            $model->policyOrder->payment_status = PaymentTransaction::STATUS_PAYMENT_PAID;
                            if (!empty($data_result['PAYMENT_TYPE'])) {
                                $model->policyOrder->payment_type = PaymentTransaction::getPaymentTypeFromInsType($data_result['PAYMENT_TYPE']);
                            }
                            if (!$model->policyOrder->save()) {
                                $title = "CheckController actionCheckPayment order status not saved";
                                Yii::warning("\n\n\n{$title}");
                                Yii::warning($model->policyOrder->errors);
                                _send_error($title, json_encode($model->policyOrder->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                        if ($model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $response['status'] = true;
                            $response['message'] = Yii::t('frontend', 'Transaction success');
                        }
                    } elseif (!empty($data['ERROR'])) {
                        $response['ERROR'] = $data['ERROR'];
                        $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy', 'Data not found by pinfl');
                    }
                }
            }
        }

        return $response;
    }

    public static function _checkPaymentKafolat($model)
    {
        $response = [
            'status' => false,
            'message' => Yii::t('frontend', 'Transaction not found'),
        ];

        if (!empty($model)) {
            /* @var $model PolicyOsgo */
            if (!empty($model->policyOrder)) {
                if ($model->formName() == "PolicyOsgo"  || $model->formName() == "PolicyAccident") {

                    $handBookService = new HandBookIns();
                    $companyModel = Company::findOne($model->company_id);
                    if (!empty($companyModel)) {
                        $handBookService->setBaseUrl($companyModel->base_url_api);
                        $handBookService->setLogin($companyModel->login);
                        $handBookService->setPassword($companyModel->password);
                        $method = HandBookIns::METHOD_OSGO_MY_GET_CHECK_ANKETA_STATUS . '/' . $model->uuid_fond;
                        $handBookService->setMethod($method);
                    } else {
                        $handBookService->setBaseUrl(EBASE_URL_INS);
                        $handBookService->setBearer(EBASE_URL_INS_TOKEN);
                    }

                    $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);

                    $data = $handBookService->sendRequestIns();
                    if (!empty($data) && is_array($data) && !empty($data['result']['details'])) {
                        $data_result = $data['result']['details'];
                        if (!empty($data_result['policy_number'])) {
                            $policy_info = !empty($data_result['policy_number']) ? explodePolicyNumber($data_result['policy_number']) : null;
                            $model->status = PolicyOsgo::STATUS_GIVEN;
                            $model->ins_policy_id = !empty($data_result['POLICY_ID']) ? trim($data_result['POLICY_ID']) : $model->ins_policy_id;
                            if (!empty($policy_info['seria'])) {
                                $model->policy_series = trim($policy_info['seria']);
                                $model->policy_number = trim($policy_info['number']);
                            } elseif (!empty($data_result['seria'])) {
                                $model->policy_series = trim($data_result['seria']);
                                $model->policy_number = trim($data_result['number']);
                            }
                        } elseif (!empty($data_result['seria'])) {
                            $model->status = PolicyOsgo::STATUS_GIVEN;
                            $model->ins_policy_id = !empty($data_result['POLICY_ID']) ? trim($data_result['POLICY_ID']) : $model->ins_policy_id;
                            $model->policy_series = trim($data_result['seria']);
                            $model->policy_number = trim($data_result['number']);
                        }

                        if (!empty($data['path'])) {
                            $model->download_url = trim($data['path']);
                        } elseif (!empty($data['result']['details']['path'])) {
                            $model->download_url = trim($data['result']['details']['path']);
                        }
                        $model->ins_log = json_encode($data);
                        if (!$model->save(false)) {
                            $title = "CheckController actionCheckPayment modelPolicy policy number not saved";
                            Yii::warning("\n\n\n{$title}");
                            Yii::warning($model->errors);
                            _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        } else {
                            $model->policyOrder->payment_status = PaymentTransaction::STATUS_PAYMENT_PAID;
                            if (!empty($data_result['PAYMENT_TYPE'])) {
                                $model->policyOrder->payment_type = PaymentTransaction::getPaymentTypeFromInsType($data_result['PAYMENT_TYPE']);
                            }
                            if (!$model->policyOrder->save()) {
                                $title = "CheckController actionCheckPayment order status not saved";
                                Yii::warning("\n\n\n{$title}");
                                Yii::warning($model->policyOrder->errors);
                                _send_error($title, json_encode($model->policyOrder->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                        if ($model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $response['status'] = true;
                            $response['message'] = Yii::t('frontend', 'Transaction success');
                        }
                    } elseif (!empty($data['ERROR'])) {
                        $response['ERROR'] = $data['ERROR'];
                        $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy', 'Data not found by pinfl');
                    }
                }
            }
        }

        return $response;
    }

    public static function _checkPaymentSemurg($model)
    {
        $response = [
            'status' => false,
            'message' => Yii::t('frontend', 'Transaction not found'),
        ];

        if (!empty($model)) {
            /* @var $model PolicyOsgo */
            if (!empty($model->policyOrder)) {
                if ($model->formName() == "PolicyOsgo"  || $model->formName() == "PolicyAccident") {

                    $handBookService = new HandBookIns();
                    $companyModel = Company::findOne($model->company_id);
                    if (!empty($companyModel)) {
                        $handBookService->setBaseUrl($companyModel->base_url_api);
                        $handBookService->setLogin($companyModel->login);
                        $handBookService->setPassword($companyModel->password);
                        $method = HandBookIns::METHOD_OSGO_SEMURG_GET_CHECK_ANKETA_STATUS . '/' . $model->uuid_fond;
                        $handBookService->setMethod($method);
                    } else {
                        $handBookService->setBaseUrl(EBASE_URL_INS);
                        $handBookService->setBearer(EBASE_URL_INS_TOKEN);
                    }

                    $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);

                    $data = $handBookService->sendRequestIns();
                    if (!empty($data) && is_array($data) && !empty($data['result']['details'])) {
                        $data_result = $data['result']['details'];
                        if (!empty($data_result['policy_number'])) {
                            $policy_info = !empty($data_result['policy_number']) ? explodePolicyNumber($data_result['policy_number']) : null;
                            $model->status = PolicyOsgo::STATUS_GIVEN;
                            $model->ins_policy_id = !empty($data_result['POLICY_ID']) ? trim($data_result['POLICY_ID']) : $model->ins_policy_id;
                            if (!empty($policy_info['seria'])) {
                                $model->policy_series = trim($policy_info['seria']);
                                $model->policy_number = trim($policy_info['number']);
                            } elseif (!empty($data_result['seria'])) {
                                $model->policy_series = trim($data_result['seria']);
                                $model->policy_number = trim($data_result['number']);
                            }
                        } elseif (!empty($data_result['seria'])) {
                            $model->status = PolicyOsgo::STATUS_GIVEN;
                            $model->ins_policy_id = !empty($data_result['POLICY_ID']) ? trim($data_result['POLICY_ID']) : $model->ins_policy_id;
                            $model->policy_series = trim($data_result['seria']);
                            $model->policy_number = trim($data_result['number']);
                        }
                        $model->ins_log = json_encode($data);
                        if (!$model->save(false)) {
                            $title = "CheckController actionCheckPayment modelPolicy policy number not saved";
                            Yii::warning("\n\n\n{$title}");
                            Yii::warning($model->errors);
                            _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        } else {
                            $model->policyOrder->payment_status = PaymentTransaction::STATUS_PAYMENT_PAID;
                            if (!empty($data_result['PAYMENT_TYPE'])) {
                                $model->policyOrder->payment_type = PaymentTransaction::getPaymentTypeFromInsType($data_result['PAYMENT_TYPE']);
                            }
                            if (!$model->policyOrder->save()) {
                                $title = "CheckController actionCheckPayment order status not saved";
                                Yii::warning("\n\n\n{$title}");
                                Yii::warning($model->policyOrder->errors);
                                _send_error($title, json_encode($model->policyOrder->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                        if ($model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $response['status'] = true;
                            $response['message'] = Yii::t('frontend', 'Transaction success');
                        }
                    } elseif (!empty($data['ERROR'])) {
                        $response['ERROR'] = $data['ERROR'];
                        $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy', 'Data not found by pinfl');
                    }
                }
            }
        }

        return $response;
    }

    public static function _checkPaymentAlskom($model)
    {
        $response = [
            'status' => false,
            'message' => Yii::t('frontend', 'Transaction not found'),
        ];

        if (!empty($model)) {
            /* @var $model PolicyOsgo */
            if (!empty($model->policyOrder)) {
                if ($model->formName() == "PolicyOsgo"  || $model->formName() == "PolicyAccident") {

                    $handBookService = new HandBookIns();
                    $companyModel = Company::findOne($model->company_id);
                    if (!empty($companyModel)) {
                        $handBookService->setBaseUrl($companyModel->base_url_api);
                        $handBookService->setLogin($companyModel->login);
                        $handBookService->setPassword($companyModel->password);
                        $method = HandBookIns::METHOD_OSGO_ALSKOM_GET_CHECK_ANKETA_STATUS;
                        $handBookService->setMethod($method);
                    } else {
                        $handBookService->setBaseUrl(EBASE_URL_INS);
                        $handBookService->setBearer(EBASE_URL_INS_TOKEN);
                    }
                    $handBookService->setParams([
                        'contractId' => !empty($model->ins_anketa_id) ? $model->ins_anketa_id : null,
                    ]);


                    $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);

                    $data = $handBookService->sendRequestIns();
                    if (!empty($data) && is_array($data) && !empty($data['data']['policySeries'])) {
                        $data_result = $data['data'];
                        if (!empty($data_result['policySeries'])) {
                            $model->status = PolicyOsgo::STATUS_GIVEN;
                            $model->policy_series = trim($data_result['policySeries']);
                            $model->policy_number = trim($data_result['policyNumber']);
                        }
                        $model->ins_log = json_encode($data);
                        if (!$model->save(false)) {
                            $title = "CheckController actionCheckPayment modelPolicy policy number not saved";
                            Yii::warning("\n\n\n{$title}");
                            Yii::warning($model->errors);
                            _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        } else {
                            $model->policyOrder->payment_status = PaymentTransaction::STATUS_PAYMENT_PAID;
                            if (!empty($data_result['PAYMENT_TYPE'])) {
                                $model->policyOrder->payment_type = PaymentTransaction::getPaymentTypeFromInsType($data_result['PAYMENT_TYPE']);
                            }
                            if (!$model->policyOrder->save()) {
                                $title = "CheckController actionCheckPayment order status not saved";
                                Yii::warning("\n\n\n{$title}");
                                Yii::warning($model->policyOrder->errors);
                                _send_error($title, json_encode($model->policyOrder->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                        if ($model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $response['status'] = true;
                            $response['message'] = Yii::t('frontend', 'Transaction success');
                        }
                    } elseif (!empty($data['ERROR'])) {
                        $response['ERROR'] = $data['ERROR'];
                        $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy', 'Data not found by pinfl');
                    }
                }
            }
        }

        return $response;
    }

    public static function _checkPaymentEAI($model)
    {
        $response = [
            'status' => false,
            'message' => Yii::t('frontend', 'Transaction not found'),
        ];

        if (!empty($model)) {
            /* @var $model PolicyOsgo */
            if (!empty($model->policyOrder)) {
                if ($model->formName() == "PolicyOsgo"  || $model->formName() == "PolicyAccident") {

                    $handBookService = new HandBookIns();
                    $companyModel = Company::findOne($model->company_id);
                    if (!empty($companyModel)) {
                        $handBookService->setBaseUrl($companyModel->base_url_api);
                        $handBookService->setHeaders([
                            ['key' => 'Authorization', 'value' => $companyModel->token],
                        ]);
                        $method = HandBookIns::METHOD_OSGO_EAI_GET_CHECK_ANKETA_STATUS . '/' . $model->ins_policy_id;
                        $handBookService->setMethod($method);
                        $handBookService->setTimeout(HandBookIns::HTTP_CLIENT_TIMEOUT_MAX);
                    } else {
                        $handBookService->setBaseUrl(EBASE_URL_INS);
                        $handBookService->setBearer(EBASE_URL_INS_TOKEN);
                    }

                    $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_GET);

                    $data = $handBookService->sendRequestIns();
                    if (!empty($data) && is_array($data) && !empty($data['data']['policy_number']) && strlen($data['data']['policy_number']) > 4) {
                        $data_result = $data['data'];
                        if (!empty($data_result['policy_number'])) {
                            $policy_info = explodePolicyNumberEAI($data_result['policy_number']);
                            $model->policy_series = trim($policy_info['POLICY_SERY']);
                            $model->policy_number = trim($policy_info['POLICY_NUMBER']);
                            $model->uuid_fond = !empty($data_result['external_id']) ? trim($data_result['external_id']) : $model->uuid_fond;
                            $model->status = ($data_result['status'] == 'active') ? PolicyOsgo::STATUS_GIVEN : PolicyOsgo::STATUS_NEW;
                        }
                        $model->ins_log = json_encode($data);
                        if (!$model->save(false)) {
                            $title = "CheckController actionCheckPayment modelPolicy policy number not saved";
                            Yii::warning("\n\n\n{$title}");
                            Yii::warning($model->errors);
                            _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        } else {
                            $model->policyOrder->payment_status = PaymentTransaction::STATUS_PAYMENT_PAID;
                            if (!empty($data_result['PAYMENT_TYPE'])) {
                                $model->policyOrder->payment_type = PaymentTransaction::getPaymentTypeFromInsType($data_result['PAYMENT_TYPE']);
                            }
                            if (!$model->policyOrder->save()) {
                                $title = "CheckController actionCheckPayment order status not saved";
                                Yii::warning("\n\n\n{$title}");
                                Yii::warning($model->policyOrder->errors);
                                _send_error($title, json_encode($model->policyOrder->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                        if ($model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $response['status'] = true;
                            $response['message'] = Yii::t('frontend', 'Transaction success');
                        }
                    } elseif (!empty($data['error'])) {
                        $response['ERROR'] = $data['error'];
                        $response['ERROR_MESSAGE'] = !empty($data['error']) ? $data['error'] : Yii::t('policy', 'Data not found by pinfl');
                    }
                }
            }
        }

        return $response;
    }


    /**
     * @param $model
     * @return array
     * @throws InvalidConfigException
     */
    public static function _checkPaymentGross($model)
    {
        $response = [
            'status' => false,
            'message' => Yii::t('frontend','Transaction not found'),
        ];

        if (!empty($model)) {
            /* @var $model PolicyOsgo */
            if (!empty($model->policyOrder) && !empty($model->ins_anketa_id)) {
                if ($model->formName() == "PolicyOsgo"  || $model->formName() == "PolicyAccident") {

                    $handBookService = new HandBookIns();
                    $companyModel = Company::findOne($model->company_id);
                    if (!empty($companyModel)) {
                        $handBookService->setBaseUrl($companyModel->base_url);
                        $handBookService->setLogin($companyModel->login);
                        $handBookService->setPassword($companyModel->password);
                        $handBookService->setMethod(HandBookIns::METHOD_OSGO_GROSS_POST_CHECK_ANKETA_STATUS);
                    } else {
                        $handBookService->setBaseUrl(EBASE_URL_INS);
                        $handBookService->setBearer(EBASE_URL_INS_TOKEN);
                    }

                    $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);

                    $handBookService->setParams([
                        'order_id' => !empty($model->ins_anketa_id) ? $model->ins_anketa_id : null,
                    ]);

                    $data = $handBookService->sendRequestIns();
                    if (!empty($data) && is_array($data) && !empty($data['result'])) {
                        $data_result = $data['result'];
                        if (!empty($data_result['policy_number'])) {
                            $policy_info = explodePolicyNumber($data_result['policy_number']);
                            $uuid = !empty($data_result['pdf_url']) ? explodeUuid($data_result['pdf_url']) : null;
                            $model->uuid_fond = $uuid;
                            $model->status = PolicyOsgo::STATUS_GIVEN;
                            $model->ins_policy_id = !empty($data_result['POLICY_ID']) ? trim($data_result['POLICY_ID']) : $model->ins_policy_id;
                            $model->policy_series = trim($policy_info['POLICY_SERY']);
                            $model->policy_number = trim($policy_info['POLICY_NUMBER']);
                        }
                        $model->ins_log = json_encode($data);
                        if (!$model->save(false)) {
                            $title = "CheckController actionCheckPayment modelPolicy policy number not saved";
                            Yii::warning("\n\n\n{$title}");
                            Yii::warning($model->errors);
                            _send_error($title,json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                        } elseif ($model->status == PolicyOsgo::STATUS_GIVEN) {
                            $model->policyOrder->payment_status = PaymentTransaction::STATUS_PAYMENT_PAID;
                            if (!empty($data_result['PAYMENT_TYPE'])) {
                                $model->policyOrder->payment_type = PaymentTransaction::getPaymentTypeFromInsType($data_result['PAYMENT_TYPE']);
                            }
                            if (!$model->policyOrder->save()) {
                                $title = "CheckController actionCheckPayment order status not saved";
                                Yii::warning("\n\n\n{$title}");
                                Yii::warning($model->policyOrder->errors);
                                _send_error($title,json_encode($model->policyOrder->errors, JSON_UNESCAPED_UNICODE));
                            }
                        }
                        if ($model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $response['status'] = true;
                            $response['message'] = Yii::t('frontend','Transaction success');
                        }
                    } elseif (!empty($data['ERROR'])) {
                        $response['ERROR'] = $data['ERROR'];
                        $response['ERROR_MESSAGE'] = !empty($data['ERROR_MESSAGE']) ? $data['ERROR_MESSAGE'] : Yii::t('policy','Data not found by pinfl');
                    }

                }
            }

        }

        return $response;
    }

}
