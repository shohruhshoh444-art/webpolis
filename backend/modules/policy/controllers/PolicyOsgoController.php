<?php

namespace backend\modules\policy\controllers;

use backend\modules\policy\models\PolicyOrder;
use console\controllers\CheckInsController;
use Yii;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\search\PolicyOsgoSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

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
        $title = Yii::t('policy','Policy Osgo');
        if ($product_type == 'osgor')
        {
            $title = Yii::t('policy','Policy Osgor');
        } else if ($product_type == 'osgop')
        {
            $title = Yii::t('policy','Policy Osgop');
        }
        $searchModel = new PolicyOsgoSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams,$product_type);

        $allColumns = [
            'id' => Yii::t('policy', 'ID'),
            'company_id' => Yii::t('policy', 'Company'),
            'start_date' => Yii::t('policy', 'Start Date'),
            'end_date' => Yii::t('policy', 'End Date'),
            'policy_series' => Yii::t('policy', 'Policy Series'),
            'policy_number' => Yii::t('policy', 'Policy Number'),
            'amount_uzs' => Yii::t('policy', 'Amount Uzs'),
            'region_id' => Yii::t('policy', 'Region'),
            'period_id' => Yii::t('policy', 'Период страхования'),
            'driver_limit_id' => Yii::t('policy', 'Количество водителей'),
            'discount_id' => Yii::t('policy', 'Discount ID'),
            'citizenship_id' => Yii::t('policy', 'Citizenship'),
            'owner_orgname' => Yii::t('policy', 'Owner full name'),
            'owner_first_name' => Yii::t('policy', 'Owner First Name'),
            'owner_last_name' => Yii::t('policy', 'Owner Last Name'),
            'owner_middle_name' => Yii::t('policy', 'Owner Middle Name'),
            'owner_birthday' => Yii::t('policy', 'Owner Birthday'),
            'owner_pinfl' => Yii::t('policy', 'Owner Pinfl'),
            'owner_inn' => Yii::t('policy', 'Owner Inn'),
            'owner_pass_sery' => Yii::t('policy', 'Owner Passport/ID sery'),
            'owner_pass_num' => Yii::t('policy', 'Owner Passport/ID number'),
            'owner_is_applicant' => Yii::t('policy', 'Мурожаат қилувчи ТВ эгаси'),
            'owner_region' => Yii::t('policy', 'Регион регистрации ТС'),
            'owner_district' => Yii::t('policy', 'Район регистрации ТС'),
            'owner_is_driver' => Yii::t('policy', 'Я также являюсь одним из водителей данного транспортного средства'),
            'owner_is_pensioner' => Yii::t('policy', 'Сийлов'),
            'app_first_name' => Yii::t('policy', 'App First Name'),
            'app_last_name' => Yii::t('policy', 'App Last Name'),
            'app_middle_name' => Yii::t('policy', 'App Middle Name'),
            'app_birthday' => Yii::t('policy', 'App Birthday'),
            'app_pinfl' => Yii::t('policy', 'App Pinfl'),
            'app_pass_sery' => Yii::t('policy', 'Applicant passport/ID'),
            'app_pass_num' => Yii::t('policy', 'App Passport/ID Num'),
            'app_phone' => Yii::t('policy', 'Owner Phone'),
            'app_address' => Yii::t('policy', 'App Address'),
            'legal_type' => Yii::t('policy', 'Legal Type'),
            'vehicle_gov_number' => Yii::t('policy', 'Vehicle Gov Number'),
            'tech_pass_series' => Yii::t('policy', 'Tech Pass Series'),
            'tech_pass_number' => Yii::t('policy', 'Tech Pass Number'),
            'vehicle_model_name' => Yii::t('policy', 'Vehicle Model Name'),
            'vehicle_marka_id' => Yii::t('policy', 'Vehicle Marka ID'),
            'vehicle_model_id' => Yii::t('policy', 'Vehicle Model ID'),
            'vehicle_type_id' => Yii::t('policy', 'Вид транспортного средства'),
            'vehicle_issue_year' => Yii::t('policy', 'Vehicle Issue Year'),
            'source' => Yii::t('policy', 'Source'),
            'ins_anketa_id' => Yii::t('policy', 'Anketa ID'),
            'ins_log' => Yii::t('policy', 'Ins Log'),
            'status' => Yii::t('policy', 'Status'),
            'created_by' => Yii::t('policy', 'Created By'),
            'updated_by' => Yii::t('policy', 'Updated By'),
            'created_at' => Yii::t('policy', 'Created At'),
            'updated_at' => Yii::t('policy', 'Updated At'),
            'created_date' => Yii::t('policy', 'Created Date'),
        ];
        $queryParams = Yii::$app->request->queryParams;
        $visibleColumns = isset($queryParams['visibleColumns']) ? $queryParams['visibleColumns'] :
            array_diff(array_keys($allColumns), [
                'region_id', 'period_id', 'driver_limit_id', 'discount_id', 'citizenship_id',
                'owner_orgname', 'owner_first_name', 'owner_last_name', 'owner_middle_name', 'owner_birthday', 'owner_pinfl', 'owner_inn',
                'owner_pass_sery', 'owner_pass_num', 'owner_is_applicant', 'owner_region', 'owner_district', 'owner_is_driver', 'owner_is_pensioner',
                'app_last_name', 'app_middle_name', 'app_birthday', 'app_pinfl', 'app_pass_sery', 'app_pass_num', 'app_address',
                'legal_type', 'updated_at', 'tech_pass_series', 'tech_pass_number', 'vehicle_model_name', 'vehicle_marka_id', 'vehicle_model_id', 'vehicle_type_id', 'vehicle_issue_year', 'app_address',
                'ins_log', 'created_by', 'updated_by', 'updated_at',
                ]);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'allColumns' => $allColumns,
            'visibleColumns' => $visibleColumns,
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
//            $model->sendNewPolicyInfoMessage($message_id);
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

        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            } else {
                dd($model->errors);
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
}
