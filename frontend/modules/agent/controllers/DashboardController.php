<?php

namespace frontend\modules\agent\controllers;

use backend\models\post\ContestWinner;
use backend\models\post\PostCategories;
use backend\models\post\Posts;
use backend\models\rent\Rent;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOrder;
use backend\modules\user\models\UserFiles;
use backend\modules\user\models\UserProduct;
use backend\models\insurance\InsuranceProduct;
use backend\modules\user\models\AgentBalanceTransaction;
use backend\services\ProductAnalyticsService;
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
                'only' => ['index'],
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
    public function actionProfile()
    {
        return $this->render('profile');
    }
    public function actionIndex()
    {
        $userID = Yii::$app->user->id;

        $role_name = User::getRoleName();

        if (empty($role_name) || $role_name === 'guest') {
            return $this->redirect(['/agent/dashboard/profile']);
        }


        if (empty($role_name) || $role_name === 'crm_agent') {
            return $this->redirect('/agent/crm-job');
        }

        // 🔧 CHART QISMI: Date range handling
        $range = Yii::$app->request->get('range');
        $granularity = Yii::$app->request->get('granularity', 'day'); // day|week|month

        $from = $to = null;
        $range_val = '';
        if ($range) {
            [$d1, $d2] = explode(' dan ', $range);
            $from = strtotime($d1);
            $to = strtotime($d2) + 86399;
            $range_val = $range;
        } else {
            $to = time();
            $from = strtotime(date('Y-m-01'));
            $range_val = date('d.m.Y', $from) . ' dan ' . date('d.m.Y', $to);
        }

        // 🔧 AGENT CHART QISMI: ProductAnalyticsService dan foydalanish
        $svc = new \backend\services\ProductAnalyticsService();

        /* 1. Line chart - Agent ning vaqt bo'yicha sotuvlari */
        switch ($granularity) {
            case 'day':
                $raw = $svc->getSalesCountByDayAndCompany($from, $to);
                break;
            case 'week':
                $raw = $svc->getSalesCountByWeekAndCompany($from, $to);
                break;
            default:
                $raw = $svc->getSalesCountByMonthAndCompany($from, $to);
        }
        $lineChartData = $svc->preparePeriodAndCompanyChartData($raw, $granularity);

        /* 2. Bar chart - Agent ning mahsulot turlari bo'yicha sotuvlari */
        $salesByType = $svc->getSalesByPeriod($from, $to);
        $barChartData = $svc->prepareBarChartFromSalesData($salesByType);

        /* 3. Pie chart - Agent ning kompaniyalar bo'yicha sotuvlari */
        $companyPct = $svc->getSalesPercentageByCompany($from, $to);
        $pieChartData = $svc->preparePieChartByCompanyPercent($companyPct);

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

        // Agent ma'lumotlari uchun query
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
                'between',
                "po.created_at",
                strtotime($startDate . ' 00:00:00'),
                strtotime($endDate . ' 23:59:59')
            ])
            ->groupBy(['po.type']);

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

        $role_name = User::getRoleName();
        if (!empty($role_name)) {
            $balanceStart = strtotime($startDate . ' 00:00:00');
            $balanceEnd = strtotime($endDate . ' 23:59:59');
            $totalEarnings = User::getTotalEarnings($userID, $balanceStart, $balanceEnd);
            $totalSpending = User::getTotalSpending($userID, $balanceStart, $balanceEnd);
            $availableBalance = intval($totalEarnings - $totalSpending);


            // $availableBalance = AgentBalanceTransaction::getUserCurrentBalance($userID);

            return $this->render('index', [
                'searchModel' => $searchModel,
                'dataProvider' => $dataProvider,
                'data_agent' => $data_agent,
                'referral_url' => $referral_url,
                'companies' => $companies,
                'companyData' => $companyData,  // YANGI: kampaniya ma'lumotlari
                'activeProducts' => $activeProducts,        // YANGI
                'productTitles' => $productTitles,          // YANGI
                // 🔧 CHART QISMI: Chart va stats ma'lumotlari
                'range' => $range_val,
                'granularity' => $granularity,
                'charts' => [
                    'line' => $lineChartData,
                    'bar' => $barChartData,
                    'pie' => $pieChartData,
                ],
                'role_name' => $role_name,
                'totalSpending' => $totalSpending ?? 0,
                'availableBalance' => $availableBalance ?? 0,
            ]);
        } else {
            return $this->render('index_1', [
                'role_name' => $role_name,
            ]);
        }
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


    public function actionRent()
    {
        $userId = Yii::$app->user->id;

        $rents = Rent::find()
            ->where(['to_user_id' => $userId])
            ->all();

        return $this->render('rent', [
            'rents' => $rents,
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
        ];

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
                    'contestWinners' => function ($query) {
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
                    'pageSize' => 12, // Har sahifada 12 ta konkurs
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
                    'status_text' => Yii::t('frontend', 'Faol'),
                    'winners_count' => 0
                ];

                // Status logic
                if ($contest->isContest()) {
                    if ($contest->isContestComing()) {
                        $contestData['status'] = 'coming';
                        $contestData['status_text'] = Yii::t('frontend', 'Tez orada');
                    } elseif ($contest->isContestActive()) {
                        $contestData['status'] = 'active';
                        $contestData['status_text'] = Yii::t('frontend', 'Faol');
                    } elseif ($contest->isContestFinished()) {
                        $contestData['status'] = 'finished';
                        $contestData['status_text'] = Yii::t('frontend', 'Tugagan');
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

            // ✅ STATISTICS (Jami uchun alohida query regiyon uchun ajratildi join orqali)
            $contestStats = [
                'total_contests' => Posts::find()
                    ->joinWith('postRegions')
                    ->where([
                        'category_id' => $contestCategory->id,
                        'posts.status' => Posts::STATUS_ACTIVE
                    ])
                    ->andWhere(['post_regions.regions' => $regionId])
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
                    'pagination' => ['pageSize' => 12],
                ]),
            ]);
        }
    }

    public function actionContestDetail($id)
    {
        try {
            $contestCategory = PostCategories::findOne(['key' => PostCategories::KEY_KONKURS]);

            if (!$contestCategory) {
                throw new \yii\web\NotFoundHttpException('Konkurs kategoriyasi topilmadi');
            }
            /** @var Posts $contest */
            $contest = Posts::find()
                ->with([
                    'contestWinners' => function ($query) {
                        $query->with(['user', 'createdBy'])->orderBy(['weight' => SORT_ASC]); // O'rin bo'yicha tartiblash
                    },
                    'postFiles' => function ($query) {
                        $query->orderBy(['position' => SORT_ASC]); // Pozitsiya bo'yicha tartiblash
                    }
                ])->where([
                    'id' => $id,
                    'category_id' => $contestCategory->id,
                    'status' => Posts::STATUS_ACTIVE
                ])->one();

            if (!$contest) {
                throw new \yii\web\NotFoundHttpException("Konkurs topilmadi (ID: $id)");
            }

            // Qolgan kodlar o'zgarishsiz...
            $contestData = [
                'id' => $contest->id,
                'title' => $contest->title,
                'summary' => $contest->summary,
                'body' => $contest->body,
                'main_image' => $contest->image, // ✅ Asosiy rasm alohida
                //                'image' => $contest->image,
                'created_at' => $contest->created_at,
                'published_date' => $contest->published_date,
                'end_date' => $contest->end_date,
                'winners' => [],
                'winners_count' => 0,
                'post_files' => [], // ✅ PostFiles rasmlar alohida
                'winner_images' => []
            ];

            // ✅ POST FILES ni pozitsiya bo'yicha indexlash
            $postFilesByPosition = [];
            if (!empty($contest->postFiles)) {
                foreach ($contest->postFiles as $file) {
                    $postFilesByPosition[$file->position] = $file;
                }
            }


            // ✅ PostFiles rasmlarni alohida array'ga saqlash
            $postFiles = [];
            if (!empty($contest->postFiles)) {
                foreach ($contest->postFiles as $file) {
                    $postFiles[] = [
                        'path' => $file->path,
                        'name' => $file->name,
                        'position' => $file->position
                    ];
                }
            }

            // ✅ G'oliblarni qayta ishlash va rasmlar bilan bog'lash
            $winnerImages = [];
            if (!empty($contest->contestWinners)) {
                foreach ($contest->contestWinners as $winner) {
                    $position = $winner->weight ?: 0; // G'olib o'rni (1, 2, 3, ...)
                    $filePosition = $position; // File pozitsiyasi (0, 1, 2, ...) chunki position 0 dan boshlanadi

                    $winnerData = [
                        'id' => $winner->user_id,
                        'name' => $winner->user ? $winner->user->first_name . ' ' . $winner->user->last_name : 'N/A',
                        'username' => $winner->user ? $winner->user->username : null,
                        'prize_text' => $winner->prize_text,
                        'created_at' => $winner->created_at,
                        'created_by' => null,
                        'position' => $position, // 1, 2, 3, ...
                        'prize_image' => null,
                        'prize_image_name' => null
                    ];

                    // ✅ Winner position ga mos rasm topish
                    if (isset($postFilesByPosition[$filePosition])) {
                        $prizeFile = $postFilesByPosition[$filePosition];
                        $winnerData['prize_image'] = $prizeFile->path;
                        $winnerData['prize_image_name'] = $prizeFile->name;

                        // Winner rasmini alohida ro'yxatga qo'shish
                        $winnerImages[] = [
                            'path' => $prizeFile->path,
                            'name' => $prizeFile->name,
                            'winner_name' => $winnerData['name'],
                            'position' => $position,
                            'file_position' => $filePosition,
                            'is_winner_image' => true
                        ];
                    }

                    $contestData['winners'][] = $winnerData;
                }
                $contestData['winners_count'] = count($contestData['winners']);
            }

            $contestData['post_files'] = $postFiles; // ✅ PostFiles alohida
            $contestData['winner_images'] = $winnerImages;

            // Status aniqlash
            if ($contest->isContest()) {
                if ($contest->isContestComing()) {
                    $contestData['status'] = 'coming';
                    $contestData['status_text'] = Yii::t('frontend', 'Tez orada');
                } elseif ($contest->isContestActive()) {
                    $contestData['status'] = 'active';
                    $contestData['status_text'] = Yii::t('frontend', 'Faol');
                } elseif ($contest->isContestFinished()) {
                    $contestData['status'] = 'finished';
                    $contestData['status_text'] = Yii::t('frontend', 'Tugagan');
                }
            }

            return $this->render('contest-detail', [
                'contest' => $contestData,
            ]);
        } catch (\Exception $e) {
            Yii::error("Contest detail error: " . $e->getMessage());
            throw new \yii\web\NotFoundHttpException('Konkurs topilmadi: ' . $e->getMessage());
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
                'between',
                "po.created_at",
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
}
