<?php

namespace frontend\modules\agent\controllers;

use backend\modules\user\models\AgentCoinTransaction;
use backend\modules\policy\models\PolicyOrder;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;

class CoinController extends Controller
{
    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'get-balance' => ['GET'],
                    'check-new-coins' => ['GET'],
                ],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function beforeAction($action)
    {
        // Only allow authenticated agents
        if (Yii::$app->user->isGuest || empty(User::checkIsAgent())) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            Yii::$app->response->statusCode = 403;
            return false;
        }

        return parent::beforeAction($action);
    }

    /**
     * Get current coin balance for the user
     * @return array
     */
    public function actionGetBalance()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $userId = Yii::$app->user->id;
        $balance = AgentCoinTransaction::getUserCurrentCoins($userId);

        return [
            'success' => true,
            'balance' => $balance
        ];
    }

    /**
     * Check if user just earned coins from a specific order
     * Used to trigger animation on payment success page
     * @param int $orderId
     * @return array
     */
    public function actionCheckNewCoins($orderId)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $userId = Yii::$app->user->id;

        // Find if coins were awarded for this order
        $transaction = AgentCoinTransaction::find()
            ->where([
                'user_id' => $userId,
                'order_id' => $orderId,
                'transaction_type' => AgentCoinTransaction::TRANSACTION_TYPE_EARNING
            ])
            ->one();

        if ($transaction) {
            return [
                'success' => true,
                'newCoins' => (int)$transaction->amount,
                'totalBalance' => (int)$transaction->balance_after
            ];
        }

        return [
            'success' => false,
            'message' => 'No coins found for this order'
        ];
    }
}
