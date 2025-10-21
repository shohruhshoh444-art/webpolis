<?php

namespace backend\modules\handbook\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "{{%ins_agent_log}}".
 *
 * @property int $id
 * @property int|null $ins_agent_id
 * @property string|null $device_id
 * @property string|null $model_name
 * @property string|null $location
 * @property string|null $ip_address
 * @property string|null $ip_host
 * @property string|null $policy_series
 * @property string|null $policy_number
 * @property string|null $created_at
 *
 * @property InsAgent $insAgent
 */
class InsAgentLog extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%ins_agent_log}}';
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
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => ['created_at'],
                    ActiveRecord::EVENT_BEFORE_UPDATE => false,
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['ins_agent_id'], 'default', 'value' => null],
            [['ins_agent_id'], 'integer'],
            [['created_at', 'ip_address', 'ip_host',], 'safe'],
            [['device_id', 'model_name', 'location', 'policy_series', 'policy_number'], 'string', 'max' => 255],
            [['ins_agent_id'], 'exist', 'skipOnError' => true, 'targetClass' => InsAgent::className(), 'targetAttribute' => ['ins_agent_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('agent', 'ID'),
            'ins_agent_id' => Yii::t('agent', 'Ins Agent ID'),
            'device_id' => Yii::t('agent', 'Device ID'),
            'model_name' => Yii::t('agent', 'Model Name'),
            'location' => Yii::t('agent', 'Location'),
            'policy_series' => Yii::t('agent', 'Policy Series'),
            'policy_number' => Yii::t('agent', 'Policy Number'),
            'created_at' => Yii::t('agent', 'Created At'),
        ];
    }

    /**
     * Gets query for [[InsAgent]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getInsAgent()
    {
        return $this->hasOne(InsAgent::className(), ['id' => 'ins_agent_id']);
    }
}
