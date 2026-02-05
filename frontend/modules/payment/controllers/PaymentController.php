<?php

namespace frontend\modules\payment\controllers;

use backend\modules\handbook\models\HandbookDocType;
use backend\modules\policy\models\CheckPolicy;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\CompanyPayment;
use backend\modules\policy\models\HandBookIns;
use backend\modules\policy\models\PolicyOsgo;
use common\library\click\ClickMerchantApi;
use common\library\paycom\Paycom\PaycomSubscribeApi;
use common\library\paycom\Paycom\PaycomSubscribeForm;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use Yii;
use yii\helpers\Url;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Default controller for the `payment` module
 */
class PaymentController extends Controller
{

    /**
     * @param $id
     * @param $module
     * @param $config
     */
    public function __construct($id, $module, $config = [])
    {
        if (is_mobile_app()) {
            $this->layout = '@frontend/themes/v1/layouts/webview';
        }
        parent::__construct($id, $module, $config);
    }

    /**
     * @param $h
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionIndex($h)
    {
        //        Yii::warning("\n\n\nHASh\n");
        //        Yii::warning("\n$h\n");
        $id_model = _model_decrypt($h);
        //        Yii::warning("\n\n\n_decrypt\n");
        //        Yii::warning($id_model);
        if (!empty($id_model['id']) && !empty($id_model['formName'])) {
            $modelClassName = 'backend\modules\policy\models\\' . $id_model['formName'];
            /* @var $modelClassName PolicyOsgo */
            /* @var $model PolicyOsgo */
            $model = $modelClassName::findOne($id_model['id']);
        }
        if (!empty($model)) {
            $response = CheckPolicy::_checkPayment($h);
            if (!empty($model->policyOrder->payment_status) && $model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
                return $this->redirect(['/policy/check/status', 'h' => $h]);
            } elseif (!empty($model->policyOrder->paymentTransaction) && ($model->policyOrder->paymentTransaction->status == PaymentTransaction::STATUS_PAYMENT_CANCELLED_AFTER_COMPLETE || $model->policyOrder->paymentTransaction->status == PaymentTransaction::STATUS_PAYMENT_CANCELED)) {
                throw new BadRequestHttpException(Yii::t('policy', 'Payment cancelled'));
            }
            //            Yii::warning($model->attributes);
            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();
            $program = $session->get('model_travel_program');

            $payments = PaymentTransaction::getPaymentTypeImgArray(null, $model->company_id);
            $payment_type_list = [];
            foreach ($payments as $type => $payment) {
                switch ($type) {
                    case CompanyPayment::PAYMENT_TYPE_BALANCE:
                        $user = Yii::$app->user->identity;
                        // Agar foydalanuvchining telefon raqami ruxsat berilgan ro'yxatda bo'lsa
                        if ($user->balance_payment_available) {
                            $payment_type_list[$type] = [
                                'name' => $payment,
                                'url' => Url::to(['/payment/payment/balance-confirm', 'h' => $h]),
                                'h' => $h
                            ];
                        }
                        break;
                    case PaymentTransaction::PAYMENT_TYPE_CLICK:
                        $payment_type_list[$type] = [
                            'name' => $payment,
                            'url' => $model->policyOrder->getPaymentClickLink(),
                            'h' => $h
                        ];
                        break;
                    case PaymentTransaction::PAYMENT_TYPE_PAYME:
                        $payment_type_list[$type] = [
                            'name' => $payment,
                            'url' => $model->policyOrder->getPaymentPaymeLink(),
                            'h' => $h
                        ];
                        break;
                    case PaymentTransaction::PAYMENT_TYPE_APELSIN:
                        $payment_type_list[$type] = [
                            'name' => $payment,
                            'url' => '/payment/apelsin/pay',
                            'h' => $h
                        ];
                        break;
                    case PaymentTransaction::PAYMENT_TYPE_UZUM:
                        $payment_type_list[$type] = [
                            'name' => $payment,
                            'url' => $model->policyOrder->getPaymentUzumLink(),
                            'h' => $h
                        ];
                        break;
                    case PaymentTransaction::PAYMENT_TYPE_PAYNET:
                        $payment_type_list[$type] = [
                            'name' => $payment,
                            'url' => $model->policyOrder->getPaymentPaynetLink(),
                            'h' => $h
                        ];
                        break;
                }
            }
            $handBookDocType = HandbookDocType::findOne(['ins_id' => 4]);

            if ($model->load(Yii::$app->request->post())) {
                $post = Yii::$app->request->post();
                if (!empty($post['type']) && !empty($post[$id_model['formName']]['app_phone'])) {
                    switch ($post['type']) {
                        case PaymentTransaction::PAYMENT_TYPE_CLICK:
                            $paymentService = new ClickMerchantApi();

                            $merchantID = null;
                            $merchantUserID = null;
                            $serviceID = null;
                            $secretKey = null;
                            if (
                                $model instanceof \backend\modules\policy\models\PolicyTravel ||
                                ($model instanceof \backend\modules\policy\models\PolicyOsgo && !empty($model->product_type) && $model->product_type == \backend\modules\policy\models\PolicyOsgo::PRODUCT_TYPE_GAZ)
                            ) {
                                $companyPayment = \backend\modules\policy\models\CompanyPayment::findOne(['company_id' => \backend\modules\policy\models\Company::COMPANY_KS, 'type' => \backend\modules\policy\models\CompanyPayment::PAYMENT_TYPE_CLICK]);
                                if (!empty($companyPayment) && !empty($companyPayment->merchant_id)) {
                                    $merchantID = $companyPayment->merchant_id;
                                    $merchantUserID = $companyPayment->merchant_user_id;
                                    $serviceID = $companyPayment->service_id;
                                    $secretKey = $companyPayment->secret_key;
                                }
                            }

                            $content = [
                                'amount' => $model->policyOrder->totalAmountPolicy,
                                'merchant_trans_id' => $model->ins_anketa_id,
                                'phone_number' => (clear_phone_full($model->app_phone)),
                                'merchant_user_id' => !empty($model->company->companyPaymentClick->merchant_user_id) ? $model->company->companyPaymentClick->merchant_user_id : $merchantUserID,
                                'merchant_id' => !empty($model->company->companyPaymentClick->merchant_id) ? $model->company->companyPaymentClick->merchant_id : $merchantID,
                                'service_id' => !empty($model->company->companyPaymentClick->service_id) ? $model->company->companyPaymentClick->service_id : $serviceID,
                                'secret_key' => !empty($model->company->companyPaymentClick->secret_key) ? $model->company->companyPaymentClick->secret_key : $secretKey,
                            ];
                            $result = $paymentService->generateInvoice($content);
                            if ($result) {
                                $session->addFlash('success', Yii::t('policy', "{phone} ga {payment}dan to'lov uchun invoice yuboroildi", [
                                    'phone' => $model->app_phone,
                                    'payment' => mb_strtoupper($post['type']),
                                ]));
                            }
                            break;
                        case PaymentTransaction::PAYMENT_TYPE_PAYME:

                            $paymentModel = new PaycomSubscribeForm();

                            $merchantID = null;
                            $merchantKey = null;
                            if (
                                $model instanceof \backend\modules\policy\models\PolicyTravel ||
                                ($model instanceof \backend\modules\policy\models\PolicyOsgo && !empty($model->product_type) && $model->product_type == \backend\modules\policy\models\PolicyOsgo::PRODUCT_TYPE_GAZ)
                            ) {
                                $companyPayment = \backend\modules\policy\models\CompanyPayment::findOne(['company_id' => \backend\modules\policy\models\Company::COMPANY_KS, 'type' => \backend\modules\policy\models\CompanyPayment::PAYMENT_TYPE_PAYME]);
                                if (!empty($companyPayment) && !empty($companyPayment->merchant_id)) {
                                    $merchantID = $companyPayment->merchant_id;
                                    $merchantKey = $companyPayment->key;
                                }
                            }

                            $content = [
                                'amount' => $model->policyOrder->totalAmountPolicy,
                                'merchant_trans_id' => $model->ins_anketa_id,
                                'phone_number' => (clear_phone_full($model->app_phone)),
                                'merchant_id' => !empty($model->company->companyPaymentPayme->merchant_id) ? $model->company->companyPaymentPayme->merchant_id : $merchantID,
                                'key' => !empty($model->company->companyPaymentPayme->key) ? $model->company->companyPaymentPayme->key : $merchantKey,
                            ];

                            if ($paymentModel->receiptsCreate($content)) {
                                if ($paymentModel->receiptsSend($content)) {
                                    $session->addFlash('success', Yii::t('policy', "{phone} ga {payment}dan to'lov uchun invoice yuboroildi", [
                                        'phone' => $model->app_phone,
                                        'payment' => mb_strtoupper($post['type']),
                                    ]));
                                }
                            }

                            break;
                    }
                }
            }

            return $this->render('index', [
                'model' => $model,
                'h' => $h,
                'program' => $program,
                'payment_type_list' => $payment_type_list,
                'handBookDocType' => $handBookDocType,
            ]);
        } else {
            throw new NotFoundHttpException(Yii::t('policy', 'Policy not found'));
        }
    }

    /**
     * Balance payment confirmation page
     * @param $h
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionBalanceConfirm($h)
    {
        $id_model = _model_decrypt($h);
        if (empty($id_model['id']) || empty($id_model['formName'])) {
            throw new NotFoundHttpException(Yii::t('policy', 'Policy not found'));
        }

        $modelClassName = 'backend\modules\policy\models\\' . $id_model['formName'];
        /* @var $model PolicyOsgo */
        $model = $modelClassName::findOne($id_model['id']);

        if (empty($model)) {
            throw new NotFoundHttpException(Yii::t('policy', 'Policy not found'));
        }

        // Check if already paid
        if (!empty($model->policyOrder->payment_status) && $model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
            return $this->redirect(['/policy/check/status', 'h' => $h]);
        }

        $order = $model->policyOrder;
        $userId = Yii::$app->user->id;

        Yii::info("[BalancePayment] Controller: actionBalanceConfirm entered for Order #{$order->id}, User #{$userId}", 'balance-payment');

        $user = Yii::$app->user->identity;

        // Agar foydalanuvchining telefon raqami ruxsat berilgan ro'yxatda topilmasa
        if (!$user->balance_payment_available) {
            return $this->redirect(['/payment/payment', 'h' => $h]);
        }
        // Check if balance payment is available for this order
        if (!$order->isBalancePaymentAvailable()) {
            Yii::info("[BalancePayment] Controller: Balance payment NOT available for Order #{$order->id}. Redirecting to payment index.", 'balance-payment');
            Yii::$app->session->setFlash('error', Yii::t('policy', 'Balance payment not available for this order'));
            return $this->redirect(['/payment/payment', 'h' => $h]);
        }

        // Check if user has sufficient balance
        if (!$order->canPayWithBalance($userId)) {
            Yii::info("[BalancePayment] Controller: Insufficient balance for Order #{$order->id} (User: $userId). Redirecting to payment index.", 'balance-payment');
            Yii::$app->session->setFlash('error', Yii::t('policy', 'Insufficient balance'));
            return $this->redirect(['/payment/payment', 'h' => $h]);
        }
        
        Yii::info("[BalancePayment] Controller: Balance payment checks passed for Order #{$order->id}. Showing confirmation page.", 'balance-payment');

        // Get balance info
        $availableBalance = \common\models\User::getAvailableBalance($userId);
        $totalEarnings = \common\models\User::getTotalEarnings($userId);
        $totalSpending = \common\models\User::getTotalSpending($userId);

        // Handle POST request - process payment
        if (Yii::$app->request->isPost && Yii::$app->request->post('confirm') === '1') {
            // Process balance payment
            if ($order->processBalancePayment($userId)) {

                $handBookService = new HandBookIns();
                $companyModel = Company::findOne($model->company_id);
                if (!empty($companyModel)) {
                    $handBookService->setBaseUrl($companyModel->base_url_api);
                    $handBookService->setLogin($companyModel->login);
                    $handBookService->setPassword($companyModel->password);
                    $method = HandBookIns::METHOD_OSGO_MY_POST_PAYMENT_ANKETA;
                    $handBookService->setMethod($method);
                } else {
                    $handBookService->setBaseUrl(EBASE_URL_INS);
                    $handBookService->setBearer(EBASE_URL_INS_TOKEN);
                }

                $handBookService->setTimeout(HandBookIns::HTTP_CLIENT_TIMEOUT_MAX);
                $handBookService->setMethodRequest(HandBookIns::METHOD_REQUEST_POST);

                $handBookService->setParams([
                    'insuranceFormUuid' => !empty($model->uuid_fond) ? $model->uuid_fond : null,
                    'paymentDate' => !empty($model->updated_at) ? date('Y-m-d', ($model->updated_at)) : null,
                    'insurancePremiumPaidToInsurer' => !empty($model->amount_uzs) ? $model->amount_uzs : null,
                    'startDate' => !empty($model->start_date) ? $model->start_date : null,
                    'endDate' => !empty($model->end_date) ? $model->end_date : null,
                    'merchantId' => '1234567',
                    'terminalId' => '3216549',
                ]);

                $data = $handBookService->sendRequestIns();

                // Log the API response for debugging
                Yii::info("[BalancePayment] API Response for Order #{$order->id}: " . json_encode($data), 'balance-payment');

                if (empty($data['seria']) || empty($data['polis_url'])) {
                    sleep(5);
                    $data = $handBookService->sendRequestIns();
                }
                if (!empty($data) && is_array($data) && !empty($data['seria']) && !empty($data['polis_url'])) {

                    $model->status = PolicyOsgo::STATUS_GIVEN;
                    $model->ins_policy_id = !empty($data['POLICY_ID']) ? trim($data['POLICY_ID']) : $model->ins_policy_id;
                    $model->policy_series = trim($data['seria']);
                    $model->policy_number = trim($data['number']);

                    $model->ins_log = json_encode($data);
                    if (!$model->save(false)) {
                        $title = "CheckController actionCheckPayment modelPolicy policy number not saved";
                        Yii::warning("\n\n\n{$title}");
                        Yii::warning($model->errors);
                        _send_error($title, json_encode($model->errors, JSON_UNESCAPED_UNICODE));
                    }
                    Yii::$app->session->setFlash('success', Yii::t('policy', 'Payment successful'));
                } else {
                    // Log failure to save policy
                    $errorMsg = "[BalancePayment] Failed to get policy data for Order #{$order->id}. Data: " . json_encode($data);
                    Yii::error($errorMsg, 'balance-payment');
                    _send_error("[BalancePayment] API Error", $errorMsg);
                    
                    Yii::$app->session->setFlash('warning', Yii::t('policy', 'Payment accepted, but policy generation delayed. Please contact support.'));
                }
                return $this->redirect(['/policy/check/status', 'h' => $h]);
            } else {
                Yii::$app->session->setFlash('error', Yii::t('policy', 'Payment failed'));
            }
        }

        return $this->render('balance-confirm', [
            'model' => $model,
            'order' => $order,
            'h' => $h,
            'availableBalance' => $availableBalance,
            'totalEarnings' => $totalEarnings,
            'totalSpending' => $totalSpending,
        ]);
    }
}
