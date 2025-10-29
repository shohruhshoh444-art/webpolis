<?php

namespace backend\models\ads;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use backend\models\ads\Ads;

/**
 * AdsSearch represents the model behind the search form of `backend\models\ads\Ads`.
 */
class AdsSearch extends Ads
{
    public $agent_phone;
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'agent_id'], 'integer'],
            [['title', 'given_date', 'finish_date', 'agent_phone'], 'safe'],
            [['is_active'], 'boolean'],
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
        $query = Ads::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $query->joinWith(['agent']);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'is_active' => $this->is_active,
            'given_date' => $this->given_date,
            'finish_date' => $this->finish_date,
        ]);

        $query->andFilterWhere(['ilike', 'title', $this->title]);
        $query->andFilterWhere(['like', 'user.phone', $this->agent_phone]);

        return $dataProvider;
    }
}
