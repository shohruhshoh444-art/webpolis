<?php

namespace backend\modules\policy\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "{{%policy_accident_insurer}}".
 *
 * @property int $id
 * @property int|null $policy_accident_id
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string|null $middle_name
 * @property string|null $birthday
 * @property string|null $pass_sery
 * @property string|null $pass_num
 * @property string|null $pass_issued_by
 * @property string|null $pass_issue_date
 * @property string|null $pinfl
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property int|null $resident_id
 * @property string|null $gender
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property string $fullName
 * @property string $fullPassNumber
 *
 * @property PolicyAccident $policyAccident
 */
class PolicyAccidentInsurer extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%policy_accident_insurer}}';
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
            [['first_name', 'last_name', 'middle_name', 'pass_sery', 'pass_num', ], 'required', 'message' => Yii::t('validation','Необходимо заполнить')],
            [['policy_accident_id', 'resident_id'], 'default', 'value' => null],
            [['policy_accident_id', 'resident_id'], 'integer'],
            [['birthday', 'pass_issue_date', 'created_at', 'updated_at'], 'safe'],
            [['first_name', 'last_name', 'middle_name', 'pass_sery', 'pass_num', 'pass_issued_by', 'pinfl', 'phone', 'email', 'address', 'gender'], 'string', 'max' => 255],
            [['policy_accident_id'], 'exist', 'skipOnError' => true, 'targetClass' => PolicyAccident::className(), 'targetAttribute' => ['policy_accident_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('policy', 'ID'),
            'policy_accident_id' => Yii::t('policy', 'Policy Accident ID'),
            'first_name' => Yii::t('policy', 'First Name'),
            'last_name' => Yii::t('policy', 'Last Name'),
            'middle_name' => Yii::t('policy', 'Middle Name'),
            'birthday' => Yii::t('policy', 'Birthday'),
            'pass_sery' => Yii::t('policy', 'Pass Sery'),
            'pass_num' => Yii::t('policy', 'Pass Num'),
            'pass_issued_by' => Yii::t('policy', 'Pass Issued By'),
            'pass_issue_date' => Yii::t('policy', 'Pass Issue Date'),
            'pinfl' => Yii::t('policy', 'Pinfl'),
            'phone' => Yii::t('policy', 'Phone'),
            'email' => Yii::t('policy', 'Email'),
            'address' => Yii::t('policy', 'Address'),
            'resident_id' => Yii::t('policy', 'Resident ID'),
            'gender' => Yii::t('policy', 'Gender'),
            'created_at' => Yii::t('policy', 'Created At'),
            'updated_at' => Yii::t('policy', 'Updated At'),
        ];
    }

    /**
     * @return string
     */
    public function getFullName()
    {
        return $this->last_name . ' ' . $this->first_name .' ' . $this->middle_name;
    }

    /**
     * @return string
     */
    public function getFullPassNumber()
    {
        $full_string = $this->pass_sery ?: null;
        $full_string .= (!empty($this->pass_num)) ? ' '.$this->pass_num : null;
        return $full_string;
    }

    /**
     * Gets query for [[PolicyAccident]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPolicyAccident()
    {
        return $this->hasOne(PolicyAccident::className(), ['id' => 'policy_accident_id']);
    }
}
