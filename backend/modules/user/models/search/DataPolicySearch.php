<?php

namespace backend\modules\user\models\search;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\data\DataPolicy;
use backend\modules\handbook\models\HandbookFondRegion;

class DataPolicySearch extends Model
{
    public $dateRange;
    public $pickerStartDate;
    public $pickerEndDate;

    public $crmStatus;

    public $policy_series;
    public $policy_number;
    public $applicant_name;
    public $app_phone;
    public $vehicle_gov_number;
    public $owner_pinfl_inn;
    public $region_id;
    public $id;
    public $drivers_count;
    public $created_by;
    public $updated_by;
    public $policy_id;
    public $start_date;
    public $end_date;
    public $driver_limit_id;
    public $region_name;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'region_id', 'drivers_count', 'created_by', 'updated_by', 'policy_id'], 'integer'],
            [['policy_series', 'policy_number', 'applicant_name', 'app_phone', 'vehicle_gov_number', 'owner_pinfl_inn', 'start_date', 'end_date', 'dateRange', 'crmStatus', 'driver_limit_id', 'region_name'], 'safe'],
        ];
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = DataPolicy::find()
            ->select(['data_policy.*', 'crm_job_item.crm_status_id'])
            ->leftJoin('crm_job_item', 'crm_job_item.policy_id = data_policy.id')
            ->leftJoin('handbook_fond_region', 'handbook_fond_region.territory_id = data_policy.region_id');

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['data_policy.end_date' => SORT_DESC, 'data_policy.id' => SORT_DESC],
                'attributes' => [
                    'end_date' => [
                        'asc' => ['data_policy.end_date' => SORT_ASC],
                        'desc' => ['data_policy.end_date' => SORT_DESC],
                    ],
                    'id' => [
                        'asc' => ['data_policy.id' => SORT_ASC],
                        'desc' => ['data_policy.id' => SORT_DESC],
                    ],
                ],
            ],
            'pagination' => [
                'pageSize' => 30,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        // Configure sort attributes for end_date and id
        $dataProvider->sort->attributes['end_date'] = [
            'asc' => ['data_policy.end_date' => SORT_ASC],
            'desc' => ['data_policy.end_date' => SORT_DESC],
        ];
        $dataProvider->sort->attributes['id'] = [
            'asc' => ['data_policy.id' => SORT_ASC],
            'desc' => ['data_policy.id' => SORT_DESC],
        ];
        $dataProvider->sort->defaultOrder = ['data_policy.end_date' => SORT_DESC, 'data_policy.id' => SORT_DESC];

        // Date range filter
        if (!empty($this->dateRange)) {
            list($this->pickerStartDate, $this->pickerEndDate) = explode(Yii::t('app', ' dan '), $this->dateRange);
            $query->andFilterWhere([
                'between',
                'data_policy.end_date',
                strtotime($this->pickerStartDate . ' 00:00:00'),
                strtotime($this->pickerEndDate . ' 23:59:59')
            ]);
        }

        // Policy number filter (series + number)
        if ($this->policy_series || $this->policy_number) {
            $series = $this->policy_series ? $this->policy_series : '';
            $number = $this->policy_number ? $this->policy_number : '';
            $query->andFilterWhere([
                'and',
                ['like', 'data_policy.policy_series', $series],
                ['like', 'data_policy.policy_number', $number]
            ]);
        }

        // Other filters
        $query->andFilterWhere(['=', 'data_policy.id', $this->id])
            ->andFilterWhere(['like', 'data_policy.applicant_name', $this->applicant_name])
            ->andFilterWhere(['like', 'data_policy.app_phone', $this->app_phone])
            ->andFilterWhere(['like', 'data_policy.vehicle_gov_number', $this->vehicle_gov_number])
            ->andFilterWhere(['like', 'data_policy.owner_pinfl_inn', $this->owner_pinfl_inn])
            ->andFilterWhere(['=', 'data_policy.region_id', $this->region_id])
            ->andFilterWhere(['like', 'handbook_fond_region.name_uz', $this->region_name])
            ->andFilterWhere(['=', 'data_policy.drivers_count', $this->drivers_count])
            ->andFilterWhere(['=', 'data_policy.driver_limit_id', $this->driver_limit_id]);

        // Start date filter
        if ($this->start_date) {
            $query->andFilterWhere(['=', 'data_policy.start_date', $this->start_date]);
        }

        // CRM Status filter
        if ($this->crmStatus === 'assigned') {
            // Show only policies that have at least one CRM item with status
            $query->innerJoin('crm_job_item cji_assigned', 'cji_assigned.policy_id = data_policy.id')
                  ->andWhere(['not', ['cji_assigned.crm_status_id' => null]]);
        } elseif ($this->crmStatus === 'unassigned') {
            // Show only policies that don't have any CRM item with status
            // Use a subquery to check if there's any CRM item with status for this policy
            $query->leftJoin('crm_job_item cji_unassigned', 'cji_unassigned.policy_id = data_policy.id')
                  ->andWhere(['cji_unassigned.id' => null]);
        }

        // Regexp-style filters for partial matches
        $query->andFilterWhere(['like', 'data_policy.policy_series', $this->policy_series])
              ->andFilterWhere(['like', 'data_policy.policy_number', $this->policy_number])
              ->andFilterWhere(['like', 'data_policy.applicant_name', $this->applicant_name])
              ->andFilterWhere(['like', 'data_policy.app_phone', $this->app_phone])
              ->andFilterWhere(['like', 'data_policy.vehicle_gov_number', $this->vehicle_gov_number])
              ->andFilterWhere(['like', 'data_policy.owner_pinfl_inn', $this->owner_pinfl_inn]);

        return $dataProvider;
    }
}
