<?php

namespace backend\modules\policy\controllers;

use Yii;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\CompanySearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * CompanyController implements the CRUD actions for Company model.
 */
class CompanyController extends Controller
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
     * Lists all Company models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new CompanySearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }
    public function actionToggleStatus()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $id = Yii::$app->request->post('id');
        $status = Yii::$app->request->post('status');

        if (!$id || !isset($status)) {
            return [
                'success' => false,
                'message' => 'Invalid parameters'
            ];
        }

        try {
            $company = $this->findModel($id);
            $company->status = $status ? Company::STATUS_ACTIVE : Company::STATUS_INACTIVE;

            if ($company->save()) {
                return [
                    'success' => true,
                    'message' => 'Company status updated successfully',
                    'status' => $company->status,
                    'statusName' => $company->getStatusName()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to update company status',
                    'errors' => $company->errors
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }


    /**
     * Displays a single Company model.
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
     * Creates a new Company model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new Company();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Company model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }


    /**
     * OSGO Config sozlamalari
     *
     * @param integer $id Company ID
     * @return mixed
     * @throws NotFoundHttpException
     */
    public function actionOsgoConfig($id)
    {
        $model = $this->findModel($id);

        if (Yii::$app->request->isPost) {
            $postData = Yii::$app->request->post('OsgoConfig', []);

            if ($model->saveOsgoConfigFromPost($postData)) {
                Yii::$app->session->setFlash('success', Yii::t('policy', 'OSGO konfiguratsiyasi muvaffaqiyatli saqlandi.'));
                return $this->redirect(['osgo-config', 'id' => $model->id]);
            } else {
                Yii::$app->session->setFlash('error', Yii::t('policy', 'Xatolik yuz berdi.'));
            }
        }

        return $this->render('osgo-config', [
            'model' => $model,
            'territories' => Company::getTerritoryNames(),
            'config' => $model->getOsgoConfigArray(),
        ]);
    }

    /**
     * Deletes an existing Company model.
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
     * Finds the Company model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Company the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Company::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('policy', 'The requested page does not exist.'));
    }
}
