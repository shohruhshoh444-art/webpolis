<?php

namespace frontend\modules\policy\controllers;

use backend\models\page\Pages;
use backend\models\page\SourceCounter;
use backend\modules\handbook\models\HandbookDocType;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyAccident;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\PolicyOsgoDriver;
use backend\modules\policy\models\Provider;
use backend\modules\telegram\models\BotUser;
use common\base\Model;
use common\models\Settings;
use Exception;
use frontend\models\PaymentForm;
use Yii;
use yii\base\BaseObject;
use yii\filters\AccessControl;
use yii\helpers\ArrayHelper;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * OsgoController implements the CRUD actions for PolicyOsgo model.
 */
class GasController extends Controller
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
        return $this->redirect(['gas/form'], 301);
    }

    /**
     * Creates a new PolicyOsgo model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     * @throws NotFoundHttpException
     */
    public function actionCalculate($code=null)
    {
        return $this->redirect(['gas/form'], 301);
    }

    public function actionForm($h=null, $code=null, $cid = Company::COMPANY_KS)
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

        $modelPage = $this->findPage('gas_anketa');

        if (!empty($h)) {
            $id_model = _model_decrypt($h);
            $modelClassName = 'backend\modules\policy\models\\'.$id_model['formName'];
            $model = $modelClassName::findOne($id_model['id']);
            /* @var $model PolicyOsgo */
            if (!empty($model) && empty($model->ins_anketa_id)) {
                $model->scenario = PolicyOsgo::SCENARIO_SITE_STEP_GAS_FORM;
                $model->start_date = date('d.m.Y', strtotime($model->start_date));
                $model->end_date = date('d.m.Y', strtotime($model->end_date));
            }
        }

        if (empty($model)) {
            $model = new PolicyOsgo(['scenario' => PolicyOsgo::SCENARIO_SITE_STEP_GAS_FORM,'product_type' => PolicyOsgo::PRODUCT_TYPE_GAZ]);
            if ($session->has('model_gas_calc')) {
                $session_model = $session->get('model_gas_calc');
                if (!empty($session_model)) {
                    $attrs = json_decode($session_model);
                    $model->attributes = (array)$attrs;

                    $cur_date = date('d.m.Y');
                    if (strtotime($model->start_date) < strtotime($cur_date)) {
                        $session->remove('model_gas_calc');
//                        return $this->redirect(['osgo/calculate'], 301);
                    }
                    $model->_ins_amount = PolicyOsgo::getCurrentInsuranceSum();
                    $model->setAppPhone();
                }
            } else {
                $model->_loadDefaultValues();
            }
        }
        $model->company_id = !empty($model->company_id) ? $model->company_id : $cid;
        $model->product_type = PolicyOsgo::PRODUCT_TYPE_GAZ;
        $model->amount_uzs = PolicyOsgo::INSURANCE_AMOUNT_GAS;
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

        if (!empty($model->app_birthday)) {
            $model->app_birthday = date('d.m.Y', strtotime($model->app_birthday));
        }
        if (!empty($model->start_date)) {
            $model->setEndDate();
            $model->start_date = date('d.m.Y', strtotime($model->start_date));
            $model->end_date = date('d.m.Y', strtotime($model->end_date));
        }
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($session->has('model_gas_vehicle') && !empty($session['model_gas_vehicle'])) {
                $tmp_is_pensioner = $model->owner_is_pensioner;
                foreach ($session['model_gas_vehicle'] as $key => $value) {
                    if (empty($model->$key)) {
                        $model->$key = $value;
                    }
                }
                if ($model->owner_is_pensioner != $tmp_is_pensioner) {
                    $model->owner_is_pensioner = $tmp_is_pensioner;
                }
            }

            // validate all models
            $valid = $model->validate();
            $error_message = Yii::t('policy','Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');

            if ($valid) {
                $model->setRegion();
                $transaction = \Yii::$app->db->beginTransaction();
                try {
                    $model->setEndDate();
                    $model->tech_pass_issue_date = (!empty($model->tech_pass_issue_date) && strtotime($model->tech_pass_issue_date)) ? date('Y-m-d', strtotime($model->tech_pass_issue_date)) : null;
                    $model->owner_pass_issue_date = (!empty($model->owner_pass_issue_date) && strtotime($model->owner_pass_issue_date)) ? date('Y-m-d', strtotime($model->owner_pass_issue_date)) : null;
                    $model->app_pass_issue_date = (!empty($model->app_pass_issue_date) && strtotime($model->app_pass_issue_date)) ? date('Y-m-d', strtotime($model->app_pass_issue_date)) : null;
                    $model->owner_birthday = !empty($model->owner_birthday) ? date('Y-m-d', strtotime($model->owner_birthday)) : null;
                    $model->start_date = date('Y-m-d', strtotime($model->start_date));
                    $model->app_phone = clear_phone_full($model->app_phone);
                    if ($model->owner_is_applicant && $model->owner_fy == PolicyOsgo::LEGAL_TYPE_FIZ) {
                        // If owner names are empty but we have owner_orgname (Full Name), split it
                        if (empty($model->owner_first_name) && !empty($model->owner_orgname)) {
                            $name_parts = explode(' ', trim($model->owner_orgname));
                            $model->owner_last_name = $name_parts[0] ?? null;
                            $model->owner_first_name = $name_parts[1] ?? null;
                            $model->owner_middle_name = isset($name_parts[2]) ? implode(' ', array_slice($name_parts, 2)) : null;
                        }

                        $model->app_first_name = mb_strtoupper($model->owner_first_name);
                        $model->app_last_name = mb_strtoupper($model->owner_last_name);
                        $model->app_middle_name = mb_strtoupper($model->owner_middle_name);
                        $model->app_pass_sery = mb_strtoupper($model->owner_pass_sery);
                        $model->app_pass_num = ($model->owner_pass_num);
                        $model->app_pinfl = ($model->owner_pinfl);
                        $model->app_pass_issued_by = ($model->owner_pass_issued_by);
                        $model->app_pass_issue_date = ($model->owner_pass_issue_date);
                        if (!empty($model->app_birthday) && strtotime($model->app_birthday)) {
                            $model->app_birthday = date('Y-m-d', strtotime($model->app_birthday));
                            $model->owner_birthday = $model->app_birthday;
                        } else {
                            $model->app_birthday = (!empty($model->owner_birthday) && strtotime($model->owner_birthday)) ? date('Y-m-d', strtotime($model->owner_birthday)) : null;
                        }
                        $model->app_region = ($model->owner_region);
                        $model->app_district = ($model->owner_district);
                    } else {
                        $model->app_first_name = mb_strtoupper($model->app_first_name);
                        $model->app_last_name = mb_strtoupper($model->app_last_name);
                        $model->app_middle_name = mb_strtoupper($model->app_middle_name);
                        $model->app_pass_sery = mb_strtoupper($model->app_pass_sery);
                        $model->app_birthday = (!empty($model->app_birthday) && strtotime($model->app_birthday)) ? date('Y-m-d', strtotime($model->app_birthday)) : null;
                        $model->app_region = !empty($model->app_region) ? $model->app_region : ($model->owner_region);
                        $model->app_district = !empty($model->app_district) ? $model->app_district : $model->owner_district;

                        // If owner_birthday is empty but we have app_birthday, use it for owner
                        if (empty($model->owner_birthday) && !empty($model->app_birthday)) {
                            $model->owner_birthday = $model->app_birthday;
                        }
                    }
                    $flag = $model->save(false);
                    if ($flag) {
                        $transaction->commit();
                        unset($session['model_gas_calc'],$session['model_gas_calc_drivers'],$session['model_travel_ins_amount']);
                        return $this->redirect(['gas/approve', 'h' => _model_encrypt($model)], 301);
                    } else {
                        $session->addFlash('error', $model->errors);
                        dd($model->errors);
//                        return $this->redirect(['/payment/payment/index', 'h' => _model_encrypt($model)], 301);
                    }
                } catch (Exception $e) {
                    $title = 'GAS model exception';
                    _send_error($title,$e->getMessage());
                    Yii::warning("\n\nGAS ERRORS Exception\n\n");
                    Yii::warning($e);
                    $session->addFlash('error', $error_message);
                    $transaction->rollBack();
                }
            } else {
                Yii::warning("\n\nGAS ERRORS AFTER TRANSACTION\n\n");
                Yii::warning($model->errors);
                $session->addFlash('error', _generate_error($model->errors));
//                _send_error('GAS FORM SAVE VALIDATION TRY',json_encode($model->errors));

            }
        } elseif ($model->load(Yii::$app->request->post())) {
//            d(Yii::$app->request->post());
//            dd($model->attributes);
            Yii::warning("\n\nGAS ERRORS AFTER POST\n\n");
            Yii::warning($model->errors);
            $session->addFlash('error', _generate_error($model->errors));
//            _send_error('GAS FORM SAVE VALIDATION',json_encode($model->errors));

        }

        if (!empty($model->app_birthday)) {
            $model->app_birthday = date('d.m.Y', strtotime($model->app_birthday));
        }
        if (!empty($model->start_date)) {
            $model->start_date = date('d.m.Y', strtotime($model->start_date));
        }
        return $this->render('fill_from', [
            'model' => $model,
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
    public function actionApprove($h=null)
    {
        if (empty($h)) {
            return $this->redirect(['gas/form'], 301);
        }
        $model = $this->findModelHash($h);
        $modelPage = $this->findPage('gas_approve');
        if (!empty($model->ins_anketa_id)) {

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            $session->remove('model_gas_calc');
            return $this->redirect(['gas/calculate'], 301);
        }
        return $this->render('approve', [
            'model' => $this->findModelHash($h),
            'modelPage' => $modelPage,
        ]);
    }

    /**
     * @throws NotFoundHttpException
     * @throws BadRequestHttpException
     */
    public function actionConfirm($h, $p=null)
    {
        $model = $this->findModelHash($h);
        if ($model->saveInsAnketaGas()) {

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            $session->remove('model_gas_calc');
            $session->remove('model_gas_vehicle');
            $session->remove('session_gas_applicant');
            $session->remove('model_gas_drivers');

            return $this->redirect(['/payment/payment/index', 'h' => _model_encrypt($model), 'p' => $p], 301);
        } else {
            return $this->redirect(['gas/form', 'h' => _model_encrypt($model)], 301);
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
        $model = new PolicyOsgo();
        $model->_loadDefaultValues();
        if ($model->load(Yii::$app->request->post())) {
            $post = Yii::$app->request->post()['PolicyOsgo'];
            $model->region_id = !empty($post['region_id']) ? $post['region_id'] : $model->region_id;
            $out = $model->calculatePremPrice();
        }
        return $out;

    }

    public function actionGetTechPassData()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $out = [];
        if (Yii::$app->request->post() && ($post = Yii::$app->request->post())) {
            $items = [
                'tech_pass_series' => mb_strtoupper($post['tech_pass_series']),
                'tech_pass_number' => mb_strtoupper($post['tech_pass_number']),
                'vehicle_gov_number' => mb_strtoupper($post['vehicle_gov_number']),
            ];

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            $model = new PolicyOsgo();
            if ($session->has('model_gas_calc')) {
                $session_model = $session->get('model_gas_calc');
                if (!empty($session_model)) {
                    $attrs = json_decode($session_model);
                    $model->attributes = (array)$attrs;
                }
            }

            $out = Provider::_getTechPassData($items, $model);

            if (!empty($out) && is_array($out) && empty($out['ERROR'])) {

                $session = Yii::$app->session;
                if (!$session->isActive) $session->open();

                $session_gas_vehicle = [
                    'owner_orgname' => !empty($out['ORGNAME']) ? $out['ORGNAME'] : null,
                    'owner_first_name' => !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null,
                    'owner_last_name' => !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null,
                    'owner_middle_name' => !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null,
                    'owner_pass_issued_by' => !empty($out['PASSPORT_ISSUED_BY']) ? $out['PASSPORT_ISSUED_BY'] : null,
                    'owner_pass_issue_date' => (!empty($out['PASSPORT_ISSUE_DATE']) && strtotime($out['PASSPORT_ISSUE_DATE'])) ? date('Y-m-d', strtotime($out['PASSPORT_ISSUE_DATE'])) : null,
                    'owner_pinfl' => !empty($out['PINFL']) ? $out['PINFL'] : null,
                    'owner_inn' => !empty($out['INN']) ? $out['INN'] : null,
                    'owner_fy' => isset($out['FY']) ? $out['FY'] : null,
                    'owner_is_pensioner' => !empty($out['ISPENSIONER']) ? $out['ISPENSIONER'] : PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER,
                    'tech_pass_issue_date' => (!empty($out['TECH_PASSPORT_ISSUE_DATE']) && strtotime($out['TECH_PASSPORT_ISSUE_DATE'])) ? date('Y-m-d', strtotime($out['TECH_PASSPORT_ISSUE_DATE'])) : null,
                    'vehicle_gov_number' => !empty($items['vehicle_gov_number']) ? $items['vehicle_gov_number'] : null,
                    'tech_pass_series' => !empty($items['tech_pass_series']) ? $items['tech_pass_series'] : null,
                    'tech_pass_number' => !empty($items['tech_pass_number']) ? $items['tech_pass_number'] : null,
                    'vehicle_model_name' => !empty($out['MODEL_NAME']) ? $out['MODEL_NAME'] : null,
                    'vehicle_marka_id' => !empty($out['MARKA_ID']) ? $out['MARKA_ID'] : null,
                    'vehicle_model_id' => !empty($out['MODEL_ID']) ? $out['MODEL_ID'] : null,
                    'vehicle_type_id' => !empty($out['VEHICLE_TYPE_ID']) ? $out['VEHICLE_TYPE_ID'] : null,
                    'vehicle_issue_year' => !empty($out['ISSUE_YEAR']) ? $out['ISSUE_YEAR'] : null,
                    'vehicle_body_number' => !empty($out['BODY_NUMBER']) ? $out['BODY_NUMBER'] : null,
                    'vehicle_engine_number' => !empty($out['ENGINE_NUMBER']) ? $out['ENGINE_NUMBER'] : null,
                ];
                if (!empty($out['BODY_NUMBER'])) {
                    $session_gas_vehicle['vehicle_body_number'] = $out['BODY_NUMBER'];
                }
                if (!empty($out['ENGINE_NUMBER'])) {
                    $session_gas_vehicle['vehicle_engine_number'] = $out['ENGINE_NUMBER'];
                }
                if (!empty($out['BIRTHDAY'])) {
                    $session_gas_vehicle['owner_birthday'] = $out['BIRTHDAY'];
                } elseif(!empty($out['PINFL'])) {
                    $session_gas_vehicle['owner_birthday'] = _getBirthdayFromPinfl($out['PINFL']);
                }
                if (!empty($out['PASSPORT_SERIES'])) {
                    $session_gas_vehicle['owner_pass_sery'] = $out['PASSPORT_SERIES'];
                }
                if (!empty($out['PASSPORT_NUMBER'])) {
                    $session_gas_vehicle['owner_pass_num'] = $out['PASSPORT_NUMBER'];
                }
                if (!empty($out['REGION_ID'])) {
                    $session_gas_vehicle['owner_region'] = $out['REGION_ID'];
                }
                if (!empty($out['DISTRICT_ID'])) {
                    $session_gas_vehicle['owner_district'] = $out['DISTRICT_ID'];
                }
                $session['model_gas_vehicle'] = $session_gas_vehicle;
            }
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
                'driver_id' => (!is_null($post['driver_id']) && $post['driver_id'] != '') ? $post['driver_id'] : null,
            ];
            $out = Provider::_getPassBirthdayDataKSV2($items);

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            if (!empty($out) && is_array($out) && empty($out['ERROR']) && !is_null($items['driver_id'])) {

                $session_gas_drivers = $session->has('model_gas_drivers') ? $session->get('model_gas_drivers') : [];
                $session_gas_drivers[$items['driver_id']] = [
                    'birthday' => !empty($items['birthday']) ? date('Y-m-d', strtotime($items['birthday'])) : null,
                    'pass_sery' => !empty($items['pass_series']) ? $items['pass_series'] : null,
                    'pass_num' => !empty($items['pass_number']) ? $items['pass_number'] : null,
                ];

                if (!empty($out['FIRST_NAME'])) {
                    $session_gas_drivers[$items['driver_id']]['first_name'] = !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null;
                    $session_gas_drivers[$items['driver_id']]['last_name'] = !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null;
                    $session_gas_drivers[$items['driver_id']]['middle_name'] = !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null;
                }
                if (!empty($out['PINFL'])) {
                    $session_gas_drivers[$items['driver_id']]['pinfl'] = $out['PINFL'];
                }
                if (!empty($out['LICENSE_SERIA'])) {
                    $session_gas_drivers[$items['driver_id']]['license_series'] = $out['LICENSE_SERIA'];
                }
                if (!empty($out['LICENSE_NUMBER'])) {
                    $session_gas_drivers[$items['driver_id']]['license_number'] = $out['LICENSE_NUMBER'];
                }
                if (!empty($out['ISSUE_DATE'])) {
                    $session_gas_drivers[$items['driver_id']]['license_issue_date'] = date('Y-m-d', strtotime($out['ISSUE_DATE']));
                }
                $session['model_gas_drivers'] = $session_gas_drivers;
            } elseif ($session->has('model_gas_vehicle')) {
                $session_gas_applicant = [
                    'birthday' => !empty($items['birthday']) ? date('Y-m-d', strtotime($items['birthday'])) : null,
                    'pass_sery' => !empty($items['pass_series']) ? $items['pass_series'] : null,
                    'pass_num' => !empty($items['pass_number']) ? $items['pass_number'] : null,
                ];
                if (!empty($out['FIRST_NAME'])) {
                    $session_gas_applicant['first_name'] = !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null;
                    $session_gas_applicant['last_name'] = !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null;
                    $session_gas_applicant['middle_name'] = !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null;
                }
                if (!empty($out['PINFL'])) {
                    $session_gas_applicant['pinfl'] = $out['PINFL'];
                }
//                if (!empty($out['REGION_ID'])) {
//                    $session_gas_applicant
//                    ['owner_region'] = $out['REGION_ID'];
//                }
//                if (!empty($out['DISTRICT_ID'])) {
//                    $session_gas_applicant
//                    ['owner_district'] = $out['DISTRICT_ID'];
//                }
                $session['session_gas_applicant'] = $session_gas_applicant;
            }
            if (!empty($out['ERROR']) && $out['ERROR'] == 503) {
                $out['ERROR'] = 0;
            }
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
            if (!empty($post['depdrop_all_params']['policyosgo-owner_region'])) {
                if (($_id = (int)$post['depdrop_all_params']['policyosgo-owner_region']) > 0) {
                    if (!empty($out = HandbookFondRegion::_getItemsListByInsParam($_id, false))) {
                        return ['output'=>$out, 'selected'=>''];
                    }
                }
            }
            if (!empty($post['depdrop_all_params']['policyosgo-app_region'])) {
                if (($_id = (int)$post['depdrop_all_params']['policyosgo-app_region']) > 0) {
                    if (!empty($out = HandbookFondRegion::_getItemsListByInsParam($_id, false))) {
                        return ['output'=>$out, 'selected'=>''];
                    }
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

    public function actionGetPassPinflData()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $out = [];
        if (Yii::$app->request->post() && ($post = Yii::$app->request->post())) {
            $items = [
                'pinfl' => $post['pinfl'],
                'pass_series' => mb_strtoupper($post['pass_series']),
                'pass_number' => mb_strtoupper($post['pass_number']),
                'driver_id' => (!is_null($post['driver_id']) && $post['driver_id'] != '') ? $post['driver_id'] : null,
                'vehicle_gov_number' => (!is_null($post['vehicle_gov_number']) && $post['vehicle_gov_number'] != '') ? $post['vehicle_gov_number'] : null,
            ];
            $out = Provider::_getDriverSummaryDataKSV2($items);

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            if (!empty($out) && is_array($out) && empty($out['ERROR']) && !is_null($items['driver_id'])) {

                $session_osgo_drivers = $session->has('model_osgo_drivers') ? $session->get('model_osgo_drivers') : [];

                $session_osgo_drivers[$items['driver_id']] = [
                    'first_name' => !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null,
                    'last_name' => !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null,
                    'middle_name' => !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null,
                    'pass_issued_by' => !empty($out['PASSPORT_ISSUED_BY']) ? $out['PASSPORT_ISSUED_BY'] : null,
                    'pass_issue_date' => !empty($out['PASSPORT_ISSUE_DATE']) ? $out['PASSPORT_ISSUE_DATE'] : null,
                    'pinfl' => !empty($items['pinfl']) ? $items['pinfl'] : null,
                    'pass_sery' => !empty($items['pass_series']) ? $items['pass_series'] : null,
                    'pass_num' => !empty($items['pass_number']) ? $items['pass_number'] : null,
                ];
                if (!empty($out['PINFL'])) {
                    $session_osgo_drivers[$items['driver_id']]['pinfl'] = $out['PINFL'];
                }
                if (!empty($out['BIRTH_DATE'])) {
                    $session_osgo_drivers[$items['driver_id']]['birthday'] = $out['BIRTH_DATE'];
                } elseif(!empty($out['PINFL'])) {
                    $session_osgo_drivers[$items['driver_id']]['birthday'] = _getBirthdayFromPinfl($out['PINFL']);
                }
                if (!empty($out['LICENSE_SERIA'])) {
                    $session_osgo_drivers[$items['driver_id']]['license_series'] = $out['LICENSE_SERIA'];
                }
                if (!empty($out['LICENSE_NUMBER'])) {
                    $session_osgo_drivers[$items['driver_id']]['license_number'] = $out['LICENSE_NUMBER'];
                }
                if (!empty($out['ISSUE_DATE'])) {
                    $session_osgo_drivers[$items['driver_id']]['license_issue_date'] = date('Y-m-d', strtotime($out['ISSUE_DATE']));
                }

                $session['model_osgo_drivers'] = $session_osgo_drivers;

            } elseif ($session->has('model_osgo_vehicle')) {
                $session_osgo_vehicle = $session->has('model_osgo_vehicle') ? $session->get('model_osgo_vehicle') : [];

                $session_osgo_vehicle['owner_pass_sery'] = !empty($items['pass_series']) ? $items['pass_series'] : $session_osgo_vehicle['owner_pass_sery'];
                $session_osgo_vehicle['owner_pass_num'] = !empty($items['pass_number']) ? $items['pass_number'] : $session_osgo_vehicle['owner_pass_sery'];

                if (isset($out['ISPENSIONER'])) {
                    $session_osgo_vehicle['owner_is_pensioner'] = $out['ISPENSIONER'];
                }
                if (!empty($out['BIRTH_DATE'])) {
                    $session_osgo_vehicle['owner_birthday'] = $out['BIRTH_DATE'];
                } elseif(!empty($out['PINFL'])) {
                    $session_osgo_vehicle['owner_birthday'] = _getBirthdayFromPinfl($out['PINFL']);
                }
                if (!empty($out['FIRST_NAME_LATIN'])) {
                    $session_osgo_vehicle['owner_first_name'] = $out['FIRST_NAME_LATIN'];
                }
                if (!empty($out['LAST_NAME_LATIN'])) {
                    $session_osgo_vehicle['owner_last_name'] = $out['LAST_NAME_LATIN'];
                }
                if (!empty($out['MIDDLE_NAME_LATIN'])) {
                    $session_osgo_vehicle['owner_middle_name'] = $out['MIDDLE_NAME_LATIN'];
                }
                if (!empty($out['PASSPORT_SERIES'])) {
                    $session_osgo_vehicle['owner_pass_sery'] = $out['PASSPORT_SERIES'];
                }
                if (!empty($out['PASSPORT_NUMBER'])) {
                    $session_osgo_vehicle['owner_pass_num'] = $out['PASSPORT_NUMBER'];
                }
                if (!empty($out['PASSPORT_ISSUED_BY'])) {
                    $session_osgo_vehicle['owner_pass_issued_by'] = $out['PASSPORT_ISSUED_BY'];
                }
                if (!empty($out['PASSPORT_ISSUE_DATE'])) {
                    $session_osgo_vehicle['owner_pass_issue_date'] = $out['PASSPORT_ISSUE_DATE'];
                }
                if (!empty($out['OBLAST'])) {
                    $session_osgo_vehicle['owner_region'] = $out['OBLAST'];
                }
                if (!empty($out['RAYON'])) {
                    $session_osgo_vehicle['owner_district'] = $out['RAYON'];
                }
                $session['model_osgo_vehicle'] = $session_osgo_vehicle;
            }
        }
        return $out;

    }
}
