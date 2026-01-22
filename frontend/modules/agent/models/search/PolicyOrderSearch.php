<?php

namespace frontend\modules\agent\models\search;

use common\library\payment\models\PaymentTransaction;
use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use backend\modules\policy\models\PolicyOrder;

/**
 * PolicyOrderSearch represents the model behind the search form of `backend\modules\policy\models\PolicyOrder`.
 */
class PolicyOrderSearch extends PolicyOrder
{
    public $dateRange;
    public $pickerStartDate;
    public $pickerEndDate;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'user_id', 'revision_id', 'payment_status', 'status',  'updated_at'], 'integer'],
            [['session_id', 'revision_model', 'first_name', 'last_name', 'phone', 'payment_type', 'comment','created_at','dateRange','type','company_id'], 'safe'],
            [['total_amount', 'agent_percent'], 'number'],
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
        $query = PolicyOrder::find()->andWhere(['payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]);
        if (!Yii::$app->user->isGuest)
        {
            $userID = Yii::$app->user->id;
            $query->andWhere(['user_id' => $userID]);
        }

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort'=> ['defaultOrder' => ['id' => SORT_DESC]],
        ]);

        $this->load($params);

        // Agar dateRange bo'sh bo‘lsa, uni joriy oyning boshidan bugungi sanagacha o‘rnatamiz
        if (empty($this->dateRange)) {
            $startDate = date('01.m.Y'); // Joriy oyning birinchi kuni
            $endDate = date('d.m.Y'); // Bugungi sana
            $this->dateRange = "$startDate" . Yii::t('app', ' dan ') . "$endDate";
        }

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }
        if (!empty($this->dateRange)){
            list($this->pickerStartDate,$this->pickerEndDate) = explode(Yii::t('app',' dan '),$this->dateRange);
            $query->andFilterWhere([
                'between',"created_at",strtotime($this->pickerStartDate.' 00:00:00'),strtotime($this->pickerEndDate.' 23:59:59')
            ]);
        }
        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'policy_order.user_id' => $this->user_id,
            'policy_order.company_id' => $this->company_id,
            'revision_id' => $this->revision_id,
            'total_amount' => $this->total_amount,
            'payment_status' => $this->payment_status,
            'policy_order.status' => $this->status,
            'agent_percent' => $this->agent_percent,
            'type' => $this->type,
        ])->andFilterWhere(["to_timestamp(policy_order.created_at)::date" => $this->created_at]);

        $query->andFilterWhere(['ilike', 'session_id', $this->session_id])
            ->andFilterWhere(['ilike', 'revision_model', $this->revision_model])
            ->andFilterWhere(['ilike', 'first_name', $this->first_name])
            ->andFilterWhere(['ilike', 'last_name', $this->last_name])
            ->andFilterWhere(['ilike', 'phone', $this->phone])
            ->andFilterWhere(['ilike', 'payment_type', $this->payment_type])
            ->andFilterWhere(['ilike', 'comment', $this->comment]);

        return $dataProvider;
    }
}
