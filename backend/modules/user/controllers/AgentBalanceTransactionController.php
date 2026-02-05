<?php

namespace backend\modules\user\controllers;

use Yii;
use backend\modules\user\models\AgentBalanceTransactionSearch;
use yii\web\Controller;
use yii\filters\VerbFilter;

/**
 * AgentBalanceTransactionController implements the CRUD actions for AgentBalanceTransaction model.
 */
class AgentBalanceTransactionController extends Controller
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
     * Lists all AgentBalanceTransaction models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new AgentBalanceTransactionSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }
}
