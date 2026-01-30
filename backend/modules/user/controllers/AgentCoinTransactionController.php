<?php

namespace backend\modules\user\controllers;

use Yii;
use backend\modules\user\models\AgentCoinTransactionSearch;
use yii\web\Controller;
use yii\filters\VerbFilter;

/**
 * AgentCoinTransactionController implements the CRUD actions for AgentCoinTransaction model.
 */
class AgentCoinTransactionController extends Controller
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
     * Lists all AgentCoinTransaction models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new AgentCoinTransactionSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }
}
