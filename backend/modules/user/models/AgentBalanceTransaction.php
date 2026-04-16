<?php

namespace backend\modules\user\models;

use backend\modules\policy\models\PolicyOrder;
use common\models\User;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\db\Query;

/**
 * This is the model class for table "{{%agent_balance_transaction}}".
 *
 * @property int $id
 * @property int $user_id Agent user ID
 * @property int|null $order_id Related policy_order id
 * @property string $transaction_type enum('earning','spending','adjustment','refund')
 * @property float $amount Positive for earning, negative for spending
 * @property float $balance_before Balance before transaction
 * @property float $balance_after Balance after transaction
 * @property string|null $description
 * @property int|null $created_by Admin/curator who created adjustment
 * @property int $created_at
 * @property int $updated_at
 *
 * @property User $user
 * @property PolicyOrder $order
 * @property User $createdBy
 */
class AgentBalanceTransaction extends ActiveRecord
{
    const TRANSACTION_TYPE_EARNING = 'earning';
    const TRANSACTION_TYPE_SPENDING = 'spending';
    const TRANSACTION_TYPE_ADJUSTMENT = 'adjustment';
    const TRANSACTION_TYPE_REFUND = 'refund';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%agent_balance_ledger}}';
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
            [['user_id', 'order_id', 'created_by', 'created_at', 'updated_at'], 'integer'],
            [['transaction_type'], 'string'],
            [['transaction_type'], 'in', 'range' => [
                self::TRANSACTION_TYPE_EARNING,
                self::TRANSACTION_TYPE_SPENDING,
                self::TRANSACTION_TYPE_ADJUSTMENT,
                self::TRANSACTION_TYPE_REFUND
            ]],
            [['amount', 'balance_before', 'balance_after'], 'number'],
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
     * Create an earning transaction
     * @param int $userId
     * @param int|null $orderId
     * @param float $amount
     * @param string|null $description
     * @return AgentBalanceTransaction|null
     */
    public static function createEarningTransaction($userId, $orderId, $amount, $description = null)
    {
        $balanceBefore = self::getUserCurrentBalance($userId);
        $balanceAfter = $balanceBefore + $amount;

        $transaction = new self();
        $transaction->user_id = $userId;
        $transaction->order_id = $orderId;
        $transaction->transaction_type = self::TRANSACTION_TYPE_EARNING;
        $transaction->amount = $amount;
        $transaction->balance_before = $balanceBefore;
        $transaction->balance_after = $balanceAfter;
        $transaction->description = $description ?? 'Commission from order #' . $orderId;

        if ($transaction->save()) {
            return $transaction;
        }

        Yii::error('Failed to create earning transaction: ' . json_encode($transaction->errors));
        return null;
    }

    /**
     * Create a spending transaction
     * @param int $userId
     * @param int|null $orderId
     * @param float $amount
     * @param string|null $description
     * @return AgentBalanceTransaction|null
     */
    public static function createSpendingTransaction($userId, $orderId, $amount, $description = null)
    {
        $balanceBefore = self::getUserCurrentBalance($userId);
        $balanceAfter = $balanceBefore - $amount;

        $transaction = new self();
        $transaction->user_id = $userId;
        $transaction->order_id = $orderId;
        $transaction->transaction_type = self::TRANSACTION_TYPE_SPENDING;
        $transaction->amount = -$amount; // Negative for spending
        $transaction->balance_before = $balanceBefore;
        $transaction->balance_after = $balanceAfter;
        $transaction->description = $description ?? 'Balance payment for order #' . $orderId;

        if ($transaction->save()) {
            return $transaction;
        }

        Yii::error('Failed to create spending transaction: ' . json_encode($transaction->errors));
        return null;
    }

    /**
     * Create an adjustment transaction (manual by admin)
     * @param int $userId
     * @param float $amount (can be positive or negative)
     * @param string $description
     * @param int $createdBy
     * @return AgentBalanceTransaction|null
     */
    public static function createAdjustmentTransaction($userId, $amount, $description, $createdBy)
    {
        $balanceBefore = self::getUserCurrentBalance($userId);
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

        Yii::error('Failed to create adjustment transaction: ' . json_encode($transaction->errors));
        return null;
    }

    /**
     * Create a refund transaction
     * @param int $userId
     * @param int|null $orderId
     * @param float $amount
     * @param string|null $description
     * @return AgentBalanceTransaction|null
     */
    public static function createRefundTransaction($userId, $orderId, $amount, $description = null)
    {
        $balanceBefore = self::getUserCurrentBalance($userId);
        $balanceAfter = $balanceBefore + $amount;

        $transaction = new self();
        $transaction->user_id = $userId;
        $transaction->order_id = $orderId;
        $transaction->transaction_type = self::TRANSACTION_TYPE_REFUND;
        $transaction->amount = $amount; // Positive for refund
        $transaction->balance_before = $balanceBefore;
        $transaction->balance_after = $balanceAfter;
        $transaction->description = $description ?? 'Refund for cancelled order #' . $orderId;

        if ($transaction->save()) {
            return $transaction;
        }

        Yii::error('Failed to create refund transaction: ' . json_encode($transaction->errors));
        return null;
    }

    /**
     * Get user's current balance (calculated on-the-fly)
     * @param int $userId
     * @return float
     */
    public static function getUserCurrentBalance($userId)
    {
        // Get the last transaction to use its balance_after as current balance
        $lastTransaction = self::find()
            ->where(['user_id' => $userId])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->one();

        if ($lastTransaction) {
            return (float) $lastTransaction->balance_after;
        }

        // No transactions yet, calculate from policy orders
        return User::getAvailableBalance($userId);
    }

    /**
     * Get user's balance at a specific date
     * @param int $userId
     * @param int|null $dateTo timestamp
     * @return float
     */
    public static function getUserCurrentBalanceWithDate($userId, $dateTo = null)
    {
        $query = self::find()
            ->where(['user_id' => $userId]);

        if ($dateTo) {
            $query->andWhere(['<=', 'created_at', $dateTo]);
        }

        $lastTransaction = $query
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->one();

        if ($lastTransaction) {
            return (float) $lastTransaction->balance_after;
        }

        // No transactions before this date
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
            self::TRANSACTION_TYPE_REFUND => Yii::t('model', 'Refund'),
        ];

        return $type === null ? $array : ($array[$type] ?? $type);
    }
}
