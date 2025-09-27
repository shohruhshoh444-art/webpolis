<?php

namespace backend\models\ads;

use common\models\User;
use Yii;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "ads".
 *
 * @property int $id
 * @property string|null $title
 * @property int|null $agent_id
 * @property bool|null $is_active
 * @property string|null $given_date
 * @property string|null $finish_date
 *
 * @property User $agent
 */
class Ads extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'ads';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['agent_id'], 'integer'],
            [['is_active'], 'boolean'],
            [['given_date', 'finish_date'], 'safe'],
            [['title'], 'string', 'max' => 255],
            [['agent_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['agent_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('backend', 'ID'),
            'title' => Yii::t('backend', 'Title'),
            'agent_id' => Yii::t('backend', 'Agent ID'),
            'is_active' => Yii::t('backend', 'Is Active'),
            'given_date' => Yii::t('backend', 'Given Date'),
            'finish_date' => Yii::t('backend', 'Finish Date'),
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getAgent()
    {
        return $this->hasOne(User::className(), ['id' => 'agent_id']);
    }

    /**
     * @return bool
     */
    public function isActive()
    {
        if ($this->finish_date === null) {
            return $this->is_active;
        }

        return $this->is_active && strtotime($this->finish_date) >= time();
    }
}
