<?php

namespace backend\modules\handbook\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "{{%handbook_doc_type}}".
 *
 * @property int $id
 * @property string|null $name_uz
 * @property string|null $name_ru
 * @property string|null $name_en
 * @property float|null $insurance_sum
 * @property float|null $insurance_prem
 * @property int|null $parent_id
 * @property int|null $ins_id
 * @property int|null $weight
 * @property int|null $status
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property string|null $nameLocale
 *
 * @property HandbookDocType $parent
 * @property HandbookDocType[] $handbookDocTypes
 */
class HandbookDocType extends \yii\db\ActiveRecord
{
    const STATUS_ACTIVE = 1;
    const STATUS_INACTIVE = 0;
    const STATUS_DELETED = -1;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%handbook_doc_type}}';
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::className(),
                'value' => _date_current(),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['insurance_sum', 'insurance_prem'], 'number'],
            [['parent_id', 'ins_id', 'weight', 'status'], 'default', 'value' => null],
            [['parent_id', 'ins_id', 'weight', 'status'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['name_uz', 'name_ru', 'name_en'], 'string', 'max' => 255],
            [['parent_id'], 'exist', 'skipOnError' => true, 'targetClass' => HandbookDocType::className(), 'targetAttribute' => ['parent_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('handbook', 'ID'),
            'name_uz' => Yii::t('handbook', 'Name Uz'),
            'name_ru' => Yii::t('handbook', 'Name Ru'),
            'name_en' => Yii::t('handbook', 'Name En'),
            'insurance_sum' => Yii::t('handbook', 'Insurance Sum'),
            'insurance_prem' => Yii::t('handbook', 'Insurance Prem'),
            'parent_id' => Yii::t('handbook', 'Parent ID'),
            'ins_id' => Yii::t('handbook', 'Ins ID'),
            'weight' => Yii::t('handbook', 'Weight'),
            'status' => Yii::t('handbook', 'Status'),
            'created_at' => Yii::t('handbook', 'Created At'),
            'updated_at' => Yii::t('handbook', 'Updated At'),
        ];
    }

    /**
     * @return mixed|string|null
     */
    public function getNameLocale()
    {
        $name_field = 'name_'._lang();
        return !empty($this->$name_field) ? $this->$name_field : $this->name_ru;
    }

    /**
     * Gets query for [[Parent]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getParent()
    {
        return $this->hasOne(HandbookDocType::className(), ['id' => 'parent_id']);
    }

    /**
     * Gets query for [[HandbookDocTypes]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getHandbookDocTypes()
    {
        return $this->hasMany(HandbookDocType::className(), ['parent_id' => 'id']);
    }

    /**
     * @param $type
     * @return array|HandbookDocType|HandbookDocType[]|\yii\db\ActiveRecord|\yii\db\ActiveRecord[]|null
     */
    public static function _getItemsList($type=null)
    {
        $name_field = 'name_'._lang();
        if ($type != null) {
            $response = self::find()
                ->where(['status' => self::STATUS_ACTIVE])
                ->andWhere(['id' => intval($type+1)])
                ->orderBy([
                    'weight' => SORT_ASC,
                    $name_field => SORT_ASC,
                ])
                ->one();
        } else {
            $response = self::find()
                ->where(['status' => self::STATUS_ACTIVE])
                ->orderBy([
                    'weight' => SORT_ASC,
                    $name_field => SORT_ASC,
                ])
                ->all();
        }
        return $response;
    }
}
