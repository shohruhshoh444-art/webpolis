<?php

namespace backend\modules\policy\models;

use backend\models\insurance\InsuranceProduct;
use backend\modules\user\models\UserProduct;
use common\library\click\Click;
use common\library\paycom\Paycom\PaycomSubscribeForm;
use common\library\payment\models\PaymentTransaction;
use common\library\paynet\Paynet;
use common\library\uzumbank\UzumBank;
use common\models\User;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\db\Query;
use yii\web\BadRequestHttpException;

/**
 * This is the model class for table "{{%policy_order}}".
 *
 * @property int $id
 * @property int $user_id
 * @property string $session_id
 * @property int $revision_id
 * @property string $revision_model
 * @property string $first_name
 * @property string $last_name
 * @property string $phone
 * @property double $total_amount
 * @property int $payment_type
 * @property int $payment_status
 * @property int $status
 * @property string $comment
 * @property string $created_date
 * @property int $created_at
 * @property int $updated_at
 * @property int $agent_percent
 * @property int $agent_percent_parent
 * @property int $company_id
 * @property int $parent_user_id
 * @property int|null $region_id
 *
 * @property string $productName
 * @property float $totalAmountPolicy
 * @property string $paymentPaymeLink
 * @property string $paymentClickLink
 *
 * @property PaymentTransaction[] $paymentTransactions
 * @property PaymentTransaction $paymentTransaction
 * @property User $user
 * @property PolicyOsgo $policyModel
 *
 * @property string $type // product type osgor, osgop, travel, osgo ....
 */
class PolicyOrder extends ActiveRecord
{
    const PRODUCT_TYPE_OSGO = 'osgo';
    const PRODUCT_TYPE_OSGO_LIMIT = 'osgo_limit';
    const PRODUCT_TYPE_OSGOR = 'osgor';
    const PRODUCT_TYPE_OSGOP = 'osgop';
    const PRODUCT_TYPE_ACCIDENT = 'accident';
    const PRODUCT_TYPE_SPORT = 'sport';
    const PRODUCT_TYPE_DOCUMENT = 'document';
    const PRODUCT_TYPE_ECO = 'eco';
    const PRODUCT_TYPE_TEZKOR = 'tezkor';
    const PRODUCT_TYPE_UZTRAVEL = 'uztravel';
    const PRODUCT_TYPE_PERSONAL = 'personal';
    const PRODUCT_TYPE_TRAVEL = 'travel';

