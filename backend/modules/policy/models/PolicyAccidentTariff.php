<?php

namespace backend\modules\policy\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "{{%policy_accident_prem}}".
 *
 * @property int $id
 * @property string|null $name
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
            [['name'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('policy', 'ID'),
            'name' => Yii::t('policy', 'Name'),
            'ins_id' => Yii::t('policy', 'Ins ID'),
            'value' => Yii::t('policy', 'Value'),
            'weight' => Yii::t('policy', 'Weight'),
            'status' => Yii::t('policy', 'Status'),
            'premium' => Yii::t('policy', 'Premium'),
            'created_at' => Yii::t('policy', 'Created At'),
            'updated_at' => Yii::t('policy', 'Updated At'),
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
}
