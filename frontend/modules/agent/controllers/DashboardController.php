<?php

namespace frontend\modules\agent\controllers;

use backend\modules\policy\models\PolicyOrder;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use frontend\modules\agent\models\search\PolicyOrderSearch;
use Yii;
use yii\db\Query;
use yii\filters\AccessControl;
use yii\web\Controller;

class DashboardController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['index',],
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
        $searchModel = new PolicyOrderSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $userID = Yii::$app->user->id;
        $query = PolicyOrder::find()
            ->select(['COUNT(*) AS cnt', 'type'])
            ->andWhere(['payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID])
            ->andWhere(['user_id' => $userID]);

        // **Filtrlar qo‘shish**
        if (!empty($searchModel->dateRange)) {
            list($startDate, $endDate) = explode(Yii::t('app', ' dan '), $searchModel->dateRange);
            $query->andWhere([
                'between', "created_at", strtotime($startDate . ' 00:00:00'), strtotime($endDate . ' 23:59:59')
            ]);
        }
        $data_chart = $query->groupBy(['type'])
            ->indexBy(['type'])
            ->asArray()
            ->all();


        $data = [
            'pie_values' => [],
            'bar' => [
                'labels' => [],
                'items' => [],
            ],
        ];
        $data['pie_labels'] = array_keys($data_chart);
        foreach ($data_chart ?? [] as $key => $value) {
            $data['pie_values'][]= $value['cnt'];
        }
        foreach ($data['pie_labels'] ?? [] as $key => $type) {
            $data['pie_labels'][$key]= PolicyOrder::getProductsListAsArray($type);
        }

        $query2 = (new Query())
            ->select([
                // Agar type osgo turkumidagi bo‘lsa, 'osgo_all' deb nomlaymiz
                "CASE 
                    WHEN po.type IN ('osgo', 'osgo_other', 'osgo_limit_city', 'osgo_limit_other') 
                    THEN 'osgo_all' 
                    ELSE po.type 
                END AS type_group",
                'COUNT(po.id) AS policy_count',
                'SUM(po.total_amount) AS total_sold',
                "
                SUM(
                    CASE 
                        WHEN po.user_id IS NULL OR po.agent_percent_parent = 0 
                        THEN 0  
                        ELSE (po.total_amount * (po.agent_percent_parent/100)) 
                    END
                ) AS total_earning",
                "
                SUM(
                    CASE 
                        WHEN po.user_id IS NULL OR po.agent_percent = 0 
                        THEN 0  
                        ELSE (po.total_amount * (po.agent_percent/100)) 
                    END
                ) AS total_agent_earning"
            ])
            ->from('policy_order po')
            ->where(['po.user_id' => User::getSubAgentIds($userID, true)])
//            ->andWhere(['>', 'po.agent_percent', 0])
            ->andWhere(['po.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]) // Agentlar bilan ishlash
            ->andWhere([
                'between', "po.created_at", strtotime($startDate . ' 00:00:00'), strtotime($endDate . ' 23:59:59')
            ])
            ->groupBy([
                "CASE 
                    WHEN po.type IN ('osgo', 'osgo_other', 'osgo_limit_city', 'osgo_limit_other') 
                    THEN 'osgo_all' 
                    ELSE po.type 
                END"
            ]);


        $data_agent = $query2->all();

        $referral_url = User::getReferralUrl($userID);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'data_chart' => $data_chart,
            'data' => $data,
            'data_agent' => $data_agent,
            'referral_url' => $referral_url,
        ]);
    }
}