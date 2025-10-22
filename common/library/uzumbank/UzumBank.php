<?php
/**
 * Created by PhpStorm.
 * User: shohrux
 * Date: 22-Apr-20
 * Time: 11:42
 */

namespace common\library\uzumbank;

use backend\modules\policy\models\PolicyOrder;
use backend\modules\policy\models\PolicyOsgo;
use common\library\payment\models\PaymentTransaction;
use yii\helpers\Url;
use yii\httpclient\Client;
use Yii;

class UzumBank extends ResponseStatus
{
    const RESPONSE_SUCCESS = 1;
    const RESPONSE_UN_SUCCESS = 0;

    const IS_TEST = true;
    const AUTO_CAPTURE = false;
    const TRANSACTION_PREFIX = "";

    const STATUS_PAYMENT_OK = 'OK';
    const STATUS_PAYMENT_CREATED = 'CREATED';
    const STATUS_PAYMENT_CONFIRMED = 'CONFIRMED';
    const STATUS_PAYMENT_REVERSED = 'REVERSED';
    const STATUS_PAYMENT_FAILED = 'FAILED';

    const METHOD_CHECK = 'check';
    const METHOD_CREATE = 'create';
    const METHOD_CONFIRM = 'confirm';
    const METHOD_REVERSE = 'reverse';
    const METHOD_STATUS = 'status';

    private $serviceId = 498618613;
    private $login = "webpolis";
    private $password = '123';
    private $baseUrl = "https://www.uzumbank.uz/open-service";

    private $method = "";
    private $params = [];

    public function __construct()
    {
        $this->language = _lang();
        $this->login = !empty(Yii::$app->params['uzumbank_login']) ? Yii::$app->params['uzumbank_login'] : $this->login;
        $this->password = !empty(Yii::$app->params['uzumbank_pass']) ? Yii::$app->params['uzumbank_pass'] : $this->password;
    }

    public function checkAuth($key, $serviceId)
    {
        $key = mb_convert_encoding($key, 'UTF-8');
        $base64_decode = base64_decode(substr($key, 6));
        $base64_decode_ar = explode(':',$base64_decode);
        $login = $base64_decode_ar[0] ?? null;
        $pass = $base64_decode_ar[1] ?? null;
        if ($this->login != $login || $this->password != $pass || $this->serviceId != $serviceId) {
            return [
                "serviceId" => $this->serviceId,
                "timestamp" => self::timestamp(true),
                "status" => UzumBank::STATUS_PAYMENT_FAILED,
                "errorCode" => UzumBank::ERROR_CODE_ACCESS_DENIED,
            ];
        }
        return null;

    }

    /**
     * @param string $method
     */
    public function setMethod($method)
    {
        $this->method = $method;
    }

    /**
     * @param string $method
     */
    public function setParams($params)
    {
        $this->params = $params;
    }

    /**
     * @param $model
     * @param int $total
     * @param array $basket
     */
    public function preparePayment(PolicyOrder $model)
    {
        $state_params = [];
        $state_params['serviceId'] = $this->serviceId;

        $state_params['language'] = _lang();

        $total = $model->totalAmountPolicy;

        $hash = _model_encrypt($model->policyModel);
        $return_url = Url::to(['/policy/check/status', 'h' => $hash], true);
        $params = [
            "orderId" => $model->id,
            "amount" => $total,
            "redirectUrl" => $return_url,
        ];

        $content = array_merge($state_params, $params);
        if ($modelTransaction = $this->performTransaction($content, [])) {
            $content['orderId'] = self::generateTransactionId($content['orderId']);
            $this->setParams($content);
        } else {
            return null;
        }

    }

