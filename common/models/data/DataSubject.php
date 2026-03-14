<?php

namespace common\models\data;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;

/**
 * ActiveRecord for `data_subject` table.
 *
 * @property int         $id
 * @property int         $subject_type   0=person, 1=legal
 * @property string|null $org_name
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string|null $middle_name
 * @property string|null $pinfl_inn
 * @property string|null $pass_sery
 * @property string|null $pass_num
 * @property string|null $birthday
 * @property string|null $pass_issued_by
 * @property string|null $pass_issue_date
 * @property string|null $license_series
 * @property string|null $license_number
 * @property string|null $license_issue_date
 * @property string|null $region_id
 * @property string|null $district_id
 * @property string|null $region_uuid
 * @property string|null $district_uuid
 * @property string|null $address
 * @property string|null $phone
 * @property int|null    $resident_id
 * @property string      $gender
 * @property int|null    $created_by
 * @property int|null    $updated_by
 * @property int|null    $created_at
 * @property int|null    $updated_at
 */
class DataSubject extends ActiveRecord
{
    const TYPE_PERSON = 0;
    const TYPE_LEGAL  = 1;

    public static function tableName(): string
    {
        return '{{%data_subject}}';
    }

    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
            BlameableBehavior::class,
        ];
    }

    public function rules(): array
    {
        return [
            [['subject_type'], 'in', 'range' => [self::TYPE_PERSON, self::TYPE_LEGAL]],
            [['first_name', 'last_name', 'middle_name', 'org_name', 'pass_issued_by', 'address'], 'string', 'max' => 255],
            [['pinfl_inn', 'pass_sery', 'pass_num', 'license_series', 'license_number'], 'string', 'max' => 50],
            [['phone'], 'string', 'max' => 100],
            [['birthday', 'pass_issue_date', 'license_issue_date'], 'date', 'format' => 'php:Y-m-d'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'first_name'  => Yii::t('app', 'First Name'),
            'last_name'   => Yii::t('app', 'Last Name'),
            'middle_name' => Yii::t('app', 'Middle Name'),
            'org_name'    => Yii::t('app', 'Organization'),
            'pinfl_inn'   => Yii::t('app', 'PINFL / INN'),
            'phone'       => Yii::t('app', 'Phone'),
        ];
    }

    /**
     * Returns a readable full name (person or org).
     */
    public function getFullName(): string
    {
        if ($this->subject_type === self::TYPE_LEGAL) {
            return (string)$this->org_name;
        }
        return trim(implode(' ', array_filter([$this->last_name, $this->first_name, $this->middle_name])));
    }
}
