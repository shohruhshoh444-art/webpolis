<?php

namespace frontend\modules\agent\controllers;

use backend\models\post\ContestWinner;
use backend\models\post\PostCategories;
use backend\models\post\Posts;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOrder;
use backend\modules\user\models\UserFiles;
use backend\modules\user\models\UserProduct;
use backend\models\insurance\InsuranceProduct;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use frontend\modules\agent\models\search\PolicyOrderSearch;
use Yii;
use yii\data\ActiveDataProvider;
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
                'only' => ['index','my-prizes'], // ← my-prizes qo'shildi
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
    public function actionFile()
    {
        $userId = Yii::$app->user->id;

        $dataProvider = new ActiveDataProvider([
            'query' => UserFiles::find()->where(['user_id' => $userId]),
            'pagination' => [
                'pageSize' => 10,
            ],
        ]);

        return $this->render('file', [
            'dataProvider' => $dataProvider,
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

    /**
     * ✅ YANGI ACTION: Mening sovrinlarim
     */
    public function actionMyPrizes()
    {
        $userID = Yii::$app->user->id;

        // Agent sovrinlarini olish
//        $wins = ContestWinner::getAgentWins($userID);

        // Agent sovrinlarini olish - WITH createdBy relationship
        $wins = ContestWinner::find()
            ->with(['post', 'post.category', 'createdBy'])  // ← createdBy qo'shildi
            ->where(['user_id' => $userID])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();

        // ✅ YANGI: Barcha konkurslarni olish (public uchun)
        $allContests = ContestWinner::getAllContests();

        // Statistikalar
        $stats = [
            'total_wins' => count($wins),
//            'first_win' => null,
//            'last_win' => null,
//            'active_contests' => 0,
//            'total_contests' => count($allContests),  // ← Yangi stat
//            'active_contests_count' => 0             // ← Yangi stat
        ];

//        if (!empty($wins)) {
//            $stats['first_win'] = min(array_column($wins, 'created_at'));
//            $stats['last_win'] = max(array_column($wins, 'created_at'));
//
//            // Aktiv konkurslar (masalan, oxirgi 30 kundagi)
//            $thirtyDaysAgo = time() - (30 * 24 * 60 * 60);
//            foreach ($wins as $win) {
//                if ($win->created_at >= $thirtyDaysAgo) {
//                    $stats['active_contests']++;
//                }
//            }
//        }
        // ✅ Active contests count
//        foreach ($allContests as $contest) {
//            if ($contest['status'] === 'active') {
//                $stats['active_contests_count']++;
//            }
//        }
        return $this->render('my-prizes', [
            'wins' => $wins,
            'stats' => $stats,
        ]);
    }

    /**
     * ✅ YANGI ACTION: Barcha konkurslar
     */
    public function actionContests()
    {
        try {

            $user = Yii::$app->user->identity;

            $regionId = 0;

            if ($user && $user->district_id) {
                $regionId = HandbookFondRegion::find()
                    ->select('parent_id')
                    ->where(['ins_id' => $user->district_id])
                    ->scalar();

            }

            // Konkurs kategoriyasini olish
            $contestCategory = PostCategories::findOne(['key' => PostCategories::KEY_KONKURS]);

            if (!$contestCategory) {
                throw new \yii\web\NotFoundHttpException('Konkurs kategoriyasi topilmadi');
            }

            // ✅ PAGINATION UCHUN QUERY
            $query = Posts::find()
                ->joinWith([
                    'contestWinners' => function($query) {
                        $query->with(['user', 'createdBy']);
                    },
                    'category',
                    'postRegions'
                ])
                ->where([
                    'category_id' => $contestCategory->id,
                    'posts.status' => Posts::STATUS_ACTIVE
                ])
                ->andWhere(['post_regions.regions' => $regionId])
                ->orderBy(['posts.created_at' => SORT_DESC]);

            // ✅ DATA PROVIDER YARATISH
            $dataProvider = new \yii\data\ActiveDataProvider([
                'query' => $query,
                'pagination' => [
                    'pageSize' => 2, // Har sahifada 12 ta konkurs
                    'pageSizeParam' => false, // pageSize o'zgartirishni o'chirish
                    'forcePageParam' => false, // page parametrini majburiy qilmaslik
                ],
                'sort' => [
                    'defaultOrder' => ['created_at' => SORT_DESC],
                    'attributes' => [
                        'created_at',
                        'title',
                        'published_date',
                        'end_date',
                    ]
                ],
            ]);

            // ✅ CONTESTS ARRAY YARATISH (Pagination bilan)
            $allContests = [];
            foreach ($dataProvider->getModels() as $contest) {
                // ✅ To'g'ridan-to'g'ri database'dan image olish
                $imageUrl = Yii::$app->db->createCommand(
                    'SELECT image FROM posts WHERE id = :id'
                )->bindValue(':id', $contest->id)->queryScalar();

                $contestData = [
                    'id' => $contest->id,
                    'title' => $contest->title,
                    'summary' => $contest->summary,
                    'body' => $contest->body,
                    'image' => $imageUrl ?: null,  // ← BU QATOR QO'SHILADI
                    'created_at' => $contest->created_at,
                    'published_date' => $contest->published_date,
                    'end_date' => $contest->end_date,
                    'winners' => [],
                    'status' => 'active',
                    'status_text' => 'Faol',
                    'winners_count' => 0
                ];

                // Status logic
                if ($contest->isContest()) {
                    if ($contest->isContestComing()) {
                        $contestData['status'] = 'coming';
                        $contestData['status_text'] = 'Tez orada';
                    } elseif ($contest->isContestActive()) {
                        $contestData['status'] = 'active';
                        $contestData['status_text'] = 'Faol';
                    } elseif ($contest->isContestFinished()) {
                        $contestData['status'] = 'finished';
                        $contestData['status_text'] = 'Tugagan';
                    }
                }

                // Winners processing
                if (!empty($contest->contestWinners)) {
                    foreach ($contest->contestWinners as $winner) {
                        $winnerData = [
                            'id' => $winner->user_id,
                            'name' => $winner->user ? $winner->user->first_name . ' ' . $winner->user->last_name : 'N/A',
                            'username' => $winner->user ? $winner->user->username : null,
                            'prize_text' => $winner->prize_text,
                            'created_at' => $winner->created_at,
                            'created_by' => null
                        ];

                        // Created by info
                        if ($winner->createdBy) {
                            $createdByUser = $winner->createdBy;
                            $firstName = strtolower($createdByUser->first_name ?? '');
                            $username = strtolower($createdByUser->username ?? '');

                            if ($firstName === 'administrator' || $username === 'administrator' || $username === 'admin') {
                                $winnerData['created_by'] = 'Administrator';
                            } else {
                                $fullName = trim($createdByUser->first_name . ' ' . $createdByUser->last_name);
                                $winnerData['created_by'] = $fullName ?: $createdByUser->username ?: 'Moderator';
                            }
                        }

                        $contestData['winners'][] = $winnerData;
                    }
                    $contestData['winners_count'] = count($contestData['winners']);
                }

                $allContests[] = $contestData;
            }

            // ✅ STATISTICS (Jami uchun alohida query)
            $contestStats = [
                'total_contests' => \backend\models\post\Posts::find()
                    ->where(['category_id' => $contestCategory->id, 'status' => \backend\models\post\Posts::STATUS_ACTIVE])
                    ->count(),
                'active_contests' => 0,
                'finished_contests' => 0,
                'coming_contests' => 0,
                'total_winners' => 0
            ];

            // Stats calculation
            foreach ($allContests as $contest) {
                switch ($contest['status']) {
                    case 'active':
                        $contestStats['active_contests']++;
                        break;
                    case 'finished':
                        $contestStats['finished_contests']++;
                        break;
                    case 'coming':
                        $contestStats['coming_contests']++;
                        break;
                }
                $contestStats['total_winners'] += $contest['winners_count'];
            }

            return $this->render('contests', [
                'allContests' => $allContests,
                'contestStats' => $contestStats,
                'dataProvider' => $dataProvider, // ✅ DataProvider qo'shildi
            ]);

        } catch (\Exception $e) {
            Yii::error("Contests action error: " . $e->getMessage());

            return $this->render('contests', [
                'allContests' => [],
                'contestStats' => [
                    'total_contests' => 0,
                    'active_contests' => 0,
                    'finished_contests' => 0,
                    'coming_contests' => 0,
                    'total_winners' => 0
                ],
                'dataProvider' => new \yii\data\ArrayDataProvider([
                    'allModels' => [],
                    'pagination' => ['pageSize' => 2],
                ]),
            ]);
        }
    }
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
            'osgo' => 'osgo',  // Bu muhim mapping!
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
            ->andWhere(['IN', 'type', ['osgo', 'osgo_limit']])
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
