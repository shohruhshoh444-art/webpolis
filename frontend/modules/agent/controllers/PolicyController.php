<?php

namespace frontend\modules\agent\controllers;

use backend\modules\policy\models\CheckPolicy;
use backend\modules\policy\models\PolicyAccident;
use frontend\modules\agent\models\search\PolicyAccidentSearch;
use frontend\modules\agent\models\search\PolicyTravelSearch;
use Yii;
use frontend\modules\agent\models\search\PolicyOsgoSearch;
use yii\filters\AccessControl;
use yii\web\Controller;

class PolicyController extends Controller
{

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['osgo','travel','sport','accident','document','eco','tezkor','uztravel','personal','status','gas','minikasko',],
                'rules' => [
                    [
//                        'actions' => ['osgo'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
        ];
    }

    public $layout = '@frontend/themes/v1/layouts/main-agent';
    public function actionIndex()
    {
        return $this->redirect('/agent/dashboard');
    }

    public function actionOsgo(): string
    {
        $title = Yii::t('menu_items', 'OSAGO');
        $productType = Yii::$app->request->get('product_type') ?? 'osgo';
        if (!empty($productType)) {
            if ($productType == 'osgor') {
                $title = Yii::t('menu_items', 'Osgor');
            } elseif ($productType == 'osgop') {
                $title = Yii::t('menu_items', 'Osgop');
            }
        }

        $downloadPdf = Yii::$app->request->get('download_pdf');
        $searchModel = new PolicyOsgoSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $productType);

        if ($downloadPdf) {
            $models = $dataProvider->getModels();
            $content = $this->renderPartial('policy_pdf', [
                'models' => $models,
                'title' => $title,
                'productType' => $productType,
            ]);

            $pdf = new \Mpdf\Mpdf();
            $pdf->WriteHTML($content);
            return $pdf->Output('Policy_' . date('Y-m-d_H-i-s') . '.pdf', \Mpdf\Output\Destination::INLINE);
        }

