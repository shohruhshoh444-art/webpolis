<?php

namespace frontend\modules\policy\controllers;

use backend\models\page\Pages;
use backend\models\page\SourceCounter;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\PolicyAccident;
use backend\modules\policy\models\Provider;
use backend\modules\policy\models\Company;
use backend\modules\telegram\models\BotUser;
use common\base\Model;
use common\models\Settings;
use Exception;
use Yii;
use yii\base\BaseObject;
use yii\filters\AccessControl;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * OsgoController implements the CRUD actions for PolicyAccident model.
 */
class AccidentController extends Controller
{
    /**
     * AccidentController constructor.
     * @param $id
     * @param $module
     * @param array $config
     */
    public function __construct($id, $module, $config = [])
    {
        if (is_mobile_app()) {
            $this->layout = '@frontend/themes/v1/layouts/webview';
        }
        parent::__construct($id, $module, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
//            'access' => [
//                'class' => AccessControl::className(),
//                'only' => ['form', 'approve', 'confirm', ],
//                'rules' => [
//                    [
//                        'actions' => ['form', 'approve', 'confirm', ],
//                        'allow' => true,
//                        'roles' => ['@'],
//                    ],
//                ],
//            ],
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    public function beforeAction($action)
    {
        if (Settings::getValueByKey(Settings::KEY_SITE_ON_MAINTENANCE)) {
            return $this->redirect(['/maintenance'], 302);
        }

        return parent::beforeAction($action);
    }
    /**
     * Lists all PolicyAccident models.
     * @return mixed
     */
    public function actionIndex()
    {
        return $this->redirect(['accident/form'], 301);
    }

    /**
     * Creates a new PolicyAccident model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCalculate($code=null)
    {
        if (empty($code) && !empty(Yii::$app->request->get('gclid'))) {
            $code = 'g-ad';
        }
        if (!empty($code)) {
            SourceCounter::counterSource($code);
        }

        $model = new PolicyAccident([
            'scenario' => PolicyAccident::SCENARIO_SITE_STEP_CALC,
            'type' => PolicyAccident::TYPE_ACCIDENT
        ]);
        $model->_loadDefaultValues();

        // Fetch companies that support accident insurance
        $companies = Company::find()
            ->where(['status' => Company::STATUS_ACTIVE, 'status_acc' => 1])
            ->orderBy(['weight' => SORT_ASC])
            ->all();

        // Fetch tariffs for all companies to get a unified list of coverage sums
        $allTariffs = [];
        foreach ($companies as $company) {
            $companyTariffs = PolicyAccident::_getAccidentTariffs($company->id);
            if (!empty($companyTariffs)) {
                foreach ($companyTariffs as $tariff) {
                    // Use insurance_otv as key to keep unique coverage sums
                    if (!empty($tariff['insurance_otv'])) {
                        $allTariffs[$tariff['insurance_otv']] = $tariff;
                    }
                }
            }
        }

        // Resulting list is already sorted by coverage sum via ksort
        ksort($allTariffs);

        $result = null;
        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        // Clear old session data
        unset($session['model_accident_calc']);

        if ($model->load(Yii::$app->request->post()) && Yii::$app->request->isAjax) {
            if ($model->validate()) {
                // Ensure both KS and MY are always considered for calculation
                $supportedCompanies = $companies;

                // Calculate premiums for companies
                $result = [];
                foreach ($supportedCompanies as $company) {
                    $calcModel = clone $model;
                    $calcModel->company_id = $company->id;
                    $calc = $calcModel->calculatePremPrice();
                    // Pass all calculation results to the view (including non-matches for suggestions)
                    $result[$company->id] = $calc;
                }

                // Save calculator data and results to session
                if (!empty($result)) {
                    $attrs = $model->attributes;
                    $attrs['_persons_count'] = $model->_persons_count;
                    $attrs['sport_type'] = $model->sport_type;
                    $attrs['sport_list'] = $model->sport_list;
                    
                    $session['model_accident_calc'] = json_encode($attrs);
                    $session['model_accident_result'] = $result;
                }
            }

            return $this->renderAjax('calculate', [
                'model' => $model,
                'companies' => $companies,
                'result' => $result,
                'tariffs' => array_values($allTariffs),
            ]);
        }

        return $this->render('calculate', [
            'model' => $model,
            'companies' => $companies,
            'result' => $result,
            'tariffs' => array_values($allTariffs),
        ]);
    }

    public function actionForm($h=null, $code=null)
    {
        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        if (empty($code) && !empty(Yii::$app->request->get('gclid'))) {
            $code = 'g-ad';
        }
        if (!empty($code)) {
            $full_url = SourceCounter::counterSource($code);
        }

        $model = null;
        $modelDrivers = null;

        $modelPage = $this->findPage('accident_anketa');

        if (!empty($h)) {
            $id_model = _model_decrypt($h);
            $modelClassName = 'backend\modules\policy\models\\'.$id_model['formName'];
            /* @var $modelClassName PolicyAccident */
            $model = $modelClassName::findOne($id_model['id']);
            /* @var $model PolicyAccident */
            if (!empty($model) && empty($model->ins_anketa_id)) {
                $model->scenario = PolicyAccident::SCENARIO_SITE_STEP_FORM;
                $model->type = PolicyAccident::TYPE_ACCIDENT;
                $model->start_date = date('d.m.Y', strtotime($model->start_date));
                $model->end_date = date('d.m.Y', strtotime($model->end_date));

            }
        }

        // Allow company selection from request
        $companyId = Yii::$app->request->get('company_id') ?: Yii::$app->request->get('cid');
        if (!empty($companyId) && in_array($companyId, [Company::COMPANY_KS, Company::COMPANY_MY])) {
            if (!empty($model)) {
                $model->company_id = $companyId;
            }
        }

        if (empty($model)) {
            $model = new PolicyAccident(['scenario' => PolicyAccident::SCENARIO_SITE_STEP_FORM, 'type' => PolicyAccident::TYPE_ACCIDENT]);
            
            // Set company from request if provided
            if (!empty($companyId) && in_array($companyId, [Company::COMPANY_KS, Company::COMPANY_MY])) {
                $model->company_id = $companyId;
            }
            
            if ($session->has('model_accident_calc')) {
                $session_model = $session->get('model_accident_calc');
                if (!empty($session_model)) {
                    $attrs = json_decode($session_model, true);
                    $model->attributes = $attrs;
                    if (isset($attrs['_persons_count'])) $model->_persons_count = $attrs['_persons_count'];
                    if (isset($attrs['sport_type'])) $model->sport_type = $attrs['sport_type'];
                    if (isset($attrs['sport_list'])) $model->sport_list = $attrs['sport_list'];

                    $cur_date = date('d.m.Y');
                    if (strtotime($model->start_date) < strtotime($cur_date)) {
                        $session->remove('model_accident_calc');
//                        return $this->redirect(['accident/calculate'], 301);
                    }
                    $model->setAppPhone();
                }
            } else {
                $model->_loadDefaultValues();
            }

            // Sync with session result if available for selected company
            if (!empty($model->company_id) && $session->has('model_accident_result')) {
                $results = $session->get('model_accident_result');
                if (isset($results[$model->company_id])) {
                    $model->amount_uzs = $results[$model->company_id]['prem'];
                    $model->amount_otv_uzs = $results[$model->company_id]['sum'];
                    $model->tariff_id = $results[$model->company_id]['tariff_id'] ?? $model->tariff_id;
                    $model->_calculated = true; // Mark as already calculated to prevent override
                }
            }
        }

        if (!empty(Yii::$app->session->get('b_u_id'))) {
            $bot_user_id = Yii::$app->session->get('b_u_id');
            $botModel = BotUser::findOne($bot_user_id);
            if (!empty($botModel->ins_agent_id)) {
                $model->ins_agent_id = $botModel->ins_agent_id;
            }
            $model->bot_user_id = Yii::$app->session->get('b_u_id');
        }

        if (!empty(Yii::$app->session->get('source_id'))) {
            $model->source = Yii::$app->session->get('source_id');
        }

        if (empty($model->_calculated)) {
            $model->calculatePremPrice();
        }

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {

            if (empty($model->_calculated)) {
                $model->calculatePremPrice();
            }

            if ($session->has('model_accident_info') && !empty($session['model_accident_info'])) {
                $model->attributes = $session['model_accident_info'];
            }
            // validate all models
            $valid = $model->validate();

            $error_message = Yii::t('policy','Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
            if ($valid) {
                $model->setRegion();
                $transaction = \Yii::$app->db->beginTransaction();
                try {
                    $model->setEndDate();
                    $model->app_birthday = !empty($model->app_birthday) ? date('Y-m-d', strtotime($model->app_birthday)) : null;
                    $model->start_date = date('Y-m-d', strtotime($model->start_date));
                    $model->app_phone = clear_phone_full($model->app_phone);
                    $model->app_first_name = mb_strtoupper($model->app_first_name);
                    $model->app_last_name = mb_strtoupper($model->app_last_name);
                    $model->app_middle_name = mb_strtoupper($model->app_middle_name);
                    $model->app_pass_sery = mb_strtoupper($model->app_pass_sery);
                    $model->app_birthday = date('Y-m-d', strtotime($model->app_birthday));
                    if (!$model->insured_is_applicant && !empty($model->insured_birthday)) {
                        $model->insured_birthday = date('Y-m-d', strtotime($model->insured_birthday));
                    }
                    if ($flag = $model->save(false)) {
                        $transaction->commit();
                        unset($session['model_accident_calc'],$session['model_accident_calc_drivers'],$session['model_travel_ins_amount']);
                        return $this->redirect(['accident/approve', 'h' => _model_encrypt($model)], 301);
                    } else {
                        $session->addFlash('error', $model->errors);
                        dd($model->errors);
//                        return $this->redirect(['/payment/payment/index', 'h' => _model_encrypt($model)], 301);
                    }
                } catch (Exception $e) {
                    $title = 'Osgo model exception';
                    _send_error($title,$e->getMessage());
                    $session->addFlash('error', $error_message);
                    $transaction->rollBack();
                }
            } else {
                $session->addFlash('error', _generate_error($model->errors));
//                _send_error('OSGO FORM SAVE VALIDATION TRY',json_encode($model->errors));

            }
        } elseif ($model->load(Yii::$app->request->post())) {
            $session->addFlash('error', _generate_error($model->errors));
//            _send_error('OSGO FORM SAVE VALIDATION',json_encode($model->errors));

        }

        if (!empty($model->app_birthday)) {
            $model->app_birthday = date('d.m.Y', strtotime($model->app_birthday));
        }
        if (!empty($model->start_date)) {
            $model->start_date = date('d.m.Y', strtotime($model->start_date));
        }
        $tariffs = PolicyAccident::_getAccidentTariffs($model->company_id);


        // Fetch available companies for accident insurance
        $companies = Company::find()
            ->where(['status' => Company::STATUS_ACTIVE, 'status_acc' => 1])
            ->orderBy(['weight' => SORT_ASC])
            ->all();

        return $this->render('fill_from', [
            'model' => $model,
            'modelPage' => $modelPage,
            'logo' => Yii::$app->request->hostInfo . Settings::getLogoValue(),
            'tariffs' => $tariffs,
            'companies' => $companies,
        ]);
    }

    /**
     * Displays a single PolicyAccident model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionApprove($h)
    {
        $model = $this->findModelHash($h);
        $modelPage = $this->findPage('accident_approve');
        if (!empty($model->ins_anketa_id)) {

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            $session->remove('model_accident_calc');
            return $this->redirect(['accident/calculate'], 301);
        }
        return $this->render('approve', [
            'model' => $this->findModelHash($h),
            'modelPage' => $modelPage,
        ]);
    }

    public function actionConfirm($h)
    {
        $model = $this->findModelHash($h);
        if ($model->saveInsAnketa()) {

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            $session->remove('model_accident_calc');
            $session->remove('model_accident_info');
            $session->remove('session_accident_applicant');
            $session->remove('model_accident_drivers');

            return $this->redirect(['/payment/payment/index', 'h' => _model_encrypt($model)], 301);
        } else {
            return $this->redirect(['accident/form', 'h' => _model_encrypt($model)], 301);
        }
    }


    /**
     * @return array|int[]
     * @throws \yii\web\BadRequestHttpException
     */
    public function actionCalculatePrice()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $out = [];
        $model = new PolicyAccident(['type' => PolicyAccident::TYPE_ACCIDENT]);
        $model->_loadDefaultValues();
        if ($model->load(Yii::$app->request->post())) {
            $post = Yii::$app->request->post()['PolicyAccident'];
            $out = $model->calculatePremPrice();
        }
        return $out;

    }