    /**
     * @param $params
     * @return array
     */
    public function sendRequest($params = [], $resp = [])
    {
        $baseUrl = $this->baseUrl. $this->method;
        $client = new Client(['baseUrl' => $baseUrl]);
        $state_params = [];
        if (empty($this->params)) {
            $state_params['serviceId'] = $this->serviceId;
            $params = array_merge($state_params, $params);
            $this->setParams($params);
        }

        $content = $this->params;
        $request = $client->createRequest()
            ->setFormat(Client::FORMAT_JSON)
            ->setMethod('POST')
            ->addHeaders([
                'Content-type' => 'application/json',
                'Accept' => 'application/json',
            ])
            ->setData($content);

        // Set Request history
        try {
            $response = $request->send();
            set_history($this->params, $response->data, 'uzum_send_request');
            if ($response->isOk) {
                $modelTransaction = $this->performTransaction($content, $response->data);
                return $response->data;
            }

            return [
                'success' => self::RESPONSE_UN_SUCCESS,
                'code' => isset($response->data['message']['code']) ? $response->data['message']['code'] : -999,
                'message' => isset($response->data['message']) ? $response->data['message'] : $response->data
            ];
        } catch (\Exception $e) {

            $title = $e->getMessage();
            $message = "Code: " . $e->getCode();
            $message .= "\nFile: " . $e->getFile();
            $message .= "\nLine: " . $e->getLine();
            _send_error($title, $message, $e);

            $message = [
                ResponseStatus::code()['default'][_lang()],
                Yii::t('frontend', 'Пожалуйста попробуйте позже'),
            ];
            Yii::$app->session->setFlash('error', $message);
            return [
                'success' => self::RESPONSE_UN_SUCCESS,
                'code' => isset($response->data['message']['code']) ? $response->data['message']['code'] : -999,
                'message' => ResponseStatus::code()['default'][_lang()]
            ];
        }

    }

    /**
     * @param $request
     * @param $response
     */
    private function checkTransaction($condition)
    {
        try {
            $modelTransaction = PaymentTransaction::findOne($condition);
            return $modelTransaction;
        } catch (\Exception $e) {
            $title = $e->getMessage();
            $title = $e->getMessage();
            $message = "Code: " . $e->getCode();
            $message .= "\nFile: " . $e->getFile();
            $message .= "\nLine: " . $e->getLine();
            _send_error($title, $message, $e);
        }
    }

    public function performTransaction($content, $response = [])
    {
        try {
			$condition = null;
            if (!empty($response["params"]["account"])) {
                $orderId = self::decodeTransactionId($response["params"]["account"]);
                $condition = [
                    'order_id' => $orderId,
                ];
            }
            if (!empty($content["orderId"])) {
                $condition = [
                    'order_id' => $content["orderId"],
                ];
            }
            if ($condition && ($model = $this->checkTransaction($condition))) {
                $model->service_transaction_id = !empty($response['transId']) ? $response['transId'] : $model->service_transaction_id;
            } else {
                $model = new PaymentTransaction();
            }
            if ($model->isNewRecord) {
                $model->order_id = $content['orderId'];
                $model->total = $content['amount'];
                $model->type = PaymentTransaction::PAYMENT_TYPE_UZUM;
            }
            $model->save();
            return $model;
        } catch (\Exception $e) {
            $title = $e->getMessage();
            $message = "Code: " . $e->getCode();
            $message .= "\nFile: " . $e->getFile();
            $message .= "\nLine: " . $e->getLine();
            _send_error($title, $message, $e);
            return null;
        }
    }

