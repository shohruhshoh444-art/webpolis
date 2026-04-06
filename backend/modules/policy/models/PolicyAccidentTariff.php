<?php

namespace backend\modules\policy\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "{{%policy_accident_tariff}}".
 *
 * @property int $id
 * @property string|null $name
 * @property string|null $product_code
 * @property string|null $product_name_uzb
 * @property string|null $product_name_rus
 * @property int|null $ins_id
 * @property float|null $value
 * @property int|null $weight
 * @property int|null $status
 * @property float|null $premium
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property PolicyAccident[] $policyAccidents
 */
class PolicyAccidentTariff extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%policy_accident_tariff}}';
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
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['ins_id', 'weight', 'status', 'created_at', 'updated_at'], 'default', 'value' => null],
            [['ins_id', 'weight', 'status', 'created_at', 'updated_at'], 'integer'],
            [['value', 'premium'], 'number'],
            [['name', 'product_code'], 'string', 'max' => 100],
            [['product_name_uzb', 'product_name_rus'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id'               => Yii::t('policy', 'ID'),
            'name'             => Yii::t('policy', 'Name'),
            'product_code'     => Yii::t('policy', 'Product Code'),
            'product_name_uzb' => Yii::t('policy', 'Product Name (UZB)'),
            'product_name_rus' => Yii::t('policy', 'Product Name (RUS)'),
            'ins_id'           => Yii::t('policy', 'Ins ID'),
            'value'            => Yii::t('policy', 'Value'),
            'weight'           => Yii::t('policy', 'Weight'),
            'status'           => Yii::t('policy', 'Status'),
            'premium'          => Yii::t('policy', 'Premium'),
            'created_at'       => Yii::t('policy', 'Created At'),
            'updated_at'       => Yii::t('policy', 'Updated At'),
        ];
    }

    /**
     * Gets query for [[PolicyAccidents]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPolicyAccidents()
    {
        return $this->hasMany(PolicyAccident::className(), ['prem_id' => 'id']);
    }

    /**
     * Fetch tariff records from DB by product_code, formatted for calculator views.
     *
     * @param string $productCode  product_code value (e.g. 'personal_accident', 'baxtsiz_accident', etc.)
     * @return array  Array of tariff items with keys: id, insurance_otv, liability_min, liability_max, name, product_code
     */
    public static function getByProductCode(string $productCode): array
    {
        $rows = self::find()
            ->where(['status' => 1, 'product_code' => $productCode])
            ->orderBy(['weight' => SORT_ASC])
            ->asArray()
            ->all();

        $result = [];
        foreach ($rows as $p) {
            $result[] = [
                'id'               => (int)$p['ins_id'],
                'insurance_premium' => 0,
                'insurance_otv'    => (int)$p['premium'],  // liability_max stored in premium
                'liability_min'    => (int)$p['value'],    // liability_min stored in value
                'liability_max'    => (int)$p['premium'],  // liability_max stored in premium
                'name'             => number_format((int)$p['premium'], 0, '.', ' ') . ' UZS',
                'product_code'     => $p['product_code'],
                'product_name_uzb' => $p['product_name_uzb'],
                'product_name_rus' => $p['product_name_rus'],
            ];
        }

        return $result;
    }

    /**
     * Fetch tariffs from DB by name (legacy column). Used for KS accident/sport.
     *
     * @param string $name
     * @return array
     */
    public static function getByName(string $name): array
    {
        $rows = self::find()
            ->where(['status' => 1, 'name' => $name])
            ->orderBy(['weight' => SORT_ASC])
            ->asArray()
            ->all();

        $result = [];
        foreach ($rows as $p) {
            $result[] = [
                'id'               => (int)$p['ins_id'],
                'insurance_premium' => (int)$p['premium'],
                'insurance_otv'    => (int)$p['value'],
                'name'             => number_format((int)$p['value'], 0, '.', ' ') . ' UZS',
            ];
        }

        return $result;
    }
}
