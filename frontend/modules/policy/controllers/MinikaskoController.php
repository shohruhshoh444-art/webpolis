<?php

namespace frontend\modules\policy\controllers;

use backend\models\page\Pages;
use backend\models\page\SourceCounter;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\Provider;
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
 * MinikaskoController implements the CRUD actions for PolicyOsgo model.
 */
class MinikaskoController extends Controller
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
     * Lists all PolicyAccident models.
     * @return mixed
     */
    public function actionIndex()
    {
        return $this->redirect(['minikasko/form'], 301);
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

        $model = new PolicyOsgo([
            'scenario' => PolicyOsgo::SCENARIO_SITE_STEP_CALC,
            'product_type' => PolicyOsgo::PRODUCT_MINIKASKO,
        ]);
        $model->_loadDefaultValues();

        $neoTariffs = PolicyOsgo::getNeoMiniKaskoTariffs();

        $companies = Company::getCompanyListAccident();

        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        unset($session['model_minikasko_calc']);

        $modelPage = $this->findPage('minikasko_anketa') ;

        return $this->render('calculate', [
            'model' => $model,
            'companies' => $companies,
            'tariffs' => $neoTariffs,
            'result' => [],
            'modelPage' => $modelPage,
            'logo' => Yii::$app->request->hostInfo . Settings::getLogoValue(),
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

        $modelPage = $this->findPage('minikasko_anketa') ;

        if (!empty($h)) {
            $id_model = _model_decrypt($h);
            $modelClassName = 'backend\modules\policy\models\\'.$id_model['formName'];
            /* @var $modelClassName PolicyOsgo */
            $model = $modelClassName::findOne($id_model['id']);
            /* @var $model PolicyOsgo */
            if (!empty($model) && empty($model->ins_anketa_id)) {
                $model->scenario = PolicyOsgo::SCENARIO_MINIKASKO_FORM;
                $model->product_type = PolicyOsgo::PRODUCT_MINIKASKO;
                $model->start_date = date('d.m.Y', strtotime($model->start_date));
                $model->end_date = date('d.m.Y', strtotime($model->end_date));
            }
        }

        if (empty($model)) {
            $model = new PolicyOsgo(['scenario' => PolicyOsgo::SCENARIO_MINIKASKO_FORM, 'product_type' => PolicyOsgo::PRODUCT_MINIKASKO,]);
            
            $companyId = Yii::$app->request->get('company_id') ?: Yii::$app->request->get('cid');
            if (!empty($companyId)) {
                $model->company_id = (int)$companyId;
            }

            if ($session->has('model_minikasko_calc')) {
                $session_model = $session->get('model_minikasko_calc');
                if (!empty($session_model)) {
                    $attrs = json_decode($session_model, true);
                    $model->attributes = $attrs;
                    if (isset($attrs['_persons_count'])) $model->_persons_count = $attrs['_persons_count'];
                    if (isset($attrs['tariff_id'])) $model->tariff_id = $attrs['tariff_id'];

                    $cur_date = date('d.m.Y');
                    if (strtotime($model->start_date) < strtotime($cur_date)) {
                        $session->remove('model_minikasko_calc');
                    }
                    $model->setAppPhone();
                }
            } else {
                $model->_loadDefaultValues();
            }

            if (!empty($model->company_id) && $session->has('model_minikasko_result')) {
                $results = $session->get('model_minikasko_result');
                if (isset($results[$model->company_id])) {
                    $model->amount_uzs = $results[$model->company_id]['prem'];
                    $model->amount_otv_uzs = $results[$model->company_id]['sum'];
                    $model->_calculated = true;
                }
            }

            $tariffId = Yii::$app->request->get('tariff_id');
            if (!empty($tariffId) || $tariffId === "0" || $tariffId === 0) {
                $model->tariff_id = (int)$tariffId;
                $neoTariffs = PolicyOsgo::getNeoMiniKaskoTariffs();
                foreach ($neoTariffs as $t) {
                    if ($t['id'] == $model->tariff_id) {
                        $model->amount_uzs = $t['price'];
                        $model->amount_uzs_otv = $t['liability'];
                        $model->_calculated = true;
                        break;
                    }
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

//        $model->calculatePremPrice();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
//            $model->calculatePremPrice();
            $model->product_type = PolicyOsgo::PRODUCT_MINIKASKO;

            if ($session->has('model_minikasko_info') && !empty($session['model_minikasko_info'])) {
                $model->attributes = $session['model_minikasko_info'];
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
                    
                    if (!empty($model->district_id)) {
                        $model->app_district = $model->district_id;
                        $model->owner_district = $model->district_id;
                    }

                    if ($flag = $model->save(false)) {
                        $transaction->commit();
                        unset($session['model_minikasko_calc'],$session['model_minikasko_calc_drivers'],$session['model_travel_ins_amount']);
                        return $this->redirect(['minikasko/approve', 'h' => _model_encrypt($model)], 301);
                    } else {
                        $session->addFlash('error', $model->errors);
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
        // Fetch available companies for accident insurance
        $companies = Company::getCompanyListAccident();
        return $this->render('fill_from', [
            'model' => $model,
            'modelPage' => $modelPage,
            'logo' => Yii::$app->request->hostInfo . Settings::getLogoValue(),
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
        $modelPage = $this->findPage('minikasko_approve');
        if (!empty($model->ins_anketa_id)) {

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            $session->remove('model_minikasko_calc');
            return $this->redirect(['minikasko/calculate'], 301);
        }
        
        if (!empty($model->doc_type) && is_string($model->doc_type)) {
            $model->doc_type = explode(":", $model->doc_type);
        }
        return $this->render('approve', [
            'model' => $model,
            'modelPage' => $modelPage,
        ]);
    }

    public function actionConfirm($h)
    {
        $model = $this->findModelHash($h);
        if ($model->saveInsAnketaMinikasko()) {

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            $session->remove('model_minikasko_calc');
            $session->remove('model_minikasko_info');
            $session->remove('session_minikasko_applicant');
            $session->remove('model_minikasko_drivers');

            return $this->redirect(['/payment/payment/index', 'h' => _model_encrypt($model)], 301);
        } else {
            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            $errorMsg = Yii::t('policy', 'API xatosi yuz berdi. Iltimos, ma\'lumotlarni tekshirib qaytadan urinib ko\'ring.');
            if (!empty($model->ins_log)) {
                $logData = json_decode($model->ins_log, true);
                if (is_array($logData)) {
                    if (!empty($logData['info']) && is_string($logData['info'])) {
                        $errorMsg = $logData['info'];
                    } elseif (!empty($logData['error']['message'])) {
                        $errorMsg = $logData['error']['message'];
                    } elseif (!empty($logData['message'])) {
                        $errorMsg = $logData['message'];
                    } elseif (!empty($logData['error']) && is_string($logData['error'])) {
                        $errorMsg = $logData['error'];
                    }
                } elseif (is_string($model->ins_log) && trim($model->ins_log) !== '') {
                    $errorMsg = $model->ins_log;
                }
            }
            $session->addFlash('error', $errorMsg);

            return $this->redirect(['minikasko/form', 'h' => _model_encrypt($model)], 301);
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
        $model = new PolicyOsgo(['product_type' => PolicyOsgo::PRODUCT_MINIKASKO]);
        $model->_loadDefaultValues();
        if ($model->load(Yii::$app->request->post())) {
            $post = Yii::$app->request->post()['PolicyOsgo'];
            $out = $model->calculatePremPrice();
        }
        return $out;

    }

    public function actionGetTechPassData()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        return [];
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
                $session_minikasko_applicant = [
                    'first_name' => !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null,
                    'last_name' => !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null,
                    'middle_name' => !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null,
                    'birthday' => !empty($items['birthday']) ? date('Y-m-d', strtotime($items['birthday'])) : null,
                    'pass_sery' => !empty($items['pass_series']) ? $items['pass_series'] : null,
                    'pass_num' => !empty($items['pass_number']) ? $items['pass_number'] : null,
                ];
                if (!empty($out['PINFL'])) {
                    $session_minikasko_applicant['pinfl'] = $out['PINFL'];
                }
                if (!empty($out['REGION_ID'])) {
                    $session_minikasko_applicant['region_id'] = $out['REGION_ID'];
                }
                if (!empty($out['DISTRICT_ID'])) {
                    $session_minikasko_applicant['district_id'] = $out['DISTRICT_ID'];
                }
                if (!empty($out['ADDRESS'])) {
                    $session_minikasko_applicant['app_address'] = $out['ADDRESS'];
                }
                $session['session_minikasko_applicant'] = $session_minikasko_applicant;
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
            if (($_id = (int)$post['depdrop_all_params']['policyosgo-region_id']) > 0) {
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
            $modelClassName = 'backend\modules\policy\models\\' . $id_model['formName'];
            if (($model = $modelClassName::findOne($id_model['id'])) !== null) {
                return $model;
            }
        }

        throw new NotFoundHttpException(Yii::t('policy', 'The requested page does not exist.'));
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