    public function actionGetPassBirthdayData()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $out = [];
        if (Yii::$app->request->post() && ($post = Yii::$app->request->post())) {
            $items = [
                'birthday' => $post['birthday'],
                'pass_series' => mb_strtoupper($post['pass_series']),
                'pass_number' => mb_strtoupper($post['pass_number']),
                'driver_id' => null,
            ];
            $out = Provider::_getPassBirthdayData($items);

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            if (!empty($out) && is_array($out) && empty($out['ERROR'])) {
                $session_accident_applicant = [
                    'first_name' => !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null,
                    'last_name' => !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null,
                    'middle_name' => !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null,
                    'birthday' => !empty($items['birthday']) ? date('Y-m-d', strtotime($items['birthday'])) : null,
                    'pass_sery' => !empty($items['pass_series']) ? $items['pass_series'] : null,
                    'pass_num' => !empty($items['pass_number']) ? $items['pass_number'] : null,
                ];
                if (!empty($out['PINFL'])) {
                    $session_accident_applicant['pinfl'] = $out['PINFL'];
                }
                if (!empty($out['REGION_ID'])) {
                    $session_accident_applicant['region_id'] = $out['REGION_ID'];
                }
                if (!empty($out['DISTRICT_ID'])) {
                    $session_accident_applicant['district_id'] = $out['DISTRICT_ID'];
                }
                if (!empty($out['ADDRESS'])) {
                    $session_accident_applicant['app_address'] = $out['ADDRESS'];
                }
                $session['session_accident_applicant'] = $session_accident_applicant;
            }
        }
        return $out;

    }

    public function actionGetPassPinflData()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $out = [];
        if (Yii::$app->request->post() && ($post = Yii::$app->request->post())) {
            $items = [
                'pinfl' => $post['pinfl'],
                'pass_series' => mb_strtoupper($post['pass_series']),
                'pass_number' => mb_strtoupper($post['pass_number']),
            ];
            $out = PolicyAccident::_getPassPersonalIDData($items);
        }
        return $out;

    }

    /**
     * @return array|string[]
     */
    public function actionGetHandbookDistrict()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $out = [];

        if ($post = Yii::$app->request->post()) {
            if (($_id = (int)$post['depdrop_all_params']['policyaccident-region_id']) > 0) {
                if (!empty($out = HandbookFondRegion::_getItemsListByInsParam($_id, false))) {
                    return ['output'=>$out, 'selected'=>''];
                }
            }
        }

        return ['output'=>'', 'selected'=>''];

    }


    /**
     * Finds the PolicyAccident model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return PolicyAccident the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = PolicyAccident::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('policy','The requested page does not exist.'));
    }

    /**
     * @param $h
     * @return PolicyAccident|mixed
     * @throws NotFoundHttpException
     */
    protected function findModelHash($h)
    {
        $id_model = _model_decrypt($h);

        if (!empty($id_model['id']) && !empty($id_model['formName'])) {
            $modelClassName = 'backend\modules\policy\models\\'.$id_model['formName'];
            if (($model = $modelClassName::findOne($id_model['id'])) !== null) {
                return $model;
            }
        }

        throw new NotFoundHttpException(Yii::t('policy','The requested page does not exist.'));
    }


    /**
     * Find Pages model.
     * @param string $url
     * @return Pages the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findPage($url)
    {
        if (($model = Pages::findOne(['url' => $url, 'status' => Pages::STATUS_ACTIVE])) !== null)
            return $model;
        return null;
    }

}
