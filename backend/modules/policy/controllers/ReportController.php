<?php

namespace backend\modules\policy\controllers;

use backend\modules\policy\models\search\AgentEarningsSearch;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use Yii;
use backend\modules\policy\models\PolicyOrder;
use backend\modules\policy\models\search\PolicyOrderSearch;
use yii\db\Query;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * ReportController implements the CRUD actions for PolicyOrder model.
 */
class ReportController extends Controller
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
     * Lists all PolicyOrder models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new PolicyOrderSearch();
        if (!Yii::$app->user->can('accessAdmin')) {
            $userID = Yii::$app->user->id;
            $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $userID);
        } else {
            $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        }

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Finds the PolicyOrder model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return PolicyOrder the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = PolicyOrder::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }


    /**
     * Lists all PolicyOrder models.
     * @return mixed
     */
    public function actionAgent()
    {
        $role = 'agent';
        if (Yii::$app->user->can('accessAdmin')) {
            $role = 'admin';
        }
        Yii::warning($role);

        $searchModel = new AgentEarningsSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $role);

        return $this->render('agent', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function getAgentEarnings($filters = [], $userRole = 'admin', $userId = null) {
        $query = (new Query())
            ->select([
                "(CASE 
                    WHEN user_id IS NULL THEN 0 
                    ELSE user_id 
                END) AS agent_id",
                'po.company_id',
                'po.type',
                'COUNT(po.id) AS policy_count',
                "
                SUM(
                CASE 
                    WHEN po.user_id IS NULL OR po.agent_percent = 0 
                    THEN po.total_amount  
                    ELSE po.total_amount * 100 / po.agent_percent 
                END
            ) AS total_agent_earning"
            ])
            ->from('policy_order po')
            ->orWhere(['and', ['po.user_id' => null], ['po.agent_percent' => 0]]) // Guest user qo'shish
            ->andWhere(['po.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]) // Agentlar bilan ishlash
            ->groupBy(['agent_id', 'po.company_id', 'po.type']);

        // **Filtrlar qo‘shish**
        if (!empty($filters['date_range'])) {
            $query->andWhere(['between', 'po.created_at', $filters['date_range'][0], $filters['date_range'][1]]);
        }
        if (!empty($filters['company_id'])) {
            $query->andWhere(['po.company_id' => $filters['company_id']]);
        }
        if (!empty($filters['type'])) {
            $query->andWhere(['po.type' => $filters['type']]);
        }
        if (!empty($filters['user_id'])) {
            $query->andWhere(['po.user_id' => $filters['user_id']]);
        }

        // **Admin yoki Agent bo‘yicha filter**
        if ($userRole === 'admin') {
            $query->orderBy(['agent_id' => SORT_ASC]);
        } elseif (Yii::$app->user->can('agent')) {
            // Agent o‘zining barcha subagentlarini ko‘radi
            $query->andWhere(['po.user_id' => User::getSubAgentIds($userId)]);
        } elseif (Yii::$app->user->can('agent')) {
            // Agent o‘zining barcha subagentlarini ko‘radi
            $query->andWhere(['po.user_id' => User::getSubAgentIds($userId)]);
        }

        return $query->all();
    }


}
