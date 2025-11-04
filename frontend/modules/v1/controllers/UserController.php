<?php

namespace frontend\modules\v1\controllers;

use backend\modules\policy\models\HandBookIns;
use backend\modules\policy\models\PolicyOrder;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\PolicyTravel;
use backend\modules\policy\models\Provider;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use frontend\modules\sms\models\Sms;
use frontend\modules\v1\models\LoginFormApi;
use frontend\modules\v1\models\ResetPasswordFormApi;
use frontend\modules\v1\models\SignupFormApi;
use Yii;
use yii\data\ActiveDataProvider;
use yii\db\StaleObjectException;
use yii\rest\ActiveController;
use yii\filters\auth\HttpBearerAuth;

use yii\filters\Cors;
use yii\web\BadRequestHttpException;
use yii\web\Response;


/**
 * Default controller for the `api` module
 */
class UserController extends ActiveController
{
    /**
     * Renders the index view for the module
     * @return string
     */
    public $modelClass = 'common\models\User';
    public $serializer = [
        'class' => 'yii\rest\Serializer',
        'collectionEnvelope' => 'items',
        'metaEnvelope' => 'pagination', // _meta o‘rniga meta
        'linksEnvelope' => 'links', // _links o‘rniga links
    ];

    public function init()
    {
        parent::init();
        Yii::$app->user->enableSession = false;
    }

    public function actions()
    {
        $action = parent::actions();
        unset($action['index']);
        unset($action['create']);
        unset($action['view']);
        unset($action['update']);
        unset($action['delete']);
    }

    public function behaviors()
    {
        $behaviors = parent::behaviors();

        $behaviors['contentNegotiator']['formats']['text/html'] = Response::FORMAT_JSON;

        $behaviors['corsFilter'] = [
            'class' => Cors::className(),
            'cors' => [
                'Origin' => ['*'],
                'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
                'Access-Control-Request-Headers' => ['*'],
                'Access-Control-Allow-Credentials' => true,
            ],
        ];
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::className(),
            'except' => ['check-auth','sign-in','sign-up','confirm-account','resend-sms','forgot-password','reset-password',],
        ];

