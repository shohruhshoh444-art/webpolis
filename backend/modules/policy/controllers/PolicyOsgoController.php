<?php

namespace backend\modules\policy\controllers;

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\CompanyPayment;
use backend\modules\policy\models\HandBookIns;
use backend\modules\policy\models\PolicyOrder;
use console\controllers\CheckInsController;
use Yii;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\search\PolicyOsgoSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use common\components\export\StreamDataExport;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;

/**
 * PolicyOsgoController implements the CRUD actions for PolicyOsgo model.
 */
class PolicyOsgoController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all PolicyOsgo models.
     * @return mixed
     */
    public function actionIndex($product_type = 'osgo')
    {
        $title = Yii::t('policy', 'Policy Osgo');
        if ($product_type == 'osgor') {
            $title = Yii::t('policy', 'Policy Osgor');
        } else if ($product_type == 'osgop') {
            $title = Yii::t('policy', 'Policy Osgop');
        }
        $searchModel = new PolicyOsgoSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $product_type);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'productType' => $product_type,
            'title' => $title,
        ]);
    }

    /**
     * Displays a single PolicyOsgo model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * @param $id
     * @param $message_id
     * @return \yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionEditMessage($id, $message_id = 3163)
    {
        $model = $this->findModel($id);
        if (Yii::$app->user->can('administrator')) {
            $model->sendNewPolicyInfoMessage($message_id);
        }
        return $this->redirect(['view', 'id' => $model->id]);
    }

    public function actionCountPolicy()
    {

        $count = 30;
        if (!empty(Yii::$app->request->post()['count'])) {
            $count = Yii::$app->request->post()['count'];
            $consoleController = new CheckInsController('check-ins', Yii::$app);
            $consoleController->runAction('count-policy', ['days' => $count]);
        }

        return $this->render('count-policy', [
            'count' => $count,
        ]);
    }

    /**
     * Creates a new PolicyOsgo model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new PolicyOsgo();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing PolicyOsgo model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldPhone = $model->app_phone; // Eski raqamni eslab qolamiz

        if ($model->load(Yii::$app->request->post())) {

            // AGAR yangi kiritilgan raqam bo'sh bo'lsa, eski raqamni qaytaramiz
            if (empty($model->app_phone)) {
                $model->app_phone = $oldPhone;
            }

            if ($model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }


    /**
     * Deletes an existing PolicyOsgo model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    public function actionPayment($id)
    {
        $model = $this->findModel($id);

        $order = $model->policyOrder;
        $userId = $model->created_by;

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
        if (!empty($data) && is_array($data) && !empty($data['result']) && !empty($data['seria']) && !empty($data['polis_url'])) {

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
        }
        Yii::$app->session->setFlash('success', Yii::t('policy', 'Payment successful'));

        return $this->redirect(['index']);
    }

    /**
     * Finds the PolicyOsgo model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return PolicyOsgo the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = PolicyOsgo::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('policy', 'The requested page does not exist.'));
    }


    public function actionCheckOrders()


    {


        $countrer = PolicyOsgo::checkOrders();


        if ($countrer) {


            Yii::$app->session->addFlash('success', "{$countrer} ta order yangilandi");
        }





        return $this->redirect(['index']);
    }





    public function actionRequestExport($product_type = 'osgo')


    {


        $filterParams = Yii::$app->request->queryParams;


        $filterParamsJson = json_encode($filterParams);


        $userId = Yii::$app->user->id;





        // Path to the yii console bootstrap file


        $yiiPath = Yii::getAlias('@app/../yii');





        // Build the command and run it in the background


        $command = "php $yiiPath export/policy-osgo " . escapeshellarg($product_type) . " " . escapeshellarg($filterParamsJson) . " " . escapeshellarg($userId) . " > /dev/null 2>&1 &";





        shell_exec($command);





        Yii::$app->session->setFlash('success', Yii::t('policy', 'Your export request has been received. The file will be generated in the background in the `frontend/web/exports` directory.'));





        return $this->redirect(['index', 'product_type' => $product_type, 'sort' => '-id']);
    }

    public function actionExportLarge($product_type = 'osgo', $format = 'xlsx')
    {
        @ini_set('display_errors', 0);
        @ini_set('log_errors', 0);
        error_reporting(0);
        Yii::$app->log->targets = [];

        @session_write_close();
        while (ob_get_level()) ob_end_clean();
        ob_start();
        Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;


        // 2.  turn on output buffering **and capture anything**
        $searchModel = new PolicyOsgoSearch();

        $baseQuery = $searchModel->search(Yii::$app->request->queryParams, $product_type, true, true);

        // Build a RAW query that joins everything you need with safe aliases
        $query = (new \yii\db\Query())
            ->select([
                'policy.id',
                'policy.created_by',
                'policy.status',
                'policy.policy_series AS policy_series',
                'policy.policy_number AS policy_number',
                'policy.start_date',
                'policy.end_date',
                'policy.owner_orgname',
                'policy.app_phone',
                'policy.vehicle_gov_number',
                'policy.region_id',
                'policy.amount_uzs',
                'policy.discount_id',
                'policy.ins_anketa_id',
                'policy.created_at',
                'policy.created_date',
                // Eager-load relation fields as aliases (use safe table names)
                'u.username AS agent_username',
                'u.first_name AS agent_first_name',
                'u.last_name AS agent_last_name',
                'po.agent_percent',
                'po.total_amount',
                'po.agent_percent_parent',
                'po.paid_with_balance',
                'po.payment_type',
                'po.payment_status',
                'c.name AS company_name',
                'r.name_ru AS region_short_name',
                'abt.id AS balance_transaction_id',
                'po.user_id AS po_user_id',
                'u2.user_id AS buyer_user_id',
            ])
            ->from(['policy' => PolicyOsgo::tableName()])
            ->leftJoin(['u' => 'user'], 'u.id = policy.created_by')
            ->leftJoin(['po' => 'policy_order'], "po.revision_id = policy.id AND po.revision_model = 'PolicyOsgo'")
            ->leftJoin(['c' => 'company'], 'c.id = policy.company_id')
            ->leftJoin(['r' => 'handbook_fond_region'], 'r.territory_id = policy.region_id')
            ->leftJoin(['abt' => 'agent_balance_ledger'], "abt.order_id = po.id AND abt.transaction_type = 'spending'")
            ->leftJoin(['u2' => 'user'], 'u2.id = po.user_id')
            ->where($baseQuery->where)
            ->orderBy($baseQuery->orderBy);

        // Apply date filter directly on the query (note the alias change)

        $columns = [
            [
                'attribute' => 'id',
                'label' => Yii::t('policy', 'ID'),
                'value' => function ($row) {
                    return (int) $row['id'];
                },
                'visible' => Yii::$app->user->can('accessAdministrator'),
            ],
            [
                'attribute' => 'created_by',
                'label' => Yii::t('model', 'Agent'),
                'value' => function ($row) {
                    return trim($row['agent_first_name'] . ' ' . $row['agent_last_name']) ?: $row['created_by'];
                },
                'visible' => in_array($product_type, [
                    PolicyOsgo::PRODUCT_TYPE_OSGO,
                    PolicyOsgo::PRODUCT_TYPE_OSGOR,
                    PolicyOsgo::PRODUCT_TYPE_OSGOP
                ]) && Yii::$app->user->can('accessAdmin'),
            ],
            [
                'attribute' => 'sub_agent',
                'label' => Yii::t('model', 'Login'),
                'value' => function ($row) {
                    return $row['agent_username'] ?? $row['created_by'];
                },
                'visible' => ($product_type == PolicyOsgo::PRODUCT_TYPE_OSGO && (!empty($searchModel->created_by) || Yii::$app->user->can('accessCurator'))),
            ],
            [
                'attribute' => 'status',
                'label' => Yii::t('model', 'Status'),
                'value' => function ($row) {
                    // Add this static method to PolicyOsgo or inline the mapping
                    return PolicyOsgo::getStatusArray($row['status']);
                },
                'visible' => Yii::$app->user->can('accessAdministrator'),
            ],
            [
                'attribute' => 'policy_series',
                'label' => Yii::t('policy', 'Policy Series'),
                'value' => function ($row) {
                    return $row['policy_series'];
                },
            ],
            [
                'attribute' => 'policy_number',
                'label' => Yii::t('policy', 'Policy Number'),
                'value' => function ($row) {
                    return $row['policy_number'];
                },
            ],
            [
                'attribute' => 'start_date',
                'label' => Yii::t('policy', 'Start Date'),
                'value' => function ($row) {
                    return !empty($row['start_date']) ? date('d.m.Y', is_numeric($row['start_date']) ? $row['start_date'] : strtotime($row['start_date'])) : null;
                },
            ],
            [
                'attribute' => 'end_date',
                'label' => Yii::t('policy', 'End Date'),
                'value' => function ($row) {
                    return !empty($row['end_date']) ? date('d.m.Y', is_numeric($row['end_date']) ? $row['end_date'] : strtotime($row['end_date'])) : null;
                },
            ],
            [
                'attribute' => 'owner_orgname',
                'label' => Yii::t('policy', 'Transport egasi nomi'),
                'value' => function ($row) {
                    return $row['owner_orgname'];
                },
            ],
            [
                'attribute' => 'app_phone',
                'label' => Yii::t('policy', 'Owner Phone'),
                'value' => function ($row) {
                    return mask_to_phone_format($row['app_phone']);
                },
                'visible' => Yii::$app->user->can('accessAdmin'),
            ],
            [
                'attribute' => 'vehicle_gov_number',
                'label' => Yii::t('policy', 'Vehicle Gov Number'),
                'value' => function ($row) {
                    return $row['vehicle_gov_number'];
                },
                'visible' => in_array($product_type, [PolicyOsgo::PRODUCT_TYPE_OSGO, PolicyOsgo::PRODUCT_TYPE_OSGOP]),
            ],
            [
                'attribute' => 'region_id',
                'label' => Yii::t('policy', 'Region'),
                'value' => function ($row) {
                    return $row['region_short_name'];
                },
            ],
            [
                'attribute' => 'amount_uzs',
                'label' => Yii::t('policy', "Sug'urta mukofoti"),
                'value' => function ($row) {
                    return (float) $row['amount_uzs'];
                },
            ],
            [
                'attribute' => 'discount_id',
                'label' => Yii::t('policy', 'Imtiyoz'),
                'value' => function ($row) {
                    if (empty($row['discount_id'])) {
                        return null;
                    }
                    // Add this static method to PolicyOsgo
                    $list = PolicyOsgo::_getDiscountList();
                    return $list[$row['discount_id']] ?? null;
                },
            ],
            [
                'label' => Yii::t('policy', 'Agent %'),
                'value' => function ($row) {
                    return isset($row['agent_percent']) ? (float) $row['agent_percent']  : null;
                },
            ],
            [
                'label' => Yii::t('policy', 'Agent foydasi'),
                'value' => function ($row) {
                    if (empty($row['agent_percent']) || empty($row['total_amount'])) {
                        return null;
                    }
                    $agent_earning = ($row['agent_percent'] / 100) * $row['total_amount'];
                    return (float) $agent_earning;
                },
            ],
            [
                'attribute' => 'payment_type',
                'label' => Yii::t('policy', "To'lov turi"),
                'value' => function ($row) {
                    if ((!empty($row['payment_type']) && $row['payment_type'] === 'balance') || !empty($row['balance_transaction_id'])) {
                        return 'balance';
                    }

                    if ($row['paid_with_balance']) {
                        return 'balance';
                    }
                    if (empty($row['payment_type'])) {
                        return null;
                    }
                    return PaymentTransaction::getPaymentTypeArray($row['payment_type']);
                },
            ],
            [
                'attribute' => 'payment_status',
                'label' => Yii::t('policy', "To'lov holati"),
                'value' => function ($row) {
                    return !empty($row['payment_status']) ? PaymentTransaction::getPaymentStatusArray($row['payment_status']) : null;
                },
            ],
            [
                'attribute' => 'buyer_type',
                'label' => Yii::t('policy', 'Xaridor turi'),
                'value' => function ($row) {
                    // Logic matches PolicyOrder::getBuyerType()
                    if (empty($row['po_user_id'])) {
                        return Yii::t('policy', 'Mehmon');
                    }
                    if (!empty($row['buyer_user_id'])) {
                        return Yii::t('policy', 'Agent');
                    }
                    return Yii::t('policy', 'Foydalanuvchi');
                },
            ],
            [
                'attribute' => 'company_id',
                'label' => Yii::t('policy', 'Kompaniya'),
                'value' => function ($row) {
                    return $row['company_name'];
                },
                'visible' => $product_type == PolicyOsgo::PRODUCT_TYPE_OSGO,
            ],
            [
                'attribute' => 'ins_anketa_id',
                'label' => Yii::t('policy', 'Anketa ID'),
                'value' => function ($row) {
                    return (int) $row['ins_anketa_id'];
                },
            ],
            [
                'attribute' => 'created_at',
                'label' => Yii::t('policy', 'Yaratilgan sana'),
                'value' => function ($row) {
                    return !empty($row['created_at']) ? date('d.m.Y', is_numeric($row['created_at']) ? $row['created_at'] : strtotime($row['created_at'])) : null;
                },
            ],
            [
                'label' => Yii::t('policy', 'Kompaniya beradigan %'),
                'value' => function ($row) {
                    return isset($row['agent_percent_parent']) ? (float) $row['agent_percent_parent'] : null;
                },
                'visible' => Yii::$app->user->can('accessAdmin'),
            ],
            [
                'label' => Yii::t('policy', 'Qoladigan %'),
                'value' => function ($row) {
                    if (empty($row['agent_percent_parent']) || empty($row['agent_percent'])) {
                        return null;
                    }
                    $company_percent = $row['agent_percent_parent'];
                    $agent_percent = $row['agent_percent'];
                    return (float) ($company_percent - $agent_percent);
                },
                'visible' => Yii::$app->user->can('accessAdmin'),
            ],
            [
                'label' => Yii::t('policy', 'Qoladigan summa'),
                'value' => function ($row) {
                    if (empty($row['total_amount']) || empty($row['agent_percent_parent']) || empty($row['agent_percent'])) {
                        return null;
                    }
                    $total = $row['total_amount'];
                    $company_percent = $row['agent_percent_parent'];
                    $agent_percent = $row['agent_percent'];
                    $leftover_percent = $company_percent - $agent_percent;
                    return (float) (($total * $leftover_percent) / 100);
                },
                'visible' => Yii::$app->user->can('accessAdmin'),
            ],
        ];

        $filename = 'policy-osgo-' . date('Y-m-d-H-i-s') . '.' . $format;

        $buffer = ob_get_clean();
        if (!empty($buffer)) {
            file_put_contents('/tmp/debug_output.txt', $buffer);
            die("Something outputted! Check /tmp/debug_output.txt");
        }
        StreamDataExport::generate($query, $columns, $filename, $format);
    }


    public function actionConfirmBalancePolicy($id)
    {


        //        $id_model = _model_decrypt($h);
        //        if (empty($id_model['id']) || empty($id_model['formName'])) {
        //            throw new NotFoundHttpException(Yii::t('policy', 'Policy not found'));
        //        }
        //
        //        $modelClassName = 'backend\modules\policy\models\\' . $id_model['formName'];
        //        /* @var $model PolicyOsgo */
        //        $model = $modelClassName::findOne($id_model['id']);
        $model = PolicyOsgo::findOne($id);

        if (empty($model)) {
            throw new NotFoundHttpException(Yii::t('policy', 'Policy not found'));
        }

        $h = _model_encrypt($model);
        // Check if already polis given
        if (!empty($model->policy_series) && $model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID) {
            return $this->redirect(['/policy/check/status', 'h' => $h]);
        }

        $order = $model->policyOrder;
        $userId = $model->created_by;

        Yii::info("[BalancePayment] backend Osgo Controller: actionConfirmBalancePolicy entered for Order #{$order->id}, User #{$userId}", 'balance-payment');

        // Process balance payment
        if ($order->paid_with_balance == 1 && $order->payment_type = CompanyPayment::PAYMENT_TYPE_BALANCE) {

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
}
