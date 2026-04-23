<?php

namespace frontend\controllers;

use backend\models\insurance\InsuranceProduct;
use backend\models\post\Posts;
use backend\modules\telegram\models\BotUser;
use Yii;
use backend\modules\policy\models\Provider;
use backend\models\comment\Comments;
use backend\models\menu\Menus;
use backend\models\page\Pages;
use backend\models\parts\HtmlParts;
use backend\models\post\PostCategories;
use backend\models\review\Contact;
use backend\models\review\Subscribe;
use backend\models\sliders\Sliders;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOsgo;
use common\components\AuthHandler;
use common\models\Settings;
use frontend\models\ResendVerificationEmailForm;
use frontend\models\VerifyEmailForm;
use frontend\widgets\SubscribeWidget;
use yii\base\InvalidArgumentException;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use common\models\LoginForm;
use frontend\models\PasswordResetRequestForm;
use frontend\models\ResetPasswordForm;
use frontend\models\SignupForm;
use frontend\models\ContactForm;
use yii\web\NotFoundHttpException;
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
     * TravelController constructor.
     * @param $id
     * @param $module
     * @param array $config
     */
    public function __construct($id, $module, $config = [])
    {
        if (is_mobile_app()) {
            $this->layout = '@frontend/themes/v1/layouts/webview';
        }
        parent::__construct($id, $module, $config);
    }

    public function beforeAction($action)
    {
        if ($action->id !== 'maintenance' && Settings::getValueByKey(Settings::KEY_SITE_ON_MAINTENANCE)) {
            return $this->redirect(['/maintenance'], 302);
        }

        if (is_mobile_app()) {
            return $this->redirect(['/app-links'], 301);
        }

        return parent::beforeAction($action);
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout', 'signup'],
                'rules' => [
                    [
                        'actions' => ['signup'],
                        'allow' => true,
                        'roles' => ['?'],
                    ],
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $oldNumber = $model->number; // Eski raqamni saqlab qolamiz

        if ($model->load(Yii::$app->request->post())) {
            // Agar input bo'sh kelsa, eski raqamni qaytaramiz
            if (empty($model->number)) {
                $model->number = $oldNumber;
            }

            if ($model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        // Formada input bo'sh ko'rinishi uchun
        $model->number = null;

        return $this->render('update', [
            'model' => $model,
        ]);
    }
    public function beforeValidate()
    {
        if (parent::beforeValidate()) {
            // Agar raqam yuborilmagan bo'lsa, bazadagi eski qiymatni olamiz
            if (empty($this->number) && !$this->isNewRecord) {
                $this->number = $this->getOldAttribute('number');
            }
            return true;
        }
        return false;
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
            'captcha' => [
                'class' => 'frontend\components\NumericCaptchaAction',
                'minLength' => 4,
                'maxLength' => 4,
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return mixed
     * @throws BadRequestHttpException
     */
    public function actionIndex($slug = null)
    {
        if (YII_ENV_DOMAIN == 'agent' && (Yii::$app->id == 'app-frontend')) {
            return $this->redirect(['/agent/dashboard'], 301);
        }

        $modelOsgo = new PolicyOsgo(['scenario' => PolicyOsgo::SCENARIO_SITE_STEP_CALC_FRONT]);
        $modelOsgo->_loadDefaultValues();
        $companies = Company::getCompanyList();
        $result = null;
        $type = 'osgo';
        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        $videos = Posts::find()
            ->where(['status' => Posts::STATUS_ACTIVE])
            ->andWhere(['!=', 'video_url', ''])
            ->andWhere(['is not', 'video_url', null])
            ->orderBy(['weight' => SORT_ASC, 'id' => SORT_DESC])
            ->all();

        if ($modelOsgo->load(Yii::$app->request->post()) && Yii::$app->request->isAjax && $modelOsgo->validate()) {
            $session_osgo_calc = [
                'vehicle_gov_number' => !empty($modelOsgo->vehicle_gov_number) ? $modelOsgo->vehicle_gov_number : null,
                'vehicle_type_id' => !empty($modelOsgo->vehicle_type_id) ? $modelOsgo->vehicle_type_id : PolicyOsgo::DEFAULT_VEHICLE_TYPE,
                'tech_pass_series' => !empty($modelOsgo->tech_pass_series) ? $modelOsgo->tech_pass_series : null,
                'tech_pass_number' => !empty($modelOsgo->tech_pass_number) ? $modelOsgo->tech_pass_number : null,
                'driver_limit_id' => !is_null($modelOsgo->driver_limit_id) ? $modelOsgo->driver_limit_id : PolicyOsgo::DEFAULT_DRIVER_LIMIT,
                'vehicle_owner_type' => !empty($modelOsgo->vehicle_owner_type) ? $modelOsgo->vehicle_owner_type : null,
                'region_id' => !empty($modelOsgo->useTerritoryIdByGovNum) ? $modelOsgo->useTerritoryIdByGovNum : $modelOsgo->region_id,
            ];

            $items = [
                'tech_pass_series' => mb_strtoupper($session_osgo_calc['tech_pass_series']),
                'tech_pass_number' => mb_strtoupper($session_osgo_calc['tech_pass_number']),
                'vehicle_gov_number' => mb_strtoupper($session_osgo_calc['vehicle_gov_number']),
            ];

            if (false) {
                $result['osgo'] = $modelOsgo->calculatePremPrice();
            } else {
                if ($modelOsgo->checkVehicleDataAuto()) {
                    //                $out = Provider::_getTechPassData($items, $modelOsgo);
                    $out = [];
                    if (!empty($out) && is_array($out) && empty($out['ERROR'])) {
                        $result['osgo'] = $modelOsgo->calculatePremPrice([], true);

                        // API dan olingan owner ma'lumotlarini sessionga saqlash (Provider helper method)
                        Provider::saveVehicleDataToSession($out, $modelOsgo, $items);
                    } else {

                        // API xatolari (401, 403, 503) yoki Local topilmadi - qo'lda kiritish rejimiga o'tish
                        $apiErrorCodes = Provider::apiErrorCodes();
                        $errorCode = $out['ERROR'] ?? 1;

                        if (in_array($errorCode, $apiErrorCodes) || $errorCode > 0) {
                            // Default vehicle type (Yengil avtomobil) bilan hisoblash
                            if (empty($modelOsgo->vehicle_type_id)) {
                                $modelOsgo->vehicle_type_id = PolicyOsgo::DEFAULT_VEHICLE_TYPE;
                            }
                            $result['osgo'] = $modelOsgo->calculatePremPrice([], true);
                            $result['manual_mode'] = true; // Qo'lda kiritish rejimi
                            $result['api_error'] = $out['ERROR_MESSAGE'] ?? Yii::t('policy', 'Transport vositasi topilmadi, qo\'lda kiritishingiz mumkin');

                            // Session ga manual mode flagini saqlash - actionForm da ishlatiladi
                            //                            $session['osgo_manual_mode'] = true;
                        } else {
                            $modelOsgo->addError($modelOsgo->vehicle_gov_number, Yii::t('policy', 'Transport vositasi topilmadi'));
                        }
                    }
                } else {
                    $result['osgo'] = $modelOsgo->calculatePremPrice([], true);
                }
            }

            $use_territory_id = ($modelOsgo->useTerritoryIdByGovNum);
            if (!empty($out['USE_TERRITORY'])) {
                $use_territory_id = ($out['USE_TERRITORY']);
            }

            if (!empty($result['osgo']['prem'])) {
                // Provider helper method orqali calc ma'lumotlarini sessionga saqlash
                Provider::saveCalcDataToSession($out ?? [], $modelOsgo);

                $companies = Company::getCompanyList($use_territory_id, $modelOsgo->driver_limit_id);
            } else {
                $result = null;
            }

            return $this->renderAjax('index', [
                'title' => Settings::getSettingValue(Settings::KEY_SITE_NAME),
                'logo' => Yii::$app->request->hostInfo . Settings::getLogoValue(),
                'metaKeywords' => $this->getSettingValue('home_page_meta_keywords'),
                'metaDescription' => $this->getSettingValue('home_page_meta_description'),
                'footerText' => $this->getSettingValue('home_page_footer_text'),
                'slider' => Sliders::findOne(['key' => 'home_main_slider', 'status' => Sliders::STATUS_ACTIVE]),
                'home_about_us_part' => HtmlParts::getItemByKey(HtmlParts::HOME_ABOUT_US_PART),
                'why_choose_us' => PostCategories::getItemByKey(PostCategories::KEY_WHY_CHOOSE_US),
                'informer' => PostCategories::getItemByKey(PostCategories::KEY_INFORMER),
                'companies_served' => PostCategories::getItemByKey(PostCategories::KEY_COMPANIES_SERVED),
                'partners' => PostCategories::getItemByKey(PostCategories::KEY_PARTNERS),
                'comments' => Comments::_getHomeCommentItems(),
                'latest_news' => PostCategories::getItemByKey(PostCategories::KEY_NEWS),
                'how_services' => PostCategories::getItemByKey(PostCategories::KEY_HOW_SERVICE),
                'modelOsgo' => $modelOsgo,
                'companies' => $companies,
                'result' => $result,
                'type' => $type,
                'product_list_online' => InsuranceProduct::_getOnlineItems(),
                'videos' => $videos,
            ]);
        }


        return $this->render('index', [
            'title' => Settings::getSettingValue(Settings::KEY_SITE_NAME),
            'logo' => Yii::$app->request->hostInfo . Settings::getLogoValue(),
            'metaKeywords' => $this->getSettingValue('home_page_meta_keywords'),
            'metaDescription' => $this->getSettingValue('home_page_meta_description'),
            'footerText' => $this->getSettingValue('home_page_footer_text'),
            'slider' => Sliders::findOne(['key' => 'home_main_slider', 'status' => Sliders::STATUS_ACTIVE]),
            'home_about_us_part' => HtmlParts::getItemByKey(HtmlParts::HOME_ABOUT_US_PART),
            'why_choose_us' => PostCategories::getItemByKey(PostCategories::KEY_WHY_CHOOSE_US),
            'informer' => PostCategories::getItemByKey(PostCategories::KEY_INFORMER),
            'companies_served' => PostCategories::getItemByKey(PostCategories::KEY_COMPANIES_SERVED),
            'partners' => PostCategories::getItemByKey(PostCategories::KEY_PARTNERS),
            'comments' => Comments::_getHomeCommentItems(),
            'latest_news' => PostCategories::getItemByKey(PostCategories::KEY_NEWS),
            'how_services' => PostCategories::getItemByKey(PostCategories::KEY_HOW_SERVICE),
            'insurance_cards' => PostCategories::getItemByKey(PostCategories::KEY_INSURANCE_CARDS),
            'modelOsgo' => $modelOsgo,
            'companies' => $companies,
            'result' => $result,
            'type' => $type,
            'product_list_online' => InsuranceProduct::_getOnlineItems(),
            'videos' => $videos,
        ]);
    }

    /**
     * Logs in a user.
     *
     * @return mixed
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        } else {
            $model->password = '';

            return $this->render('login', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Logs out the current user.
     *
     * @return mixed
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Displays contact page.
     *
     * @return mixed
     */
    public function actionContact()
    {
        $model = new ContactForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->sendEmail(Yii::$app->params['adminEmail'])) {
                Yii::$app->session->setFlash('success', 'Thank you for contacting us. We will respond to you as soon as possible.');
            } else {
                Yii::$app->session->setFlash('error', 'There was an error sending your message.');
            }

            return $this->refresh();
        } else {
            return $this->render('contact', [
                'model' => $model,
                'modelPage' => $this->findPage('contact'),
                'logo' => Yii::$app->request->hostInfo . Settings::getLogoValue(),
            ]);
        }
    }

    /**
     * Displays contact page.
     *
     * @return mixed
     */
    public function actionFeedback()
    {
        $model = new Contact(['scenario' => Contact::SCENARIO_FUEL]);
        $message = null;
        if (Yii::$app->request->isAjax && $model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                $message_tmp = Yii::t('frontend', 'Thank you for contacting us. We will respond to you as soon as possible.');
                //                $message_tmp .= Yii::t('frontend','Your application ID: {id}.', ['id' => $model->id]);
                $message = [
                    'type' => 'success',
                    'message' => $message_tmp,
                ];
                Yii::$app->session->addFlash('success', $message_tmp);
                $model = new Contact(['scenario' => Contact::SCENARIO_FUEL]);

                return $this->redirect(['/'], 301);
            } else {
                $message_tmp = _generate_error($model->errors) . Yii::t('frontend', 'There was an error sending your message.');
                $message = [
                    'type' => 'error',
                    'message' => $message_tmp,
                ];
                Yii::$app->session->addFlash('error', _generate_error($model->errors));
                Yii::$app->session->addFlash('error', Yii::t('frontend', 'There was an error sending your message.'));
            }

            return $this->redirect(['/'], 301);
        }

        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                $message_tmp = Yii::t('frontend', 'Thank you for contacting us. We will respond to you as soon as possible.');
                //                $message_tmp .= Yii::t('frontend','Your application ID: {id}.', ['id' => $model->id]);
                $message = [
                    'type' => 'success',
                    'message' => $message_tmp,
                ];
                Yii::$app->session->addFlash('success', $message_tmp);
                $model = new Contact(['scenario' => Contact::SCENARIO_FUEL]);
            } else {
                Yii::$app->session->addFlash('error', _generate_error($model->errors));
                Yii::$app->session->addFlash('error', 'There was an error sending your message.');
            }

            return $this->redirect(['/'], 301);
        }

        return $this->redirect(['/'], 301);
    }

    /**
     * Find Pages model.
     * @param string $url
     * @return Pages the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findPage($url)
    {
        if (($model = Pages::findOne(['url' => $url, 'status' => Pages::STATUS_ACTIVE])) !== null)
            return $model;
        else
            throw new NotFoundHttpException(Yii::t('frontend', 'The requested page does not exist.'));
    }

    /**
     * Displays about page.
     *
     * @return mixed
     */
    public function actionAbout()
    {
        return $this->render('about');
    }
    public function actionPrices()
    {
        return $this->render('prices');
    }

    /**
     * Displays about page.
     *
     * @return mixed
     */
    public function actionSitemap()
    {
        $menu = Menus::findOne(['key' => 'front_header', 'status' => Menus::STATUS_ACTIVE]);
        $menuItems = $menu->getMenuItemsActive()->all();

        return $this->render('sitemap', [
            'menuItems' => $menuItems,
        ]);
    }

    /**
     * Signs user up.
     *
     * @return mixed
     */
    public function actionSignup()
    {
        $model = new SignupForm();
        if ($model->load(Yii::$app->request->post())) {
            if ($model->signup()) {
                Yii::$app->session->setFlash('success', 'Thank you for registration. Please check your inbox for verification email.');
                return $this->goHome();
            } else {
                Yii::$app->session->addFlash('error', _generate_error($model->errors));
            }
        }

        return $this->render('signup', [
            'model' => $model,
            'offerText' => Settings::getSettingValue('offer_text'),
        ]);
    }

    /**
     * Requests password reset.
     *
     * @return mixed
     */
    public function actionRequestPasswordReset()
    {
        if (Yii::$app->user->isGuest) {
            return $this->redirect(['site/login']);
        }

        $model = new PasswordResetRequestForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->changePassword()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Parolingiz muvaffaqiyatli o‘zgartirildi.'));
                return $this->goHome();
            } else {
                Yii::$app->session->setFlash('error', Yii::t('app', 'Eski parol noto‘g‘ri.'));
            }
        }

        return $this->render('requestPasswordResetToken', [
            'model' => $model,
        ]);
    }

    /**
     * Resets password.
     *
     * @param string $token
     * @return mixed
     * @throws BadRequestHttpException
     */
    public function actionResetPassword($token)
    {
        try {
            $model = new ResetPasswordForm($token);
        } catch (InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->resetPassword()) {
            Yii::$app->session->setFlash('success', 'New password saved.');

            return $this->goHome();
        }

        return $this->render('resetPassword', [
            'model' => $model,
        ]);
    }

    /**
     * Verify email address
     *
     * @param string $token
     * @return yii\web\Response
     * @throws BadRequestHttpException
     */
    public function actionVerifyEmail($token)
    {
        try {
            $model = new VerifyEmailForm($token);
        } catch (InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }
        if ($user = $model->verifyEmail()) {
            if (Yii::$app->user->login($user)) {
                Yii::$app->session->setFlash('success', 'Your email has been confirmed!');
                return $this->goHome();
            }
        }

        Yii::$app->session->setFlash('error', 'Sorry, we are unable to verify your account with provided token.');
        return $this->goHome();
    }

    /**
     * Resend verification email
     *
     * @return mixed
     */
    public function actionResendVerificationEmail()
    {
        $model = new ResendVerificationEmailForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->sendEmail()) {
                Yii::$app->session->setFlash('success', 'Check your email for further instructions.');
                return $this->goHome();
            }
            Yii::$app->session->setFlash('error', 'Sorry, we are unable to resend verification email for the provided email address.');
        }

        return $this->render('resendVerificationEmail', [
            'model' => $model
        ]);
    }


    public function actionSubscribe()
    {
        $model = new Subscribe();
        $session = Yii::$app->session;

        if ($model->load(Yii::$app->request->post())) {
            if (!$model->findByEmail($model->email)) {
                $model->status = 1;
                if ($model->save()) {
                    $session->setFlash('success', Yii::t('app', 'Thank you for Subscribing!'));
                    return SubscribeWidget::widget([
                        'model' => $model,
                        'type' => 'success',
                        'message' => Yii::t('app', 'Thank you for Subscribing!'),
                    ]);
                } else {
                    foreach ($model->getErrors() as $error) {
                        if (is_array($error)) {
                            foreach ($error as $err) {
                                $errors .= $err;
                            }
                        } else {
                            $errors .= $error;
                        }
                    }
                    $session->setFlash('error', $errors);
                    return SubscribeWidget::widget([
                        'model' => $model,
                        'type' => 'error',
                        'message' => $errors,
                    ]);
                }
            } else {

                $session->setFlash('info', Yii::t('app', 'You have already subscribed'));
                return SubscribeWidget::widget([
                    'model' => $model,
                    'type' => 'info',
                    'message' => Yii::t('app', 'You have already subscribed'),
                ]);
            }
        } else {
            return SubscribeWidget::widget([
                'model' => $model,
            ]);
        }
    }

    /**
     * Find Settings model.
     * @param string $key
     * @return string|null
     */
    protected function getSettingValue($key)
    {
        return Settings::getValueByKey($key);
    }


    public function actionDownloadp($h)
    {
        if (!empty($h)) {

            $model = PolicyOsgo::findOne(['uuid_fond' => $h]);
            if (($path = $model->getDownloadPolicyPdf())) {
                return Yii::$app->response->sendFile($path, $model->fullPolicyNumber . '.pdf');
            } else {
                throw new \yii\web\NotFoundHttpException(Yii::t('policy', 'Policy is not found!'));
            }
        }

        throw new \yii\web\NotFoundHttpException(Yii::t('policy', 'Policy is not found!'));
    }

    /**
     * Displays about page.
     *
     * @return mixed
     */
    public function actionMaintenance()
    {
        return $this->render('maintenance');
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
                    $api->sendSmsRaw($model->phone, "webpolis.uz platformasida parolni almashtirish uchun bir martalik kod: {$code} . Kodni hech kimga bermang.");
                    Yii::$app->session->setFlash('success', 'Telefoningizga yuborilgan tasdiqlash kodini kiriting.');
                    return $this->redirect(['reset-password-sms', 'phone' => $model->phone]);
                }
            }
            Yii::$app->session->setFlash('error', 'Bu telefon raqami tizimda mavjud emas. Iltimos, raqamni tekshirib qayta kiriting');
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

    /**
     * Displays about page.
     *
     * @return mixed
     */
    public function actionAppLinks()
    {
        $reply_markup = BotUser::chooseProductType();

        return $this->render('app_links', [
            'menuItems' => $reply_markup,
        ]);
    }
}
