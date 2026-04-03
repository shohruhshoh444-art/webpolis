<?php

namespace backend\modules\policy\models;

use backend\models\insurance\InsuranceProduct;
use backend\modules\handbook\models\HandbookFondRegion;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "{{%product_coin_config}}".
 *
 * @property int $id
 * @property int $product_id Insurance product ID
 * @property int|null $company_id Company ID (null = global)
 * @property int|null $region_id Region ID (null = global)
 * @property int|null $period_id Period ID (null = global)
 * @property int|null $tariff_id Tariff ID (null = global)
 * @property int $coin_amount Coins awarded for this product sale
 * @property bool $is_active Whether this config is active
 * @property int $created_at
 * @property int $updated_at
 *
 * @property InsuranceProduct $product
 * @property Company $company
 * @property HandbookFondRegion $region
 */
class ProductCoinConfig extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%product_coin_config}}';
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
            [['product_id', 'coin_amount'], 'required'],
            [['product_id', 'company_id', 'region_id', 'period_id', 'coin_amount', 'created_at', 'updated_at', 'vehicle_type_id', 'tariff_id'], 'integer'],
            [['company_id', 'region_id', 'period_id', 'vehicle_type_id', 'tariff_id'], 'default'],
            [['is_active'], 'boolean'],
            [['coin_amount'], 'integer', 'min' => 0],
            [['product_id'], 'exist', 'skipOnError' => false, 'targetClass' => InsuranceProduct::className(), 'targetAttribute' => ['product_id' => 'id']],
            [['company_id'], 'exist', 'skipOnError' => false, 'targetClass' => Company::className(), 'targetAttribute' => ['company_id' => 'id']],
            [['region_id'], 'exist', 'skipOnError' => false, 'targetClass' => HandbookFondRegion::className(), 'targetAttribute' => ['region_id' => 'id']],
            [['product_id', 'company_id', 'region_id', 'period_id', 'vehicle_type_id', 'tariff_id'], 'unique', 'targetAttribute' => ['product_id', 'company_id', 'region_id', 'period_id', 'vehicle_type_id', 'tariff_id'], 'message' => 'This combination already exists.'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('model', 'ID'),
            'product_id' => Yii::t('model', 'Product'),
            'company_id' => Yii::t('model', 'Company'),
            'region_id' => Yii::t('model', 'Region'),
            'period_id' => Yii::t('model', 'Period'),
            'tariff_id' => Yii::t('model', 'Tariff'),
            'coin_amount' => Yii::t('model', 'Coin Amount'),
            'is_active' => Yii::t('model', 'Active'),
            'created_at' => Yii::t('model', 'Created At'),
            'updated_at' => Yii::t('model', 'Updated At'),
        ];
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
     * Gets query for [[Company]].
     * @return \yii\db\ActiveQuery
     */
    public function getCompany()
    {
        return $this->hasOne(Company::className(), ['id' => 'company_id']);
    }

    /**
     * Gets query for [[Region]].
     * @return \yii\db\ActiveQuery
     */
    public function getRegion()
    {
        return $this->hasOne(HandbookFondRegion::className(), ['id' => 'region_id']);
    }

    /**
     * Find coin amount for a specific product/company/region combination
     * Uses OR logic to match NULL (global) configs with specific values
     * Priority: specific company+region > specific company > specific region > global
     * 
     * @param int $productId
     * @param int|null $companyId
     * @param int|null $regionId
     * @param int|null $vehicle_type_id
     * @param int|null $periodId
     * @return int Coin amount (0 if not configured)
     */
    public static function getCoinAmount($productId, $companyId = null, $regionId = null, $vehicle_type_id = null, $periodId = null, $tariffId= null)
    {
        // This allows NULL values in config to match any company/region
        $query = self::find()
            ->where(['product_id' => $productId, 'is_active' => true, 'vehicle_type_id' => $vehicle_type_id])
            ->andWhere([
                'or',
                ['company_id' => $companyId],
                ['company_id' => null],
            ])
            ->andWhere([
                'or',
                ['region_id' => $regionId],
                ['region_id' => null],
            ])
            ->andWhere([
                'or',
                ['period_id' => $periodId],
                ['period_id' => null],
            ])
            ->andWhere([
                'or',
                ['tariff_id' => $tariffId],
                ['tariff_id' => null],
            ])

            ->orderBy([
                'company_id' => SORT_DESC, // Specific company ID last (highest priority)
                'region_id' => SORT_DESC,  // Specific region ID last (highest priority)
                'period_id' => SORT_DESC,  // Specific period ID last (highest priority)
            ]);

        $config = $query->one();

        if ($config) {
            return (int) $config->coin_amount;
        }

        return 0; // No configuration found
    }

    /**
     * Get list of periods from PolicyOsgo
     * @return array
     */
    public static function getPeriodList()
    {
        $policyOsgo = new PolicyOsgo();
        // Trigger loading of default values which might populate lists if they are dynamic, 
        // though constants are static. 
        // However, PolicyOsgo doesn't seem to have a public static method for the list, 
        // but it has public property $_periodList.
        // Let's look at how it's used in PolicyOsgo.
        // Based on research, PolicyOsgo has constants like PERIOD_6_MONTH, etc.
        // But checking the file content again, it seems $_periodList is a public property.
        // Let's try to reconstruct the list based on constants found in PolicyOsgo or use a hardcoded list matching PolicyOsgo logic if needed.
        // Actually, looking at PolicyOsgo code provided, it has many constants.
        // Let's define a standard list here that maps to PolicyOsgo constants for now, 
        // or better, if PolicyOsgo has a method to get it, use it.
        // Since I didn't find a getPeriodList method in PolicyOsgo, I will define the common ones here.
        
        return [
            PolicyOsgo::PERIOD_6_MONTH => '6 Months',
            PolicyOsgo::PERIOD_12_MONTH => '1 Year',
            PolicyOsgo::PERIOD_2_MONTH => '2 Months',
            PolicyOsgo::PERIOD_20_DAY => '20 Days',
            // Add others if needed based on PolicyOsgo constants
        ];
    }
}
