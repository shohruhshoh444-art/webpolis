<?php

namespace backend\modules\policy\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "{{%policy_sport_rate}}".
 *
 * @property int $id
 * @property int|null $ins_id
 * @property int|null $program_id
 * @property float|null $insurance_sum
 * @property float|null $insurance_prem
 * @property int|null $weight
 * @property int|null $status
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property PolicySportProgram $program
 */
class PolicySportRate extends \yii\db\ActiveRecord
{
    const STATUS_ACTIVE = 1;
    const STATUS_INACTIVE = -1;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%policy_sport_rate}}';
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
            [['ins_id', 'program_id', 'weight', 'status'], 'default', 'value' => null],
            [['ins_id', 'program_id', 'weight', 'status'], 'integer'],
            [['insurance_sum', 'insurance_prem'], 'number'],
            [['created_at', 'updated_at'], 'safe'],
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
            'ins_id' => Yii::t('policy', 'Ins ID'),
            'program_id' => Yii::t('policy', 'Program ID'),
            'insurance_sum' => Yii::t('policy', 'Insurance Sum'),
            'insurance_prem' => Yii::t('policy', 'Insurance Prem'),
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
    public static function _getItemsList($id=null)
    {
        $name_field = 'name_'._lang();
        if ($id != null) {
            $response = self::find()
                ->where(['status' => self::STATUS_ACTIVE])
                ->andWhere(['id' => intval($id)])
                ->orderBy([
                    'weight' => SORT_ASC,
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

    /**
     * @return array
     */
    public static function _getItemsListByInsParam($id=null, $array=true)
    {
        if (!empty($id) && is_numeric($id) && empty($array)) {
            $data = self::find()->where(['status' => self::STATUS_ACTIVE])->andWhere(['program_id' => $id])->select(['id', "insurance_prem as name"])->orderBy(['insurance_prem' => SORT_ASC])->asArray()->all();
        }
        elseif (!empty($id) && is_numeric($id)) {
            $data =  ArrayHelper::map(self::find()->where(['status' => self::STATUS_ACTIVE])->andWhere(['program_id' => $id])->select(['id', "insurance_prem as name"])->orderBy(['insurance_prem' => SORT_ASC])->asArray()->all(), 'id' ,'name');
        } elseif (!empty($id) && $id=='all') {
            $null = new Expression('NULL');
            $data =  ArrayHelper::map(self::find()->where(['status' => self::STATUS_ACTIVE])->andWhere(['is not', 'program_id', $null])->select(['id', "insurance_prem as name"])->orderBy(['insurance_prem' => SORT_ASC])->asArray()->all(), 'id' ,'name');
        } else {
            $null = new Expression('NULL');
            $data =  ArrayHelper::map(self::find()->where(['status' => self::STATUS_ACTIVE])->andWhere(['is not', 'program_id', $null])->select(['id', "insurance_prem as name"])->orderBy(['insurance_prem' => SORT_ASC])->asArray()->all(), 'id' ,'name');
        }
        return $data;
    }

}
