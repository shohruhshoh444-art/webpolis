<?php

namespace common\models\data;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use yii\behaviors\BlameableBehavior;
use common\models\crm\CrmJobItem;
use common\models\crm\CrmStatus;
use backend\modules\handbook\models\HandbookFondRegion;

/**
 * ActiveRecord for `data_policy` table.
 *
 * @property int         $id
 * @property string      $policy_series
 * @property string      $policy_number
 * @property string|null $start_date
 * @property string|null $end_date
 * @property string|null $applicant_name
 * @property string|null $app_phone
 * @property string|null $vehicle_gov_number
 * @property string|null $owner_pinfl_inn
 * @property int         $drivers_count
 * @property bool        $driver_limit_id
 * @property int|null    $region_id
 * @property int|null    $created_by
 * @property int|null    $updated_by
 * @property int|null    $created_at
 * @property int|null    $updated_at
 *
 * @property DataVehicle|null      $vehicle
 * @property DataPolicyDriver[]    $policyDrivers
 * @property DataSubject[]         $drivers
 */
class DataPolicy extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return '{{%data_policy}}';
    }

    /**
     * {@inheritdoc}
     */
    public function formName()
    {
        return 'DataPolicy';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
            BlameableBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['policy_series', 'policy_number'], 'required'],
            [['policy_series'], 'string', 'max' => 10],
            [['policy_number'], 'string', 'max' => 10],
            [['start_date', 'end_date'], 'date', 'format' => 'php:Y-m-d'],
            [['applicant_name'], 'string', 'max' => 255],
            [['app_phone'], 'string', 'max' => 100],
            [['vehicle_gov_number', 'owner_pinfl_inn'], 'string', 'max' => 64],
            [['drivers_count'], 'integer'],
            [['driver_limit_id'], 'boolean'],
            [['region_id', 'created_by', 'updated_by', 'created_at', 'updated_at'], 'integer'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'id'                 => Yii::t('app', 'ID'),
            'policy_series'      => Yii::t('app', 'Policy Series'),
            'policy_number'      => Yii::t('app', 'Policy Number'),
            'start_date'         => Yii::t('app', 'Start Date'),
            'end_date'           => Yii::t('app', 'End Date'),
            'applicant_name'     => Yii::t('app', 'Applicant'),
            'app_phone'          => Yii::t('app', 'Phone'),
            'vehicle_gov_number' => Yii::t('app', 'Gov. Number'),
            'owner_pinfl_inn'    => Yii::t('app', 'PINFL / INN'),
            'drivers_count'      => Yii::t('app', 'Drivers Count'),
            'region_id'          => Yii::t('app', 'Region'),
        ];
    }

    // ─── Relations ────────────────────────────────────────────────────────────

    /**
     * Vehicle info (joined via vehicle_gov_number unique index).
     */
    public function getVehicle(): \yii\db\ActiveQuery
    {
        return $this->hasOne(DataVehicle::class, ['vehicle_gov_number' => 'vehicle_gov_number']);
    }

    /**
     * Pivot rows.
     */
    public function getPolicyDrivers(): \yii\db\ActiveQuery
    {
        return $this->hasMany(DataPolicyDriver::class, ['policy_id' => 'id']);
    }

    /**
     * Driver subjects (persons).
     */
    public function getDrivers(): \yii\db\ActiveQuery
    {
        return $this->hasMany(DataSubject::class, ['id' => 'subject_id'])
            ->via('policyDrivers');
    }

    /**
     * Latest CRM job item for this policy (for CRM status display).
     */
    public function getLatestCrmJobItem(): \yii\db\ActiveQuery
    {
        return $this->hasOne(CrmJobItem::class, ['policy_id' => 'id'])
            ->orderBy(['id' => SORT_DESC]);
    }

    /**
     * Region (territory) relation.
     */
    public function getRegion(): \yii\db\ActiveQuery
    {
        return $this->hasOne(HandbookFondRegion::class, ['ins_id' => 'region_id']);
    }

    /**
     * Get latest CRM status for this policy (helper method for view display).
     */
    public function getCrmStatusLabel(): ?string
    {
        $item = $this->latestCrmJobItem;
        if (!$item || !$item->crmStatus) {
            return null;
        }
        $color = $item->crmStatus->type == CrmStatus::TYPE_ACTIVE ? 'warning' : 'success';
        return '<span class="label label-' . $color . '">' . htmlspecialchars($item->crmStatus->name) . '</span>';
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Returns the full policy number string: "series / number".
     */
    public function getPolicyFullNumber(): string
    {
        return trim($this->policy_series . ' / ' . $this->policy_number, ' /');
    }

    /**
     * Days remaining until end_date. Negative = already expired.
     */
    public function getDaysUntilExpiry(): ?int
    {
        if (!$this->end_date) {
            return null;
        }
        $today = new \DateTime('today');
        $end   = new \DateTime($this->end_date);
        return (int)$today->diff($end)->format('%r%a');
    }

    /**
     * Badge colour for expiry (Bootstrap/AdminLTE label suffix).
     */
    public function getExpiryLabelClass(): string
    {
        $days = $this->getDaysUntilExpiry();
        if ($days === null)    return 'default';
        if ($days < 0)         return 'danger';
        if ($days <= 30)       return 'warning';
        return 'success';
    }

    /**
     * Returns the URL for the "Renew" action.
     *
     * If a PolicyOsgo row for this policy_series/policy_number already exists in
     * the local DB, we can use _model_encrypt($policyOsgo) which is what
     * OsgoController::actionForm expects.
     *
     * Otherwise we redirect to the calculate page pre-filled with the vehicle
     * gov number (the user can then go through the normal flow).
     *
     * @return string URL string
     */
    public function getRenewUrl(): string
    {
        if ($this->policy_series && $this->policy_number) {
            $policyOsgo = \backend\modules\policy\models\PolicyOsgo::find()
                ->where([
                    'policy_series' => $this->policy_series,
                    'policy_number' => $this->policy_number,
                ])
                ->orderBy(['id' => SORT_DESC])
                ->one();

            if ($policyOsgo) {
                return \yii\helpers\Url::to(['/policy/osgo/form', 'h' => _model_encrypt($policyOsgo)]);
            }
        }

        // Return URL with encrypted DataPolicy, actionForm will extract the rest
        return \yii\helpers\Url::to(['/policy/osgo/form', 'h' => _model_encrypt($this)]);
    }
}
