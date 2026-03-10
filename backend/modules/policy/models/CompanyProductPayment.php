<?php

namespace backend\modules\policy\models;

use backend\models\insurance\InsuranceProduct;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "{{%company_product_payment}}".
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $product_id NULL means all products for this company
 * @property int $supports_balance_payment
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Company $company
 * @property InsuranceProduct $product
 */
class CompanyProductPayment extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%company_product_payment}}';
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
            [['company_id'], 'required'],
            [['company_id', 'product_id', 'supports_balance_payment', 'created_at', 'updated_at'], 'integer'],
            [['supports_balance_payment'], 'boolean'],
            [['supports_balance_payment'], 'default', 'value' => 0],
            [['company_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::className(), 'targetAttribute' => ['company_id' => 'id']],
            [['product_id'], 'exist', 'skipOnError' => true, 'targetClass' => InsuranceProduct::className(), 'targetAttribute' => ['product_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('model', 'ID'),
            'company_id' => Yii::t('model', 'Company ID'),
            'product_id' => Yii::t('model', 'Product ID'),
            'supports_balance_payment' => Yii::t('model', 'Supports Balance Payment'),
            'created_at' => Yii::t('model', 'Created At'),
            'updated_at' => Yii::t('model', 'Updated At'),
        ];
    }

    /**
     * Gets query for [[Company]].
     * @return \yii\db\ActiveQuery
     */
    public function getCompany()
    {
        return $this->hasOne(Company::className(), ['id' => 'company_id']);
    }

    /**
     * Gets query for [[Product]].
     * @return \yii\db\ActiveQuery
     */
    public function getProduct()
    {
        return $this->hasOne(InsuranceProduct::className(), ['id' => 'product_id']);
    }

    /**
     * Check if balance payment is supported for a company/product combination
     * @param int $companyId
     * @param int|null $productId
     * @return bool
     */
    public static function supportsBalancePayment($companyId, $productId = null)
    {
        // temporarily disable company check
        return true;
        $userId = Yii::$app->user->id;
        if ($productId) {
            $config = self::findOne([
                'company_id' => $companyId,
                'product_id' => $productId,
                'supports_balance_payment' => 1,
            ]);
            if (!$config) return false;


            if ($config->user_id == null) return true;

            if ($config->user_id == $userId) return true;
        }

        // Then check for company-wide setting (product_id = null)
        $config = self::findOne([
            'company_id' => $companyId,
            'product_id' => null,
            'supports_balance_payment' => 1
        ]);

        return $config !== null;
    }

    /**
     * Get all payment methods available for a company/product
     * This will be used to determine which payment options to show
     * @param int $companyId
     * @param int|null $productId
     * @return array Array of available payment methods
     */
    public static function getAvailablePaymentMethods($companyId, $productId = null)
    {
        $methods = [];

        // Get company's configured payment providers
        $company = Company::findOne($companyId);
        if (!$company) {
            return $methods;
        }

        // Check each payment provider
        if ($company->companyPaymentPayme && $company->companyPaymentPayme->status == CompanyPayment::STATUS_ACTIVE) {
            $methods[] = CompanyPayment::PAYMENT_TYPE_PAYME;
        }

        if ($company->companyPaymentClick && $company->companyPaymentClick->status == CompanyPayment::STATUS_ACTIVE) {
            $methods[] = CompanyPayment::PAYMENT_TYPE_CLICK;
        }

        if ($company->companyPaymentUzum && $company->companyPaymentUzum->status == CompanyPayment::STATUS_ACTIVE) {
            $methods[] = CompanyPayment::PAYMENT_TYPE_UZUM;
        }

        if ($company->companyPaymentPaynet && $company->companyPaymentPaynet->status == CompanyPayment::STATUS_ACTIVE) {
            $methods[] = CompanyPayment::PAYMENT_TYPE_PAYNET;
        }

        // Check if balance payment is supported
        if (self::supportsBalancePayment($companyId, $productId)) {
            $methods[] = CompanyPayment::PAYMENT_TYPE_BALANCE;
        }

        return $methods;
    }

    /**
     * Enable balance payment for a company/product
     * @param int $companyId
     * @param int|null $productId
     * @return bool
     */
    public static function enableBalancePayment($companyId, $productId = null)
    {
        $config = self::findOne([
            'company_id' => $companyId,
            'product_id' => $productId
        ]);

        if (!$config) {
            $config = new self();
            $config->company_id = $companyId;
            $config->product_id = $productId;
        }

        $config->supports_balance_payment = 1;
        return $config->save();
    }

    /**
     * Disable balance payment for a company/product
     * @param int $companyId
     * @param int|null $productId
     * @return bool
     */
    public static function disableBalancePayment($companyId, $productId = null)
    {
        $config = self::findOne([
            'company_id' => $companyId,
            'product_id' => $productId
        ]);

        if ($config) {
            $config->supports_balance_payment = 0;
            return $config->save();
        }

        return true;
    }
}
