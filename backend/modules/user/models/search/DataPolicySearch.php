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
    public $start_date;
    public $end_date;
    public $region_name;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['region_id', 'region_name'], 'safe'],
            [['policy_series', 'policy_number', 'applicant_name', 'app_phone', 'vehicle_gov_number', 'owner_pinfl_inn', 'start_date', 'end_date', 'dateRange', 'crmStatus'], 'safe'],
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
            ->alias('dp')
            ->select(['dp.*', 'crm_job_item.crm_status_id'])
            ->leftJoin('crm_job_item', 'crm_job_item.policy_id = dp.id')
            ->leftJoin('handbook_fond_region', 'handbook_fond_region.territory_id = dp.region_id');

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['end_date' => SORT_DESC, 'id' => SORT_DESC]],
        ]);

        $dataProvider->sort->attributes['end_date'] = [
            'asc' => ['dp.end_date' => SORT_ASC],
            'desc' => ['dp.end_date' => SORT_DESC],
        ];

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        // Date range filter
        if (!empty($this->dateRange)) {
            list($this->pickerStartDate, $this->pickerEndDate) = explode(Yii::t('app', ' dan '), $this->dateRange);
            $query->andFilterWhere([
                'between',
                'dp.end_date',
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
                ['like', 'dp.policy_series', $series],
                ['like', 'dp.policy_number', $number]
            ]);
        }

        // Other filters
        $query->andFilterWhere(['like', 'dp.applicant_name', $this->applicant_name])
            ->andFilterWhere(['like', 'dp.app_phone', $this->app_phone])
            ->andFilterWhere(['like', 'dp.vehicle_gov_number', $this->vehicle_gov_number])
            ->andFilterWhere(['like', 'dp.owner_pinfl_inn', $this->owner_pinfl_inn])
            ->andFilterWhere(['=', 'dp.region_id', $this->region_id])
            ->andFilterWhere(['like', 'handbook_fond_region.name_uz', $this->region_name]);

        // Start date filter
        if ($this->start_date) {
            $query->andFilterWhere(['=', 'dp.start_date', $this->start_date]);
        }

        // CRM Status filter
        if ($this->crmStatus === 'assigned') {
            // Show only policies that have at least one CRM item with status
            $query->innerJoin('crm_job_item cji_assigned', 'cji_assigned.policy_id = dp.id')
                  ->andWhere(['not', ['cji_assigned.crm_status_id' => null]]);
        } elseif ($this->crmStatus === 'unassigned') {
            // Show only policies that don't have any CRM item with status
            // Use a subquery to check if there's any CRM item with status for this policy
            $query->leftJoin('crm_job_item cji_unassigned', 'cji_unassigned.policy_id = dp.id')
                  ->andWhere(['cji_unassigned.id' => null]);
        }

        // Regexp-style filters for partial matches
        $query->andFilterWhere(['like', 'dp.policy_series', $this->policy_series])
              ->andFilterWhere(['like', 'dp.policy_number', $this->policy_number])
              ->andFilterWhere(['like', 'dp.applicant_name', $this->applicant_name])
              ->andFilterWhere(['like', 'dp.app_phone', $this->app_phone])
              ->andFilterWhere(['like', 'dp.vehicle_gov_number', $this->vehicle_gov_number])
              ->andFilterWhere(['like', 'dp.owner_pinfl_inn', $this->owner_pinfl_inn]);

        return $dataProvider;
    }
}
