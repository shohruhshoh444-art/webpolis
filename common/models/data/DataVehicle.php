<?php

namespace common\models\data;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;

/**
 * ActiveRecord for `data_vehicle` table.
 *
 * @property int         $id
 * @property int|null    $territory_id
 * @property int|null    $region_id
 * @property int|null    $district_id
 * @property string|null $owner_orgname
 * @property string|null $owner_pinfl_inn
 * @property int|null    $owner_fy
 * @property string|null $vehicle_gov_number
 * @property string|null $tech_pass_series
 * @property string|null $tech_pass_number
 * @property string|null $tech_pass_issue_date
 * @property string|null $vehicle_model_name
 * @property int|null    $vehicle_marka_id
 * @property int|null    $vehicle_model_id
 * @property int|null    $vehicle_type_id
 * @property string|null $vehicle_type_uuid
 * @property int|null    $vehicle_issue_year
 * @property string|null $vehicle_body_number
 * @property string|null $vehicle_engine_number
 * @property int         $vehicle_seats_count
 * @property int|null    $vehicle_owner_type
 * @property string|null $country
 * @property int|null    $created_by
 * @property int|null    $updated_by
 * @property int|null    $created_at
 * @property int|null    $updated_at
 */
class DataVehicle extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%data_vehicle}}';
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
            [['territory_id', 'region_id', 'district_id', 'owner_fy', 'vehicle_marka_id', 'vehicle_model_id',
              'vehicle_type_id', 'vehicle_issue_year', 'vehicle_seats_count', 'vehicle_owner_type',
              'created_by', 'updated_by', 'created_at', 'updated_at'], 'integer'],
            [['owner_orgname', 'vehicle_model_name', 'vehicle_body_number', 'vehicle_engine_number',
              'vehicle_type_uuid', 'country'], 'string', 'max' => 255],
            [['owner_pinfl_inn', 'tech_pass_series', 'tech_pass_number', 'vehicle_gov_number'], 'string', 'max' => 64],
            [['tech_pass_issue_date'], 'date', 'format' => 'php:Y-m-d'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'vehicle_gov_number'  => Yii::t('app', 'Gov. Number'),
            'vehicle_model_name'  => Yii::t('app', 'Model'),
            'vehicle_issue_year'  => Yii::t('app', 'Year'),
            'tech_pass_series'    => Yii::t('app', 'Tech. Pass. Series'),
            'tech_pass_number'    => Yii::t('app', 'Tech. Pass. Number'),
            'region_id'           => Yii::t('app', 'Region'),
        ];
    }
}
