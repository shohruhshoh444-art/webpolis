<?php

namespace backend\models\post;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use backend\models\post\ContestWinner;

/**
 * ContestWinnerSearch represents the model behind the search form of `backend\models\post\ContestWinner`.
 */
class ContestWinnerSearch extends ContestWinner
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'post_id', 'user_id', 'status', 'created_by', 'updated_by', 'created_at', 'updated_at', 'weight'], 'integer'],
            [['prize_text'], 'safe'],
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
        $query = ContestWinner::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort'=> ['defaultOrder' => ['weight' => SORT_ASC, 'id' => SORT_DESC]],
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
            'post_id' => $this->post_id,
            'user_id' => $this->user_id,
            'status' => $this->status,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'weight' => $this->weight,
        ]);

        $query->andFilterWhere(['ilike', 'prize_text', $this->prize_text]);

        return $dataProvider;
    }
}
