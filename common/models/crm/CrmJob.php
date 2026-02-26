<?php

namespace common\models\crm;

use Yii;
use common\models\User;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "crm_job".
 *
 * @property int $id
 * @property int $agent_id
 * @property int|null $status 1=Active, 2=Closed
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int|null $closed_at
 *
 * @property User $agent
 * @property CrmJobItem[] $crmJobItems
 */
class CrmJob extends \yii\db\ActiveRecord
{
    const STATUS_ACTIVE = 1;
    const STATUS_CLOSED = 2;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'crm_job';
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
            [['agent_id'], 'required'],
            [['agent_id', 'status', 'created_at', 'updated_at', 'closed_at'], 'integer'],
            [['agent_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['agent_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'agent_id' => Yii::t('app', 'Agent'),
            'status' => Yii::t('app', 'Status'),
            'created_at' => Yii::t('app', 'Created At'),
            'updated_at' => Yii::t('app', 'Updated At'),
            'closed_at' => Yii::t('app', 'Closed At'),
        ];
    }

    /**
     * Gets query for [[Agent]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAgent()
    {
        return $this->hasOne(User::class, ['id' => 'agent_id']);
    }

    /**
     * Gets query for [[CrmJobItems]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCrmJobItems()
    {
        return $this->hasMany(CrmJobItem::class, ['job_id' => 'id']);
    }

    /**
     * Checks if all items in this job have a status assigned.
     * @return bool
     */
    public function isFullyProcessed()
    {
        $totalItems = $this->getCrmJobItems()->count();
        $processedItems = $this->getCrmJobItems()->where(['not', ['crm_status_id' => null]])->count();
        return $totalItems > 0 && $totalItems == $processedItems;
    }
}
