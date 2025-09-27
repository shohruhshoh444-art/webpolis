<?php

namespace backend\controllers;

use backend\models\comment\Comments;
use backend\models\comment\CommentsSearch;
use backend\models\PasswordResetRequestForm;
use backend\models\ResetPasswordForm;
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
use common\models\SmsOtp;
use frontend\modules\sms\SMSApiPlayMobile;
use yii\web\Response;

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
        $granularity = Yii::$app->request->get('granularity', 'day'); // day|week|month
        $user = Yii::$app->user;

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

        $svc = new ProductAnalyticsService();

        /* linechart */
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
        $lineChart = $svc->preparePeriodAndCompanyChartData($raw, $granularity);

        /* barchart*/
        $regionPct = $svc->getSalesPercentageByRegion($from, $to);
        $barChart = $svc->prepareBarChartByRegionPercent($regionPct);

        /* pie chart */
        $companyPct = $svc->getSalesPercentageByCompany($from, $to);
        $pieChart = $svc->preparePieChartByCompanyPercent($companyPct);

        // stat cards
        $total_products_by_type = $svc->getSalesByPeriod($from, $to);
        $total_revenue = $svc->getTotalRevenue($from, $to);
        $total_premium = $svc->getTotalPremium($from, $to);

        return $this->render('index', [
            'range' => $range_val,
            'granularity' => $granularity,
            'charts' => [
                'line' => $lineChart,
                'bar' => $barChart,
                'pie' => $pieChart,
            ],
            'stats' => [
                'products_by_type' => $total_products_by_type,
                'total_revenue' => $total_revenue,
                'total_premium' => $total_premium,
                'agents_count' => count(User::getAgentList())
            ],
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

    public function actionFlushAll($force = false)
    {
        $flushCache = Yii::$app->cache->flush();
        if ($force) {
            $users = User::find()->all();
            foreach ($users as $user) {
                $user->auth_key = Yii::$app->security->generateRandomString();
                $user->save(false, ['auth_key']);
            }
        }
    }

    public function actionRequestPasswordResetSms()
    {
        $model = new PasswordResetRequestForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $user = User::findOne(['phone' => $model->phone]);
            if ($user) {
                $code = (string)rand(100000, 999999);
                $smsOtp = new SmsOtp();
                $smsOtp->phone = $model->phone;
                $smsOtp->code = $code;
                if ($smsOtp->save()) {
                    $api = new SMSApiPlayMobile();
                    $api->sendSmsRaw($model->phone, 'Your verification code is: ' . $code);
                    Yii::$app->session->setFlash('success', 'Check your phone for the verification code.');
                    return $this->redirect(['reset-password-sms', 'phone' => $model->phone]);
                }
            }
            Yii::$app->session->setFlash('error', 'Sorry, we are unable to reset password for the provided phone number.');
        }

        return $this->render('request-password-reset-sms', [
            'model' => $model,
        ]);
    }

    public function actionResetPasswordSms($phone)
    {
        $model = new ResetPasswordForm();
        $model->phone = $phone;
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $smsOtp = SmsOtp::find()->where(['phone' => $model->phone, 'code' => $model->otp, 'status' => SmsOtp::STATUS_NEW])->one();
            if ($smsOtp && !$smsOtp->isExpired()) {
                $user = User::findOne(['phone' => $model->phone]);
                if ($user) {
                    $user->setPassword($model->password);
                    if ($user->save()) {
                        $smsOtp->status = SmsOtp::STATUS_VERIFIED;
                        $smsOtp->save();
                        Yii::$app->session->setFlash('success', 'New password saved.');
                        return $this->goHome();
                    }
                }
            }
            Yii::$app->session->setFlash('error', 'Sorry, we are unable to reset password with the provided OTP.');
        }

        return $this->render('reset-password-sms', [
            'model' => $model,
        ]);
    }
}
