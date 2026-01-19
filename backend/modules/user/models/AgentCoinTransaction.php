<?php

namespace backend\modules\user\models;

use backend\modules\policy\models\PolicyOrder;
use common\models\User;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "{{%agent_coin_transaction}}".
 *
 * @property int $id
 * @property int $user_id Agent user ID
 * @property int|null $order_id Related policy_order id
 * @property string $transaction_type enum('earning','spending','adjustment')
 * @property int $amount Coins earned/spent
 * @property int $balance_before Coin balance before transaction
 * @property int $balance_after Coin balance after transaction
 * @property string|null $description
 * @property int|null $created_by Admin/curator who created adjustment
 * @property int $created_at
 * @property int $updated_at
 *
 * @property User $user
 * @property PolicyOrder $order
 * @property User $createdBy
 */
class AgentCoinTransaction extends ActiveRecord
{
    const TRANSACTION_TYPE_EARNING = 'earning';
    const TRANSACTION_TYPE_SPENDING = 'spending';
    const TRANSACTION_TYPE_ADJUSTMENT = 'adjustment';

    /**
     * @var int Virtual property for aggregation
     */
    public $total_earned;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%agent_coin_transaction}}';
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::className(),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id', 'transaction_type', 'amount', 'balance_before', 'balance_after'], 'required'],
            [['user_id', 'order_id', 'created_by', 'created_at', 'updated_at', 'amount', 'balance_before', 'balance_after'], 'integer'],
            [['transaction_type'], 'string'],
            [['transaction_type'], 'in', 'range' => [
                self::TRANSACTION_TYPE_EARNING,
                self::TRANSACTION_TYPE_SPENDING,
                self::TRANSACTION_TYPE_ADJUSTMENT,
            ]],
            [['description'], 'string', 'max' => 500],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('model', 'ID'),
            'user_id' => Yii::t('model', 'User ID'),
            'order_id' => Yii::t('model', 'Order ID'),
            'transaction_type' => Yii::t('model', 'Transaction Type'),
            'amount' => Yii::t('model', 'Amount'),
            'balance_before' => Yii::t('model', 'Balance Before'),
            'balance_after' => Yii::t('model', 'Balance After'),
            'description' => Yii::t('model', 'Description'),
            'created_by' => Yii::t('model', 'Created By'),
            'created_at' => Yii::t('model', 'Created At'),
            'updated_at' => Yii::t('model', 'Updated At'),
        ];
    }

    /**
     * Gets query for [[User]].
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::className(), ['id' => 'user_id']);
    }

    /**
     * Gets query for [[Order]].
     * @return \yii\db\ActiveQuery
     */
    public function getOrder()
    {
        return $this->hasOne(PolicyOrder::className(), ['id' => 'order_id']);
    }

    /**
     * Gets query for [[CreatedBy]].
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::className(), ['id' => 'created_by']);
    }

    /**
     * Create an earning transaction (award coins)
     * @param int $userId
     * @param int|null $orderId
     * @param int $amount
     * @param string|null $description
     * @return AgentCoinTransaction|null
     */
    public static function createEarningTransaction($userId, $orderId, $amount, $description = null)
    {
        $balanceBefore = self::getUserCurrentCoins($userId);
        $balanceAfter = $balanceBefore + $amount;

        $transaction = new self();
        $transaction->user_id = $userId;
        $transaction->order_id = $orderId;
        $transaction->transaction_type = self::TRANSACTION_TYPE_EARNING;
        $transaction->amount = $amount;
        $transaction->balance_before = $balanceBefore;
        $transaction->balance_after = $balanceAfter;
        $transaction->description = $description ?? 'Coins from order #' . $orderId;

        if ($transaction->save()) {
            return $transaction;
        }

        Yii::error('Failed to create coin earning transaction: ' . json_encode($transaction->errors));
        return null;
    }

    /**
     * Create a spending transaction
     * @param int $userId
     * @param int|null $orderId
     * @param int $amount
     * @param string|null $description
     * @return AgentCoinTransaction|null
     */
    public static function createSpendingTransaction($userId, $orderId, $amount, $description = null)
    {
        $balanceBefore = self::getUserCurrentCoins($userId);
        $balanceAfter = $balanceBefore - $amount;

        $transaction = new self();
        $transaction->user_id = $userId;
        $transaction->order_id = $orderId;
        $transaction->transaction_type = self::TRANSACTION_TYPE_SPENDING;
        $transaction->amount = -$amount; // Negative for spending
        $transaction->balance_before = $balanceBefore;
        $transaction->balance_after = $balanceAfter;
        $transaction->description = $description ?? 'Coins spent on order #' . $orderId;

        if ($transaction->save()) {
            return $transaction;
        }

        Yii::error('Failed to create coin spending transaction: ' . json_encode($transaction->errors));
        return null;
    }

    /**
     * Create an adjustment transaction (manual by admin)
     * @param int $userId
     * @param int $amount (can be positive or negative)
     * @param string $description
     * @param int $createdBy
     * @return AgentCoinTransaction|null
     */
    public static function createAdjustmentTransaction($userId, $amount, $description, $createdBy)
    {
        $balanceBefore = self::getUserCurrentCoins($userId);
        $balanceAfter = $balanceBefore + $amount;

        $transaction = new self();
        $transaction->user_id = $userId;
        $transaction->order_id = null;
        $transaction->transaction_type = self::TRANSACTION_TYPE_ADJUSTMENT;
        $transaction->amount = $amount;
        $transaction->balance_before = $balanceBefore;
        $transaction->balance_after = $balanceAfter;
        $transaction->description = $description;
        $transaction->created_by = $createdBy;

        if ($transaction->save()) {
            return $transaction;
        }

        Yii::error('Failed to create coin adjustment transaction: ' . json_encode($transaction->errors));
        return null;
    }

    /**
     * Get user's current coin balance (calculated on-the-fly)
     * @param int $userId
     * @return int
     */
    public static function getUserCurrentCoins($userId)
    {
        // Get the last transaction to use its balance_after as current balance
        $lastTransaction = self::find()
            ->where(['user_id' => $userId])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->one();

        if ($lastTransaction) {
            return (int) $lastTransaction->balance_after;
        }

        // No transactions yet, balance is 0
        return 0;
    }

    /**
     * Get user transactions for a date range
     * @param int $userId
     * @param int|null $dateFrom timestamp
     * @param int|null $dateTo timestamp
     * @return \yii\db\ActiveQuery
     */
    public static function getUserTransactions($userId, $dateFrom = null, $dateTo = null)
    {
        $query = self::find()
            ->where(['user_id' => $userId])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);

        if ($dateFrom) {
            $query->andWhere(['>=', 'created_at', $dateFrom]);
        }

        if ($dateTo) {
            $query->andWhere(['<=', 'created_at', $dateTo]);
        }

        return $query;
    }

    /**
     * Get transaction type array
     * @param string|null $type
     * @return array|string
     */
    public static function getTransactionTypeArray($type = null)
    {
        $array = [
            self::TRANSACTION_TYPE_EARNING => Yii::t('model', 'Earning'),
            self::TRANSACTION_TYPE_SPENDING => Yii::t('model', 'Spending'),
            self::TRANSACTION_TYPE_ADJUSTMENT => Yii::t('model', 'Adjustment'),
        ];

        return $type === null ? $array : ($array[$type] ?? $type);
    }

    /**
     * Get top users by total earned coins
     * @param int $limit
     * @return array
     */
    public static function getTopUsers($limit = 10)
    {
        $query = self::find()
            ->select(['user_id', 'SUM(amount) as total_earned'])
            ->where(['transaction_type' => self::TRANSACTION_TYPE_EARNING])
            ->groupBy(['user_id'])
            ->orderBy(['total_earned' => SORT_DESC])
            ->limit($limit)
            ->with(['user']); // Eager load user data

        return $query->all();
    }

    /**
     * Get user rank based on total earned coins
     * @param int $userId
     * @return int
     */
    public static function getUserRank($userId)
    {
        // Calculate total earned for the user
        $userTotal = (float) self::find()
            ->where(['user_id' => $userId, 'transaction_type' => self::TRANSACTION_TYPE_EARNING])
            ->sum('amount');

        // Count users with more coins
        $subquery = self::find()
            ->select(['total' => 'SUM(amount)'])
            ->where(['transaction_type' => self::TRANSACTION_TYPE_EARNING])
            ->groupBy('user_id')
            ->having(['>', 'SUM(amount)', $userTotal]);
        
        // In Yii2, count() on a grouped query can be tricky. 
        // Using a subquery to get the actual count of users.
        $rank = (new \yii\db\Query())
            ->from(['sub' => $subquery])
            ->count();

        return (int)$rank + 1;
    }
}
