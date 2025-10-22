<?php

namespace backend\modules\policy\models;

use backend\modules\handbook\models\HandbookDocType;
use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "{{%policy_sport_program}}".
 *
 * @property int $id
 * @property string|null $name_uz
 * @property string|null $name_ru
 * @property string|null $name_en
 * @property int|null $ins_id
 * @property int|null $weight
 * @property int|null $status
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property PolicySportList[] $policySportLists
 * @property PolicySportRate[] $policySportRates
 */
class PolicySportProgram extends \yii\db\ActiveRecord
{
    const STATUS_ACTIVE = 1;
    const STATUS_INACTIVE = -1;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%policy_sport_program}}';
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
            [['ins_id', 'weight', 'status'], 'default', 'value' => null],
            [['ins_id', 'weight', 'status'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['name_uz', 'name_ru', 'name_en'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('policy', 'ID'),
            'name_uz' => Yii::t('policy', 'Name Uz'),
            'name_ru' => Yii::t('policy', 'Name Ru'),
            'name_en' => Yii::t('policy', 'Name En'),
            'ins_id' => Yii::t('policy', 'Ins ID'),
            'weight' => Yii::t('policy', 'Weight'),
            'status' => Yii::t('policy', 'Status'),
            'created_at' => Yii::t('policy', 'Created At'),
            'updated_at' => Yii::t('policy', 'Updated At'),
        ];
    }

    /**
     * Gets query for [[PolicySportLists]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPolicySportLists()
    {
        return $this->hasMany(PolicySportList::className(), ['program_id' => 'id']);
    }

    /**
     * Gets query for [[PolicySportRates]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPolicySportRates()
    {
        return $this->hasMany(PolicySportRate::className(), ['program_id' => 'id']);
    }

    /**
     * @param $id
     * @return array|PolicySportProgram|PolicySportProgram[]|\yii\db\ActiveRecord|\yii\db\ActiveRecord[]|null
     */
    public static function _getItemsList($id=null)
    {
        $name_field = 'name_'._lang();
        if ($id != null) {
            $response = self::find()
                ->where(['status' => self::STATUS_ACTIVE])
                ->andWhere(['id' => intval($id)])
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
