<?php

namespace frontend\modules\v1\controllers;

use common\models\Notification;
use common\models\Settings;
use Yii;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\Cors;
use yii\rest\ActiveController;
use yii\web\Response;

class NotificationController extends ActiveController
{
    public $modelClass = 'backend\models\post\Posts';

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
            'class' => Cors::class,
            'cors' => [
                'Origin' => ['*'],
                'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
                'Access-Control-Request-Headers' => ['*'],
                'Access-Control-Allow-Credentials' => true,
            ],
        ];

        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
        ];

        return $behaviors;
    }

    protected function verbs(): array
    {
        return [
            'change-read-notification' => ['POST'],
            'all-notification-read' => ['POST']
        ];
    }

    public function actionUnreadNotificationsCount()
    {
        $userID = Yii::$app->user->identity->id;
        $count = Notification::find()->andWhere(['to_user_id'=>$userID,'is_read' => Notification::IS_READ_FALSE])->count();
        $response = [];
        $response['count'] = intval($count);
        $response['active_service'] = false;
        return _response_out(Yii::t('policy','Unread Notifications Count'),$response);
    }

    public function actionGetNotificationList(): array
    {
        $response = Notification::getAllNotification();
        return _response_out('ALL NOTIFICATION',$response);
    }

    public function actionChangeReadNotification(): array
    {
        /** @var Notification $notification */
        $response = [];
        $userID = Yii::$app->user->id;
        $params = json_decode(Yii::$app->request->getRawBody(),true); // notification_id
        $notification = Notification::find()->andWhere(['to_user_id' => $userID,'id' => $params['notification_id']])->one();
        $count = Notification::find()->andWhere(['to_user_id'=>$userID,'is_read' => Notification::IS_READ_FALSE])->count();
        $response['count'] = intval($count);
        if (!empty($notification)){
            $notification->is_read = Notification::IS_READ_TRUE;
            if (!empty($notification->read_at)) {
                $notification->read_at = _date_current();
            }
            if(!$notification->save())
            {
                Yii::warning('Notification is_read Error',$notification->attributes);
                return _response_out('IS READ NOT CHANGED SEE LOGS',$response);
            }
            return _response_out('IS READ CHANGED',$response);
        }
        return _response_out('NOTIFICATION NOT FOUND ACCORDING TO GIVEN NOTIFICATION ID',$response);
    }

    public function actionAllNotificationRead(): array
    {
        $userID = Yii::$app->user->id;
        if (!empty($userID)){
           Notification::updateAll(['is_read' => Notification::IS_READ_TRUE],['to_user_id' => $userID]);
        }
        return _response_out('ALL NOTIFICATION READ',[]);
    }

    public function actionSetting()
    {
        $callCenter = Settings::getValueByKey(Settings::KEY_EMERGENCY_CALL_CENTER);

        $work_phone = !empty($model->work_phone) ? $model->work_phone : Settings::getValueByKey(Settings::KEY_MAIN_PHONE);
        $work_telegram = !empty($model->work_telegram) ? $model->work_telegram : Settings::getValueByKey(Settings::KEY_MAIN_TELEGRAM);

        $userID = Yii::$app->user->identity->id;
        $count = Notification::find()->andWhere(['to_user_id'=>$userID,'is_read' => Notification::IS_READ_FALSE])->count();
        $response = [];
        $response['count'] = intval($count);
        $response['call_center'] = !empty($callCenter) ? $callCenter : '';
        $response['waranty_phone'] = !empty($work_phone) ? (string)$work_phone : '';
        $response['waranty_link'] = !empty($work_telegram) ? (string)$work_telegram : '';
        return _response_out(Yii::t('policy','Unread Notifications Count'),$response);
    }
}