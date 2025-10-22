<?php

namespace backend\modules\policy\controllers;

use Yii;
use yii\web\Controller;
use backend\modules\policy\models\search\AgentPerformanceSearch;

class AgentPerformanceController extends Controller
{
    public function actionIndex()
    {
        $searchModel = new AgentPerformanceSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }
}
