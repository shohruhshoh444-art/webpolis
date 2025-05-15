<?php

namespace backend\modules\policy\models;

use backend\modules\handbook\models\HandbookFondRegion;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "{{%policy_sport_list}}".
 *
 * @property int $id
 * @property string|null $name_uz
 * @property string|null $name_ru
 * @property string|null $name_en
 * @property int|null $program_id
 * @property int|null $ins_id
 * @property int|null $weight
 * @property int|null $status
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property PolicySportProgram $program
 */
class PolicySportList extends \yii\db\ActiveRecord
{
    const STATUS_ACTIVE = 1;
    const STATUS_INACTIVE = -1;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%policy_sport_list}}';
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
            [['program_id', 'ins_id', 'weight', 'status'], 'default', 'value' => null],
            [['program_id', 'ins_id', 'weight', 'status'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['name_uz', 'name_ru', 'name_en'], 'string', 'max' => 255],
            [['program_id'], 'exist', 'skipOnError' => true, 'targetClass' => PolicySportProgram::className(), 'targetAttribute' => ['program_id' => 'id']],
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
            'program_id' => Yii::t('policy', 'Program ID'),
            'ins_id' => Yii::t('policy', 'Ins ID'),
            'weight' => Yii::t('policy', 'Weight'),
            'status' => Yii::t('policy', 'Status'),
            'created_at' => Yii::t('policy', 'Created At'),
            'updated_at' => Yii::t('policy', 'Updated At'),
        ];
    }

    /**
     * Gets query for [[Program]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProgram()
    {
        return $this->hasOne(PolicySportProgram::className(), ['id' => 'program_id']);
    }


    /**
     * @param $id
     * @return array|PolicySportProgram|PolicySportProgram[]|\yii\db\ActiveRecord|\yii\db\ActiveRecord[]|null
     */
    public static function _getItemsList($program_id=null, $id=null)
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
        } elseif($program_id != null) {
            $response = self::find()
                ->where(['status' => self::STATUS_ACTIVE])
                ->andWhere(['program_id' => $program_id])
                ->orderBy([
                    'weight' => SORT_ASC,
                    $name_field => SORT_ASC,
                ])
                ->all();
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

    /**
     * @return array
     */
    public static function _getItemsListByInsParam($id=null, $array=true)
    {
        $name_field = 'name_'._lang();
        if (!empty($id) && is_numeric($id) && empty($array)) {
            $data = self::find()->where(['status' => self::STATUS_ACTIVE])->andWhere(['program_id' => $id])->select(['ins_id as id', "{$name_field} as name"])->asArray()->all();
        }
        elseif (!empty($id) && is_numeric($id)) {
            $data =  ArrayHelper::map(self::find()->where(['status' => self::STATUS_ACTIVE])->andWhere(['program_id' => $id])->select(['ins_id', "{$name_field} as name"])->asArray()->all(), 'ins_id' ,'name');
        } elseif (!empty($id) && $id=='all') {
            $null = new Expression('NULL');
            $data =  ArrayHelper::map(self::find()->where(['status' => self::STATUS_ACTIVE])->andWhere(['is not', 'program_id', $null])->select(['ins_id', "{$name_field} as name"])->asArray()->all(), 'ins_id' ,'name');
        } else {
            $null = new Expression('NULL');
            $data =  ArrayHelper::map(self::find()->where(['status' => self::STATUS_ACTIVE])->andWhere(['is not', 'program_id', $null])->select(['ins_id', "{$name_field} as name"])->asArray()->all(), 'ins_id' ,'name');
        }
        return $data;
    }

}
