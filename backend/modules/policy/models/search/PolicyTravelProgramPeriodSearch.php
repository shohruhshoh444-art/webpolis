<?php

namespace backend\modules\policy\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use backend\modules\policy\models\PolicyTravelProgramPeriod;

/**
 * PolicyTravelProgramPeriodSearch represents the model behind the search form of `backend\modules\policy\models\PolicyTravelProgramPeriod`.
 */
class PolicyTravelProgramPeriodSearch extends PolicyTravelProgramPeriod
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'policy_travel_program_id', 'day_min', 'day_max', 'weight', 'status', 'created_at', 'updated_at'], 'integer'],
            [['value'], 'number'],
            [['is_fixed'], 'boolean'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = PolicyTravelProgramPeriod::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'policy_travel_program_id' => $this->policy_travel_program_id,
            'day_min' => $this->day_min,
            'day_max' => $this->day_max,
            'value' => $this->value,
            'is_fixed' => $this->is_fixed,
            'weight' => $this->weight,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ]);

        return $dataProvider;
    }
}
