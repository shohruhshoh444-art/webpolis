<?php

namespace frontend\modules\v1\controllers;

use backend\modules\policy\models\Company;
use backend\modules\policy\models\HandBookIns;
use backend\modules\policy\models\CheckPolicy;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\PolicyOsgoDriver;
use common\library\payment\models\PaymentTransaction;
use Yii;
use yii\base\InvalidConfigException;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\Cors;
use yii\rest\ActiveController;
use yii\web\Response;

/**
 * OsgoShortApiController
 *
 * Minimal (short) ma'lumotlar bilan OSAGO anketasini saqlash uchun API.
 *
 * POST   /osgo-short/create          — anketa yaratish
 * POST   /osgo-short/check-payment   — to'lov holatini tekshirish
 * GET    /osgo-short/relations       — qarindoshlik ro'yxati
 * GET    /osgo-short/driver-limit    — haydovchilar limiti ro'yxati
 * GET    /osgo-short/company-list    — aktiv kompaniyalar ro'yxati
 */
class OsgoShortApiController extends ActiveController
{
    public $modelClass = 'backend\modules\policy\models\PolicyOsgo';

    /**
     * @throws InvalidConfigException
     */
    public function init()
    {
        parent::init();
        Yii::$app->user->enableSession = false;
    }

    public function actions(): array
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['create'], $actions['view'], $actions['update'], $actions['delete']);
        return $actions;
    }

    public function behaviors(): array
    {
        $behaviors = parent::behaviors();

        $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_JSON;
        $behaviors['contentNegotiator']['languages']            = fullLangList();

        $behaviors['corsFilter'] = [
            'class' => Cors::class,
            'cors'  => [
                'Origin'                        => ['*'],
                'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
                'Access-Control-Request-Headers'=> ['*'],
                'Access-Control-Allow-Credentials' => true,
            ],
        ];

        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
        ];

        return $behaviors;
    }

    protected function verbs(): array
    {
        return [
            'create'        => ['POST'],
            'check-payment' => ['POST'],
            'relations'     => ['GET'],
            'driver-limit'  => ['GET'],
            'company-list'  => ['GET'],
        ];
    }

    // =========================================================================
    // POST /osgo-short/create
    // =========================================================================

    /**
     * Yangi format bilan OSAGO anketa yaratish va saveInsAnketa ga yuborish.
     *
     * Kutilgan JSON tuzilmasi:
     * {
     *   "details": {
     *     "start_date":        "29.01.2026",   // d.m.Y yoki Y-m-d
     *     "period_id":         1,
     *     "number_drivers_id": 4,              // driver_limit_id
     *     "phone_number":      "+998971234567",
     *     "amount_uzs":        192000,
     *     "company_id":        null            // ixtiyoriy; null bo'lsa default KS
     *   },
     *   "techPassport": {
     *     "govNumber":   "01W888BB",
     *     "tech_sery":   "AAG",
     *     "tech_number": "6321189"
     *   },
     *   "owner": {
     *     "person": {
     *       "birthdate":    "1982-06-01",
     *       "pass_seria":   "AD",
     *       "pass_number":  "1146085"
     *     }
     *   },
     *   "applicant": {
     *     "birthdate":   "1982-06-01",
     *     "pass_seria":  "AD",
     *     "pass_number": "1146085",
     *     "is_driver":   false,
     *     "relative":    null
     *   },
     *   "drivers": [
     *     {
     *       "birthdate":        "1982-06-01",
     *       "pass_seria":       "AD",
     *       "pass_number":      "1146085",
     *       "driver_birthday":  "1982-06-01",
     *       "licenseSeria":     "AF",
     *       "licenseNumber":    "4055290",
     *       "licenseIssueDate": "23.02.2022",
     *       "relative":        null
     *     }
     *   ]
     * }
     *
     * @return array
     */
    public function actionCreate(): array
    {
        $params = json_decode(Yii::$app->request->getRawBody(), true);

        if (empty($params)) {
            return _response_out('Empty request body', [], false, 400);
        }

        // ---- 1. PolicyOsgo model ----------------------------------------
        $model = new PolicyOsgo([
            'scenario' => PolicyOsgo::SCENARIO_SITE_SHORT_API,
            'source'   => _check_user_agent(),
        ]);

        $osgoData = PolicyOsgo::loadValuesShortApi($params);
        $model->load($osgoData, '');

        // ---- 2. Driver modellarini tayyorlash ----------------------------
        $driversRaw  = $params['drivers'] ?? [];
        $driverModels = [];
        foreach ($driversRaw as $driverRaw) {
            $driverModel = new PolicyOsgoDriver(['scenario' => PolicyOsgoDriver::SCENARIO_SITE_STEP_SHORT_FORM]);
            $driverModel->load(PolicyOsgoDriver::loadValuesShortApi($driverRaw), '');
            $driverModels[] = $driverModel;
        }

        // ---- 3. Saqlash --------------------------------------------------
        $saved    = $model->_saveForApiShort($driverModels, $params);
        $isSaved  = $saved['success'];
        $errMess  = $saved['error_message'] ?? [];

        if (LOG_DEBUG_SITE) {
            set_history($params, $saved, 'api_short_osgo_actionCreate_req');
        }

        if ($isSaved) {
            $paymentSystemsList = PaymentTransaction::getPaymentSystemListForApi($model);

            $response = [
                'order_id'            => ($model->company_id == Company::COMPANY_EUROASIA)
                    ? $model->ins_policy_id
                    : (string)$model->ins_anketa_id,
                'payment_summa'       => (int)$model->policyOrder->totalAmountPolicy,
                'payment_systems_list'=> $paymentSystemsList,
            ];

            if (LOG_DEBUG_SITE) {
                set_history($params, $response, 'api_short_osgo_actionCreate_res_saved');
            }

            $model->refresh();
            return _response_out('Create Anketa', $response);
        }

        debuggerTelegram('short osago create error ' . Yii::$app->name, $params, $errMess);
        return _response_out(
            is_array($errMess) ? getFirstErrorMessage($errMess) : $errMess,
            $errMess,
            false,
            422
        );
    }

    // =========================================================================
    // POST /osgo-short/check-payment
    // =========================================================================

    /**
     * To'lov holatini va polisni ma'lumotlarini olish.
     *
     * Kutilgan JSON:
     * { "anketa_id": "123456789", "policy_type": "osgo" }
     *
     * @return array
     */
    public function actionCheckPayment(): array
    {
        $params   = json_decode(Yii::$app->request->getRawBody(), true);
        $anketaId = $params['anketa_id'] ?? null;

        if (empty($anketaId)) {
            return _response_out('anketa_id is required', [], false, 400);
        }

        /** @var PolicyOsgo|null $osgo */
        $osgo = PolicyOsgo::find()
            ->andWhere(['ins_anketa_id' => $anketaId])
            ->limit(1)
            ->one();

        if (empty($osgo)) {
            return _response_out('OSGO ANKETA ID DOES NOT MATCH', [], false, 422);
        }

        $h      = _model_encrypt($osgo);
        $order  = $osgo->policyOrder;
        $resTm  = CheckPolicy::_checkPayment($h);

        $response = [
            'POLICY_SERY'     => $resTm['POLICY_SERY']     ?? null,
            'POLICY_NUMBER'   => $resTm['POLICY_NUMBER']   ?? null,
            'URL'             => $resTm['UUID']             ?? null,
            'STATUS_PAYMENT'  => (string)($resTm['STATUS_PAYMENT'] ?? ''),
            'anketa_id'       => (string)$osgo->ins_anketa_id,
            'policy_data'     => !empty($osgo) ? $osgo->loadPolicyData() : null,
        ];

        if (!empty($order)) {
            return _response_out('POLICY OSGO PAYMENT INFORMATION', $response);
        }

        return _response_out('OSGO ANKETA ID DOES NOT MATCH', [], false, 422);
    }

    // =========================================================================
    // GET /osgo-short/relations
    // =========================================================================

    /**
     * Haydovchilar uchun qarindoshlik darajalari ro'yxati.
     *
     * @return array
     */
    public function actionRelations(): array
    {
        $response = [];
        foreach (PolicyOsgoDriver::_getRelationList() as $key => $name) {
            $response[] = ['ID' => $key, 'NAME' => $name];
        }

        if (!empty($response)) {
            return _response_out('Osgo Relations', $response);
        }

        return _response_out(Yii::t('policy', 'Internal server error'), [], false, 500);
    }

    // =========================================================================
    // GET /osgo-short/driver-limit
    // =========================================================================

    /**
     * Haydovchilar soni cheklangan yoki cheklanmaganligini ko'rsatish uchun ro'yxat.
     *
     * @return array
     */
    public function actionDriverLimit(): array
    {
        $response = [];
        $model    = new PolicyOsgo();
        foreach ($model->_getDriverLimitList() as $key => $name) {
            $response[] = ['ID' => $key, 'NAME' => $name];
        }

        if (!empty($response)) {
            return _response_out('Osgo Driver Limit', $response);
        }

        return _response_out(Yii::t('policy', 'Internal server error'), [], false, 500);
    }

    // =========================================================================
    // GET /osgo-short/company-list
    // =========================================================================

    /**
     * Mavjud aktiv kompaniyalar ro'yxati.
     *
     * @return array
     */
    public function actionCompanyList(): array
    {
        $companies = Company::find()
            ->andWhere(['status' => Company::STATUS_ACTIVE])
            ->orderBy(['weight' => SORT_ASC])
            ->all();

        if (empty($companies)) {
            return _response_out(Yii::t('policy', 'Internal server error'), [], false, 500);
        }

        $response = [];
        foreach ($companies as $company) {
            /** @var Company $company */
            $logo = !empty($company->logo) ? removeFirstSlash($company->logo) : '';
            $response[] = [
                'ID'         => $company->id,
                'NAME'       => $company->name       ?? '',
                'FULL_NAME'  => $company->full_name  ?? '',
                'LOGO'       => $logo,
            ];
        }

        return _response_out('Osgo Company List', $response);
    }
}