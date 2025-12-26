<?php

namespace frontend\modules\policy\controllers;

use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyTravel;
use Yii;
use backend\models\page\Pages;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\PolicyOsgoDriver;
use backend\modules\policy\models\Provider;
use backend\modules\telegram\models\BotUser;
use common\base\Model;
use common\library\payment\models\PaymentTransaction;
use common\models\Settings;
use Exception;
use yii\filters\AccessControl;
use yii\helpers\ArrayHelper;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * OsgoController implements the CRUD actions for PolicyOsgo model.
 */
class OsgoController extends Controller
{
    /**
     * TravelController constructor.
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
            'access' => [
                'class' => AccessControl::className(),
                'only' => ['form', 'approve', 'confirm',],
                'rules' => [
                    [
                        'actions' => ['calculate', 'form', 'approve', 'confirm',],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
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
        return $this->redirect(['osgo/calculate'], 301);
    }

    /**
     * Creates a new PolicyOsgo model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCalculate()
    {
        $modelOsgo = new PolicyOsgo(['scenario' => PolicyOsgo::SCENARIO_SITE_STEP_CALC_FRONT]);
        $modelOsgo->_loadDefaultValues();
        $companies = Company::getCompanyList();
        $result = null;
        $type = 'osgo';
        $session = Yii::$app->session;
        if (!$session->isActive)
            $session->open();

        unset($session['model_osgo_calc_drivers'], $session['model_osgo_vehicle']);


        if ($modelOsgo->load(Yii::$app->request->post()) && Yii::$app->request->isAjax && $modelOsgo->validate()) {
            $session_osgo_calc = [
                'vehicle_gov_number' => !empty($modelOsgo->vehicle_gov_number) ? $modelOsgo->vehicle_gov_number : null,
                'tech_pass_series' => !empty($modelOsgo->tech_pass_series) ? $modelOsgo->tech_pass_series : null,
                'tech_pass_number' => !empty($modelOsgo->tech_pass_number) ? $modelOsgo->tech_pass_number : null,
                'driver_limit_id' => !is_null($modelOsgo->driver_limit_id) ? $modelOsgo->driver_limit_id : PolicyOsgo::DEFAULT_DRIVER_LIMIT,
                'vehicle_owner_type' => !empty($modelOsgo->vehicle_owner_type) ? $modelOsgo->vehicle_owner_type : null,
                'region_id' => !empty($modelOsgo->region_id) ? $modelOsgo->region_id : null,
            ];

            $items = [
                'tech_pass_series' => mb_strtoupper($session_osgo_calc['tech_pass_series']),
                'tech_pass_number' => mb_strtoupper($session_osgo_calc['tech_pass_number']),
                'vehicle_gov_number' => mb_strtoupper($session_osgo_calc['vehicle_gov_number']),
            ];

            if ($modelOsgo->checkVehicleDataAuto()) {

                $out = Provider::_getTechPassData($items, $modelOsgo);
                if (!empty($out) && is_array($out) && empty($out['ERROR'])) {
                    $result['osgo'] = $modelOsgo->calculatePremPrice([], true);
                } else {
                    $modelOsgo->addError($modelOsgo->vehicle_gov_number, Yii::t('policy', 'Transport vositasi topilmadi'));
                }
            } else {
                $result['osgo'] = $modelOsgo->calculatePremPrice([], true);
            }


            $use_territory_id = PolicyOsgo::USE_TERRITORY_REGION_CITY;
            if (!empty($out['USE_TERRITORY'])) {
                $use_territory_id = $modelOsgo->_getUseTerritoryId($out['USE_TERRITORY']);
            }


            if (!empty($result['osgo']['prem'])) {
                $session_osgo_calc = [
                    'vehicle_gov_number' => !empty($modelOsgo->vehicle_gov_number) ? $modelOsgo->vehicle_gov_number : null,
                    'tech_pass_series' => !empty($modelOsgo->tech_pass_series) ? $modelOsgo->tech_pass_series : null,
                    'tech_pass_number' => !empty($modelOsgo->tech_pass_number) ? $modelOsgo->tech_pass_number : null,
                    'driver_limit_id' => !is_null($modelOsgo->driver_limit_id) ? $modelOsgo->driver_limit_id : PolicyOsgo::DEFAULT_DRIVER_LIMIT,
                    'vehicle_owner_type' => !empty($modelOsgo->vehicle_owner_type) ? $modelOsgo->vehicle_owner_type : null,
                    'region_id' => !empty($out['USE_TERRITORY']) ? $out['USE_TERRITORY'] : null,
                ];

                $session['model_osgo_calc'] = $session_osgo_calc;

                $companies = Company::getCompanyList($use_territory_id, $modelOsgo->driver_limit_id);
            } else {
                $result = null;
            }

            return $this->renderAjax('index', [
                'modelOsgo' => $modelOsgo,
                'companies' => $companies,
                'result' => $result,
                'type' => $type,
            ]);
        }


        return $this->render('index', [
            'modelOsgo' => $modelOsgo,
            'companies' => $companies,
            'result' => $result,
            'type' => $type,
        ]);
    }

    /**
     * 1-qadam: Polisni qidirish actioni.
     * Bu action faqat qidiradi va natijani ko'rsatadi. Saqlamaydi.
     */
    public function actionCheckOsgo()
    {
        // Identity orqali tekshiramiz
        if (Yii::$app->user->isGuest || !Yii::$app->user->identity->can_use_api || 1) {
            return $this->redirect(['/policy/osgo/calculate'], 301);
            // Yoki shunchaki Forbidden xato:
            // throw new \yii\web\ForbiddenHttpException('Ruxsat yo‘q!');
        }

        $request = Yii::$app->request;
        $model = new PolicyOsgo(); // Bo'sh model
        $modelDrivers = null;
        $countries = [];

        // Agar qidiruv bo'lsa
        if ($request->isPost) {
            $series = strtoupper($request->post('search_series'));
            $number = $request->post('search_number');
            $vehicleGov = strtoupper($request->post('search_vehicle_gov')); // Ixtiyoriy

            if ($series && $number) {
                $service = new \common\services\OsgoSyncService();
                try {
                    // Service orqali topamiz (Local -> API -> Local)
                    $foundModel = $service->getPolicyData($series, $number, $vehicleGov);

                    if ($foundModel) {

                        $session = Yii::$app->session;
                        if (!$session->isActive)
                            $session->open();

                        $session->remove('model_osgo_calc');
                        $session->remove('model_osgo_vehicle');
                        $session->remove('session_osgo_applicant');
                        $session->remove('model_osgo_drivers');

                        $model = $foundModel;
                        $model->isManual = true;
                        Yii::warning($model->attributes);

                        /* @var $modelDrivers_ PolicyOsgoDriver */
                        /* @var $driver PolicyOsgoDriver */
                        $modelDrivers_ = $model->driversArray;

                        $driver_items = [];
                        if (!empty($modelDrivers_)) {
                            Yii::warning($modelDrivers_);
                            foreach ($modelDrivers_ as $driver) {
                                $driverModel = new PolicyOsgoDriver([
                                    'scenario' => PolicyOsgoDriver::SCENARIO_SITE_STEP_FORM,
                                    'driver_limit' => $model->driver_limit_id,
                                    '_full_name' => $driver['fullName'],
                                    'first_name' => $driver['first_name'],
                                    'last_name' => $driver['last_name'],
                                    'middle_name' => $driver['middle_name'],
                                    'pinfl' => $driver['pinfl_inn'],
                                    'pass_sery' => $driver['pass_sery'],
                                    'pass_num' => $driver['pass_num'],
                                    'license_series' => $driver['license_series'],
                                    'license_number' => $driver['license_number'],
                                    'birthday' => !empty($driver['birthday']) ? date('d.m.Y', strtotime($driver['birthday'])) : null,
                                    'license_issue_date' => !empty($driver['license_issue_date']) ? date('d.m.Y', strtotime($driver['license_issue_date'])) : null,
                                ]);
                                $modelDrivers[] = $driverModel;

                                if (!empty($driver['pinfl_inn'])) {
                                    $driver_items[] = [
                                        'pinfl' => ($driver['pinfl_inn']),
                                    ];
                                }
                            }
                        } else {
                            $modelDrivers[] = new PolicyOsgoDriver(['scenario' => PolicyOsgoDriver::SCENARIO_SITE_STEP_FORM, 'driver_limit' => $model->driver_limit_id]);
                        }
                        $model->calculatePremPrice($driver_items);
                        Yii::$app->session->setFlash('success', 'Polis topildi va ma‘lumotlar yuklandi.');
                    } else {
                        Yii::$app->session->setFlash('error', 'Polis topilmadi.');
                        // Topilmasa seriya/raqamni qaytarib qo'yamiz, qayta yozish oson bo'lishi uchun
                        $model->policy_series = $series;
                        $model->policy_number = $number;
                        $model->vehicle_gov_number = $vehicleGov;
                    }
                } catch (\Exception $e) {
                    Yii::$app->session->setFlash('error', 'Xatolik: ' . $e->getMessage());
                }
            }
        }

        // Biz "fill_from" ni render qilamiz, lekin ichiga to'ldirilgan $model ni beramiz.
        // Asosiy formaning 'action'i esa boshqa joyga (masalan create ga) yo'naltirilgan bo'ladi.
        return $this->render('fill_from_policy', [
            'model' => $model,
            'modelDrivers' => $modelDrivers, // Agar kerak bo'lsa
            'modelPage' => $this->findPage('osgo_anketa'),
            'logo' => Yii::$app->request->hostInfo . Settings::getLogoValue(),
            'countries' => $countries,
            // Boshqa kerakli o'zgaruvchilar (countries, programs va h.k.)
        ]);
    }

