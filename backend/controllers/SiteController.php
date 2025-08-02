<?php

namespace backend\controllers;

use backend\models\comment\Comments;
use backend\models\comment\CommentsSearch;
use backend\models\review\Contact;
use backend\models\review\ContactSearch;
use backend\models\review\Subscribe;
use backend\models\review\SubscribeSearch;
use backend\modules\policy\models\PolicyOrder;
use backend\services\ProductAnalyticsService;
use common\library\payment\models\PaymentTransaction;
use common\models\Settings;
use Yii;
use yii\web\Controller;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use common\models\LoginForm;
use common\models\User;

/**
 * Site controller
 */
class SiteController extends Controller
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
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    public function actionLoginAs($id)
    {
        $user = User::findOne($id);
        $referrer = Yii::$app->request->referrer;

        if (!$user) {
            Yii::$app->session->addFlash('error', 'User not found');
            return $this->redirect($referrer ?: Yii::$app->homeUrl);
        }

        if ($user->id === 1 || $user->id === 2) {
            Yii::$app->session->addFlash('error', 'Access denied');

            return $this->redirect($referrer ?: Yii::$app->homeUrl);
        }

        if (Yii::$app->user->can('administrator') || Yii::$app->user->can('accessAdmin')) {
            Yii::$app->user->login($user);
            Yii::$app->session->addFlash('success', "Successfully logged in as " . $user->first_name);

            return $this->redirect($referrer ?: Yii::$app->homeUrl);
        }

        Yii::$app->session->addFlash('error', "You have no access to login as another user");
        return $this->redirect($referrer ?: Yii::$app->homeUrl);
    }
    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex()
    {
        $range = Yii::$app->request->get('range');
        $from = null;
        $to = null;
        $range_val = '';

        if ($range) {
            $dates = explode(' - ', $range);
            if (count($dates) == 2) {
                $from = strtotime($dates[0]);
                $to = strtotime($dates[1]) + 86399; // end of day
                $range_val = $range;
            }
        } else {
            $to = time();
            $from = strtotime('-1 year', $to);
            $range_val = date('d.m.Y', $from) . ' - ' . date('d.m.Y', $to);
        }

        $svc = new ProductAnalyticsService();
        $per_month_by_company_data = $svc->getSalesCountByMonthAndCompany($from, $to);
        $per_month_by_company_chart_data = $svc->prepareMonthAndCompanyChartData($per_month_by_company_data);

        $per_month_by_region = $svc->getSalesCountByRegion($from, $to);
        $per_month_by_region_chart_data = $svc->prepareBarChartByRegion($per_month_by_region);

        $total_products_by_type = $svc->getSalesByPeriod($from, $to);
        $total_revenue = $svc->getTotalRevenue($from, $to);


        $chart_style = [
            PolicyOrder::PRODUCT_TYPE_OSGO => [
                'backgroundColor' => 'rgba(54,162,235, 0.8)',
                'borderColor' => 'rgba(54,162,235, 1)',
                'borderWidth' => 1,
            ],

            PolicyOrder::PRODUCT_TYPE_OSGOR => [
                'backgroundColor' => 'rgba(254,99,131, 0.8)',
                'borderColor' => 'rgba(254,99,131, 1)',
                'borderWidth' => 1,
            ], // YANGI QATOR'LAR QO'SHING:
            PolicyOrder::PRODUCT_TYPE_OSGO_LIMIT => [
                'backgroundColor' => 'rgba(153,102,255, 0.8)',
                'borderColor' => 'rgba(153,102,255, 1)',
                'borderWidth' => 1,
            ],
            PolicyOrder::PRODUCT_TYPE_OSGOP => [
                'backgroundColor' => 'rgba(255,204,86, 0.8)',
                'borderColor' => 'rgba(255,204,86, 1)',
                'borderWidth' => 1,
            ],
            PolicyOrder::PRODUCT_TYPE_SPORT => [
                'backgroundColor' => 'rgba(54,162,235, 0.8)',
                'borderColor' => 'rgba(54,162,235, 1)',
                'borderWidth' => 1,
            ],
            PolicyOrder::PRODUCT_TYPE_DOCUMENT => [
                'backgroundColor' => 'rgba(254,99,131, 0.8)',
                'borderColor' => 'rgba(254,99,131, 1)',
                'borderWidth' => 1,
            ],
            PolicyOrder::PRODUCT_TYPE_ACCIDENT => [
                'backgroundColor' => 'rgba(255,204,86, 0.8)',
                'borderColor' => 'rgba(255,204,86, 1)',
                'borderWidth' => 1,
            ],
            PolicyOrder::PRODUCT_TYPE_TRAVEL => [
                'backgroundColor' => 'rgba(54,162,235, 0.8)',
                'borderColor' => 'rgba(54,162,235, 1)',
                'borderWidth' => 1,
            ],
        ];
        $userID = Yii::$app->user->id;
        $query = PolicyOrder::find()
            ->select(['COUNT(*) AS cnt', 'type'])
            ->andWhere(['payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]);
        if (Yii::$app->user->can('agent')) {
            $query->andWhere(['user_id' => $userID]);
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
            $data['pie_values'][] = $value['cnt'];
        }
        foreach ($data['pie_labels'] ?? [] as $key => $type) {
            $data['pie_labels'][$key] = PolicyOrder::getProductsListAsArray($type);
        }

        $timestamp = strtotime("-6 month");

        $query = PolicyOrder::find()
            ->select(["to_char(to_timestamp(created_at), 'YYYY-MM') AS year_month", 'COUNT(*) AS cnt', 'type'])
            ->andWhere(['payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID])
            ->andWhere(['>=', 'created_at', $timestamp]);
        if (Yii::$app->user->can('agent')) {
            $query->andWhere(['user_id' => $userID]);
        }

        $data_chart_2 = $query->groupBy(['year_month', 'type'])
            ->orderBy(['year_month' => SORT_ASC])
            ->asArray()
            ->all();
        $data_bar = [];
        foreach ($data_chart_2 ?? [] as $key => $item) {
            if (!in_array($item['year_month'], $data['bar']['labels'])) {
                $data['bar']['labels'][] = $item['year_month'];
            }
            $data_bar[$item['type']][] = $item['cnt'];
        }

        foreach ($data_bar ?? [] as $type => $items) {
            $style = $chart_style[$type];
            $style['label'] = PolicyOrder::getProductsListAsArray($type);
            $style['data'] = $items;
            $data['bar']['items'][] = $style;
        }

        return $this->render('index', [
            'range' => $range_val,
            'data' => $data,
            'charts' => ['chart_1' => $per_month_by_company_chart_data, 'chart_2' => $per_month_by_region_chart_data],
            'stats' => [
                'products_by_type' => $total_products_by_type,
                'total_revenue' => $total_revenue,
                'agents_count' => count(User::getAgentList())
            ]
        ]);
    }

    /**
     * Login action.
     *
     * @return string
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            if (Yii::$app->user->can('accessDashboard')) {
                return $this->goBack();
            } else {
                Yii::$app->user->logout();
                $model->addError('password', 'Incorrect username or password.');
            }
        } else {
            $model->password = '';

            return $this->render('login', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Logout action.
     *
     * @return string
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Ajax Set Session SidebarCollapse.
     */
    public function actionSessionSidebar()
    {
        $session = Yii::$app->session;
        $session['sidebar'] = $session['sidebar'] ? false : true;
    }

    /**
     * Displays FileManges page.
     * @return string
     */
    public function actionFiles()
    {
        return $this->render('files');
    }


    /**
     * Displays Site Setting page.
     * @return mixed
     */
    public function actionSetting()
    {
        if ($post = Yii::$app->request->post()) {
            foreach ($post as $key => $value) {
                if (($setting = Settings::findOne(['key' => $key])) !== null && !empty($value)) {
                    $setting->value = $value;
                    $setting->save();
                }
            }
            _cache_clear_expired(true);
            Yii::$app->session->setFlash('success', 'Settings saved.');
            return $this->refresh();
        }

        return $this->render('setting', [
            'model' => new Settings(),
            'models' => Settings::find()->all()
        ]);
    }

    /**
     * Action Create Site Setting.
     * @return mixed
     */
    public function actionSettingCreate()
    {
        $model = new Settings();
        ($model->load(Yii::$app->request->post()) && $model->save()) ?
            Yii::$app->session->setFlash('success', $model->label . ' field added.') :
            Yii::$app->session->setFlash('error', 'Field not added.');

        return $this->redirect(['setting']);
    }

    /**
     * Deletes an existing Setting model.
     * @param integer $id
     * @return mixed
     */
    public function actionSettingDelete($id)
    {
        Settings::findOne($id)->delete();
        Yii::$app->session->setFlash('warning', 'Field deleted.');
        _cache_clear_expired(true);

        return $this->redirect(['setting']);
    }

    /**
     * Lists all Comments models.
     * @return mixed
     */
    public function actionComments()
    {
        $searchModel = new CommentsSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('comments', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Ajax SetCommentStatus.
     */
    public function actionSetCommentStatus()
    {
        if ($post = Yii::$app->request->post()) {
            if ($model = Comments::findOne($post['id'])) {
                $model->status = $post['status'];
                if ($model->save())
                    return true;
            }
        }

        return false;
    }


    /**
     * Lists all Comments models.
     * @return mixed
     */
    public function actionSubscribes()
    {
        $searchModel = new SubscribeSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('subscribes', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Ajax SetCommentStatus.
     */
    public function actionSetSubscribeStatus()
    {
        if ($post = Yii::$app->request->post()) {
            if ($model = Subscribe::findOne($post['id'])) {
                $model->status = $post['status'];
                if ($model->save())
                    return true;
            }
        }

        return false;
    }

    /**
     * Lists all Contact models.
     * @return mixed
     */
    public function actionContacts()
    {
        $searchModel = new ContactSearch(['type' => Contact::TYPE_CONTACT]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('contact', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Lists all Contact models.
     * @return mixed
     */
    public function actionFeedback()
    {
        $searchModel = new ContactSearch(['type' => Contact::TYPE_FEEDBACK]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('feedback', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Lists all Contact models.
     * @return mixed
     */
    public function actionClaims()
    {
        $searchModel = new ContactSearch(['type' => Contact::TYPE_CLAIM]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('claim', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Lists all Contact models.
     * @return mixed
     */
    public function actionFuel()
    {
        $searchModel = new ContactSearch(['type' => Contact::TYPE_FUEL]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('fuel', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Lists all Contact models.
     * @return mixed
     */
    public function actionEvakuator()
    {
        $searchModel = new ContactSearch(['type' => Contact::TYPE_EVAKUATOR]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('evakuator', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Lists all Contact models.
     * @return mixed
     */
    public function actionEuroprotokol()
    {
        $searchModel = new ContactSearch(['type' => Contact::TYPE_EUROPROTOKOL]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('europrotokol', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Lists all Contact models.
     * @return mixed
     */
    public function actionEvaluation()
    {
        $searchModel = new ContactSearch(['type' => Contact::TYPE_EVALUATION]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('evaluation', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }


    /**
     * Ajax SetCommentStatus.
     */
    public function actionSetContactStatus()
    {
        if ($post = Yii::$app->request->post()) {
            if ($model = Contact::findOne($post['id'])) {
                $model->status = $post['status'];
                if ($model->save(false))
                    return true;
            }
        }

        return false;
    }

    /**
     * @param $id
     * @return \yii\web\Response
     */
    public function actionContactTg($id)
    {

        if ($model = Contact::findOne($id)) {
            $model->sendNewContactMessage();
        }
        return $this->redirect(['/site/feedback'], 301);
    }
}
