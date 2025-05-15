<?php

namespace backend\modules\policy\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use backend\modules\policy\models\PolicyTravelProgramToCountry;

/**
 * PolicyTravelProgramToCountrySearch represents the model behind the search form of `backend\modules\policy\models\PolicyTravelProgramToCountry`.
 */
class PolicyTravelProgramToCountrySearch extends PolicyTravelProgramToCountry
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'policy_travel_program_id', 'country_id', 'created_at'], 'integer'],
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
        $query = PolicyTravelProgramToCountry::find();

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
            'country_id' => $this->country_id,
            'created_at' => $this->created_at,
        ]);

        return $dataProvider;
    }
}
