<?php

namespace backend\modules\policy\models\search;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use backend\modules\policy\models\PolicyTravel;

/**
 * PolicyTravelSearch represents the model behind the search form of `backend\modules\policy\models\PolicyTravel`.
 */
class PolicyTravelSearch extends PolicyTravel
{
    public $payment_type = null;
    public $payment_status = null;
    public $dateRange;
    public $pickerStartDate;
    public $pickerEndDate;


    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'days', 'purpose_id', 'program_id', 'abroad_group', 'ins_anketa_id', 'ins_policy_id', 'status', 'created_by', 'updated_by', 'updated_at'], 'integer'],
            [['start_date', 'end_date', 'policy_series', 'policy_number', 'app_name', 'app_birthday', 'app_pinfl', 'app_pass_sery', 'app_pass_num', 'app_phone', 'app_email', 'app_address', 'source'], 'safe'],
            [['amount_uzs', 'amount_usd'], 'number'],
            [['is_family'], 'boolean'],
            [['payment_type', 'payment_status','created_at', 'dataRange',], 'safe'],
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
        $query = PolicyTravel::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
        ]);
        $dataProvider->sort->attributes['payment_type'] = [
            'asc' => ['policy_order.payment_type' => SORT_ASC],
            'desc' => ['policy_order.payment_type' => SORT_DESC],
        ];
        $query->joinWith(['policyOrder']);
        // Lets do the same with country now
        $dataProvider->sort->attributes['payment_status'] = [
            'asc' => ['policy_order.payment_status' => SORT_ASC],
            'desc' => ['policy_order.payment_status' => SORT_DESC],
        ];
        $this->load($params);

        // Agar dateRange bo'sh bo‘lsa, uni joriy oyning boshidan bugungi sanagacha o‘rnatamiz
        if (empty($this->dateRange)) {
            $startDate = date('01.m.Y'); // Joriy oyning birinchi kuni
            $endDate = date('d.m.Y'); // Bugungi sana
            $this->dateRange = "$startDate dan $endDate";
        }


        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        if (!empty($this->dateRange)) {
            list($this->pickerStartDate, $this->pickerEndDate) = explode(Yii::t('app', ' dan '), $this->dateRange);
            $query->andFilterWhere([
                'between', "policy_order.created_at", strtotime($this->pickerStartDate . ' 00:00:00'), strtotime($this->pickerEndDate . ' 23:59:59')
            ]);
        }
        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'days' => $this->days,
            'amount_uzs' => $this->amount_uzs,
            'amount_usd' => $this->amount_usd,
            'purpose_id' => $this->purpose_id,
            'program_id' => $this->program_id,
            'abroad_group' => $this->abroad_group,
            'is_family' => $this->is_family,
            'app_birthday' => $this->app_birthday,
            'ins_anketa_id' => $this->ins_anketa_id,
            'ins_policy_id' => $this->ins_policy_id,
            'status' => $this->status,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ])->andFilterWhere(["to_timestamp(policy_travel.created_at)::date" => $this->created_at])
            ->andFilterWhere([
                'policy_order.payment_type' => $this->payment_type,
                'policy_order.payment_status' => $this->payment_status,
            ]);

        $query->andFilterWhere(['ilike', 'policy_series', $this->policy_series])
            ->andFilterWhere(['ilike', 'policy_number', $this->policy_number])
            ->andFilterWhere(['ilike', 'app_name', $this->app_name])
            ->andFilterWhere(['ilike', 'app_pinfl', $this->app_pinfl])
            ->andFilterWhere(['ilike', 'app_pass_sery', $this->app_pass_sery])
            ->andFilterWhere(['ilike', 'app_pass_num', $this->app_pass_num])
            ->andFilterWhere(['ilike', 'app_phone', $this->app_phone])
            ->andFilterWhere(['ilike', 'app_email', $this->app_email])
            ->andFilterWhere(['ilike', 'app_address', $this->app_address])
            ->andFilterWhere(['ilike', 'source', $this->source]);

        return $dataProvider;
    }
}