    public function infoTransaction($response, $method = null)
    {
        try {
			$condition = null;
            if (!empty($response["params"]["account"])) {
                $orderId = self::decodeTransactionId($response["params"]["account"]);
                $condition = [
                    'order_id' => $orderId,
                ];
                Yii::warning("\n\n{$method}\n\n");
                Yii::warning($condition);
            }
            if (!empty($response["transId"]) && !in_array($method, [self::METHOD_CHECK, self::METHOD_CREATE])) {
                $service_trans_id = ($response["transId"]);
                $condition = [
                    'service_transaction_id' => $service_trans_id,
                ];
            }
            if ($condition && ($model = $this->checkTransaction($condition))) {
                switch ($method) {
                    case self::METHOD_CHECK:
                        if ($model->status != PaymentTransaction::STATUS_PAYMENT_CANCELED && $model->status != PaymentTransaction::STATUS_PAYMENT_CANCELLED_AFTER_COMPLETE && $model->status != PaymentTransaction::STATUS_PAYMENT_PAID) {
                            return [
                                "serviceId" => $this->serviceId,
                                "timestamp" => self::timestamp(true),
                                "status" => self::STATUS_PAYMENT_OK,
                                "data" => [
                                    "account" => [
                                        "value" => self::generateTransactionId($model->order_id)
                                    ],
                                ],
                            ];
                        } elseif ($response = self::checkStatusPayment($model, $response)) {
                            return $response;
                        }
                    case self::METHOD_CREATE:
                        if ($model->status != PaymentTransaction::STATUS_PAYMENT_CANCELED && $model->status != PaymentTransaction::STATUS_PAYMENT_CANCELLED_AFTER_COMPLETE && $model->status != PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $service_trans_id = !empty($response['transId']) ? $response['transId'] : $model->service_transaction_id;
                            $amount = !empty($response['amount']) ? $response['amount'] : $model->total;
                            $model->service_transaction_id = $service_trans_id;
                            $model->status = PaymentTransaction::STATUS_PAYMENT_WAIT;
                            $model->create_time = self::timestamp(true);
                            if (!$model->save()) {
                                _send_error("Error on save Payment Transaction On Create", jsonPrettyPrint($model->errors));
                            } else {
                                if (($model->total * 100) != ($amount * 1)) {
                                    return [
                                        "serviceId" => $this->serviceId,
                                        "transId" => $response['transId'],
                                        "transTime" => $model->create_time,
                                        "status" => self::STATUS_PAYMENT_FAILED,
                                        "errorCode" => self::ERROR_CODE_WRONG_AMOUNT,
                                    ];
                                } else {
                                    return [
                                        "serviceId" => $this->serviceId,
                                        "transId" => $response['transId'],
                                        "transTime" => $model->create_time,
                                        "status" => self::STATUS_PAYMENT_CREATED,
                                        "data" => [
                                            "account" => [
                                                "value" => self::generateTransactionId($model->order_id)
                                            ],
                                        ],
                                        "amount" => $response['amount'],
                                    ];
                                }
                            }
                        } elseif ($response = self::checkStatusPayment($model, $response)) {
                            return $response;
                        }
                    case self::METHOD_CONFIRM:
                        if ($model->status != PaymentTransaction::STATUS_PAYMENT_CANCELED && $model->status != PaymentTransaction::STATUS_PAYMENT_CANCELLED_AFTER_COMPLETE && $model->status != PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $amount = !empty($response['amount']) ? $response['amount'] : $model->total;
                            $payment_source = !empty($response['paymentSource']) ? $response['paymentSource'] : $model->type;
                            $model->type = $payment_source;
                            $model->status = PaymentTransaction::STATUS_PAYMENT_PAID;
                            $model->perform_time = self::timestamp(true);
                            if (!$model->save()) {
                                _send_error("Error on save Payment Transaction On Confirm", jsonPrettyPrint($model->errors));
                            } else {
                                return [
                                    "serviceId" => $this->serviceId,
                                    "transId" => $response['transId'],
                                    "confirmTime" => $model->perform_time,
                                    "status" => self::STATUS_PAYMENT_CONFIRMED,
                                    "data" => [
                                        "account" => [
                                            "value" => self::generateTransactionId($model->order_id)
                                        ],
                                    ],
                                    "amount" => $response['amount'],
                                ];
                            }
                        } elseif ($response = self::checkStatusPayment($model, $response)) {
                            return $response;
                        }
                    case self::METHOD_REVERSE:
                        if ($model->status == PaymentTransaction::STATUS_PAYMENT_PAID) {
                            $model->status = PaymentTransaction::STATUS_PAYMENT_CANCELLED_AFTER_COMPLETE;
                            $model->cancel_time = self::timestamp(true);
                            if (!$model->save()) {
                                _send_error("Error on save Payment Transaction On Confirm", jsonPrettyPrint($model->errors));
                            } else {
                                return [
                                    "serviceId" => $this->serviceId,
                                    "transId" => $response['transId'],
                                    "reverseTime" => $model->cancel_time,
                                    "status" => self::STATUS_PAYMENT_REVERSED,
                                    "data" => [
                                        "account" => [
                                            "value" => self::generateTransactionId($model->order_id)
                                        ],
                                    ],
                                    "amount" => ($model->total * 100),
                                ];
                            }
                        } elseif ($response = self::checkStatusPayment($model, $response)) {
                            return $response;
                        }
                    case self::METHOD_STATUS:
                        return [
                            "serviceId" => $this->serviceId,
                            "transId" => $response['transId'],
                            "transTime" => $model->create_time,
                            "confirmTime" => $model->perform_time,
                            "reverseTime" => $model->cancel_time,
                            "status" => self::STATUS_PAYMENT_REVERSED,
                            "data" => [
                                "account" => [
                                    "value" => self::generateTransactionId($model->order_id)
                                ],
                            ],
                            "amount" => ($model->total * 100),
                        ];
                    default:
                        return [
                            "serviceId" => $this->serviceId,
                            "timestamp" => self::timestamp(true),
                            "status" => self::STATUS_PAYMENT_FAILED,
                            "errorCode" => self::ERROR_CODE_OTHER,
                        ];
                }
            } else {
                return [
                    "serviceId" => $this->serviceId,
                    "timestamp" => self::timestamp(true),
                    "status" => self::STATUS_PAYMENT_FAILED,
                    "errorCode" => self::ERROR_CODE_TRANSACTION_NOT_FOUND,
                ];
            }
        } catch (\Exception $e) {
            $title = $e->getMessage();
            $message = "Code: " . $e->getCode();
            $message .= "\nFile: " . $e->getFile();
            $message .= "\nLine: " . $e->getLine();
            _send_error($title, $message, $e);
        }

        return [
            "serviceId" => $this->serviceId,
            "timestamp" => self::timestamp(true),
            "status" => self::STATUS_PAYMENT_FAILED,
            "errorCode" => self::ERROR_CODE_OTHER,
        ];
    }

