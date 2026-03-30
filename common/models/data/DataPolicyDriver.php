<?php

namespace common\models\data;

use yii\db\ActiveRecord;

/**
 * ActiveRecord for `data_policy_driver` pivot table.
 *
 * @property int $id
 * @property int $policy_id
 * @property int $subject_id
 * @property int|null $created_at
 *
 * @property DataPolicy $policy
 * @property DataSubject $subject
 */
class DataPolicyDriver extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%data_policy_driver}}';
    }

    public function rules(): array
    {
        return [
            [['policy_id', 'subject_id'], 'required'],
            [['policy_id', 'subject_id', 'created_at'], 'integer'],
        ];
    }

    public function getPolicy(): \yii\db\ActiveQuery
    {
        return $this->hasOne(DataPolicy::class, ['id' => 'policy_id']);
    }

    public function getSubject(): \yii\db\ActiveQuery
    {
        return $this->hasOne(DataSubject::class, ['id' => 'subject_id']);
    }
}
