<?php

namespace frontend\modules\policy\controllers;

use backend\models\page\Pages;
use backend\models\page\SourceCounter;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyAccident;
use backend\modules\policy\models\PolicyAccidentInsurer;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\PolicySportList;
use backend\modules\policy\models\PolicySportProgram;
use backend\modules\policy\models\Provider;
use backend\modules\telegram\models\BotUser;
use common\base\Model;
use common\models\Settings;
use Exception;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * OsgoController implements the CRUD actions for PolicyOsgo model.
 */
class SportController extends Controller
{
    /**
     * OsgoController constructor.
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
     * Lists all PolicyOsgo models.
     * @return mixed
     */
    public function actionIndex()
    {
        return $this->redirect(['sport/form'], 301);
    }

    /**
     * Creates a new PolicyOsgo model.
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
            'type' => PolicyAccident::TYPE_SPORT
        ]);
        $model->_loadDefaultValues();

        // Fetch companies that support accident insurance (shared with sport)
        $companies = Company::getCompanyListAccident();

        // Fetch tariffs for all companies to get a unified list of coverage sums for sport
        $allTariffs = [];
        foreach ($companies as $company) {
            if ($company->id == Company::COMPANY_KS) continue;
            $companyTariffs = PolicyAccident::_getAccidentTariffsSport($company->id);
            if (!empty($companyTariffs)) {
                foreach ($companyTariffs as $tariff) {
                    if (!empty($tariff['insurance_otv'])) {
                        $allTariffs[$tariff['insurance_otv']] = $tariff;
                    }
                }
            }
        }

        ksort($allTariffs);

        $result = null;
        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        // Clear old session data
        unset($session['model_sport_calc']);

        $post = Yii::$app->request->post();
        if (Yii::$app->request->isPost && ($model->load($post) || !empty($post['PolicyAccident']))) {
            if (empty($model->amount_otv_uzs) && !empty($post['PolicyAccident']['amount_otv_uzs'])) {
                $model->amount_otv_uzs = $post['PolicyAccident']['amount_otv_uzs'];
            }
            if (empty($model->_persons_count) && !empty($post['PolicyAccident']['_persons_count'])) {
                $model->_persons_count = $post['PolicyAccident']['_persons_count'];
            }

            // Set default days for Sport calc (form only sends amount + persons)
            if (empty($model->days)) {
                $model->days = 365;
            }

            // Clear end_date to skip the compare validator (string comparison on d.m.Y format is broken)
            // end_date will be properly calculated later in the form step
            $model->end_date = null;

            if ($model->validate()) {
                $result = [];
                foreach ($companies as $company) {
                    if ($company->id == Company::COMPANY_KS) continue;
                    $calcModel = clone $model;
                    $calcModel->company_id = $company->id;
                    $calc = $calcModel->calculatePremPrice();
                    $result[$company->id] = $calc;
                }

                if (!empty($result)) {
                    $attrs = $model->attributes;
                    $attrs['_persons_count'] = $model->_persons_count;
                    $attrs['sport_type'] = $model->sport_type;
                    $attrs['sport_list'] = $model->sport_list;
                    
                    $session['model_sport_calc'] = json_encode($attrs);
                    $session['model_sport_result'] = $result;
                }
            } else {
                Yii::error('Sport calculate validation failed: ' . json_encode($model->getErrors()), 'sport');
            }

            if (Yii::$app->request->isAjax) {
                return $this->renderAjax('calculate', [
                    'model' => $model,
                    'companies' => $companies,
                    'result' => $result,
                    'tariffs' => array_values($allTariffs),
                ]);
            }
        } elseif (Yii::$app->request->isPost) {
            Yii::error('Sport calculate load failed. Post data: ' . json_encode(Yii::$app->request->post()), 'sport');
        }

        return $this->render('calculate', [
            'model' => $model,
            'companies' => $companies,
            'result' => $result,
            'tariffs' => array_values($allTariffs),
        ]);
    }

    public function actionForm($h = null, $cid = null)
    {
        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        $model = null;
        $modelInsurer = new PolicyAccidentInsurer();
        $modelPage = $this->findPage('sport_anketa');

        if (!empty($h)) {
            $id_model = _model_decrypt($h);
            $modelClassName = 'backend\modules\policy\models\\' . $id_model['formName'];
            $model = $modelClassName::findOne($id_model['id']);
            if (!empty($model) && empty($model->ins_anketa_id)) {
                $model->scenario = PolicyAccident::SCENARIO_SITE_STEP_FORM;
                $model->type = PolicyAccident::TYPE_SPORT;
                $model->start_date = date('d.m.Y', strtotime($model->start_date));
                $model->end_date = date('d.m.Y', strtotime($model->end_date));
            }
        }

        if (empty($model)) {
            $model = new PolicyAccident(['scenario' => PolicyAccident::SCENARIO_SITE_STEP_FORM, 'type' => PolicyAccident::TYPE_SPORT]);
            
            if ($session->has('model_sport_calc')) {
                $session_model = $session->get('model_sport_calc');
                if (!empty($session_model)) {
                    $attrs = json_decode($session_model, true);
                    $model->attributes = $attrs;
                    $model->_persons_count = $attrs['_persons_count'] ?? 1;

                    if ($cid && is_numeric($cid)) {
                        $model->company_id = (int)$cid;
                    }

                    // Re-calculate to ensure valid price/tariff
                    $model->calculatePremPrice();
                }
            } else {
                $model->_loadDefaultValues();
            }
        }

        if (!empty($session->get('b_u_id'))) {
            $bot_user_id = $session->get('b_u_id');
            $botModel = BotUser::findOne($bot_user_id);
            if (!empty($botModel->ins_agent_id)) {
                $model->ins_agent_id = $botModel->ins_agent_id;
            }
            $model->bot_user_id = $session->get('b_u_id');
        }

        if (!empty($session->get('source_id'))) {
            $model->source = $session->get('source_id');
        }

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            
            $transaction = \Yii::$app->db->beginTransaction();
            try {
                $model->setEndDate();
                $model->app_birthday = !empty($model->app_birthday) ? date('Y-m-d', strtotime($model->app_birthday)) : null;
                if (!$model->insured_is_applicant && !empty($model->insured_birthday)) {
                    $model->insured_birthday = date('Y-m-d', strtotime($model->insured_birthday));
                }
                $model->start_date = date('Y-m-d', strtotime($model->start_date));
                $model->app_phone = clear_phone_full($model->app_phone);
                $model->app_first_name = mb_strtoupper($model->app_first_name);
                $model->app_last_name = mb_strtoupper($model->app_last_name);
                $model->app_middle_name = mb_strtoupper($model->app_middle_name);
                $model->app_pass_sery = mb_strtoupper($model->app_pass_sery);
                $model->doc_type = is_array($model->doc_type) ? implode(":", $model->doc_type) : $model->doc_type;

                if ($model->save(false)) {
                    $transaction->commit();
                    unset($session['model_sport_calc'], $session['model_sport_result']);
                    return $this->redirect(['sport/approve', 'h' => _model_encrypt($model)], 301);
                }
                $transaction->rollBack();
            } catch (Exception $e) {
                _send_error('Sport model exception', $e->getMessage());
                $session->addFlash('error', Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг'));
                $transaction->rollBack();
            }
        }

        if (!empty($model->app_birthday)) {
            $model->app_birthday = date('d.m.Y', strtotime($model->app_birthday));
        }
        if (!empty($model->start_date)) {
            $model->start_date = date('d.m.Y', strtotime($model->start_date));
        }
        
        return $this->render('fill_from', [
            'model' => $model,
            'modelInsurer' => $modelInsurer,
            'modelPage' => $modelPage,
            'logo' => Yii::$app->request->hostInfo . Settings::getLogoValue(),
        ]);
    }

    /**
     * Displays a single PolicyOsgo model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionApprove($h)
    {
        $model = $this->findModelHash($h);
        $modelPage = $this->findPage('sport_approve');
        if (!empty($model->ins_anketa_id)) {

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            $session->remove('model_sport_calc');
            return $this->redirect(['sport/calculate'], 301);
        }
        return $this->render('approve', [
            'model' => $this->findModelHash($h),
            'modelPage' => $modelPage,
        ]);
    }

    public function actionConfirm($h)
    {
        /* @var $model PolicyAccident */
        $model = $this->findModelHash($h);
        if ($model->saveInsAnketa()) {

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            $session->remove('model_sport_calc');
            $session->remove('model_sport_info');
            $session->remove('session_sport_applicant');
            $session->remove('model_sport_drivers');

            return $this->redirect(['/payment/payment/index', 'h' => _model_encrypt($model)], 301);
        } else {
            return $this->redirect(['sport/form', 'h' => _model_encrypt($model)], 301);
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
        $model = new PolicyAccident(['type' => PolicyAccident::TYPE_SPORT]);
        $model->_loadDefaultValues();
        if ($model->load(Yii::$app->request->post())) {
            $post = Yii::$app->request->post()['PolicyAccident'];
            $rate_id = Yii::$app->request->post()['range_price'];
            $out = $model->calculatePremPrice($rate_id);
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
            $out = Provider::_getPassBirthdayDataKSV2($items);

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            if (!empty($out) && is_array($out) && empty($out['ERROR'])) {
                $session_sport_applicant = [
                    'first_name' => !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null,
                    'last_name' => !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null,
                    'middle_name' => !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null,
                    'birthday' => !empty($items['birthday']) ? date('Y-m-d', strtotime($items['birthday'])) : null,
                    'pass_sery' => !empty($items['pass_series']) ? $items['pass_series'] : null,
                    'pass_num' => !empty($items['pass_number']) ? $items['pass_number'] : null,
                ];
                if (!empty($out['PINFL'])) {
                    $session_sport_applicant['pinfl'] = $out['PINFL'];
                }
                if (!empty($out['REGION_ID'])) {
                    $session_sport_applicant['region_id'] = $out['REGION_ID'];
                }
                if (!empty($out['DISTRICT_ID'])) {
                    $session_sport_applicant['district_id'] = $out['DISTRICT_ID'];
                }
                if (!empty($out['ADDRESS'])) {
                    $session_sport_applicant['app_address'] = $out['ADDRESS'];
                }
                $session['session_sport_applicant'] = $session_sport_applicant;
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
                'driver_id' => null,
                'vehicle_gov_number' => null,
            ];
            $out = Provider::_getDriverSummaryDataKSV2($items);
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
     * @return array|string[]
     */
    public function actionGetHandbookSport()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $out = [];

        if ($post = Yii::$app->request->post()) {
            if (($_id = (int)$post['depdrop_all_params']['policyaccident-sport_type']) > 0) {
                if (!empty($out = PolicySportList::_getItemsListByInsParam($_id, false))) {
                    return ['output'=>$out, 'selected'=>''];
                }
            }
        }

        return ['output'=>'', 'selected'=>''];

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

        throw new NotFoundHttpException(Yii::t('policy','The requested page does not exist.'));
    }

    /**
     * @param $h
     * @return PolicyOsgo|mixed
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
