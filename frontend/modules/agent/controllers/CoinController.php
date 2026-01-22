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

    /**
     * Get leaderboard data (Top 10 users by total earned coins)
     * @return array
     */
    public function actionGetLeaderboard()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $topUsers = AgentCoinTransaction::getTopUsers(10);
        $data = [];

        foreach ($topUsers as $transaction) {
            if ($transaction->user) {
                $data[] = [
                    'user_id' => $transaction->user_id,
                    'name' => $transaction->user->getFullNameShort(), // Assuming this method exists in User model
                    'avatar' => $transaction->user->image ? $transaction->user->image : '/themes/v1/images/default-avatar.png', // Fallback image
                    'total_earned' => (int)$transaction->total_earned,
                ];
            }
        }

        // Get current user rank
        $userId = Yii::$app->user->id;
        $currentUserRank = AgentCoinTransaction::getUserRank($userId);
        $currentUserData = null;

        $userTotal = (float) AgentCoinTransaction::find()
            ->where(['user_id' => $userId, 'transaction_type' => AgentCoinTransaction::TRANSACTION_TYPE_EARNING])
            ->sum('amount');

        $user = User::findOne($userId);
        if ($user) {
            $currentUserData = [
                'user_id' => $userId,
                'name' => $user->getFullNameShort(),
                'avatar' => $user->image ? $user->image : '/themes/v1/images/default-avatar.png',
                'total_earned' => (int)$userTotal,
                'rank' => $currentUserRank,
                'translations' => [
                    'your_rank' => Yii::t('frontend', 'Your Rank'),
                    'keep_earning' => Yii::t('frontend', 'Keep earning coins to climb up!'),
                    'not_ranked' => Yii::t('frontend', 'You are not ranked yet. Start earning coins!'),
                    'you' => Yii::t('frontend', 'You'),
                ]
            ];
        }

        return [
            'success' => true,
            'leaderboard' => $data,
            'currentUser' => $currentUserData
        ];
    }

    /**
     * Render leaderboard page
     * @return string
     */
    public function actionLeaderboard()
    {
        $this->layout = '@frontend/themes/v1/layouts/main'; // Ensure correct layout
        return $this->render('leaderboard');
    }
}