    public static function checkStatusPayment(PaymentTransaction $model, $response = [])
    {
        if ($model->status == PaymentTransaction::STATUS_PAYMENT_CANCELED || $model->status == PaymentTransaction::STATUS_PAYMENT_CANCELLED_AFTER_COMPLETE) {
            return [
                "serviceId" => $response['serviceId'],
                "timestamp" => self::timestamp(true),
                "status" => self::STATUS_PAYMENT_FAILED,
                "errorCode" => self::ERROR_CODE_CANCELLED,
            ];
        } elseif ($model->status == PaymentTransaction::STATUS_PAYMENT_PAID) {
            return [
                "serviceId" => $response['serviceId'],
                "timestamp" => self::timestamp(true),
                "status" => self::STATUS_PAYMENT_FAILED,
                "errorCode" => self::ERROR_CODE_ALREADY_PAYED,
            ];
        }
        return null;
    }

    public static function generateTransactionId($id)
    {
        if (self::TRANSACTION_PREFIX) {
            return self::TRANSACTION_PREFIX.$id;
        }
        return $id;
    }

    public static function decodeTransactionId($id)
    {
        return str_replace(self::TRANSACTION_PREFIX, "", $id);
    }

    public function generatePayLink($params = [])
    {
        $transID = !empty($params['orderId']) ? $params['orderId'] : 0;
        $transAmount = !empty($params['amount']) ? $params['amount'] : 0;
        $serviceID = !empty($params['service_id']) ? $params['service_id'] : $this->serviceId;
        $transID = self::generateTransactionId($transID);
        $transAmount = number_format($transAmount, 0, '.', '');
        $returnUrl = Url::to(['/policy/check/status', 'h' => $params['h']], true);
        $result = $this->baseUrl.'?'.http_build_query([
                'serviceId' => $serviceID,
                'amount' => $transAmount*100,
                'orderId' => $transID,
                'account' => $transID,
            ]);
        return $result;
    }

}