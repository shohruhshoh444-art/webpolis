<?php

namespace backend\models\rent;

use common\components\Utils;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use backend\models\rent\Rent;

/**
 * RentSearch represents the model behind the search form of `backend\models\rent\Rent`.
 */
class RentSearch extends Rent
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'item_price', 'to_user_id', 'from_user_id'], 'integer'],
            [['item_name', 'due_date', 'given_date'], 'safe'],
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
        $query = Rent::find();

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


        if (!empty($this->due_date)) {
            $query->andFilterWhere(['due_date' => $this->due_date]);
        }

        if (!empty($this->given_date)) {
            $query->andFilterWhere(['given_date' => $this->given_date]);
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'item_price' => $this->item_price,
            'to_user_id' => $this->to_user_id,
            'from_user_id' => $this->from_user_id,
        ]);

        $query->andFilterWhere(['ilike', 'item_name', $this->item_name]);

        return $dataProvider;
    }
}
