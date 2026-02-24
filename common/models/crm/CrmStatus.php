<?php

namespace common\models\crm;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "crm_status".
 *
 * @property int $id
 * @property string $name
 * @property int $type 1=Active, 2=Passive
 * @property int|null $status 1=Active, 0=Inactive
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property CrmJobItem[] $crmJobItems
 */
class CrmStatus extends \yii\db\ActiveRecord
{
    const STATUS_ACTIVE = 1;
    const STATUS_INACTIVE = 0;

    const TYPE_ACTIVE = 1;
    const TYPE_PASSIVE = 2;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'crm_status';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'type'], 'required'],
            [['type', 'status', 'created_at', 'updated_at'], 'integer'],
            [['name'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'name' => Yii::t('app', 'Name'),
            'type' => Yii::t('app', 'Type'),
            'status' => Yii::t('app', 'Is Active'),
            'created_at' => Yii::t('app', 'Created At'),
            'updated_at' => Yii::t('app', 'Updated At'),
        ];
    }

    /**
     * Gets query for [[CrmJobItems]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCrmJobItems()
    {
        return $this->hasMany(CrmJobItem::class, ['crm_status_id' => 'id']);
    }

    /**
     * Return list for dropdowns.
     * @return array
     */
    public static function getList()
    {
        return \yii\helpers\ArrayHelper::map(self::find()->where(['status' => self::STATUS_ACTIVE])->all(), 'id', 'name');
    }

    /**
     * Return types mapping.
     * @return array
     */
    public static function getTypesArray()
    {
        return [
            self::TYPE_ACTIVE  => Yii::t('app', 'Active (Retry)'),
            self::TYPE_PASSIVE => Yii::t('app', 'Passive (Finished)'),
        ];
    }

    /**
     * Alias for getTypesArray — used in views/filters.
     */
    public static function getTypeOptions(): array
    {
        return self::getTypesArray();
    }
}