    /**
     * @throws NotFoundHttpException
     * @throws BadRequestHttpException
     */
    public function actionForm($h = null, $cid = 1)
    {
        $modelTravel = new PolicyTravel();
        $countries = [];
        $session = Yii::$app->session;
        if (!$session->isActive)
            $session->open();

        if ($session->has('osgo_manual_mode') && $session->get('osgo_manual_mode')) {
            $model = new PolicyOsgo(['scenario' => PolicyOsgo::SCENARIO_SITE_STEP_FORM]);
            $model->_loadDefaultValues();

            if ($session->has('model_osgo_calc')) {
                $session_model = $session->get('model_osgo_calc');
                if (!empty($session_model)) {
                    $attrs = ($session_model);
                    $model->attributes = (array)$attrs;
                }
            }

            $session->remove('osgo_manual_mode'); // Clear the flag
            $modelDrivers[] = new PolicyOsgoDriver(['scenario' => PolicyOsgoDriver::SCENARIO_SITE_STEP_FORM, 'driver_limit' => $model->driver_limit_id]);

            return $this->render('fill_from', [
                'model' => $model,
                'modelPage' => $this->findPage('osgo_anketa'),
                'logo' => Yii::$app->request->hostInfo . Settings::getLogoValue(),
                'modelDrivers' => $modelDrivers,
            ]);
        }

        $model = null;
        $modelDrivers = null;

        $modelPage = $this->findPage('osgo_anketa');

        if (!empty($h)) {
            $id_model = _model_decrypt($h);
            $modelClassName = 'backend\modules\policy\models\\' . $id_model['formName'];
            $model = $modelClassName::findOne($id_model['id']);
            /* @var $model PolicyOsgo */
            if (!empty($model) && empty($model->ins_anketa_id)) {
                $model->scenario = PolicyOsgo::SCENARIO_SITE_STEP_FORM;
                $model->start_date = date('d.m.Y', strtotime($model->start_date));
                $model->end_date = date('d.m.Y', strtotime($model->end_date));

                /* @var $modelDrivers_ PolicyOsgoDriver */
                /* @var $driver PolicyOsgoDriver */
                $modelDrivers_ = $model->policyOsgoDrivers;
                if (!empty($modelDrivers_)) {
                    foreach ($modelDrivers_ as $driver) {
                        $driver->scenario = PolicyOsgoDriver::SCENARIO_SITE_STEP_FORM;
                        $driver->driver_limit = $model->driver_limit_id;
                        $driver->_full_name = $driver->fullName;
                        $driver->license_issue_date = date('d.m.Y', strtotime($driver->license_issue_date));
                        $modelDrivers[] = $driver;
                    }
                }
            } elseif (!empty($model) && !empty($model->ins_anketa_id)) {
                $model->scenario = PolicyOsgo::SCENARIO_SITE_STEP_FORM;
                $model->start_date = date('d.m.Y');
                $model->setEndDate();

                /* @var $modelDrivers_ PolicyOsgoDriver */
                /* @var $driver PolicyOsgoDriver */
                $modelDrivers_ = $model->policyOsgoDrivers;
                if (!empty($modelDrivers_)) {
                    foreach ($modelDrivers_ as $driver) {
                        $driver->scenario = PolicyOsgoDriver::SCENARIO_SITE_STEP_FORM;
                        $driver->driver_limit = $model->driver_limit_id;
                        $driver->_full_name = $driver->fullName;
                        $driver->license_issue_date = date('d.m.Y', strtotime($driver->license_issue_date));
                        $modelDrivers[] = $driver;
                    }
                }
            }
        }

        if (empty($model)) {
            $model = new PolicyOsgo(['scenario' => PolicyOsgo::SCENARIO_SITE_STEP_FORM]);
            $model->_loadDefaultValues();
            if ($session->has('model_osgo_calc')) {
                $session_model = $session->get('model_osgo_calc');
                if (!empty($session_model)) {

                    $attrs = ($session_model);
                    $model->attributes = (array) $attrs;

                    if (!$session->has('osgo_manual_mode')) {
                        $attrs = $this->getTechPassData($attrs);
                    }

                    if (!empty($attrs)) {
                        $model->attributes = $attrs;
                    }
                    $cur_date = date('d.m.Y');
                    if (strtotime($model->start_date) < strtotime($cur_date)) {
                        $model->start_date = $cur_date;
                        $model->setEndDate();
                    }
                    $model->_ins_amount = PolicyOsgo::INSURANCE_SUM;
                    $model->_ins_docs_amount = PolicyOsgo::INSURANCE_DOCS_SUM;
                    $model->setAppPhone();
                    $model->owner_is_driver = 0;

                    $modelDrivers[] = new PolicyOsgoDriver(['scenario' => PolicyOsgoDriver::SCENARIO_SITE_STEP_FORM, 'driver_limit' => $model->driver_limit_id]);
                }
            } else {
                $model->_loadDefaultValues();
                $modelDrivers[] = new PolicyOsgoDriver(['scenario' => PolicyOsgoDriver::SCENARIO_SITE_STEP_FORM, 'driver_limit' => $model->driver_limit_id]);
            }
        }

        $model->company_id = !empty($model->company_id) ? $model->company_id : $cid;

        if (!empty(Yii::$app->session->get('b_u_id'))) {
            $bot_user_id = Yii::$app->session->get('b_u_id');
            $botModel = BotUser::findOne($bot_user_id);
            if (!empty($botModel->id)) {
                if (!empty($botModel->ins_agent_id)) {
                    $model->ins_agent_id = $botModel->ins_agent_id;
                }
                $model->bot_user_id = Yii::$app->session->get('b_u_id');
            }
        }

        if ($session->has('model_osgo_vehicle') && !empty($session['model_osgo_vehicle'])) {
            $model->attributes = $session['model_osgo_vehicle'];
        }
        $model->calculatePremPrice();
        if (!empty($model->ins_anketa_id) && !empty($model->policy_series)) {
            // Primary key va avtomatik ustunlarni tozalaymiz
            unset($model->accident_id); // agar `id` primary key bo‘lsa

        }
        if ($model->checkVehicleOwnerForeign()) {
            $countries = $modelTravel->getCountriesList();
        }
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {

            if (!$model->isNewRecord) {
                if (empty($modelDrivers)) {
                    $modelDrivers = Model::createMultiple(PolicyOsgoDriver::classname());
                }
                $oldIDs = !empty($modelDrivers) ? ArrayHelper::map($modelDrivers, 'id', 'id') : [];
                $modelDrivers = Model::createMultiple(PolicyOsgoDriver::classname(), $modelDrivers);
                Model::loadMultiple($modelDrivers, Yii::$app->request->post());
                $deletedIDs = array_diff($oldIDs, array_filter(ArrayHelper::map($modelDrivers, 'id', 'id')));
            } else {
                $oldIDs = null;
                $modelDrivers = Model::createMultiple(PolicyOsgoDriver::classname());
                Model::loadMultiple($modelDrivers, Yii::$app->request->post());
                $deletedIDs = null;
            }

            if ($session->has('model_osgo_vehicle') && !empty($session['model_osgo_vehicle'])) {
                $tmp_is_pensioner = $model->owner_is_pensioner;
                $model->attributes = $session['model_osgo_vehicle'];
                if ($model->owner_is_pensioner != $tmp_is_pensioner) {
                    $model->owner_is_pensioner = $tmp_is_pensioner;
                }
            }
            if (!empty($model->ins_anketa_id) && !empty($model->policy_series)) {
                $oldAttributes = $model->attributes;
                $model = new PolicyOsgo(['scenario' => PolicyOsgo::SCENARIO_SITE_STEP_FORM]);

                $model->attributes = $oldAttributes;

                // Primary key va avtomatik ustunlarni tozalaymiz
                unset($model->id, $model->ins_anketa_id, $model->bot_user_id, $model->policy_series, $model->policy_number, $model->is_document, $model->accident_id, $model->uuid_fond, $model->ins_log); // agar `id` primary key bo‘lsa
                $model->isNewRecord = true;

                // Qo‘shimcha o‘zgartirishlar kiritish mumkin
                $model->created_at = time(); // yangi vaqt
                $model->updated_at = time(); // yangi vaqt
                $model->status = PolicyOsgo::STATUS_NEW;
            }

            Yii::warning($modelDrivers);
            $driver_items = [];
            if (!empty($modelDrivers)) {
                foreach ($modelDrivers as $driver) {
                    if (!empty($driver['pinfl'])) {
                        $driver_items[] = [
                            'pinfl' => ($driver['pinfl']),
                        ];
                    }
                }
            }
            Yii::warning("\n\ndriver_items\n");
            Yii::warning($driver_items);
            $model->calculatePremPrice($driver_items);

            // validate all models
            $valid = $model->validate();
            $valid = Model::validateMultiple($modelDrivers) && $valid;

            if ($valid) {
                $model->setRegion();

                $title_error_catch = Yii::t('policy', 'Osgo model exception');
                $title_error = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $transaction = \Yii::$app->db->beginTransaction();
                try {
                    if (!empty($model->country) and is_numeric($model->country)) {
                        $country_name = $countries[$model->country] ?? null;
                        if ($country_name) {
                            $model->country = $country_name;
                        }
                    }
                    $model->setEndDate();
                    $model->owner_birthday = date('Y-m-d', strtotime($model->owner_birthday));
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
                        $model->app_address = !empty($model->owner_address) ? $model->owner_address : $model->app_address;
                    } else {
                        $model->app_first_name = mb_strtoupper($model->app_first_name);
                        $model->app_last_name = mb_strtoupper($model->app_last_name);
                        $model->app_middle_name = mb_strtoupper($model->app_middle_name);
                        $model->app_pass_sery = mb_strtoupper($model->app_pass_sery);
                        $model->app_birthday = date('Y-m-d', strtotime($model->app_birthday));
                        $model->app_region = !empty($model->app_region) ? $model->app_region : ($model->owner_region);
                        $model->app_district = !empty($model->app_district) ? $model->app_district : $model->owner_district;
                        $model->app_address = !empty($model->app_address) ? $model->app_address : $model->owner_address;
                        $model->app_pass_issued_by = !empty($model->app_pass_issued_by) ? $model->app_pass_issued_by : ($model->owner_pass_issued_by);
                        $model->app_pass_issue_date = !empty($model->app_pass_issue_date) ? $model->app_pass_issue_date : ($model->owner_pass_issue_date);
                    }
                    if ($flag = $model->save(false)) {
                        if (!empty($deletedIDs)) {
                            PolicyOsgoDriver::deleteAll(['id' => $deletedIDs]);
                        }
                        $count_child_model = 0;
                        /* @var $modelItem PolicyOsgoDriver */
                        if ($flag) {

                            $session_osgo_drivers = $session->has('model_osgo_drivers') ? $session->get('model_osgo_drivers') : [];

                            foreach ($modelDrivers as $index => $modelItem) {
                                if ($count_child_model == PolicyOsgoDriver::MAX_DRIVERS_LIMIT) {
                                    break;
                                }
                                if ($model->isNewRecord) {
                                    // Primary key va avtomatik ustunlarni tozalaymiz
                                    unset($modelItem->id); // agar `id` primary key bo‘lsa
                                    $modelItem->isNewRecord = true;
                                }
                                $modelItem->policy_osgo_id = $model->id;
                                $modelItem->first_name = mb_strtoupper($modelItem->first_name);
                                $modelItem->last_name = mb_strtoupper($modelItem->last_name);
                                $modelItem->middle_name = mb_strtoupper($modelItem->middle_name);
                                $modelItem->pass_sery = mb_strtoupper($modelItem->pass_sery);
                                $modelItem->pass_num = mb_strtoupper($modelItem->pass_num);
                                $modelItem->birthday = date('Y-m-d', strtotime($modelItem->birthday));
                                $modelItem->license_series = mb_strtoupper($modelItem->license_series);
                                $modelItem->license_number = mb_strtoupper($modelItem->license_number);
                                $modelItem->license_issue_date = date('Y-m-d', strtotime($modelItem->license_issue_date));
                                if (!empty($session_osgo_drivers[$index])) {
                                    $modelItem->attributes = $session_osgo_drivers[$index];
                                }
                                if (!($flag = $modelItem->save(false))) {
                                    Yii::warning($modelItem->errors);
                                    $session->addFlash('error', _generate_error($modelItem->errors));
                                    $transaction->rollBack();
                                    break;
                                }
                                $count_child_model++;
                            }
                        }
                    }
                    if ($flag) {
                        $transaction->commit();
//                        $model->savePolicyOrder();
                        return $this->redirect(['osgo/approve', 'h' => _model_encrypt($model)], 301);
                    } else {
                        $session->addFlash('error', _generate_error($model->errors));
                        //                        return $this->redirect(['/payment/payment/index', 'h' => _model_encrypt($model)], 301);
                    }
                } catch (Exception $e) {
                    $transaction->rollBack();
                    _send_error($title_error_catch, ['message' => $e->getMessage(),'line' => $e->getLine(),'file' => $e->getFile(),]);
                    $session->addFlash('error', $title_error);

                    Yii::error([
                        'title' => $title_error,
                        'exception' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ], 'osgo_debug');
                }
            } else {
                Yii::warning($model->errors);
                $session->addFlash('error', _generate_error($model->errors));
            }
        } elseif ($model->load(Yii::$app->request->post())) {
            Yii::warning($model->errors);
            $session->addFlash('error', _generate_error($model->errors));
        } else {
            $model->calculatePremPrice();
        }

