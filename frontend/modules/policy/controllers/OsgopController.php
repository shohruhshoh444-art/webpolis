<?php

namespace frontend\modules\policy\controllers;

use backend\models\page\Pages;
use backend\models\page\SourceCounter;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\Provider;
use backend\modules\telegram\models\BotUser;
use common\models\Settings;
use Exception;
use frontend\models\PaymentForm;
use Yii;
use yii\filters\AccessControl;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * OsgoController implements the CRUD actions for PolicyOsgo model.
 */
class OsgopController extends Controller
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
        return $this->redirect(['osgop/calculate'], 301);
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

        $modelOsgo = new PolicyOsgo(['scenario' => PolicyOsgo::SCENARIO_SITE_STEP_CALC_FRONT, 'product_type' => PolicyOsgo::PRODUCT_TYPE_OSGOP]);
        $modelOsgo->_loadDefaultValues();

        $companies = Company::find()->where(['status_osgop' => Company::STATUS_ACTIVE])->orderBy(['weight' => SORT_ASC])->all();
        $result = null;
        $type = 'osgop';
        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        unset($session['model_osgop_calc'], $session['model_osgop_vehicle']);

        if ($modelOsgo->load(Yii::$app->request->post()) && Yii::$app->request->isAjax && $modelOsgo->validate()) {

            $items = [
                'tech_pass_series' => mb_strtoupper($modelOsgo->tech_pass_series),
                'tech_pass_number' => mb_strtoupper($modelOsgo->tech_pass_number),
                'vehicle_gov_number' => mb_strtoupper($modelOsgo->vehicle_gov_number),
            ];

            $out = PolicyOsgo::_getTechPassDataOsgop($items, $modelOsgo);
            if (!empty($out) && is_array($out) && empty($out['ERROR'])) {
                $modelOsgo->vehicle_seats_count = $out['SEATS'] ?? null;
                $modelOsgo->period = $out['PERIOD'] ?? PolicyOsgo::PERIOD_12;

                $result['osgop'] = $modelOsgo->calculatePremPriceOsgopKs();
                $result['osgop_kafolat'] = $modelOsgo->calculatePremPriceOsgopKafolat();
//                $result['osgop_neo'] = $modelOsgo->calculatePremPriceOsgopNeo();
            } else {
                $modelOsgo->addError('vehicle_gov_number', Yii::t('policy', 'Transport vositasi topilmadi'));
            }

            if (!empty($result['osgop']['prem'])) {
                $session_osgop_calc = $modelOsgo->attributes;
                $session['model_osgop_calc'] = json_encode($session_osgop_calc);


            } else {
                $result = null;
            }
            return $this->renderAjax('calculate', [
                'modelOsgo' => $modelOsgo,
                'companies' => $companies,
                'result' => $result,
                'type' => $type,
            ]);
        }

        return $this->render('calculate', [
            'modelOsgo' => $modelOsgo,
            'companies' => $companies,
            'result' => $result,
            'type' => $type,
        ]);
    }

    public function actionForm($h = null, $cid = null)
    {
        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();
        $model = null;
        $modelPage = $this->findPage('osgop_anketa');
        if (!empty($h)) {
            $id_model = _model_decrypt($h);
            $modelClassName = 'backend\\modules\\policy\\models\\' . $id_model['formName'];
            $model = $modelClassName::findOne($id_model['id']);
            /* @var $model PolicyOsgo */
            if (!empty($model) && empty($model->ins_anketa_id)) {
                $model->scenario = PolicyOsgo::SCENARIO_SITE_STEP_OSGOP_FORM;
                $model->product_type = PolicyOsgo::PRODUCT_TYPE_OSGOP;
                $model->start_date = date('d.m.Y', strtotime($model->start_date));
                $model->end_date = date('d.m.Y', strtotime($model->end_date));
            }
        }

        if (empty($model)) {
            $model = new PolicyOsgo(['scenario' => PolicyOsgo::SCENARIO_SITE_STEP_OSGOP_FORM, 'product_type' => PolicyOsgo::PRODUCT_TYPE_OSGOP]);
            if ($session->has('model_osgop_calc')) {
                $session_model = $session->get('model_osgop_calc');
                if (!empty($session_model)) {
                    $attrs = json_decode($session_model, true);
                    $model->attributes = (array)$attrs;
                    $model->company_id = $cid;
                    $model->setAppPhone();
                }
            } else {
                return $this->redirect(['osgop/calculate']);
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
        $model->calculatePremPriceOsgop();


        if (!empty($model->app_birthday)) {
            $model->app_birthday = date('d.m.Y', strtotime($model->app_birthday));
        }
        if (!empty($model->start_date)) {
            $model->setEndDate();
            $model->start_date = date('d.m.Y', strtotime($model->start_date));
            $model->end_date = date('d.m.Y', strtotime($model->end_date));
        }
        // DEBUG LOGS
        Yii::warning('POST Data: ' . json_encode(Yii::$app->request->post()));
        
        if ($model->load(Yii::$app->request->post())) {
            Yii::warning('Model loaded. Scenario: ' . $model->scenario);
            Yii::warning('App Address after load: ' . $model->app_address);
            Yii::warning('Owner Address after load: ' . $model->owner_address);
            
            // CRITICAL FIX: Set owner_address from app_address BEFORE validation
            if (!empty($model->app_address)) {
                $model->owner_address = $model->app_address;
            }
            Yii::warning('Owner Address after fix: ' . $model->owner_address);

            if ($model->validate()) {
            $model->product_type = PolicyOsgo::PRODUCT_TYPE_OSGOP;
            $model->calculatePremPriceOsgop();

            if ($session->has('model_osgop_vehicle') && !empty($session['model_osgop_vehicle'])) {
                $tmp_is_pensioner = $model->owner_is_pensioner;
                $session_vehicle = $session['model_osgop_vehicle'];
                if (empty($session_vehicle['owner_oked'])) {
                    unset($session_vehicle['owner_oked']);
                }
                if (empty($session_vehicle['owner_address'])) {
                    unset($session_vehicle['owner_address']);
                }
                $model->setAttributes($session_vehicle, false);
            }
            // validate all models
            $valid = $model->validate();

            $error_message = Yii::t('policy','Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
            if ($valid) {
                $model->setRegion();
                $transaction = \Yii::$app->db->beginTransaction();
                try {
                    $model->setEndDate();
                    $model->owner_birthday = !empty($model->owner_birthday) ? date('Y-m-d', strtotime($model->owner_birthday)) : null;
                    $model->start_date = date('Y-m-d', strtotime($model->start_date));
                    $model->app_phone = clear_phone_full($model->app_phone);
                    

                    
                    if ($model->owner_is_applicant && $model->owner_fy == PolicyOsgo::LEGAL_TYPE_FIZ) {
                        $model->app_first_name = mb_strtoupper($model->owner_first_name);
                        $model->app_last_name = mb_strtoupper($model->owner_last_name);
                        $model->app_middle_name = mb_strtoupper($model->owner_middle_name);
                        $model->app_pass_sery = mb_strtoupper($model->owner_pass_sery);
                        $model->app_pass_num = ($model->owner_pass_num);
                        $model->app_pinfl = ($model->owner_pinfl);
                        $model->app_pass_issued_by = ($model->owner_pass_issued_by);
                        $model->app_pass_issue_date = ($model->owner_pass_issue_date);
                        $model->app_birthday = date('Y-m-d', strtotime($model->owner_birthday));
                        $model->app_region = ($model->owner_region);
                        $model->app_district = ($model->owner_district);
                        $model->app_address = ($model->owner_address);
                    } else {
                        $model->app_first_name = mb_strtoupper($model->app_first_name);
                        $model->app_last_name = mb_strtoupper($model->app_last_name);
                        $model->app_middle_name = mb_strtoupper($model->app_middle_name);
                        $model->app_pass_sery = mb_strtoupper($model->app_pass_sery);
                        $model->app_birthday = date('Y-m-d', strtotime($model->app_birthday));
                        $model->app_region = !empty($model->app_region) ? $model->app_region : ($model->owner_region);
                        $model->app_district = !empty($model->app_district) ? $model->app_district : $model->owner_district;
                    }
                    if ($model->save(false)) {
                        $transaction->commit();
                        unset($session['model_osgop_calc'], $session['model_osgop_vehicle']);
                        return $this->redirect(['osgop/approve', 'h' => _model_encrypt($model)]);
                    } else {
                        $transaction->rollBack();
                        $session->addFlash('error', $error_message . ': ' . _generate_error($model->errors));
                    }
                } catch (Exception $e) {
                    $transaction->rollBack();
                }
            } else {
                $session->addFlash('error', $error_message . ': ' . _generate_error($model->errors));
            }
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
            return $this->redirect(['osgop/form'], 301);
        }
        $decrypted_data = $this->findModelHash($h, true);
        $model = $decrypted_data['model'];
//        $is_neo = $decrypted_data['is_neo'];

        $modelPage = $this->findPage('osgop_approve');
        $modelPaymentForm = new PaymentForm();
        if (!empty($model->ins_anketa_id)) {

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            $session->remove('model_osgop_calc');
            return $this->redirect(['osgop/form'], 301);
        }
        return $this->render('approve', [
            'model' => $model,
            'modelPage' => $modelPage,
            'modelPaymentForm' => $modelPaymentForm,
//            'is_neo' => $is_neo,
        ]);
    }

    public function actionConfirm($h, $p = null)
    {
        $model = $this->findModelHash($h);
        if ($model->saveInsAnketaOsgop()) {

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            $session->remove('model_osgop_calc');
            $session->remove('model_osgop_vehicle');
            $session->remove('session_osgop_applicant');

            return $this->redirect(['/payment/payment/index', 'h' => _model_encrypt($model), 'p' => $p], 301);
        } else {
            return $this->redirect(['osgop/form', 'h' => _model_encrypt($model)], 301);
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
        $model = new PolicyOsgo(["product_type" => PolicyOsgo::PRODUCT_TYPE_OSGOP]);
        $model->_loadDefaultValues();
        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post())) {
            $model->product_type = PolicyOsgo::PRODUCT_TYPE_OSGOP;
            $post = Yii::$app->request->post()['PolicyOsgo'];
            $model->region_id = !empty($post['region_id']) ? $post['region_id'] : $model->region_id;
            $out = $model->calculatePremPriceOsgop();
        }
        return $out;

    }

    /**
     * @throws BadRequestHttpException
     */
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
            if ($session->has('model_osgop_calc')) {
                $session_model = $session->get('model_osgop_calc');
                if (!empty($session_model)) {
                    $attrs = json_decode($session_model);
                    $model->attributes = (array)$attrs;
                }
            }

            $out = PolicyOsgo::_getTechPassDataOsgop($items, $model);

            Yii::warning("\n\n_getTechPassData\n\n");
            Yii::warning($out);
            if (!empty($out) && is_array($out) && empty($out['ERROR'])) {

                $session = Yii::$app->session;
                if (!$session->isActive) $session->open();

                $session_osgop_vehicle = [
                    'owner_orgname' => !empty($out['ORGNAME']) ? $out['ORGNAME'] : null,
                    'owner_first_name' => !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null,
                    'owner_last_name' => !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null,
                    'owner_middle_name' => !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null,
                    'owner_pass_issued_by' => !empty($out['PASSPORT_ISSUED_BY']) ? $out['PASSPORT_ISSUED_BY'] : null,
                    'owner_pass_issue_date' => !empty($out['PASSPORT_ISSUE_DATE']) ? date('Y-m-d',strtotime($out['PASSPORT_ISSUE_DATE'])) : null,
                    'owner_pinfl' => !empty($out['PINFL']) ? $out['PINFL'] : null,
                    'owner_inn' => !empty($out['INN']) ? $out['INN'] : null,
                    'owner_oked' => !empty($out['OKED']) ? $out['OKED'] : null,
                    'owner_fy' => !is_null($out['FY']) ? $out['FY'] : null,
                    'owner_is_pensioner' => !empty($out['ISPENSIONER']) ? $out['ISPENSIONER'] : PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER,
                    'tech_pass_issue_date' => !empty($out['TECH_PASSPORT_ISSUE_DATE']) ? date('Y-m-d',strtotime($out['TECH_PASSPORT_ISSUE_DATE'])) : null,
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
//                if (!empty($out['SEATS'])) {
//                    $session_osgop_vehicle['vehicle_seats_count'] = $out['SEATS'];
//                }
                if (!empty($out['BODY_NUMBER'])) {
                    $session_osgop_vehicle['vehicle_body_number'] = $out['BODY_NUMBER'];
                }
                if (!empty($out['ENGINE_NUMBER'])) {
                    $session_osgop_vehicle['vehicle_engine_number'] = $out['ENGINE_NUMBER'];
                }
                if (!empty($out['BIRTHDAY'])) {
                    $session_osgop_vehicle['owner_birthday'] = $out['BIRTHDAY'];
                } elseif(!empty($out['PINFL'])) {
                    $session_osgop_vehicle['owner_birthday'] = _getBirthdayFromPinfl($out['PINFL']);
                }
                if (!empty($out['PASSPORT_SERIES'])) {
                    $session_osgop_vehicle['owner_pass_sery'] = $out['PASSPORT_SERIES'];
                }
                if (!empty($out['PASSPORT_NUMBER'])) {
                    $session_osgop_vehicle['owner_pass_num'] = $out['PASSPORT_NUMBER'];
                }
                if (!empty($out['REGION_ID'])) {
                    $session_osgop_vehicle['owner_region'] = $out['REGION_ID'];
                }
                if (!empty($out['DISTRICT_ID'])) {
                    $session_osgop_vehicle['owner_district'] = $out['DISTRICT_ID'];
                }
                if (!empty($out['ADDRESS'])) {
                    $session_osgop_vehicle['owner_address'] = $out['ADDRESS'];
                }
                Yii::warning("\n\nsession_osgop_vehicle\n\n");
                Yii::warning($session_osgop_vehicle);
                $session['model_osgop_vehicle'] = $session_osgop_vehicle;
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
                'driver_id' => null,
            ];
            $out = Provider::_getPassBirthdayData($items);

            $session = Yii::$app->session;
            if (!$session->isActive) $session->open();

            if (!empty($out) && is_array($out) && empty($out['ERROR']) && $session->has('model_osgop_vehicle')) {
                $session_osgop_applicant = [
                    'birthday' => !empty($items['birthday']) ? date('Y-m-d', strtotime($items['birthday'])) : null,
                    'pass_sery' => !empty($items['pass_series']) ? $items['pass_series'] : null,
                    'pass_num' => !empty($items['pass_number']) ? $items['pass_number'] : null,
                ];
                if (!empty($out['FIRST_NAME'])) {
                    $session_osgop_applicant['first_name'] = !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null;
                    $session_osgop_applicant['last_name'] = !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null;
                    $session_osgop_applicant['middle_name'] = !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null;
                }
                if (!empty($out['PINFL'])) {
                    $session_osgop_applicant['pinfl'] = $out['PINFL'];
                }
                if (!empty($out['REGION_ID'])) {
                    $session_osgop_applicant['app_region'] = $out['REGION_ID'];
                }
                if (!empty($out['DISTRICT_ID'])) {
                    $session_osgop_applicant['app_district'] = $out['DISTRICT_ID'];
                }
                if (!empty($out['ADDRESS'])) {
                    $session_osgop_applicant['app_address'] = $out['ADDRESS'];
                }
                $session['session_osgop_applicant'] = $session_osgop_applicant;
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
            $out = PolicyOsgo::_getPassPersonalIDData($items);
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
            if (($_id = (int)$post['depdrop_all_params']['policyosgo-owner_region']) > 0) {
                if (!empty($out = HandbookFondRegion::_getItemsListByInsParam($_id, false))) {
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
    protected function findModelHash($h, $return_decrypted_data = false)
    {
        $id_model = _model_decrypt($h);

        if (!empty($id_model['id']) && !empty($id_model['formName'])) {
            $modelClassName = 'backend\modules\policy\models\\'.$id_model['formName'];
            if (($model = $modelClassName::findOne($id_model['id'])) !== null) {
                if ($return_decrypted_data) {
                    return [
                        'model' => $model,
//                        'is_neo' => $id_model['is_neo'],
                    ];
                }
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