        return $this->render('osgo', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'title' => $title,
            'productType' => $productType,
        ]);
    }



    public function actionStatus()
    {
        $h = Yii::$app->request->get('h');

        if ($h !== null) {

            $id_model = _model_decrypt($h);

            if (!empty($id_model['id']) && !empty($id_model['formName'])) {

                $response = CheckPolicy::_checkPayment($h);

                $modelClassName = 'backend\modules\policy\models\\' . $id_model['formName'];
                $model = $modelClassName::findOne($id_model['id']);

                if (!empty($model) && !empty($model->policyOrder)) {

                    if ($model->policyOrder->payment_status != \common\library\payment\models\PaymentTransaction::STATUS_PAYMENT_PAID
                        && !empty($model->ins_anketa_id)
                        && strtotime($model->start_date) >= strtotime(date('Y-m-d'))
                    ) {
                        return $this->redirect(['/payment/payment/index', 'h' => $h]);
                    }

                    return $this->render('status', [
                        'model' => $model,
                        'h' => $h,
                        'response' => $response,
                    ]);
                }
            }

            Yii::$app->session->addFlash('error', Yii::t('policy', 'Order not found'));
            return $this->goBack();
        }

        Yii::$app->session->addFlash('error', Yii::t('policy', 'Order not found'));
        return $this->goBack();
    }

    public function actionTravel()
    {
        $searchModel = new PolicyTravelSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        if (Yii::$app->request->get('download_pdf')) {
            $models = $dataProvider->getModels();
            $content = $this->renderPartial('policy_travel_pdf', [
                'models' => $models,
                'title' => Yii::t('menu_items', 'Travel Policies'),
            ]);

            $pdf = new \Mpdf\Mpdf();
            $pdf->WriteHTML($content);
            return $pdf->Output('Travel_Policies_' . date('Y-m-d_H-i-s') . '.pdf', \Mpdf\Output\Destination::INLINE);
        }

        return $this->render('travel', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionSport()
    {
        $title = Yii::t('menu_items', 'SPORT');
        $searchModel = new PolicyAccidentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, PolicyAccident::TYPE_SPORT);

        if (Yii::$app->request->get('download_pdf')) {
            $models = $dataProvider->getModels();
            $content = $this->renderPartial('policy_accident_pdf', [
                'models' => $models,
                'title' => $title,
                'productType' => 'sport',
            ]);

            $pdf = new \Mpdf\Mpdf();
            $pdf->WriteHTML($content);
            return $pdf->Output('Sport_Policies_' . date('Y-m-d_H-i-s') . '.pdf', \Mpdf\Output\Destination::INLINE);
        }

        return $this->render('accident', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'title' => $title,
            'productType' => 'sport',
        ]);
    }

    public function actionAccident($type = null)
    {
        $title = Yii::t('menu_items', 'Accident');
        $searchModel = new PolicyAccidentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $type);

        if (Yii::$app->request->get('download_pdf')) {
            $models = $dataProvider->getModels();
            $content = $this->renderPartial('policy_accident_pdf', [
                'models' => $models,
                'title' => $title,
                'productType' => 'accident',
            ]);

            $pdf = new \Mpdf\Mpdf();
            $pdf->WriteHTML($content);
            return $pdf->Output('Accident_Policies_' . date('Y-m-d_H-i-s') . '.pdf', \Mpdf\Output\Destination::INLINE);
        }

        return $this->render('accident', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'title' => $title,
            'productType' => 'accident',
        ]);
    }

    public function actionDocument()
    {
        $title = Yii::t('menu_items', 'Document');
        $searchModel = new PolicyAccidentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, PolicyAccident::TYPE_DOCUMENT);

        if (Yii::$app->request->get('download_pdf')) {
            $models = $dataProvider->getModels();
            $content = $this->renderPartial('policy_accident_pdf', [
                'models' => $models,
                'title' => $title,
                'productType' => 'accident',
            ]);

            $pdf = new \Mpdf\Mpdf();
            $pdf->WriteHTML($content);
            return $pdf->Output('Document_Policies_' . date('Y-m-d_H-i-s') . '.pdf', \Mpdf\Output\Destination::INLINE);
        }

        return $this->render('accident', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'title' => $title,
            'productType' => 'document',
        ]);
    }

    public function actionEco()
    {
        $title = Yii::t('menu_items', 'Eco');
        $searchModel = new PolicyAccidentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, PolicyAccident::TYPE_ECO);

        if (Yii::$app->request->get('download_pdf')) {
            $models = $dataProvider->getModels();
            $content = $this->renderPartial('policy_accident_pdf', [
                'models' => $models,
                'title' => $title,
                'productType' => 'eco',
            ]);

            $pdf = new \Mpdf\Mpdf();
            $pdf->WriteHTML($content);
            return $pdf->Output('Eco_Policies_' . date('Y-m-d_H-i-s') . '.pdf', \Mpdf\Output\Destination::INLINE);
        }

        return $this->render('accident', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'title' => $title,
            'productType' => 'eco',
        ]);
    }

    public function actionTezkor()
    {
        $title = Yii::t('menu_items', 'Tezkor');
        $searchModel = new PolicyAccidentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, PolicyAccident::TYPE_TEZKOR);

        if (Yii::$app->request->get('download_pdf')) {
            $models = $dataProvider->getModels();
            $content = $this->renderPartial('policy_accident_pdf', [
                'models' => $models,
                'title' => $title,
                'productType' => 'tezkor',
            ]);

            $pdf = new \Mpdf\Mpdf();
            $pdf->WriteHTML($content);
            return $pdf->Output('Tezkor_Policies_' . date('Y-m-d_H-i-s') . '.pdf', \Mpdf\Output\Destination::INLINE);
        }

        return $this->render('accident', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'title' => $title,
            'productType' => 'tezkor',
        ]);
    }

    public function actionUztravel()
    {
        $title = Yii::t('menu_items', 'Uztravel');
        $searchModel = new PolicyAccidentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, PolicyAccident::TYPE_UZTRAVEL);

        if (Yii::$app->request->get('download_pdf')) {
            $models = $dataProvider->getModels();
            $content = $this->renderPartial('policy_accident_pdf', [
                'models' => $models,
                'title' => $title,
                'productType' => 'uztravel',
            ]);

            $pdf = new \Mpdf\Mpdf();
            $pdf->WriteHTML($content);
            return $pdf->Output('Uztravel_Policies_' . date('Y-m-d_H-i-s') . '.pdf', \Mpdf\Output\Destination::INLINE);
        }

        return $this->render('accident', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'title' => $title,
            'productType' => 'uztravel',
        ]);
    }

    public function actionPersonal()
    {
        $title = Yii::t('menu_items', 'Personal');
        $searchModel = new PolicyAccidentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, PolicyAccident::TYPE_PERSONAL);

        if (Yii::$app->request->get('download_pdf')) {
            $models = $dataProvider->getModels();
            $content = $this->renderPartial('policy_accident_pdf', [
                'models' => $models,
                'title' => $title,
                'productType' => 'personal',
            ]);

            $pdf = new \Mpdf\Mpdf();
            $pdf->WriteHTML($content);
            return $pdf->Output('Personal_Policies_' . date('Y-m-d_H-i-s') . '.pdf', \Mpdf\Output\Destination::INLINE);
        }

        return $this->render('accident', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'title' => $title,
            'productType' => 'personal',
        ]);
    }

    public function actionGas()
    {
        $title = Yii::t('menu_items', 'GAS');
        $searchModel = new \frontend\modules\agent\models\search\PolicyOsgoSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, \backend\modules\policy\models\PolicyOsgo::PRODUCT_TYPE_GAZ);

        if (Yii::$app->request->get('download_pdf')) {
            $models = $dataProvider->getModels();
            $content = $this->renderPartial('policy_pdf', [
                'models' => $models,
                'title' => $title,
                'productType' => 'gas',
            ]);

            $pdf = new \Mpdf\Mpdf();
            $pdf->WriteHTML($content);
            return $pdf->Output('Gas_Policies_' . date('Y-m-d_H-i-s') . '.pdf', \Mpdf\Output\Destination::INLINE);
        }

        return $this->render('osgo', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'title' => $title,
            'productType' => 'gas',
        ]);
    }

    public function actionMinikasko()
    {
        $title = Yii::t('menu_items', 'Minikasko');
        $searchModel = new \frontend\modules\agent\models\search\PolicyOsgoSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, \backend\modules\policy\models\PolicyOsgo::PRODUCT_MINIKASKO);

        if (Yii::$app->request->get('download_pdf')) {
            $models = $dataProvider->getModels();
            $content = $this->renderPartial('policy_pdf', [
                'models' => $models,
                'title' => $title,
                'productType' => 'minikasko',
            ]);

            $pdf = new \Mpdf\Mpdf();
            $pdf->WriteHTML($content);
            return $pdf->Output('Minikasko_Policies_' . date('Y-m-d_H-i-s') . '.pdf', \Mpdf\Output\Destination::INLINE);
        }

        return $this->render('osgo', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'title' => $title,
            'productType' => 'minikasko',
        ]);
    }

}