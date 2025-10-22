<?php

namespace backend\modules\policy\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use backend\modules\policy\models\PolicyAccidentTariff;

/**
 * PolicyAccidentTariffSearch represents the model behind the search form of `backend\modules\policy\models\PolicyAccidentTariff`.
 */
class PolicyAccidentTariffSearch extends PolicyAccidentTariff
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'ins_id', 'weight', 'status', 'created_at', 'updated_at'], 'integer'],
            [['name'], 'safe'],
            [['value'], 'number'],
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
        $query = PolicyAccidentTariff::find();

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
            'ins_id' => $this->ins_id,
            'value' => $this->value,
            'weight' => $this->weight,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ]);

        $query->andFilterWhere(['ilike', 'name', $this->name]);

        return $dataProvider;
    }
}