        $cur_date = date('d.m.Y');
        if (!empty($model->start_date) && (strtotime($model->start_date) < strtotime($cur_date))) {
            $model->start_date = $cur_date;
            $model->setEndDate();
            $model->start_date = date('d.m.Y', strtotime($model->start_date));
            $model->end_date = date('d.m.Y', strtotime($model->end_date));
        }
        if (!empty($model->app_birthday)) {
            $model->app_birthday = date('d.m.Y', strtotime($model->app_birthday));
        }
        if (!empty($model->start_date)) {
            $model->start_date = date('d.m.Y', strtotime($model->start_date));
            $model->end_date = date('d.m.Y', strtotime($model->end_date));
        }
        if (!empty($modelDrivers)) {
            foreach ($modelDrivers as $key => $modelItem) {
                if (!empty($modelItem->birthday)) {
                    $modelItem->birthday = date('d.m.Y', strtotime($modelItem->birthday));
                    $modelItem->license_issue_date = date('d.m.Y', strtotime($modelItem->license_issue_date));
                }
                $modelDrivers[$key] = $modelItem;
            }
        }
        return $this->render('fill_from', [
            'model' => $model,
            'modelPage' => $modelPage,
            'logo' => Yii::$app->request->hostInfo . Settings::getLogoValue(),
            'modelDrivers' => (empty($modelDrivers)) ? [new PolicyOsgoDriver(['scenario' => PolicyOsgoDriver::SCENARIO_SITE_STEP_FORM, 'driver_limit' => $model->driver_limit_id])] : $modelDrivers,
            'countries' => $countries,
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
        $modelPage = $this->findPage('osgo_approve');
        if (empty($model->policyOsgoDrivers) && $model->driver_limit_id == PolicyOsgo::DRIVER_LIMITED) {
            $title = Yii::t('policy', 'Siz haydovchilar soni CHECKLANGAN polis turini tanladingiz. Kamida 1 nafar haydovchi qo`shishingiz shart');
            Yii::$app->session->addFlash('error', $title);
            return $this->redirect(['osgo/form', 'h' => _model_encrypt($model)], 301);
        }
        if (!empty($model->ins_anketa_id)) {

            $session = Yii::$app->session;
            if (!$session->isActive)
                $session->open();

            $session->remove('model_osgo_calc');
            return $this->redirect(['osgo/calculate'], 301);
        }
        $payments = PaymentTransaction::getPaymentTypeImgArray();
        $payment_type_list = [];
        foreach ($payments as $type => $payment) {
            switch ($type) {
                case PaymentTransaction::PAYMENT_TYPE_CLICK:
                    $payment_type_list[$type] = [
                        'name' => $payment,
                        'url' => '/payment/click/pay',
                        'h' => $h
                    ];
                    break;
                case PaymentTransaction::PAYMENT_TYPE_PAYME:
                    $payment_type_list[$type] = [
                        'name' => $payment,
                        'url' => '/payment/payme/pay',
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
            }
        }
        return $this->render('approve', [
            'model' => $this->findModelHash($h),
            'modelPage' => $modelPage,
            'payment_type_list' => $payment_type_list,
        ]);
    }

    public function actionConfirm($h, $p = 'payme')
    {
        $model = $this->findModelHash($h);

        if (Yii::$app->request->post()) {
            $is_document = isset(Yii::$app->request->post()['PolicyOsgo']['is_document']) ? Yii::$app->request->post()['PolicyOsgo']['is_document'] : null;
            $model->is_document = $is_document;
            if ($model->is_document) {
                $model->generateAccidentForm();
            }
            if (!$model->save(false)) {
                Yii::warning("\n\nOSGO ERRORS AFTER POST actionConfirm\n\n");
                Yii::warning($model->errors);
                _send_error('OSGO FORM SAVE VALIDATION actionConfirm', json_encode($model->errors));
            }
        }
        if ($model->saveInsAnketa()) {
            $session = Yii::$app->session;
            if (!$session->isActive)
                $session->open();

            $session->remove('model_osgo_calc');
            $session->remove('model_osgo_vehicle');
            $session->remove('session_osgo_applicant');
            $session->remove('model_osgo_drivers');

            $message = Yii::t('policy', 'Anketa muaffaqiyatli yaratildi');;
            $session->addFlash('success', $message);
            return $this->redirect(['/payment/payment/index', 'h' => _model_encrypt($model), 'p' => $p], 301);
        } else {
            return $this->redirect(['osgo/form', 'h' => _model_encrypt($model)], 301);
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
            Yii::warning($model->attributes);
            $modelDrivers[] = new PolicyOsgoDriver(['scenario' => PolicyOsgoDriver::SCENARIO_SITE_STEP_FORM,'driver_limit' => $model->driver_limit_id]);

            $modelDrivers = Model::createMultiple(PolicyOsgoDriver::classname());
            Model::loadMultiple($modelDrivers, Yii::$app->request->post());

            $post = Yii::$app->request->post()['PolicyOsgo'];
            $model->region_id = !empty($post['region_id']) ? $post['region_id'] : $model->region_id;

            Yii::warning($modelDrivers);
            $driver_items = [];
            if (!empty($modelDrivers)) {
                foreach ($modelDrivers as $driver) {
                    if (!empty($driver['pinfl'])) {
                        $driver_items[] = [
                            'pinfl' => ($driver['pinfl']),
                        ];
                    }
                }
            }
            Yii::warning("\n\ndriver_items\n");
            Yii::warning($driver_items);
            $out = $model->calculatePremPrice($driver_items);
        }
        return $out;
    }

    /**
     * @throws BadRequestHttpException
     */
    public function getTechPassData($post): array
    {
        $session_osgo_vehicle = [];
        if ($post) {
            $items = [
                'tech_pass_series' => mb_strtoupper($post['tech_pass_series']),
                'tech_pass_number' => mb_strtoupper($post['tech_pass_number']),
                'vehicle_gov_number' => mb_strtoupper($post['vehicle_gov_number']),
            ];

            $session = Yii::$app->session;
            if (!$session->isActive)
                $session->open();

            $model = new PolicyOsgo();
            if ($session->has('model_osgo_calc')) {
                $session_model = $session->get('model_osgo_calc');
                if (!empty($session_model)) {
                    $attrs = ($session_model);
                    $model->attributes = (array) $attrs;
                }
            }

            $out = null;
            if ($model->checkVehicleDataAuto()) {
                $out = Provider::_getTechPassData($items, $model);
            }
            if (!empty($out) && is_array($out) && empty($out['ERROR'])) {

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();

                $session_osgo_vehicle = [
                    'region_id' => !empty($out['VEHICLE_TERRITORY_ID']) ? $out['VEHICLE_TERRITORY_ID'] : null,
                    'driver_limit_id' => !is_null($post['driver_limit_id']) ? $post['driver_limit_id'] : null,
                    'owner_orgname' => !empty($out['ORGNAME']) ? $out['ORGNAME'] : null,
                    'owner_first_name' => !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null,
                    'owner_last_name' => !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null,
                    'owner_middle_name' => !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null,
                    'owner_pass_issued_by' => !empty($out['PASSPORT_ISSUED_BY']) ? $out['PASSPORT_ISSUED_BY'] : null,
                    'owner_pass_issue_date' => !empty($out['PASSPORT_ISSUE_DATE']) ? date('Y-m-d', strtotime($out['PASSPORT_ISSUE_DATE'])) : null,
                    'owner_fy' => !is_null($out['FY']) ? $out['FY'] : null,
                    'owner_is_pensioner' => !empty($out['ISPENSIONER']) ? $out['ISPENSIONER'] : PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER,
                    'tech_pass_issue_date' => !empty($out['TECH_PASSPORT_ISSUE_DATE']) ? date('Y-m-d', strtotime($out['TECH_PASSPORT_ISSUE_DATE'])) : null,
                    'vehicle_gov_number' => !empty($items['vehicle_gov_number']) ? $items['vehicle_gov_number'] : null,
                    'tech_pass_series' => !empty($items['tech_pass_series']) ? $items['tech_pass_series'] : null,
                    'tech_pass_number' => !empty($items['tech_pass_number']) ? $items['tech_pass_number'] : null,
                    'vehicle_model_name' => !empty($out['MODEL_NAME']) ? $out['MODEL_NAME'] : null,
                    'vehicle_marka_id' => !empty($out['MARKA_ID']) ? $out['MARKA_ID'] : null,
                    'vehicle_model_id' => !empty($out['MODEL_ID']) ? $out['MODEL_ID'] : null,
                    'vehicle_type_id' => !empty($out['VEHICLE_TYPE_ID']) ? $out['VEHICLE_TYPE_ID'] : null,
                    'vehicle_issue_year' => !empty($out['ISSUE_YEAR']) ? $out['ISSUE_YEAR'] : 0,
                    'vehicle_body_number' => !empty($out['BODY_NUMBER']) ? $out['BODY_NUMBER'] : null,
                    'vehicle_engine_number' => !empty($out['ENGINE_NUMBER']) ? $out['ENGINE_NUMBER'] : null,
                ];
                if (!empty($out['BIRTHDAY'])) {
                    $session_osgo_vehicle['owner_birthday'] = $out['BIRTHDAY'];
                } elseif (!empty($out['PINFL'])) {
                    $session_osgo_vehicle['owner_birthday'] = _getBirthdayFromPinfl($out['PINFL']);
                }
                if (!empty($out['PINFL'])) {
                    $session_osgo_vehicle['owner_pinfl'] = $out['PINFL'];
                }
                if (!empty($out['INN'])) {
                    $session_osgo_vehicle['owner_inn'] = $out['INN'];
                }
                if (!empty($out['PASSPORT_SERIES'])) {
                    $session_osgo_vehicle['owner_pass_sery'] = $out['PASSPORT_SERIES'];
                }
                if (!empty($out['PASSPORT_SERIES'])) {
                    $session_osgo_vehicle['owner_pass_sery'] = $out['PASSPORT_SERIES'];
                }
                if (!empty($out['PASSPORT_NUMBER'])) {
                    $session_osgo_vehicle['owner_pass_num'] = $out['PASSPORT_NUMBER'];
                }
                if (!empty($out['REGION_ID'])) {
                    $session_osgo_vehicle['owner_region'] = $out['REGION_ID'];
                }
                if (!empty($out['DISTRICT_ID'])) {
                    $session_osgo_vehicle['owner_district'] = $out['DISTRICT_ID'];
                }
                if (!empty($out['ADDRESS'])) {
                    $session_osgo_vehicle['owner_address'] = $out['ADDRESS'];
                }
                $session['model_osgo_vehicle'] = $session_osgo_vehicle;
            }
        }
        return $session_osgo_vehicle;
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
            if (!$session->isActive)
                $session->open();

            $model = new PolicyOsgo();
            if ($session->has('model_osgo_calc')) {
                $session_model = $session->get('model_osgo_calc');
                if (!empty($session_model)) {
                    $attrs = is_string($session_model) ? json_decode($session_model) : $session_model;
                    $model->attributes = (array) $attrs;
                }
            }

            $out = Provider::_getTechPassData($items, $model);

            if (!empty($out) && is_array($out) && empty($out['ERROR'])) {

                $session = Yii::$app->session;
                if (!$session->isActive)
                    $session->open();

                $session_osgo_vehicle = [
                    'owner_orgname' => !empty($out['ORGNAME']) ? $out['ORGNAME'] : null,
                    'owner_fy' => !is_null($out['FY']) ? $out['FY'] : null,
                    'owner_is_pensioner' => !empty($out['ISPENSIONER']) ? $out['ISPENSIONER'] : PolicyOsgo::DEFAULT_OWNER_IS_PENSIONER,
                    'tech_pass_issue_date' => !empty($out['TECH_PASSPORT_ISSUE_DATE']) ? date('Y-m-d', strtotime($out['TECH_PASSPORT_ISSUE_DATE'])) : null,
                    'vehicle_gov_number' => !empty($items['vehicle_gov_number']) ? $items['vehicle_gov_number'] : null,
                    'tech_pass_series' => !empty($items['tech_pass_series']) ? $items['tech_pass_series'] : null,
                    'tech_pass_number' => !empty($items['tech_pass_number']) ? $items['tech_pass_number'] : null,
                    'vehicle_model_name' => !empty($out['MODEL_NAME']) ? $out['MODEL_NAME'] : null,
                    'vehicle_marka_id' => !empty($out['MARKA_ID']) ? $out['MARKA_ID'] : null,
                    'vehicle_model_id' => !empty($out['MODEL_ID']) ? $out['MODEL_ID'] : null,
                    'vehicle_type_id' => !empty($out['VEHICLE_TYPE_ID']) ? $out['VEHICLE_TYPE_ID'] : null,
                    'vehicle_issue_year' => !empty($out['ISSUE_YEAR']) ? $out['ISSUE_YEAR'] : 0,
                    'vehicle_body_number' => !empty($out['BODY_NUMBER']) ? $out['BODY_NUMBER'] : null,
                    'vehicle_engine_number' => !empty($out['ENGINE_NUMBER']) ? $out['ENGINE_NUMBER'] : null,
                ];
                if (!empty($out['BODY_NUMBER'])) {
                    $session_osgo_vehicle['vehicle_body_number'] = $out['BODY_NUMBER'];
                }
                if (!empty($out['ENGINE_NUMBER'])) {
                    $session_osgo_vehicle['vehicle_engine_number'] = $out['ENGINE_NUMBER'];
                }
                if (!empty($out['BIRTHDAY'])) {
                    $session_osgo_vehicle['owner_birthday'] = $out['BIRTHDAY'];
                } elseif (!empty($out['PINFL'])) {
                    $session_osgo_vehicle['owner_birthday'] = _getBirthdayFromPinfl($out['PINFL']);
                }
                if (!empty($out['PINFL'])) {
                    $session_osgo_vehicle['owner_pinfl'] = $out['PINFL'];
                }
                if (!empty($out['INN'])) {
                    $session_osgo_vehicle['owner_inn'] = $out['INN'];
                }
                if (!empty($out['PASSPORT_SERIES'])) {
                    $session_osgo_vehicle['owner_pass_sery'] = $out['PASSPORT_SERIES'];
                }
                if (!empty($out['PASSPORT_NUMBER'])) {
                    $session_osgo_vehicle['owner_pass_num'] = $out['PASSPORT_NUMBER'];
                }
                if (!empty($out['REGION_ID'])) {
                    $session_osgo_vehicle['owner_region'] = is_numeric($out['REGION_ID']) ? $out['REGION_ID'] : null;
                }
                if (!empty($out['DISTRICT_ID'])) {
                    $session_osgo_vehicle['owner_district'] = is_numeric($out['DISTRICT_ID']) ? $out['DISTRICT_ID'] : null;
                }
                if (!empty($out['FIRST_NAME'])) {
                    $session_osgo_vehicle['owner_first_name'] = $out['FIRST_NAME'];
                }
                if (!empty($out['LAST_NAME'])) {
                    $session_osgo_vehicle['owner_last_name'] = $out['LAST_NAME'];
                }
                if (!empty($out['MIDDLE_NAME'])) {
                    $session_osgo_vehicle['owner_middle_name'] = $out['MIDDLE_NAME'];
                }
                if (!empty($out['PASSPORT_ISSUED_BY'])) {
                    $session_osgo_vehicle['owner_pass_issued_by'] = $out['PASSPORT_ISSUED_BY'];
                }
                if (!empty($out['PASSPORT_ISSUE_DATE'])) {
                    $session_osgo_vehicle['owner_pass_issue_date'] = !empty($out['PASSPORT_ISSUE_DATE']) ? date('Y-m-d', strtotime($out['PASSPORT_ISSUE_DATE'])) : null;
                }
                $session['model_osgo_vehicle'] = $session_osgo_vehicle;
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
            $out = Provider::_getPassBirthdayData($items);

            $session = Yii::$app->session;
            if (!$session->isActive)
                $session->open();

            if (!empty($out) && is_array($out) && empty($out['ERROR']) && !is_null($items['driver_id'])) {

                $session_osgo_drivers = $session->has('model_osgo_drivers') ? $session->get('model_osgo_drivers') : [];
                $session_osgo_drivers[$items['driver_id']] = [
                    'first_name' => !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null,
                    'last_name' => !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null,
                    'middle_name' => !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null,
                    'birthday' => !empty($items['birthday']) ? date('Y-m-d', strtotime($items['birthday'])) : null,
                    'pass_sery' => !empty($items['pass_series']) ? $items['pass_series'] : null,
                    'pass_num' => !empty($items['pass_number']) ? $items['pass_number'] : null,
                ];
                if (!empty($out['PINFL'])) {
                    $session_osgo_drivers[$items['driver_id']]['pinfl'] = $out['PINFL'];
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
                $session_osgo_applicant = [
                    'first_name' => !empty($out['FIRST_NAME']) ? $out['FIRST_NAME'] : null,
                    'last_name' => !empty($out['LAST_NAME']) ? $out['LAST_NAME'] : null,
                    'middle_name' => !empty($out['MIDDLE_NAME']) ? $out['MIDDLE_NAME'] : null,
                    'birthday' => !empty($items['birthday']) ? date('Y-m-d', strtotime($items['birthday'])) : null,
                    'pass_sery' => !empty($items['pass_series']) ? $items['pass_series'] : null,
                    'pass_num' => !empty($items['pass_number']) ? $items['pass_number'] : null,
                ];
                if (!empty($out['PINFL'])) {
                    $session_osgo_applicant['pinfl'] = $out['PINFL'];
                }
                //                if (!empty($out['REGION_ID'])) {
                //                    $session_osgo_applicant
                //                    ['owner_region'] = $out['REGION_ID'];
                //                }
                //                if (!empty($out['DISTRICT_ID'])) {
                //                    $session_osgo_applicant
                //                    ['owner_district'] = $out['DISTRICT_ID'];
                //                }
                $session['session_osgo_applicant'] = $session_osgo_applicant;
            }
            if (!empty($out['ERROR']) && $out['ERROR'] == 503) {
                $out['ERROR'] = 0;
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
                'driver_id' => (!is_null($post['driver_id']) && $post['driver_id'] != '') ? $post['driver_id'] : null,
                'vehicle_gov_number' => (!is_null($post['vehicle_gov_number']) && $post['vehicle_gov_number'] != '') ? $post['vehicle_gov_number'] : null,
            ];
            $out = Provider::getDriverSummaryData($items);
            if (!empty($out['ISPENSIONER']) && ($out['ISPENSIONER']) > 1) {
                $items['govNumber'] = $items['vehicle_gov_number'];
                $discount = Provider::_getProvidedDiscountsDataKSV2($items);
                if (is_array($discount) && empty($discount['ERROR']) && empty($discount['POLICY'])) {
                    $out['ISPENSIONER'] = intval($out['ISPENSIONER']);
                } else {
                    $out['ISPENSIONER'] = 1;
                }
            }
            $session = Yii::$app->session;
            if (!$session->isActive)
                $session->open();

            if (!empty($out) && is_array($out) && empty($out['ERROR']) && !is_null($items['driver_id'])) {

                $session_osgo_drivers = $session->has('model_osgo_drivers') ? $session->get('model_osgo_drivers') : [];

                $session_osgo_drivers[$items['driver_id']] = [
                    'first_name' => !empty($out['FIRST_NAME_LATIN']) ? $out['FIRST_NAME_LATIN'] : null,
                    'last_name' => !empty($out['LAST_NAME_LATIN']) ? $out['LAST_NAME_LATIN'] : null,
                    'middle_name' => !empty($out['MIDDLE_NAME_LATIN']) ? $out['MIDDLE_NAME_LATIN'] : null,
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
                } elseif (!empty($out['PINFL'])) {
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
                } elseif (!empty($out['PINFL'])) {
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
                    $session_osgo_vehicle['owner_region'] = is_numeric($out['OBLAST']) ? $out['OBLAST'] : null;
                }
                if (!empty($out['RAYON'])) {
                    $session_osgo_vehicle['owner_district'] = $out['RAYON'];
                }
                if (!empty($out['ADDRESS'])) {
                    $session_osgo_vehicle['owner_address'] = $out['ADDRESS'];
                }
                if (!empty($out['ISSUED_BY'])) {
                    $session_osgo_vehicle['owner_pass_issued_by'] = $out['ISSUED_BY'];
                }
                if (!empty($out['START_DATE'])) {
                    $session_osgo_vehicle['owner_pass_issue_date'] = date('Y-m-d', strtotime($out['START_DATE']));
                }
                $session['model_osgo_vehicle'] = $session_osgo_vehicle;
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
                if (($_id = (int) $post['depdrop_all_params']['policyosgo-owner_region']) > 0) {
                    if (!empty($out = HandbookFondRegion::_getItemsListByInsParam($_id, false))) {
                        return ['output' => $out, 'selected' => ''];
                    }
                }
            }
            if (!empty($post['depdrop_all_params']['policyosgo-app_region'])) {
                if (($_id = (int) $post['depdrop_all_params']['policyosgo-app_region']) > 0) {
                    if (!empty($out = HandbookFondRegion::_getItemsListByInsParam($_id, false))) {
                        return ['output' => $out, 'selected' => ''];
                    }
                }
            }
        }

        return ['output' => '', 'selected' => ''];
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
        else
            throw new NotFoundHttpException(Yii::t('frontend', 'The requested page does not exist.'));
    }
}
