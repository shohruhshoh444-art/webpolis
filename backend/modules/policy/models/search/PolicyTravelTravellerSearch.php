<?php

namespace backend\modules\policy\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use backend\modules\policy\models\PolicyTravelTraveller;

/**
 * PolicyTravelTravellerSearch represents the model behind the search form of `backend\modules\policy\models\PolicyTravelTraveller`.
 */
class PolicyTravelTravellerSearch extends PolicyTravelTraveller
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'policy_travel_id', 'created_at', 'updated_at'], 'integer'],
            [['first_name', 'surname', 'birthday', 'pass_sery', 'pass_num', 'pinfl', 'phone', 'email', 'address'], 'safe'],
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
        $query = PolicyTravelTraveller::find();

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
            'policy_travel_id' => $this->policy_travel_id,
            'birthday' => $this->birthday,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ]);

        $query->andFilterWhere(['ilike', 'first_name', $this->first_name])
            ->andFilterWhere(['ilike', 'surname', $this->surname])
            ->andFilterWhere(['ilike', 'pass_sery', $this->pass_sery])
            ->andFilterWhere(['ilike', 'pass_num', $this->pass_num])
            ->andFilterWhere(['ilike', 'pinfl', $this->pinfl])
            ->andFilterWhere(['ilike', 'phone', $this->phone])
            ->andFilterWhere(['ilike', 'email', $this->email])
            ->andFilterWhere(['ilike', 'address', $this->address]);

        return $dataProvider;
    }
}
