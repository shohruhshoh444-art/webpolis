<?php

namespace frontend\controllers;

use backend\modules\policy\models\PolicyOsgo;
use common\models\Settings;
use frontend\models\Account;
use Yii;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\Response;
use yii\web\Controller;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use yii\web\NotFoundHttpException;
use yii\base\InvalidParamException;
use yii\web\BadRequestHttpException;
use common\models\User;
use common\models\LoginForm;
use frontend\models\SignupForm;
use frontend\models\ResetPasswordForm;
use frontend\models\AccountUpdateForm;
use frontend\models\PasswordResetRequestForm;

class CustomerController extends Controller
{
    const STATUS_ACTIVE = 1;
    const STATUS_INACTIVE = 0;
    /**
     * @var mixed
     */
    private $image;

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

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::className(),
                'only' => ['logout', 'signup', 'account', 'account-update', 'orders', 'order-view', 'index'],
                'rules' => [
                    [
                        'actions' => ['signup'],
                        'allow' => true,
                        'roles' => ['?'],
                    ],
                    [
                        'actions' => ['logout', 'account', 'account-update', 'orders', 'order-view', 'index'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $this->layout = 'main-agent';
        return $this->render('index');
    }
    /**
     * Logs in a user.
     * @return mixed
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest)
            return $this->goHome();

        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();
        $model = new LoginForm();

        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack('/agent/dashboard');
        } else {
            return $this->render('login', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Logs out the current user.
     * @return mixed
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();
        return $this->goHome();
    }

    /**
     * Signs user up.
     * @return mixed
     */
    public function actionSignup()
    {
//        return $this->redirect(['/customer/login']);

        $model = new SignupForm(['scenario' => SignupForm::SCENARIO_REGSITER,]);
        if ($model->load(Yii::$app->request->post())) {
            if ($user = $model->signup()) {

                $session = Yii::$app->session;
                if (!$session->isActive) $session->open();

                if (($sms = $model->sendSMS($user))) {
                    Yii::$app->session->addFlash('success', Yii::t('frontend','Ko\'rsatilgan raqamga tasdiqlash kodini yubordik'));
                    return $this->redirect(['confirm-phone', 'p' => $user->phone], 301);
                } else {
                    Yii::$app->session->addFlash('error', Yii::t('frontend','Kechirasiz ko\'rsatilgan raqamga tasdiqlash kodini yuborish imkoni bo\'lmadi'));
                }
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
     * Signup with Email Confirmation.
     * @param integer $id
     * @param string $key
     * @return mixed
     */
    public function actionConfirmPhone($p)
    {
        if (($user = User::findOne(['username' => clear_phone_full($p), 'status' => User::STATUS_INACTIVE])) !== null) {

            $model = new SignupForm([
                'scenario' => SignupForm::SCENARIO_VERIFICATION,
                'username' => clear_phone_full($user->username),
                'phone' => $p,
            ]);
            if ($model->load(Yii::$app->request->post()) && $model->validate()) {
                $user->status = User::STATUS_ACTIVE;
                $user->generateAuthKey();

                if ($user->save()) {
                    Yii::$app->getUser()->login($user);
                    Yii::$app->getSession()->addFlash('success', Yii::t('frontend','Tabriklaymiz! Siz omadli ro\'yxatdan o\'tdingiz.'));
                    return $this->goHome();
                } else {
                    Yii::$app->session->addFlash('error', _generate_error($model->errors));
                    Yii::$app->getSession()->addFlash('error', Yii::t('frontend','Xatolik yuz berdi'));
                }
            } else {
                Yii::$app->session->addFlash('error', _generate_error($model->errors));
            }

            return $this->render('confirm', [
                'model' => $model,
                'offerText' => Settings::getSettingValue('offer_text'),
            ]);
        } else {
            return $this->goBack();
        }
    }
    public function actionConfirmPhoneReset($p)
    {
        if (($user = User::findOne(['username' => clear_phone_full($p), 'status' => User::STATUS_ACTIVE])) !== null) {

            $model = new SignupForm([
                'scenario' => SignupForm::SCENARIO_VERIFICATION,
                'username' => clear_phone_full($user->username),
                'phone' => $p,
            ]);
            if ($model->load(Yii::$app->request->post()) && $model->validate()) {
                return $this->redirect(['reset-password', 'token' => $user->password_reset_token], 301);
            } else {
                Yii::$app->session->addFlash('error', _generate_error($model->errors));
            }

            return $this->render('confirm', [
                'model' => $model,
                'offerText' => Settings::getSettingValue('offer_text'),
            ]);
        } else {
            return $this->goBack();
        }
    }
    /**
     * Customer Account
     * @return mixed
     */
    public function actionAccount()
    {
        $user = User::findOne(Yii::$app->user->id);
        $modelOrders = PolicyOsgo::findAll(['created_by' => Yii::$app->user->id]);
        $model = new Account([
            'firstName' => $user->first_name,
            'lastName' => $user->last_name,
            'phone' => $user->phone,
            'image' => $user->image,
        ]);

        if ($model->load(Yii::$app->request->post())) {
            if ($model->validate()) {
                if ($model->update($user->id)) {
                    Yii::$app->session->setFlash('success', 'O\'zgartirishlaringiz muvaffaqiyatli amalga oshirildi');
                    return $this->redirect('account');
                }
                Yii::$app->session->addFlash('error', _generate_error($model->errors));
                return $this->redirect('account');
            }
            Yii::$app->session->addFlash('error', _generate_error($model->errors));
            return $this->redirect('account');
        }
        return $this->render('account', [
            'model' => $model,
            'modelOrders' => $modelOrders,
        ]);
    }

    /**
     * Customer Account Update
     * @return mixed
     */
    public function actionAccountUpdate()
    {
        $user = User::findOne(Yii::$app->user->id);
        $model = new AccountUpdateForm([
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'image' => $user->image,
        ]);

        if ($model->load(Yii::$app->request->post()) && $model->update($user->id)) {
            return $this->redirect('account');
        }

        return $this->render('accountUpdate', [
            'model' => $model,
        ]);
    }
}