        return $behaviors;
    }

    protected function verbs()
    {
        return [
            'sign-in' => ['POST'],
            'sign-up' => ['POST'],
            'confirm-account' => ['POST'],
            'resend-sms' => ['POST'],
            'forgot-password' => ['POST'],
            'reset-password' => ['POST'],
        ];
    }

    public function actionIndex()
    {
        return _response_out();
    }

    /**
     * @return array
     */
    public function actionProfile()
    {
        $response = null;
        if (!Yii::$app->user->isGuest) {
            $response = Yii::$app->user->identity;
        }
        return _response_out('Profile',$response);
    }

    /**
     * landing
     * @return array
     * @throws \yii\base\Exception
     * @throws \yii\base\InvalidConfigException
     */
    public function actionVerifyAccount()
    {
        $params = json_decode(Yii::$app->request->getRawBody(), true);
        Yii::warning($params);

        /* @var $model User */
        $model = User::findOne(Yii::$app->user->getId());
        if (!empty($params['birthday']) && !empty($params['pass_series']) && !empty($params['pass_number'])) {
            $response = null;
            $model->birthday = date("Y-m-d", strtotime(trim($params['birthday'])));
            $model->pass_sery = mb_strtoupper($params['pass_series']);
            $model->pass_number = mb_strtoupper($params['pass_number']);
            $items = [
                'birthday' => $params['birthday'],
                'pass_series' => mb_strtoupper($params['pass_series']),
                'pass_number' => mb_strtoupper($params['pass_number']),
                'driver_id' => null,
            ];
            $birthday_data = Provider::_getPassBirthdayDataKSV2($items);

            $_region_id = null;
            $_district_id = null;
            if ( !empty($birthday_data['LAST_NAME']) && !empty($birthday_data['FIRST_NAME'])) {
                $response['FIRST_NAME'] = !empty($birthday_data['FIRST_NAME']) ? $birthday_data['FIRST_NAME'] : $model->first_name;
                $response['LAST_NAME'] = !empty($birthday_data['LAST_NAME']) ? $birthday_data['LAST_NAME'] : $model->last_name;
                $response['MIDDLE_NAME'] = !empty($birthday_data['MIDDLE_NAME']) ? $birthday_data['MIDDLE_NAME'] : $model->middle_name;
                $response['DISTRICT_ID'] = !empty($birthday_data['RAYON']) ? $birthday_data['RAYON'] : $_district_id;
                $response['PINFL'] = !empty($birthday_data['PINFL']) ? $birthday_data['PINFL'] : $model->pinfl;
                $response['ADDRESS'] = !empty($birthday_data['ADDRESS']) ? $birthday_data['ADDRESS'] : $model->address;

                $model->first_name = trim($response['FIRST_NAME']);
                $model->last_name = trim($response['LAST_NAME']);
                $model->middle_name = trim($response['MIDDLE_NAME']);
                $model->pinfl = trim($response['PINFL']);
                $model->district_id = trim($response['DISTRICT_ID']);
                $model->address = trim($response['ADDRESS']);
                $model->status_profile = User::STATUS_PROFILE_VERIFIED;
            } else {
                $response['ERROR'] = $birthday_data['ERROR'];
                $response['ERROR_MESSAGE'] = $birthday_data['ERROR_MESSAGE'];
                Yii::warning("\n\nRESPONSE ERROR VERIFY USER API\n\n");
                Yii::warning($response);
            }
            if ($model->save()) {
                return _response_out(Yii::t('user','Success verified'), ['status_profile' => $model->status_profile,]);
            } else {
                return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
            }
        } else {
            return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
        }

    }

    /**
     * landing
     * @return array
     * @throws \yii\base\Exception
     * @throws \yii\base\InvalidConfigException
     */
    public function actionSignIn()
    {
        $params = json_decode(Yii::$app->request->getRawBody(), true);
        Yii::warning($params);

        $model = new LoginFormApi();
        if ($model->load($params, '') && $model->validate()) {
            return _response_out(Yii::t('user','Success login'), ['access_token' => $model->login(),]);
        } else {
            return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
        }

    }

    public function actionSignUp()
    {
        $params = json_decode(Yii::$app->request->getRawBody(), true);
        Yii::warning($params);
        $model = new SignupFormApi(['scenario' => 'step_first', 'source' => _check_user_agent()]);
        $model->last_name = !empty($params['last_name']) ? $params['last_name'] : null;
        $model->first_name = !empty($params['first_name']) ? $params['first_name'] : null;
        $model->middle_name = !empty($params['middle_name']) ? $params['middle_name'] : null;
        if ($model->load($params, '') && $model->validate()) {
            $user = User::findOne(['username' => clear_phone_full($params['phone'])]);
            if ($user && $user->status == User::STATUS_ACTIVE) {
                return _response_out(Yii::t('user','This phone already registered'),null, false, 422);
            } elseif ($user && $model->updateUser()) {
//                FirebaseHandler::handleFbToken();
                if (Sms::sendSMS($model->phone)) {
                    return _response_out(Yii::t('user','Sms verification send to {phone}',['phone' => clear_phone_full($model->phone)]));
                } else {
                    return _response_out(Yii::t('user','Sms not send please retry later'), $model->firstErrors, false, 422);
                }
            }
            if ($model->signup()) {
                if (Sms::sendSMS($model->phone)) {
                    return _response_out(Yii::t('user','Sms verification send to {phone}',['phone' => clear_phone_full($model->phone)]));
                } else {
                    return _response_out(Yii::t('user','Sms not send please retry later'), $model->firstErrors, false, 422);
                }
            } else {
                return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
            }
        } else {
            Yii::warning($model->errors);
            return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
        }

    }


    public function actionUpdateProfile()
    {
        $userID = Yii::$app->user->id;
        if (!empty($userID))
        {
            $user = User::findOne($userID);
            $params = json_decode(Yii::$app->request->getRawBody(), true);
            if($user && $user->status === $user::STATUS_ACTIVE)
            {
                if (((empty($params['last_name']) && mb_strlen($params['last_name']) < 3) || (empty($params['first_name']) && mb_strlen($params['first_name']) < 3)) && (empty($params['full_name'])))
                {
                    return _response_out('Validation Error',['full_name' => Yii::t('user','Full Name length greater than 2 words')],false,422);
                } elseif (!empty($params['full_name'])) {
                    $fullName = explode(' ',$params['full_name']);
                    $user->last_name = !empty($fullName[0]) ? $fullName[0] : null;
                    $user->first_name = !empty($fullName[1]) ? $fullName[1] : null;
                    $user->middle_name = !empty($fullName[2]) ? $fullName[2]. (!empty($fullName[3]) ? ' '.$fullName[3] : '' ) : null;
                }
                $user->last_name = !empty($params['last_name']) ? $params['last_name'] : $user->last_name;
                $user->first_name = !empty($params['first_name']) ? $params['first_name'] : $user->first_name;
                $user->middle_name = !empty($params['middle_name']) ? $params['middle_name'] : $user->middle_name;
                if ($user->save())
                {
                    return _response_out('Success',[]);
                }
            }
        }
        return _response_out('Validation Error',[],false,401);
    }


    public function actionConfirmAccount()
    {
        $params = json_decode(Yii::$app->request->getRawBody(), true);

        $model = new SignupFormApi(['scenario' => 'step_verification']);
        if ($model->load($params, '') && $model->validate()) {
            $user = User::findOne(['username' => clear_phone_full($params['phone'])]);
            if ($user && $user->status == User::STATUS_ACTIVE) {
                return _response_out(Yii::t('user','You have already registered, You may login'), null, false, 403);
            } elseif ($user && ($access_token = $model->confirmAccount()) !== null) {
                return _response_out(Yii::t('user','Account successfully activated'), [
                    'access_token' => $access_token,
                ]);
            } else {
                return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
            }
        } else {
            return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
        }

    }

    public function actionResendSms()
    {
        $params = json_decode(Yii::$app->request->getRawBody(), true);

        $params['recipient'] = $params['phone'] ?: null;
        $model = new Sms();
        if ($model->load($params, '') && $model->validate()) {
            if (Sms::sendSMS($model->recipient)) {
                return _response_out(Yii::t('user','Sms verification send to {phone}',['phone' => clear_phone_full($model->recipient)]));
            } else {
                return _response_out(Yii::t('user','Sms not send please retry later'), $model->firstErrors, false, 422);
            }
        } else {
            return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
        }

    }

    public function actionForgotPassword()
    {
        $params = json_decode(Yii::$app->request->getRawBody(), true);

        $model = new ResetPasswordFormApi(['scenario' => 'step_forget_password']);
        if ($model->load($params, '') && $model->validate()) {
            $user = User::findOne(['username' => clear_phone_full($params['phone'])]);
            if ($user && $user->status == User::STATUS_ACTIVE && $model->sendSMS()) {
                return _response_out(Yii::t('user','Sms verification send to {phone}',['phone' => clear_phone_full($model->phone)]));
            } else {
                return _response_out(Yii::t('user','Sms not send please retry later'), $model->firstErrors, false, 422);
            }
        } else {
            return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
        }

    }

    public function actionResetPassword()
    {
        $params = json_decode(Yii::$app->request->getRawBody(), true);

        $params['phone'] = clear_phone_full($params['phone']);
        $model = new ResetPasswordFormApi(['scenario' => 'step_reset_password']);
        if ($model->load($params, '') && $model->validate()) {
            $user = User::findOne(['username' => clear_phone_full($params['phone'])]);
            if ($user && $user->status == User::STATUS_ACTIVE && $model->resetPassword()) {
                return _response_out(Yii::t('user','Password successfully reseted'));
            } else {
                return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
            }
        } else {
            return _response_out(Yii::t('user','Validation error'), $model->firstErrors, false, 422);
        }

    }


    public function actionDeletePhoneTest()
    {
        $params = json_decode(Yii::$app->request->getRawBody(), true);

        $params['phone'] = clear_phone_full($params['phone']);
        if (($user = User::findOne(['username' => clear_phone_full($params['phone'])])) != null) {
            if ($user->delete()) {
                return _response_out(Yii::t('user','Phone successfully deleted'));
            } else {
                return _response_out(Yii::t('user','Validation error'), $user->firstErrors, false, 422);
            }
        } else {
            return _response_out(Yii::t('user','Validation error'), ['phone' => 'Not found'], false, 422);
        }

    }

    /**
     * @throws StaleObjectException
     * @throws \Throwable
     */
    public function actionPaymentMyPolicy(): array
    {
        /** @var PolicyOsgo $policyOsgo */
        $response = [];
        $user_id = Yii::$app->user->id;
        $params = json_decode(Yii::$app->request->getRawBody(),true); // anketa_id, user_id, policy_type
        switch ($params['policy_type']){
            case HandBookIns::TYPE_OSGO:
                $response = $this->updatePolicy(PolicyOsgo::class,$params);
                break;
            case HandBookIns::TYPE_TRAVEL:
                $response = $this->updatePolicy(PolicyTravel::class,$params);
                break;
            case HandBookIns::TYPE_KASKO:
                $response = [];
                break;
            default:
                return _response_out(Yii::t('policy','Xech qanday polis turiga mos kelmadi'),[],false,404);
        }
        if (!empty($response['error']) && !empty($response['error_message']))
        {
            return _response_out($response['error_message'],$response,false,$response['error']);
        }
        return _response_out('Policy payment uchun link',$response);
    }


    /**
     * @param $policy_type
     * @return array|ActiveDataProvider
     */
    public function actionMyPolicy($policy_type = HandBookIns::TYPE_OSGO, $status = PolicyOsgo::STATUS_GIVEN)
    {
        $response = [];
//        FirebaseHandler::handleFbToken();
        if (!Yii::$app->user->isGuest) {
            $user_id = Yii::$app->user->id;

            switch ($policy_type){
                case HandBookIns::TYPE_OSGO:
                    $query = PolicyOsgo::find()->alias('po')
                        ->andWhere(['po.created_by' => $user_id])
                        ->andWhere(['not', ['ins_anketa_id' => null]]);
                    if ($status == PolicyOsgo::STATUS_GIVEN) {
                        $query->andWhere(['po.status' => PolicyOsgo::STATUS_GIVEN]);
                    } elseif ($status == PolicyOsgo::STATUS_LOST) {
                        $query->andWhere(['po.status' => PolicyOsgo::STATUS_NEW]);
                    } else {
                        $query->andWhere(['po.status' => [PolicyOsgo::STATUS_ACTIVE,PolicyOsgo::STATUS_NEW,PolicyOsgo::STATUS_BRACKED,]]);
                    }
            }

            $query->orderBy(['po.id' => SORT_DESC,]);

            return new ActiveDataProvider([
                'query' => $query,
            ]);
        }

        return _response_out('My Policy',$response);
    }


    /**
     * landing
     * @return array
     * @throws \yii\base\Exception
     * @throws \yii\base\InvalidConfigException
     */
    public function actionCheckAuth(): array
    {
        $params = json_decode(Yii::$app->request->getRawBody(), true);
        $username = clear_phone_full($params['phone']);
        $user = User::findOne(['username' => $username,'status' => User::STATUS_ACTIVE]);
//        FirebaseHandler::handleFbToken();
        if (!empty($user)) {
            return _response_out(Yii::t('user','Success login'), true);
        } else {
            return _response_out(Yii::t('user','Unauthorized user'), false);
        }

    }

    /**
     * landing
     * @return array
     * @throws \yii\base\Exception
     * @throws \yii\base\InvalidConfigException
     */
    public function actionTogglePolicyShow(): array
    {
        $params = json_decode(Yii::$app->request->getRawBody(), true);
        $order_id = clear_phone_full($params['anketa_id']);
        $response = [];
        if (!Yii::$app->user->isGuest) {
            $user_id = Yii::$app->user->id;
            switch ($params['type']) {
                case HandBookIns::TYPE_OSGO:
                    /** @var PolicyOsgo $model */
                    $model = PolicyOsgo::find()->alias('po')
                        ->andWhere(['po.created_by' => $user_id,'ins_anketa_id' => $params['anketa_id']])
                        ->orderBy(['po.policy_series' => SORT_DESC, 'po.policy_number' => SORT_DESC])
                        ->one();
                    if (!empty($model)) {
                        $model->is_show_home = ($model->is_show_home) ? false : true;
                        if (!$model->save(false)) {
                            return _response_out(getFirstErrorMessage($model->errors),$model->errors,false,422);
                        }
                    }
                    break;
                case HandBookIns::TYPE_TRAVEL:
                    /** @var PolicyTravel $model */
                    $model = PolicyTravel::find()->alias('pt')
                        ->andWhere(['pt.created_by' => $user_id,'ins_anketa_id' => $params['anketa_id']])
                        ->orderBy(['pt.policy_series' => SORT_DESC, 'pt.policy_number' => SORT_DESC])
                        ->one();
                    if (!empty($model)) {
                        $model->is_show_home = ($model->is_show_home) ? false : true;
                        if (!$model->save(false)) {
                            return _response_out(getFirstErrorMessage($model->errors),$model->errors,false,422);
                        }
                    }
                    break;

                case HandBookIns::TYPE_KASKO:
                    return _response_out(Yii::t('policy','Required Parameter Type'),[],false,422);
                    break;

                default:
                    return _response_out(Yii::t('policy','Required Parameter Type'),[],false,422);
            }
            return _response_out('Success',[]);
        }
        return _response_out('UNAUTHORIZED',$response,false,401);

    }

    /**
     *
     *
     *  Payment Archive Policy
     * @param $className
     * @param null $params
     * @param int $paymentStatus
     * @return array
     */
    protected function updatePolicy($className, $params = null, int $paymentStatus = PolicyOrder::PAYMENT_STATUS_UNPAID): array
    {
        /** @var $policy PolicyOsgo */
        $user_id = Yii::$app->user->id;
        if ($className == PolicyOsgo::class)
        {
            /** @var PolicyOsgo $policy */
            $policy = $className::find()->alias('p')->andWhere(['p.created_by'=>$user_id,'p.ins_anketa_id'=>$params['anketa_id']])->innerJoinWith([
                'policyOrder' => function ($query) use ($paymentStatus) {
                    return $query
                        ->andWhere([
                            'or',
                            ['policy_order.payment_status' => $paymentStatus],
                            ['policy_order.payment_status' => null],
                        ]);
                }
            ])->limit(1)->one();
        }
        if(!empty($policy))
        {
            $policy->start_date = date('Y-m-d',time());
            if (method_exists($policy,'setEndDate')){
                $policy->setEndDate();
            }
            switch (true){
                case $policy instanceof PolicyOsgo:
                    /** @var PolicyOsgo  $policy */
                    $policy->owner_is_applicant = intval($policy->owner_is_applicant);
                    $policy->accident_id = null;
                    $policy->start_date = date('d.m.Y',strtotime($policy->start_date));
                    break;
                case $policy instanceof PolicyTravel:
                    /** @var PolicyTravel $policy */
                    $policy->app_birthday = date('d.m.Y',strtotime($policy->app_birthday));
                    $policy->start_date = date('d.m.Y',strtotime($policy->start_date));
            }
            if(!$policy->validate())
            {
                return ['error' => 422, 'error_message' => $policy->errors];
            }
            $policy->start_date = date('Y-m-d',strtotime($policy->start_date));
            if (!empty($policy->app_birthday)) {
                $policy->app_birthday = date('Y-m-d',strtotime($policy->app_birthday));
            }
            if ($className == PolicyTravel::class){
                /** @var PolicyTravel $policy */
                $policy->setEndDateBeforeSave();
            }
            if ($policy->save(false)) {

                $paymentSystemsList = PaymentTransaction::getPaymentSystemListForApi($policy);

                $response = [
                    'order_id' => (string)($policy->ins_anketa_id),
                    'payment_summa' => intval($policy->policyOrder->totalAmountPolicy),
                    'payment_systems_list' => $paymentSystemsList,
                ];
            } else {
                $response = [
                    'error' => 422,
                    'error_message' => $policy->errors
                ];
            }
        }else{
            return ['error' => 404, 'error_message' => Yii::t('api','Bu polis ushbu userga tegishli emas !!!!')];
        }
        return $response;
    }


}