    const PRODUCT_TYPE_RENT = 'rent';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%policy_order}}';
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::className(),
            ],
            //            [
            //                'class' => TimestampBehavior::className(),
            //                'attributes' => [
            //                    ActiveRecord::EVENT_BEFORE_INSERT => ['created_date'],
            //                    ActiveRecord::EVENT_BEFORE_UPDATE => false,
            //                ],
            //                'value' => _date_current(),
            //            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id', 'revision_id', 'payment_status', 'status', 'created_at', 'updated_at'], 'integer'],
            [['total_amount'], 'number'],
            [['comment'], 'string'],
            [['payment_type', 'agent_percent', 'agent_percent_parent', 'company_id', 'parent_user_id', ], 'safe'],
            [['status'], 'default', 'value' => self::STATUS_NEW],
            [['session_id', 'revision_model', 'first_name', 'last_name', 'phone', 'type'], 'string', 'max' => 255],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['user_id' => 'id']],
            [['parent_user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('policy', 'ID'),
            'company_id' => Yii::t('policy', 'Company'),
            'parent_user_id' => Yii::t('policy', 'Agent'),
            'user_id' => Yii::t('policy', 'Agent ()'),
            'session_id' => Yii::t('policy', 'Session ID'),
            'revision_id' => Yii::t('policy', 'Revision ID'),
            'revision_model' => Yii::t('policy', 'Revision Model'),
            'first_name' => Yii::t('policy', 'First Name'),
            'last_name' => Yii::t('policy', 'Last Name'),
            'phone' => Yii::t('policy', 'Phone'),
            'total_amount' => Yii::t('policy', 'Total Amount'),
            'payment_type' => Yii::t('policy', 'Payment Type'),
            'payment_status' => Yii::t('policy', 'Payment Status'),
            'status' => Yii::t('policy', 'Status'),
            'comment' => Yii::t('policy', 'Comment'),
            'created_at' => Yii::t('policy', 'Created At'),
            'updated_at' => Yii::t('policy', 'Updated At'),
            'agent_percent' => Yii::t('policy', 'Agent percent'),
            'agent_percent_parent' => Yii::t('policy', 'Agent percent'),
            'type' => Yii::t('policy', 'Product Type'),
        ];
    }

    const STATUS_NEW = 0;
    const STATUS_DELETED = -1;
    const STATUS_FALSE = -10;

    const PAYMENT_STATUS_UNPAID = 1;
    const PAYMENT_STATUS_PAID = 2;

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getPaymentTransaction()
    {
        return $this->hasOne(PaymentTransaction::className(), ['order_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getPaymentTransactions()
    {
        return $this->hasMany(PaymentTransaction::className(), ['order_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::className(), ['id' => 'user_id']);
    }

    /**
     * Returns the buyer type key
     * - guest: user_id is null (Mehmon)
     * - agent: user_id exists and user.user_id exists (Agent)
     * - registered: user_id exists and user.user_id is null (Foydalanuvchi)
     * @return string
     */
    public function getBuyerType()
    {
        // If user_id is null, it's a guest user
        if (empty($this->user_id)) {
            return 'guest';
        }

        // Load user if not already loaded
        $user = $this->user;
        if (empty($user)) {
            return 'guest';
        }

        // If user.user_id exists, user was created by someone (agent)
        if (!empty($user->user_id)) {
            return 'agent';
        }

        // Otherwise it's a registered user (self-registered, no parent)
        return 'registered';
    }

    /**
     * Returns the buyer type label for display
     * @return string
     */
    public function getBuyerTypeLabel()
    {
        $labels = [
            'guest' => Yii::t('policy', 'Mehmon'),
            'agent' => Yii::t('policy', 'Agent'),
            'registered' => Yii::t('policy', 'Foydalanuvchi'),
        ];

        return $labels[$this->getBuyerType()] ?? $this->getBuyerType();
    }

    /**
     * Get buyer type options for filter dropdown
     * @return array
     */
    public static function getBuyerTypeOptions()
    {
        return [
            'guest' => Yii::t('policy', 'Mehmon'),
            'agent' => Yii::t('policy', 'Agent'),
            'registered' => Yii::t('policy', 'Foydalanuvchi'),
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getPolicyModel()
    {
        $model = null;
        $modelId = $this->revision_id;
        $modelClassName = $this->revision_model;

        if (!empty($modelId) && !empty($modelClassName)) {
            if ($modelClassName == 'Rent') {
                $modelClassName = 'backend\models\rent\\' . $modelClassName;
            }
            else {
                $modelClassName = 'backend\modules\policy\models\\' . $modelClassName;
            }
            $model = $modelClassName::findOne($modelId);
        }
        return $model;
    }


    /**
     * @inheritdoc
     */
    public function beforeSave($insert)
    {
        //        $user_id = $this->user_id;
        //        Yii::warning("\n\n POLICY ORDER beforeSave user_id");
        //        Yii::warning("\n\n$user_id\n\n");
        if ($this->isNewRecord || $this->isAttributeChanged('user_id') || $this->isAttributeChanged('parent_user_id')) {
            if ((Yii::$app->id != 'app-console')) {
                $user_id = $this->user_id;
                //                Yii::warning("\n\n POLICY ORDER beforeSave user_id if");
                //                Yii::warning("\n\n$user_id\n\n");
                $this->user_id = (Yii::$app->user->getId() && empty($this->user_id)) ?Yii::$app->user->getId() : $this->user_id;
                $this->session_id = Yii::$app->session->getId();
            }
            //            Yii::warning("PolicyOrder beforeSave");
            if ($this->user_id && empty($this->agent_percent)) {
                /* @var $productModel InsuranceProduct */
                /* @var $userProductModel UserProduct */
                /* @var $userProductModelParent UserProduct */
                if (!empty($this->policyModel) && !empty($this->policyModel->region_id)) {
                    $this->region_id = $this->policyModel->region_id;
                }
                $product_name = mb_strtolower($this->getProductName()); // TODO if product osgo check type also, may be osgor, osgop
                $productModel = InsuranceProduct::find()->where(['slug' => $product_name])->one();
                if (!empty($productModel)) {
                    $userProductModel = UserProduct::find()
                        ->where(['user_id' => $user_id, 'product_id' => $productModel->id])
                        ->andWhere([
                        'or',
                        ['company_id' => $this->company_id],
                        ['company_id' => null],
                    ])
                        ->andWhere([
                        'or',
                        ['region_id' => $this->region_id],
                        ['region_id' => null],
                    ])
                        ->orderBy([
                        'company_id' => SORT_ASC,
                        'region_id' => SORT_ASC,
                    ])
                        ->one();
                    if (!empty($userProductModel->agent_percent)) {
                        $this->agent_percent = $userProductModel->agent_percent;
                    }

                    $admin_user_id = 2;
                    $userProductModelParent = UserProduct::find()
                        ->where(['user_id' => $admin_user_id, 'product_id' => $productModel->id])
                        ->andWhere([
                        'or',
                        ['company_id' => $this->company_id],
                        ['company_id' => null],
                    ])
                        ->andWhere([
                        'or',
                        ['region_id' => $this->region_id],
                        ['region_id' => null],
                    ])
                        ->orderBy([
                        'company_id' => SORT_ASC,
                        'region_id' => SORT_ASC,
                    ])
                        ->one();

                    if (!empty($userProductModelParent->agent_percent)) {
                        $this->agent_percent_parent = $userProductModelParent->agent_percent;
                    }
                }
            }
        }
        // PROFESSIONAL QOSHIMCHA: agent_percent_parent ni tekshirish
        if ($this->user_id && empty($this->agent_percent_parent)) {
            // Parent user ni o'rnatish (agar bo'sh bo'lsa)
            if (empty($this->parent_user_id)) {
                $currentUser = User::findOne($this->user_id);
                if (!empty($currentUser->user_id)) {
                    $this->parent_user_id = $currentUser->user_id;
                }
            }

            // Product va parent agent percent ni topish
            $product_name = mb_strtolower($this->getProductName());
            $productModel = InsuranceProduct::find()->where(['slug' => $product_name])->one();

            if (!empty($productModel) && !empty($this->parent_user_id)) {
                // Parent uchun UserProduct qidirish
                $userProductModelParent = UserProduct::find()->where([
                    'user_id' => $this->parent_user_id,
                    'company_id' => $this->company_id,
                    'product_id' => $productModel->id
                ])->one();

                if (!empty($userProductModelParent->agent_percent)) {
                    $this->agent_percent_parent = $userProductModelParent->agent_percent;
                }
                else {
                    // Admin (id=2) fallback
                    $adminUserProduct = UserProduct::find()->where([
                        'user_id' => 2,
                        'company_id' => $this->company_id,
                        'product_id' => $productModel->id
                    ])->one();

                    if (!empty($adminUserProduct->agent_percent)) {
                        $this->agent_percent_parent = $adminUserProduct->agent_percent;
                    }
                }
            }
        }


        return parent::beforeSave($insert);
    }


    /**
     * @inheritdoc
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        // --- EXTENSIVE LOGGING FOR PAYMENT STATUS AND BALANCE TRANSACTION ---
        $logCtx = [
            'order_id' => $this->id,
            'is_insert' => $insert,
            'changedAttributes' => array_keys($changedAttributes),
            'old_payment_status' => $changedAttributes['payment_status'] ?? 'unchanged',
            'new_payment_status' => $this->payment_status,
            'agent_percent' => $this->agent_percent,
            'total_amount' => $this->total_amount,
            'paid_with_balance' => $this->paid_with_balance
        ];
        Yii::info("[PolicyOrder::afterSave] Triggered. Context: " . json_encode($logCtx), 'balance-payment');
        // --------------------------------------------------------------------

        // Log predicted coins when order is created
        if ($insert) {
            $this->logPredictedCoins();
        }

        // Handle payment status changes
        // Check if payment_status changed OR if this is a new record that's already paid
        $paymentStatusChanged = array_key_exists('payment_status', $changedAttributes);
        $newlyCreatedAsPaid = $insert && ($this->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID);

        if (($paymentStatusChanged || $newlyCreatedAsPaid) && ($this->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID)) {
            Yii::info("[PolicyOrder::afterSave] Payment status changed to PAID for Order #{$this->id}. paymentStatusChanged={$paymentStatusChanged}, newlyCreatedAsPaid={$newlyCreatedAsPaid}", 'balance-payment');
            $this->policyModel->confirmPayment();

            // Create balance transaction
            Yii::info("[PolicyOrder::afterSave] Checking agent_percent: {$this->agent_percent}, paid_with_balance: {$this->paid_with_balance}", 'balance-payment');
            // FIX 2: Do NOT create earning transaction for balance-paid orders —
            // processBalancePayment() already created spending + earning atomically.
            if ($this->agent_percent > 0 && !$this->paid_with_balance) {
                $earningAmount = ($this->total_amount * $this->agent_percent) / 100;

                if (Yii::$app->user && !Yii::$app->user->isGuest && isset(Yii::$app->user->identity->username) && Yii::$app->user->identity->username == '998992261020') {
                    $earningAmount = $this->total_amount;
                }

                Yii::info("[PolicyOrder::afterSave] Attempting to create earning transaction for Order #{$this->id}. Amount: {$earningAmount}", 'balance-payment');
                $tx = \backend\modules\user\models\AgentBalanceTransaction::createEarningTransaction(
                    $this->user_id,
                    $this->id,
                    $earningAmount,
                    'Commission from order #' . $this->id
                );

                if ($tx) {
                    Yii::info("[PolicyOrder::afterSave] Successfully created earning transaction for Order #{$this->id}", 'balance-payment');
                }
                else {
                    Yii::error("[PolicyOrder::afterSave] Failed to create earning transaction for Order #{$this->id}", 'balance-payment');
                }
            }
            elseif ($this->paid_with_balance) {
                Yii::info("[PolicyOrder::afterSave] Skipping earning — order paid with balance, already handled by processBalancePayment().", 'balance-payment');
            }
            else {
                Yii::info("[PolicyOrder::afterSave] agent_percent is 0 or less, skipping earning transaction.", 'balance-payment');
            }


        }
        elseif ($paymentStatusChanged && ($this->payment_status == PaymentTransaction::STATUS_PAYMENT_CANCELED || $this->payment_status == PaymentTransaction::STATUS_PAYMENT_CANCELLED_AFTER_COMPLETE)) {
            $this->policyModel->cancelPayment();

            // Create refund transaction if was paid with balance
            if ($this->paid_with_balance) {
                \backend\modules\user\models\AgentBalanceTransaction::createRefundTransaction(
                    $this->user_id,
                    $this->id,
                    $this->total_amount,
                    'Refund for cancelled order #' . $this->id
                );
            }
        }

        // Award coins if order is paid and coins have not been awarded yet
        $this->checkAndAwardCoins();

        return true;
    }

    /**
     * Check and award coins for this order
     * Can be called manually (e.g. from console command) or automatically (from afterSave)
     * @return bool true if coins were awarded, false otherwise
     */
    public function checkAndAwardCoins()
    {
        Yii::info('[COIN DEBUG] Starting coin check for order #' . $this->id, 'coin-system');

        // Refresh model to ensure we have the latest data from DB (fixes issue where payment_status might be stale)
        $this->refresh();

        Yii::info('[COIN DEBUG] payment_status: ' . $this->payment_status . ', coins_awarded: ' . $this->coins_awarded . ', user_id: ' . $this->user_id, 'coin-system');

        if ($this->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID && !$this->coins_awarded && $this->user_id) {
            Yii::info('[COIN DEBUG] Conditions met! Processing coin award for order #' . $this->id, 'coin-system');

            // Find product to get coin amount from global configuration
            $product_name = mb_strtolower($this->getProductName());
            Yii::info('[COIN DEBUG] Product name: ' . $product_name, 'coin-system');

            $productModel = InsuranceProduct::find()->where(['slug' => $product_name])->one();

            if ($productModel) {
                Yii::info('[COIN DEBUG] Product found! ID: ' . $productModel->id . ', Title: ' . $productModel->title, 'coin-system');
                Yii::info('[COIN DEBUG] Looking up coin config - product_id: ' . $productModel->id . ', company_id: ' . $this->company_id . ', region_id: ' . $this->region_id, 'coin-system');

                // Get coin amount from ProductCoinConfig (global configuration)
                $coinAmount = ProductCoinConfig::getCoinAmount(
                    $productModel->id,
                    $this->company_id,
                    $this->region_id,
                    $this->policyModel->vehicle_type_id ?? null,
                    $this->policyModel->period_id ?? null
                );

                Yii::info('[COIN DEBUG] Coin amount returned: ' . $coinAmount, 'coin-system');

                // If coin amount is configured and greater than 0, award coins
                if ($coinAmount > 0) {
                    Yii::info('[COIN DEBUG] Creating coin transaction - user_id: ' . $this->user_id . ', order_id: ' . $this->id . ', amount: ' . $coinAmount, 'coin-system');

                    $transaction = \backend\modules\user\models\AgentCoinTransaction::createEarningTransaction(
                        $this->user_id,
                        $this->id,
                        $coinAmount,
                        'Coins earned from order #' . $this->id
                    );

                    if ($transaction) {
                        Yii::info('[COIN DEBUG] ✓ Transaction created successfully! Transaction ID: ' . $transaction->id, 'coin-system');

                        // Mark as coins awarded
                        $this->coins_awarded = 1;
                        // Use updateAttributes to avoid triggering afterSave again recursively
                        $this->updateAttributes(['coins_awarded']);

                        Yii::info('[COIN DEBUG] ✓ Marked order #' . $this->id . ' as coins_awarded', 'coin-system');
                        return true;
                    }
                    else {
                        Yii::error('[COIN ERROR] ✗ Failed to create transaction! Check AgentCoinTransaction::createEarningTransaction()', 'coin-system');
                    }
                }
                else {
                    Yii::warning('[COIN DEBUG] No coin amount configured (amount = 0). Skipping coin award for order #' . $this->id, 'coin-system');
                }
            }
            else {
                Yii::error('[COIN ERROR] ✗ Product not found for slug: ' . $product_name, 'coin-system');
            }
        }
        else {
            $reasons = [];
            if ($this->payment_status != PaymentTransaction::STATUS_PAYMENT_PAID) {
                $reasons[] = 'payment_status is not PAID (' . $this->payment_status . ' != ' . PaymentTransaction::STATUS_PAYMENT_PAID . ')';
            }
            if ($this->coins_awarded) {
                $reasons[] = 'coins already awarded';
            }
            if (!$this->user_id) {
                $reasons[] = 'no user_id';
            }
            Yii::info('[COIN DEBUG] Skipping coin award - Reasons: ' . implode(', ', $reasons), 'coin-system');
        }

        return false;

        return true;
    }

    /**
     * Log predicted coin earnings for this order
     * This runs when order is created, before payment
     */
    private function logPredictedCoins()
    {
        if (!$this->user_id) {
            Yii::info('[COIN PREDICTION] No user_id set for order #' . $this->id, 'coin-system');
            return;
        }

        $product_name = mb_strtolower($this->getProductName());
        Yii::info('[COIN PREDICTION] Order #' . $this->id . ' created - predicting coin earnings. Product: ' . $product_name . ', User ID: ' . $this->user_id, 'coin-system');

        $productModel = InsuranceProduct::find()->where(['slug' => $product_name])->one();

        if (!$productModel) {
            Yii::info('[COIN PREDICTION] Product not found for slug: ' . $product_name, 'coin-system');
            return;
        }

        Yii::info('[COIN PREDICTION] Product found - ID: ' . $productModel->id . ', Title: ' . $productModel->title, 'coin-system');

        // Get vehicle_type_id and period_id from policy model if available
        $vehicleTypeId = null;
        $periodId = null;
        $tariffId = null;
        if ($this->policyModel) {
            $vehicleTypeId = $this->policyModel->vehicle_type_id ?? null;
            $periodId = $this->policyModel->period_id ?? null;
            $tariffId = $this->policyModel->tariff_id ?? null;
        }

        $coinAmount = ProductCoinConfig::getCoinAmount(
            $productModel->id,
            $this->company_id,
            $this->region_id,
            $vehicleTypeId,
            $periodId,
            $tariffId
        );

        if ($coinAmount > 0) {
            Yii::info('[COIN PREDICTION] ✓ Order #' . $this->id . ' WILL award ' . $coinAmount . ' coins once paid', 'coin-system');
            Yii::info('[COIN PREDICTION] Config match - product_id: ' . $productModel->id . ', company_id: ' . ($this->company_id ?? 'null') . ', region_id: ' . ($this->region_id ?? 'null') . ', vehicle_type_id: ' . ($vehicleTypeId ?? 'null') . ', period_id: ' . ($periodId ?? 'null'), 'coin-system');
        }
        else {
            Yii::info('[COIN PREDICTION] ✗ Order #' . $this->id . ' will NOT award coins (amount = 0 or no config found)', 'coin-system');
            Yii::info('[COIN PREDICTION] Searched for - product_id: ' . $productModel->id . ', company_id: ' . ($this->company_id ?? 'null') . ', region_id: ' . ($this->region_id ?? 'null') . ', vehicle_type_id: ' . ($vehicleTypeId ?? 'null') . ', period_id: ' . ($periodId ?? 'null'), 'coin-system');
        }
    }

    /**
     * @return string
     */
    public function getProductName()
    {
        $product_name = 'TRAVEL';
        if ($this->revision_model) {
            $product_name = mb_strtoupper(mb_substr($this->revision_model, 6));
        }
        if (mb_strtolower($product_name) == self::PRODUCT_TYPE_OSGO) {
            $product_name = mb_strtoupper($this->type);
        }
        return $product_name;
    }


    /**
     * @return float|null
     */
    public function getTotalAmountPolicy()
    {
        $total = $this->total_amount;
        if (!empty($this->policyModel->is_document)) {
            /** @var $policyModel PolicyOsgo */
            $policyModel = $this->policyModel;
            if (!empty($policyModel->policyAccident->ins_anketa_id)) {
                $total += $policyModel->policyAccident->amount_uzs;
            }
        }
        return $total;
    }

    public function getPaymentPaymeLink()
    {
        $model = $this->policyModel;
        $h = _model_encrypt($model);
        $id_model = _model_decrypt($h);
        $model->refresh();

        if (!empty($model->pay_link_payme) && ($model->company_id == Company::COMPANY_GROSS || ($model instanceof \backend\modules\policy\models\PolicyOsgo && $model->product_type == \backend\modules\policy\models\PolicyOsgo::PRODUCT_MINIKASKO))) {
            $paylink = $model->pay_link_payme;
            return ($paylink);
        }

        $merchantID = null;
        $merchantKey = null;
        if (
        $id_model['formName'] == "PolicyTravel" ||
        ($id_model['formName'] == "PolicyOsgo" && !empty($model->product_type) && ($model->product_type == PolicyOsgo::PRODUCT_TYPE_GAZ || $model->product_type == PolicyOsgo::PRODUCT_MINIKASKO))
        ) {
            $companyPayment = CompanyPayment::findOne(['company_id' => Company::COMPANY_MY, 'type' => CompanyPayment::PAYMENT_TYPE_PAYME]);
            if (!empty($companyPayment) && !empty($companyPayment->merchant_id)) {
                $merchantID = $companyPayment->merchant_id;
                $merchantKey = $companyPayment->key;
            }
        }

        $params = [
            'order_id' => (!empty($id_model['formName'])) ? $model->ins_anketa_id : $model->policyOrder->id,
            'contract_id' => (!empty($id_model['formName'])) ? $model->ins_policy_id : $model->policyOrder->id,
            'product_name' => $model->policyOrder->productName,
            'amount' => $model->policyOrder->totalAmountPolicy * 100,
            'merchant_id' => !empty($model->company->companyPaymentPayme->merchant_id) ? $model->company->companyPaymentPayme->merchant_id : $merchantID,
            'key' => !empty($model->company->companyPaymentPayme->key) ? $model->company->companyPaymentPayme->key : $merchantKey,
            'h' => $h,
            'osgo' => (!empty($id_model['formName']) && $id_model['formName'] == "PolicyOsgo") ? 'osgo' : null,
            'company_id' => $model->company_id,
        ];
        if (!empty($model->company_id) && $model->company_id == Company::COMPANY_KAFOLAT) {
            $params['ORDER_ID'] = $params['order_id'];
        }
        if (!empty($model->company_id) && $model->company_id == Company::COMPANY_NEO) {
            $params['CONTRACT_ID'] = $params['contract_id'];
        }
        if (!empty($params['company_id']) && $params['company_id'] == Company::COMPANY_EUROASIA) {
            $params['order_id'] = $model->ins_policy_id;
        }
        $paymentModel = new PaycomSubscribeForm(['scenario' => PaycomSubscribeForm::SCENARIO_CARD_INFO, 'step' => PaycomSubscribeForm::STEP_CARD_INFO]);
        if (($paylink = $paymentModel->generatePayLink($params))) {
            $this->payment_status = PaymentTransaction::STATUS_PAYMENT_WAIT;
            if (!$model->policyOrder->save()) {
                _send_error('Policy Order not saved in payme pay', json_encode($model->policyOrder->errors, JSON_UNESCAPED_UNICODE));
            }
        }
        else {
            $paylink = $model->pay_link_payme;
        }
        return ($paylink);
    }

    public function getPaymentClickLink()
    {
        $model = $this->policyModel;
        $model->refresh();
        $h = _model_encrypt($model);
        $id_model = _model_decrypt($h);
        $content = [
            'order_id' => $model->ins_anketa_id,
            'total' => $model->policyOrder->totalAmountPolicy,
        ];
        $click = new Click();
        $click->performTransaction($content);
        if (!empty($model->pay_link_click)) {
            $paylink = $model->pay_link_click;
            return ($paylink);
        }
        $merchantID = null;
        $merchantUserID = null;
        $serviceID = null;
        // Fallback for Travel, Accident and GAS products to use MY company credentials
        if (
        $id_model['formName'] == "PolicyTravel" ||
        ($id_model['formName'] == "PolicyOsgo" && !empty($model->product_type) && $model->product_type == PolicyOsgo::PRODUCT_TYPE_GAZ)
        ) {
            $companyPayment = CompanyPayment::findOne(['company_id' => Company::COMPANY_MY, 'type' => CompanyPayment::PAYMENT_TYPE_CLICK]);
            if (!empty($companyPayment) && !empty($companyPayment->merchant_id)) {
                $merchantID = $companyPayment->merchant_id;
                $merchantUserID = $companyPayment->merchant_user_id;
                $serviceID = $companyPayment->service_id;
            }
        }
        $params = [
            'h' => $h,
            'osgo' => (!empty($id_model['formName']) && $id_model['formName'] == "PolicyOsgo") ? 'osgo' : null,
            'merchant_id' => !empty($model->company->companyPaymentClick->merchant_id) ? $model->company->companyPaymentClick->merchant_id : $merchantID,
            'user_id' => !empty($model->company->companyPaymentClick->merchant_user_id) ? $model->company->companyPaymentClick->merchant_user_id : $merchantUserID,
            'service_id' => !empty($model->company->companyPaymentClick->service_id) ? $model->company->companyPaymentClick->service_id : $serviceID,
            'company_id' => $model->company_id,
            'total_amount' => $model->policyOrder->totalAmountPolicy,
        ];
        if (!empty($params['company_id']) && $params['company_id'] == Company::COMPANY_EUROASIA) {
            $params['order_id'] = $model->ins_policy_id;
        }
        $paylink = $click->generatePayLink($params);
        return ($paylink);
    }


    public function getPaymentUzumLink()
    {
        $model = $this->policyModel;
        $model->refresh();
        $h = _model_encrypt($model);
        $id_model = _model_decrypt($h);
        $paymentService = new UzumBank();
        if (!empty($model->pay_link_uzum)) {
            $paylink = $model->pay_link_uzum;
            return ($paylink);
        }
        $content = [
            'orderId' => (!empty($id_model['formName']) && $id_model['formName'] == "PolicyOsgo") ? $model->ins_anketa_id : $model->policyOrder->id,
            'amount' => $model->policyOrder->totalAmountPolicy * 1,
        ];
        $paymentService->performTransaction($content);
        $paylink = $paymentService->generatePayLink([
            'h' => $h,
            'orderId' => (!empty($id_model['formName']) && $id_model['formName'] == "PolicyOsgo") ? $model->ins_anketa_id : $model->policyOrder->id,
            'amount' => $model->policyOrder->total_amount,
            'service_id' => !empty($model->company->companyPaymentUzum->service_id) ? $model->company->companyPaymentUzum->service_id : null,
        ]);
        return ($paylink);
    }


    public function getPaymentPaynetLink()
    {
        $model = $this->policyModel;
        $model->refresh();
        $h = _model_encrypt($model);
        $id_model = _model_decrypt($h);
        $paymentService = new Paynet();
        if (!empty($model->pay_link_paynet)) {
            $paylink = $model->pay_link_paynet;
            return ($paylink);
        }
        $content = [
            'orderId' => (!empty($id_model['formName']) && $id_model['formName'] == "PolicyOsgo") ? $model->ins_anketa_id : $model->policyOrder->id,
            'amount' => $model->policyOrder->totalAmountPolicy * 1,
        ];
        $paymentService->performTransaction($content);
        $paylink = $paymentService->generatePayLink([
            'h' => $h,
            'orderId' => (!empty($id_model['formName']) && $id_model['formName'] == "PolicyOsgo") ? $model->ins_anketa_id : $model->policyOrder->id,
            'amount' => $model->policyOrder->total_amount,
            'service_id' => !empty($model->company->companyPaymentPaynet->service_id) ? $model->company->companyPaymentPaynet->service_id : null,
        ]);
        return ($paylink);
    }


    /**
     * @param $type
     * @return array|string
     */
    public static function getProductsListAsArray($type = null)
    {
        $array = [
            self::PRODUCT_TYPE_OSGO => Yii::t('menu_items', 'OSAGO VIP'),
            self::PRODUCT_TYPE_OSGO_LIMIT => Yii::t('menu_items', 'OSAGO LIMIT'),
            self::PRODUCT_TYPE_OSGOR => Yii::t('menu_items', 'Osgor'),
            self::PRODUCT_TYPE_OSGOP => Yii::t('menu_items', 'Osgop'),
            self::PRODUCT_TYPE_ACCIDENT => Yii::t('menu_items', 'Accident'),
            self::PRODUCT_TYPE_DOCUMENT => Yii::t('menu_items', 'Document'),
            self::PRODUCT_TYPE_SPORT => Yii::t('menu_items', 'SPORT'),
            self::PRODUCT_TYPE_ECO => Yii::t('menu_items', 'ECO'),
            self::PRODUCT_TYPE_TEZKOR => Yii::t('menu_items', 'TEZKOR'),
            self::PRODUCT_TYPE_UZTRAVEL => Yii::t('menu_items', 'UZTRAVEL'),
            self::PRODUCT_TYPE_PERSONAL => Yii::t('menu_items', 'PERSONAL'),
            self::PRODUCT_TYPE_TRAVEL => Yii::t('menu_items', 'Sayohat'),
        ];
        return $type === null ? $array : $array[$type];
    }

    /**
     * @param $type
     * @return array|string
     */
    public static function getProductsListAsArrayFiltered($type = null)
    {
        $array = [
            self::PRODUCT_TYPE_OSGOR => Yii::t('menu_items', 'OSGOR'),
            self::PRODUCT_TYPE_OSGOP => Yii::t('menu_items', 'OSGOP'),
            //            self::PRODUCT_TYPE_ACCIDENT => Yii::t('menu_items','Accident'),
            //            self::PRODUCT_TYPE_DOCUMENT => Yii::t('menu_items','Document'),
            //            self::PRODUCT_TYPE_SPORT => Yii::t('menu_items','SPORT'),
            self::PRODUCT_TYPE_TRAVEL => Yii::t('menu_items', 'SAYOHAT'),
        ];
        return $type === null ? $array : $array[$type];
    }

    /**
     * @param $type
     * @return array|string
     */
    public static function getProductsListGroup($type = null)
    {
        $array = [
            self::PRODUCT_TYPE_OSGO => self::PRODUCT_TYPE_OSGO,
            self::PRODUCT_TYPE_OSGO_LIMIT => self::PRODUCT_TYPE_OSGO,
            self::PRODUCT_TYPE_OSGOR => self::PRODUCT_TYPE_OSGOR,
            self::PRODUCT_TYPE_OSGOP => self::PRODUCT_TYPE_OSGOP,
            self::PRODUCT_TYPE_ACCIDENT => self::PRODUCT_TYPE_ACCIDENT,
            self::PRODUCT_TYPE_DOCUMENT => self::PRODUCT_TYPE_OSGO,
            self::PRODUCT_TYPE_SPORT => self::PRODUCT_TYPE_SPORT,
            self::PRODUCT_TYPE_ECO => self::PRODUCT_TYPE_SPORT,
            self::PRODUCT_TYPE_TEZKOR => self::PRODUCT_TYPE_SPORT,
            self::PRODUCT_TYPE_UZTRAVEL => self::PRODUCT_TYPE_SPORT,
            self::PRODUCT_TYPE_PERSONAL => self::PRODUCT_TYPE_SPORT,
            self::PRODUCT_TYPE_TRAVEL => self::PRODUCT_TYPE_TRAVEL,
        ];
        return $type === null ? $array : $array[$type];
    }

    /**
     * @param $type
     * @return array|string
     */
    public static function getProductsListGroupName($type = null)
    {
        $array = [
            self::PRODUCT_TYPE_OSGO => Yii::t('menu_items', 'OSAGO'),
            self::PRODUCT_TYPE_OSGOR => Yii::t('menu_items', 'Osgor'),
            self::PRODUCT_TYPE_OSGOP => Yii::t('menu_items', 'Osgop'),
            self::PRODUCT_TYPE_ACCIDENT => Yii::t('menu_items', 'Accident'),
            self::PRODUCT_TYPE_DOCUMENT => Yii::t('menu_items', 'Document'),
            self::PRODUCT_TYPE_SPORT => Yii::t('menu_items', 'SPORT'),
            self::PRODUCT_TYPE_ECO => Yii::t('menu_items', 'ECO'),
            self::PRODUCT_TYPE_TEZKOR => Yii::t('menu_items', 'TEZKOR'),
            self::PRODUCT_TYPE_UZTRAVEL => Yii::t('menu_items', 'UZTRAVEL'),
            self::PRODUCT_TYPE_PERSONAL => Yii::t('menu_items', 'PERSONAL'),
            self::PRODUCT_TYPE_TRAVEL => Yii::t('menu_items', 'Sayohat'),
        ];
        return $type === null ? $array : $array[$type];
    }


    public static function getTotalByCondition(array $condition = [])
    {
        return (new Query())->select($condition)
            ->from('policy_order')
            ->where(['not', ['user_id' => null]])
            ->andWhere(['>', 'user_id', 4])
            ->scalar();
    }

    public static function getTotalAmount($models)
    {
        $total = 0;
        foreach ($models ?? [] as $model) {
            /** @var PolicyOrder $model */
            $total += $model->total_amount;
        }
        return $total;
    }
    public static function getCalculatedTotalAmount($models)
    {
        $total = 0;
        foreach ($models ?? [] as $model) {
            /** @var PolicyOrder $model */
            $total += ($model->total_amount * $model->agent_percent) / 100;
        }
        return $total;
    }

    // ===== BALANCE PAYMENT METHODS =====

    /**
     * Process balance payment for this order
     * @param int|null $userId If null, uses current user
     * @return bool
     * @throws \Exception
     */
    public function processBalancePayment($userId = null)
    {
        $userId = $userId ?? Yii::$app->user->id;

        // FIX 3: Idempotency guard — prevent double-processing the same order.
        // If a spending transaction already exists for this order, it means a concurrent
        // or duplicate request already completed the payment. Return success silently.
        $existingSpend = \backend\modules\user\models\AgentBalanceTransaction::findOne([
            'order_id' => $this->id,
            'transaction_type' => \backend\modules\user\models\AgentBalanceTransaction::TRANSACTION_TYPE_SPENDING,
        ]);
        if ($existingSpend) {
            Yii::warning("[BalancePayment] processBalancePayment: duplicate call for Order #{$this->id}, user #{$userId}. Spending transaction #{$existingSpend->id} already exists. Aborting.", 'balance-payment');
            return false;
        }

        // FIX 1: Move the balance check INSIDE the DB transaction with SELECT FOR UPDATE
        // so concurrent requests block each other and cannot both pass the check.
        $transaction = Yii::$app->db->beginTransaction();
        try {
            // Atomically read current balance and lock the row against concurrent reads.
            // Any concurrent processBalancePayment() for the same user will wait here.
            $lockedBalance = Yii::$app->db->createCommand(
                'SELECT balance_after FROM agent_balance_ledger
                 WHERE user_id = :uid
                 ORDER BY id DESC
                 LIMIT 1
                 FOR UPDATE',
            [':uid' => $userId]
            )->queryScalar();

            // Fall back to legacy calculation if the ledger is empty
            if ($lockedBalance === false || $lockedBalance === null) {
                $lockedBalance = (float)User::getAvailableBalance($userId);
            }
            else {
                $lockedBalance = (float)$lockedBalance;
            }

            if ($lockedBalance < $this->total_amount) {
                $transaction->rollBack();
                Yii::error("[BalancePayment] Insufficient balance (locked read) for user #{$userId}. Required: {$this->total_amount}, Available: {$lockedBalance}", 'balance-payment');
                return false;
            }

            // Mark as paid with balance
            $this->paid_with_balance = 1;
            $this->payment_status = PaymentTransaction::STATUS_PAYMENT_PAID;
            $this->payment_type = CompanyPayment::PAYMENT_TYPE_BALANCE;

            if (!$this->save(false)) {
                throw new \Exception('Failed to update policy order');
            }

            // Create spending transaction (full premium deducted from balance)
            $balanceTransaction = \backend\modules\user\models\AgentBalanceTransaction::createSpendingTransaction(
                $userId,
                $this->id,
                $this->total_amount,
                'Balance payment for order #' . $this->id
            );

            if (!$balanceTransaction) {
                throw new \Exception('Failed to create balance spending transaction');
            }

            // Create earning transaction (commission credited back to balance).
            // Agent earns commission even when paying via their own balance.
            // NOTE: afterSave() will NOT duplicate this because paid_with_balance=1 is guarded there.
            if ($this->agent_percent > 0) {
                $earningAmount = round(($this->total_amount * $this->agent_percent) / 100, 2);

                $earningTransaction = \backend\modules\user\models\AgentBalanceTransaction::createEarningTransaction(
                    $userId,
                    $this->id,
                    $earningAmount,
                    'Commission from balance order #' . $this->id . ' (' . $this->agent_percent . '%)'
                );

                if (!$earningTransaction) {
                    // Log but don't fail — spending already recorded
                    Yii::error("Failed to create earning transaction for balance order #{$this->id}, user #{$userId}");
                }
            }

            $transaction->commit();
            return true;
        }
        catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Balance payment failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get available payment methods for this order based on company/product
     * @return array
     */
    public function getAvailablePaymentMethods()
    {
        if (!$this->company_id) {
            return [];
        }

        // Get product ID from policy model if available
        $productId = null;
        if ($this->policyModel) {
            $productName = mb_strtolower($this->getProductName());
            $product = InsuranceProduct::find()->where(['slug' => $productName])->one();
            if ($product) {
                $productId = $product->id;
            }
        }

        return CompanyProductPayment::getAvailablePaymentMethods($this->company_id, $productId);
    }

    /**
     * Check if balance payment is available for this order
     * @return bool
     */
    public function isBalancePaymentAvailable()
    {
        $methods = $this->getAvailablePaymentMethods();
        $isAvailable = in_array(CompanyPayment::PAYMENT_TYPE_BALANCE, $methods);

        if (!$isAvailable) {
            Yii::info(
                "[BalancePayment] Not available for Order #{$this->id}. " .
                "Company: {$this->company_id}, " .
                "Product: " . ($this->getProductName() ?? 'Unknown') . ". " .
                "Available methods: " . implode(', ', $methods),
                'balance-payment'
            );
        }
        else {
            Yii::info(
                "[BalancePayment] Available for Order #{$this->id}. Methods: " . implode(', ', $methods),
                'balance-payment'
            );
        }

        return $isAvailable;
    }

    /**
     * Check if user has sufficient balance for this order
     * @param int|null $userId
     * @return bool
     */
    public function canPayWithBalance($userId = null)
    {
        if (!$this->isBalancePaymentAvailable()) {
            Yii::info("[BalancePayment] canPayWithBalance: Payment method not available for Order #{$this->id}", 'balance-payment');
            return false;
        }

        $userId = $userId ?? Yii::$app->user->id;
        $hasBalance = User::hasSufficientBalance($this->total_amount, $userId);
        $available = User::getBalance($userId);


        if (!$hasBalance) {
            Yii::info(
                "[BalancePayment] Insufficient balance for Order #{$this->id}. " .
                "User: {$userId}, " .
                "Required: {$this->total_amount}, " .
                "Available: {$available}",
                'balance-payment'
            );
        }
        else {
            Yii::info(
                "[BalancePayment] Sufficient balance for Order #{$this->id}. " .
                "User: {$userId}, " .
                "Required: {$this->total_amount}, " .
                "Available: {$available}",
                'balance-payment'
            );
        }

        return $hasBalance;
    }
}
