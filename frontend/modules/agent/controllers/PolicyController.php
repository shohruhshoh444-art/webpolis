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
                'only' => ['osgo','travel','sport','accident','status',],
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

    public function actionAccident()
    {
        $title = Yii::t('menu_items', 'Accident');
        $searchModel = new PolicyAccidentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, PolicyAccident::TYPE_ACCIDENT);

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
            'productType' => 'accident',
        ]);
    }

}