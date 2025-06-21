<?php

namespace frontend\modules\agent\controllers;

use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOrder;
use backend\modules\user\models\UserProduct;
use backend\models\insurance\InsuranceProduct;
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
        $userID = Yii::$app->user->id;


        // 🔧 DINAMIK: Active insurance products olish
        $activeProducts = InsuranceProduct::find()
            ->where(['status' => InsuranceProduct::STATUS_ACTIVE]) // yoki 1
            ->andWhere(['!=', 'slug', ''])
            ->andWhere(['IS NOT', 'slug', null])
            ->orderBy(['weight' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        // Product slugs array yaratish
        $productSlugs = [];
        $productTitles = [];
        foreach ($activeProducts as $product) {
            $productSlugs[] = $product->slug;
            $productTitles[$product->slug] = $product->title ?: $product->subtitle;
        }

        // Kompaniyalar ro'yxatini olish
        $companies = Company::find()
            ->where(['status' => Company::STATUS_ACTIVE])
            ->orderBy(['name' => SORT_ASC])
            ->all();

        $searchModel = new PolicyOrderSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        // ✅ Default date range qiymatlar
        $startDate = date('01.m.Y'); // Oyning birinchi kuni
        $endDate = date('d.m.Y');    // Bugungi kun

        // ✅ Agar foydalanuvchi davr tanlagan bo'lsa
        if (!empty($searchModel->dateRange)) {
            list($startDate, $endDate) = explode(Yii::t('app', ' dan '), $searchModel->dateRange);
        }



        // Chart uchun query
        $query = PolicyOrder::find()
            ->select(['COUNT(*) AS cnt', 'type'])
            ->andWhere(['payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID])
            ->andWhere(['user_id' => $userID]);

        // ✅ Date filter qo'shish
        $query->andWhere([
            'between', "created_at",
            strtotime($startDate . ' 00:00:00'),
            strtotime($endDate . ' 23:59:59')
        ]);

        $data_chart = $query->groupBy(['type'])
            ->indexBy(['type'])
            ->asArray()
            ->all();

        // Chart data tayyorlash
        $data = [
            'pie_values' => [],
            'bar' => [
                'labels' => [],
                'items' => [],
            ],
        ];

        $data['pie_labels'] = array_keys($data_chart);
        foreach ($data_chart ?? [] as $key => $value) {
            $data['pie_values'][] = $value['cnt'];
        }
        foreach ($data['pie_labels'] ?? [] as $key => $type) {
            $data['pie_labels'][$key] = PolicyOrder::getProductsListAsArray($type,$productTitles);
        }

        // ✅ Agent earnings query - FAQAT O'ZI UCHUN
        $query2 = (new Query())
            ->select([
                "CASE 
            WHEN po.type IN ('osgo', 'osgo_other', 'osgo_limit_city', 'osgo_limit_other') 
            THEN 'osgo_all' 
            ELSE po.type 
        END AS type_group",
                'COUNT(po.id) AS policy_count',
                'SUM(po.total_amount) AS total_sold',
                "SUM(
            CASE 
                WHEN po.user_id IS NULL OR po.agent_percent = 0 
                THEN 0  
                ELSE (po.total_amount * (po.agent_percent/100)) 
            END
        ) AS total_agent_earning"
            ])
            ->from('policy_order po')
            ->where(['po.user_id' => $userID])
            ->andWhere(['po.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID])
            ->andWhere([
                'between', "po.created_at",
                strtotime($startDate . ' 00:00:00'),
                strtotime($endDate . ' 23:59:59')
            ])
            ->groupBy([
                "CASE 
            WHEN po.type IN ('osgo', 'osgo_other', 'osgo_limit_city', 'osgo_limit_other') 
            THEN 'osgo_all' 
            ELSE po.type 
        END"
            ]);

        $data_agent = $query2->all();

        // Product titles qo'shish
        foreach ($data_agent as &$agent) {
            $agent['title'] = $this->getProductTitle($agent['type_group'], $productTitles);
        }

        // 🔧 YANGI: Har bir kampaniya uchun agent ma'lumotlarini hisoblash
        $companyData = [];
        foreach ($companies as $company) {
            $companyData[$company->id] = $this->getAgentDataByCompany($userID, $company->id, $startDate, $endDate);
        }

        $referral_url = User::getReferralUrl($userID);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'data_chart' => $data_chart,
            'data' => $data,
            'data_agent' => $data_agent,
            'referral_url' => $referral_url,
            'companies' => $companies,
            'companyData' => $companyData,  // YANGI: kampaniya ma'lumotlari
            'activeProducts' => $activeProducts,        // YANGI
            'productTitles' => $productTitles,          // YANGI
        ]);
    }


    /**
     * 🔧 YANGI: Product title olish
     */
    private function getProductTitle($productType, $productTitles)
    {
        // OSGO group'ni handle qilish
        if ($productType === 'osgo_all' || in_array($productType, ['osgo', 'osgo_other', 'osgo_limit_city', 'osgo_limit_other'])) {
            return $productTitles['osgo'] ?? 'Avtotransport';
        }

        // Boshqa productlar
        return $productTitles[$productType] ?? ucfirst($productType);
    }

    /**
     * 🔧 YANGI METOD: Agent uchun kampaniya bo'yicha ma'lumotlar
     */
    private function getAgentDataByCompany($userId, $companyId, $startDate, $endDate)
    {
        // O'sha kampaniya orqali sotilgan sug'urtalarni olish
        $query = (new Query())
            ->select([
                "CASE 
                WHEN po.type IN ('osgo', 'osgo_other', 'osgo_limit_city', 'osgo_limit_other') 
                THEN 'osgo_all' 
                ELSE po.type 
            END AS type_group",
                'COUNT(po.id) AS policy_count',
                'SUM(po.total_amount) AS total_sold',
                'SUM(po.total_amount * (po.agent_percent/100)) AS total_agent_earning',
                'AVG(po.agent_percent) AS avg_agent_percent'
            ])
            ->from('policy_order po')
            ->where([
                'po.user_id' => $userId,
                'po.company_id' => $companyId,  // 🔧 Bu kampaniya orqali
                'po.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID
            ])
            ->andWhere([
                'between', "po.created_at",
                strtotime($startDate . ' 00:00:00'),
                strtotime($endDate . ' 23:59:59')
            ])
            ->groupBy([
                "CASE 
                WHEN po.type IN ('osgo', 'osgo_other', 'osgo_limit_city', 'osgo_limit_other') 
                THEN 'osgo_all' 
                ELSE po.type 
            END"
            ]);

        $results = $query->all();

        $data = [];
        foreach ($results as $result) {
            $productType = $result['type_group'];

            // Product type mapping
            if ($productType === 'osgo_all') {
                $productKey = 'osgo';
            } else {
                $productKey = $productType;
            }

            $data[$productKey] = [
                'policy_count' => (int)$result['policy_count'],
                'total_sold' => (float)$result['total_sold'],
                'total_earning' => (float)$result['total_agent_earning'],
                'avg_percent' => round((float)$result['avg_agent_percent'], 1)
            ];
        }

        return $data;
    }

    /**
     * Debug agent commission ma'lumotlari
     * URL: /agent/dashboard/debug
     */
    public function actionDebug()
    {
        $userID = Yii::$app->user->id;

        echo "<style>
        body { font-family: Arial; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .good { color: green; font-weight: bold; }
        .bad { color: red; font-weight: bold; }
        .section { margin: 20px 0; padding: 15px; border: 1px solid #ccc; }
    </style>";

        echo "<h1>🔍 Debug: Agent Commission Data</h1>";
        echo "<p><strong>User ID:</strong> $userID</p>";

        // 1. UserProduct ma'lumotlarini tekshirish
        echo "<div class='section'>";
        echo "<h2>1. UserProduct::getCurrentUserProductsAsArray() natijasi:</h2>";
        $userProducts = \backend\modules\user\models\UserProduct::getCurrentUserProductsAsArray($userID);

        if (empty($userProducts)) {
            echo "<p class='bad'>❌ MUAMMO: UserProduct ma'lumotlari bo'sh!</p>";
            echo "<p>Bu degani agent form'da commission ma'lumotlari saqlanmagan.</p>";
        } else {
            echo "<p class='good'>✅ UserProduct ma'lumotlari mavjud:</p>";
            echo "<pre style='background: #f5f5f5; padding: 10px;'>";
            print_r($userProducts);
            echo "</pre>";
        }
        echo "</div>";

        // 2. Kampaniya bo'yicha test
        echo "<div class='section'>";
        echo "<h2>2. Kampaniya bo'yicha ma'lumotlar:</h2>";

        $companies = Company::find()->where(['status' => Company::STATUS_ACTIVE])->all();

        foreach ($companies as $company) {
            echo "<h3>Kampaniya: {$company->name} (ID: {$company->id})</h3>";

            $companyData = $this->getAgentDataByCompany($userID, $company->id, date('01.m.Y'), date('d.m.Y'));

            if (empty($companyData)) {
                echo "<p class='bad'>❌ Bu kampaniya orqali hech narsa sotilmagan</p>";
            } else {
                echo "<table>";
                echo "<tr><th>Product Type</th><th>Policy Count</th><th>Total Sold</th><th>Total Earning</th><th>Avg %</th></tr>";

                foreach ($companyData as $productType => $data) {
                    echo "<tr>";
                    echo "<td>$productType</td>";
                    echo "<td class='good'>{$data['policy_count']}</td>";
                    echo "<td>" . number_format($data['total_sold']) . "</td>";
                    echo "<td>" . number_format($data['total_earning']) . "</td>";
                    echo "<td class='good'>{$data['avg_percent']}%</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
        }
        echo "</div>";

        echo "<p><a href='/agent/dashboard'>⬅️ Dashboard'ga qaytish</a></p>";
        exit;
    }
}