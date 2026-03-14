<?php

namespace common\models\crm;

use Yii;
use backend\modules\policy\models\PolicyOrder;
use common\models\data\DataPolicy;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "crm_job_item".
 *
 * @property int $id
 * @property int $job_id
 * @property int|null $order_id       @deprecated use policy_id instead
 * @property int|null $policy_id
 * @property int|null $crm_status_id
 * @property string|null $comment
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property CrmStatus $crmStatus
 * @property CrmJob $job
 * @property DataPolicy|null $dataPolicy
 * @property PolicyOrder|null $order  @deprecated
 */
class CrmJobItem extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'crm_job_item';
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
            [['job_id'], 'required'],
            [['job_id', 'order_id', 'policy_id', 'crm_status_id', 'created_at', 'updated_at'], 'integer'],
            [['comment'], 'string'],
            [['crm_status_id'], 'exist', 'skipOnError' => true, 'targetClass' => CrmStatus::class, 'targetAttribute' => ['crm_status_id' => 'id']],
            [['job_id'], 'exist', 'skipOnError' => true, 'targetClass' => CrmJob::class, 'targetAttribute' => ['job_id' => 'id']],
            [['policy_id'], 'exist', 'skipOnError' => true, 'targetClass' => DataPolicy::class, 'targetAttribute' => ['policy_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('app', 'ID'),
            'job_id' => Yii::t('app', 'Job ID'),
            'order_id' => Yii::t('app', 'Order ID'),
            'crm_status_id' => Yii::t('app', 'Status'),
            'comment' => Yii::t('app', 'Comment'),
            'created_at' => Yii::t('app', 'Created At'),
            'updated_at' => Yii::t('app', 'Updated At'),
        ];
    }

    /**
     * Gets query for [[CrmStatus]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCrmStatus()
    {
        return $this->hasOne(CrmStatus::class, ['id' => 'crm_status_id']);
    }

    /**
     * Gets query for [[Job]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getJob()
    {
        return $this->hasOne(CrmJob::class, ['id' => 'job_id']);
    }

    /**
     * Gets query for [[DataPolicy]].
     */
    public function getDataPolicy(): \yii\db\ActiveQuery
    {
        return $this->hasOne(DataPolicy::class, ['id' => 'policy_id']);
    }

    /**
     * Gets query for [[Order]].
     * @deprecated Use getDataPolicy() instead.
     */
    public function getOrder(): \yii\db\ActiveQuery
    {
        return $this->hasOne(PolicyOrder::class, ['id' => 'order_id']);
    }
}
