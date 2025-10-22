<?php

namespace frontend\controllers;

use common\models\Notification;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

class NotificationController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $dataProvider = new ActiveDataProvider([
            'query' => Notification::find()->where(['to_user_id' => Yii::$app->user->id]),
            'sort' => [
                'defaultOrder' => [
                    'created_at' => SORT_DESC,
                ],
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionMarkAllAsRead()
    {
        Notification::updateAll(['is_read' => true], ['to_user_id' => Yii::$app->user->id]);
        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    public function actionMarkAsRead($id)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $notification = Notification::findOne(['id' => $id, 'to_user_id' => Yii::$app->user->id]);

        if ($notification) {
            $notification->is_read = true;
            if ($notification->save()) {
                return ['success' => true];
            }
        }

        return ['success' => false];
    }

    protected function findModel($id)
    {
        if (($model = Notification::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }
}
