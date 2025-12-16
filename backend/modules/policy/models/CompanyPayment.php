<?php

namespace backend\modules\policy\models;

use Yii;

/**
 * This is the model class for table "{{%company_payment}}".
 *
 * @property int $id
 * @property int|null $company_id
 * @property string|null $type
 * @property string|null $service_id
 * @property string|null $merchant_id
 * @property string|null $secret_key
 * @property string|null $merchant_user_id
 * @property string|null $key
 * @property int|null $status
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class CompanyPayment extends \yii\db\ActiveRecord
{
    const STATUS_ACTIVE = 1;
    const STATUS_INACTIVE = 2;

    const PAYMENT_TYPE_PAYME = 'payme';
    const PAYMENT_TYPE_CLICK = 'click';
    const PAYMENT_TYPE_UZUM = 'uzum';
    const PAYMENT_TYPE_PAYNET = 'paynet';
    const PAYMENT_TYPE_BALANCE = 'balance';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%company_payment}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['company_id', 'status'], 'default', 'value' => null],
            [['company_id', 'status'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['service_id', 'merchant_id', 'secret_key', 'merchant_user_id', 'key', 'type'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('policy', 'ID'),
            'type' => Yii::t('policy', 'Payment type'),
            'company_id' => Yii::t('policy', 'Company ID'),
            'service_id' => Yii::t('policy', 'Service ID'),
            'merchant_id' => Yii::t('policy', 'Merchant ID'),
            'secret_key' => Yii::t('policy', 'Secret Key'),
            'merchant_user_id' => Yii::t('policy', 'Merchant User ID'),
            'key' => Yii::t('policy', 'Key'),
            'status' => Yii::t('policy', 'Status'),
            'created_at' => Yii::t('policy', 'Created At'),
            'updated_at' => Yii::t('policy', 'Updated At'),
        ];
    }
}
