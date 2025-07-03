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
            $productTitles[$product->slug] = $product->subtitle ?: $product->title;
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
//        $query2 = (new Query())
//            ->select([
//                "CASE
//            WHEN po.type IN ('osgo', 'osgo_other', 'osgo_limit_city', 'osgo_limit_other')
//            THEN 'osgo_all'
//            ELSE po.type
//        END AS type_group",
//                'COUNT(po.id) AS policy_count',
//                'SUM(po.total_amount) AS total_sold',
//                "SUM(
//            CASE
//                WHEN po.user_id IS NULL OR po.agent_percent = 0
//                THEN 0
//                ELSE (po.total_amount * (po.agent_percent/100))
//            END
//        ) AS total_agent_earning"
//            ])
        $query2 = (new Query())
            ->select([
                "po.type AS type_group",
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
            ->groupBy(['po.type']);
//            ->groupBy([
//                "CASE
//            WHEN po.type IN ('osgo', 'osgo_other', 'osgo_limit_city', 'osgo_limit_other')
//            THEN 'osgo_all'
//            ELSE po.type
//        END"
//            ]);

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
//    private function getProductTitle($productType, $productTitles)
//    {
//        // OSGO group'ni handle qilish
//        if ($productType === 'osgo_all' || in_array($productType, ['osgo', 'osgo_other', 'osgo_limit_city', 'osgo_limit_other'])) {
//            return $productTitles['osgo'] ?? 'Avtotransport';
//        }
//
//        // Boshqa productlar
//        return $productTitles[$productType] ?? ucfirst($productType);
//    }

    private function getProductTitle($productType, $productTitles)
    {
        // Insurance product title'dan olish
        if (isset($productTitles[$productType])) {
            return $productTitles[$productType];
        }
        // 2. PolicyOrder type'ini InsuranceProduct slug'iga mapping qilish
//        $typeToSlugMapping = [
//            'osgo' => 'osgo_vts',  // osgo -> osgo_vts ga mapping
//            // Boshqa mapping'lar kerak bo'lsa qo'shing
//        ];
        // Type mapping: PolicyOrder type -> InsuranceProduct slug
        $typeMapping = [
            'osgo' => 'osgo_vts',  // Bu muhim mapping!
        ];
//        $mappedType = $typeToSlugMapping[$productType] ?? $productType;
        $mappedType = $typeMapping[$productType] ?? $productType;

//        if (isset($productTitles[$mappedType])) {
//            return $productTitles[$mappedType];
//        }
        // InsuranceProduct jadvalidagi title/subtitle dan olish
        if (isset($productTitles[$mappedType])) {
            return $productTitles[$mappedType];
        }

//        // PolicyOrder mapping'dan olish (xavfsiz)
//        $typeMapping = [
//            'osgo' => 'OSAGO (Toshkent)',
//            'osgo_vts' => 'OSAGO VTS',
//            'osgo_other' => 'OSAGO (Boshqa viloyatlar)',
//            'osgo_limit_city' => 'OSAGO Cheklangan (Toshkent)',
//            'osgo_limit_other' => 'OSAGO Cheklangan (Boshqa)',
//            'travel' => 'Sayohat',
//            'accident' => 'Baxtsiz hodisa',
//            'sport' => 'Sport',
//            'document' => 'Hujjat',
//        ];

//        return $typeMapping[$productType] ?? ucfirst($productType);

        // 3. Fallback
        return ucfirst($productType);
    }

    /**
     * 🔧 YANGI METOD: Agent uchun kampaniya bo'yicha ma'lumotlar
     */
    private function getAgentDataByCompany($userId, $companyId, $startDate, $endDate)
    {
        // O'sha kampaniya orqali sotilgan sug'urtalarni olish
        $query = (new Query())
//            ->select([
//                "CASE
//                WHEN po.type IN ('osgo', 'osgo_other', 'osgo_limit_city', 'osgo_limit_other')
//                THEN 'osgo_all'
//                ELSE po.type
//            END AS type_group",
//                'COUNT(po.id) AS policy_count',
//                'SUM(po.total_amount) AS total_sold',
//                'SUM(po.total_amount * (po.agent_percent/100)) AS total_agent_earning',
//                'AVG(po.agent_percent) AS avg_agent_percent'
//            ])
            ->select([
                "po.type AS type_group",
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
            ])->groupBy(['po.type']);
//            ->groupBy([
//                "CASE
//                WHEN po.type IN ('osgo', 'osgo_other', 'osgo_limit_city', 'osgo_limit_other')
//                THEN 'osgo_all'
//                ELSE po.type
//            END"
//            ]);

        $results = $query->all();

        $data = [];
        foreach ($results as $result) {
            $productType = $result['type_group'];

//            // Product type mapping
//            if ($productType === 'osgo_all') {
//                $productKey = 'osgo';
//            } else {
//                $productKey = $productType;
//            }
            $productKey = $productType;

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

        // Debug'ga qo'shing
        echo "<h3>OSGO Type'lar bo'yicha Agent %:</h3>";
        $osgoData = PolicyOrder::find()
            ->where(['user_id' => $userID])
            ->andWhere(['IN', 'type', ['osgo_vts', 'osgo_other', 'osgo_limit_city', 'osgo_limit_other']])
            ->all();

        echo "<table border='1'>";
        echo "<tr><th>Type</th><th>Company</th><th>Total</th><th>Agent%</th></tr>";
        foreach ($osgoData as $order) {
            echo "<tr>";
            echo "<td>{$order->type}</td>";
            echo "<td>{$order->company_id}</td>";
            echo "<td>" . number_format($order->total_amount) . "</td>";
            echo "<td>{$order->agent_percent}%</td>";
            echo "</tr>";
        }
        echo "</table>";
        echo "<p><a href='/agent/dashboard'>⬅️ Dashboard'ga qaytish</a></p>";


        exit;
    }
}