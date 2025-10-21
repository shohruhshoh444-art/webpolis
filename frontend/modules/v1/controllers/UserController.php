<?php

namespace frontend\modules\v1\controllers;

use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\Provider;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use frontend\modules\sms\models\Sms;
use frontend\modules\v1\models\LoginFormApi;
use frontend\modules\v1\models\ResetPasswordFormApi;
use frontend\modules\v1\models\SignupFormApi;
use Yii;
use yii\rest\ActiveController;
use yii\filters\auth\HttpBearerAuth;

use yii\filters\Cors;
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
            'except' => ['sign-in','sign-up','confirm-account','resend-sms','forgot-password','reset-password',],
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
     * @return array
     */
    public function actionMyPolicy()
    {
        $response = null;
        if (!Yii::$app->user->isGuest) {
            $user_id = Yii::$app->user->id;
            $policy_travel = PolicyOsgo::find()
                ->where(['not', ['policy_number' => null]])
                ->andWhere(['created_by' => $user_id])
                ->innerJoinWith([
                    'policyOrder' => function ($query) {
                        $query->andWhere(['policy_order.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]);
                    },
                ])
                ->orderBy(['policy_series' => SORT_DESC, 'policy_number' => SORT_DESC])
                ->asArray()
                ->all();

            if (!empty($policy_travel)) {
                $modelPolicy = new PolicyOsgo();
                $countries_list = $modelPolicy->getCountriesList();
                $programs_list = $modelPolicy->getProgramsList([217]);
                foreach ($policy_travel as $policy) {
                    $uuid = $policy['id'];
                    $hash = _model_encrypt(null,['id' => $uuid, 'formName' => 'PolicyOsgo']);
                    $countries = null;
                    $name_field = 'name';
                    if (_lang() != 'ru') {
                        $name_field .= '_'._lang();
                    }
                    if (!empty($policy['country_ids'])) {
                        $country_ids = json_decode($policy['country_ids']);
                        foreach ($country_ids as $country) {
                            $countries[] = $countries_list[$country];
                        }
                    }
                    $response[] = [
                        'type' => 'osgo',
                        'links' => Yii::$app->urlManager->createAbsoluteUrl(['/policy/default/download','hash' => $hash]),
                        'policy_number' => $policy['policy_series'].' '.$policy['policy_number'],
                        'startDate' => date('d.m.Y',strtotime($policy['start_date'])),
                        'endDate' => date('d.m.Y',strtotime($policy['end_date'])),
                        'payment' => $policy['amount_uzs'],
                        'gowNumber' => null,
                        'model' => null,
                        'program' => (!empty($programs_list[$policy['program_id']])) ? mb_strtoupper($programs_list[$policy['program_id']]) : null,
                        'countries' => (!empty($countries)) ? implode(',', $countries) : null,
                    ];
                }
            }

        }
        return _response_out('My Policy',$response);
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
        $model = new SignupFormApi(['scenario' => 'step_first']);
        if ($model->load($params, '') && $model->validate()) {
            $user = User::findOne(['username' => clear_phone_full($params['phone'])]);
            if ($user && $user->status == User::STATUS_ACTIVE) {
                return _response_out(Yii::t('user','This phone already registered'),null, false, 422);
            } elseif ($user && $model->updateUser()) {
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

}
