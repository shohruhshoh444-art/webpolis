<?php

namespace frontend\modules\agent\models\search;

use common\library\payment\models\PaymentTransaction;
use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use backend\modules\policy\models\PolicyAccident;

/**
 * PolicyAccidentSearch represents the model behind the search form of `backend\modules\policy\models\PolicyAccident`.
 */
class PolicyAccidentSearch extends PolicyAccident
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
            [['id', 'region_id', 'district', 'source', 'bot_user_id', 'ins_anketa_id', 'ins_agent_id', 'ins_policy_id', 'status', 'created_by', 'updated_by'], 'integer'],
            [['company_id', 'policy_series', 'policy_number', 'app_first_name', 'app_last_name', 'app_middle_name', 'app_birthday', 'app_pinfl', 'app_pass_sery', 'app_pass_num', 'app_pass_issued_by', 'app_pass_issue_date', 'app_phone', 'app_email', 'app_address', 'app_gender', 'uuid_ins', 'ins_log', 'updated_at', 'dateRange'], 'safe'],
            [['amount_uzs', 'amount_usd'], 'number'],
            [['created_at','start_date','end_date',], 'date','format' => 'php:Y-m-d'],
            [['payment_type', 'payment_status', 'type'], 'safe'],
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
    public function search($params, $type = null)
    {

        $userID = Yii::$app->user->id;
        $query = PolicyAccident::find()->andWhere(['created_by' => $userID]);

        if ($type !== null) {
            $query->andFilterWhere(['policy_accident.type' => $type]);
        }

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort'=> ['defaultOrder' => ['id' => SORT_DESC]],
        ]);

//        $query->joinWith(['policyOrder' => function ($q) {
//            return $q->andWhere(['payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]);
//        }]);

        $this->load($params);

        if (empty($this->dateRange)) {
            $startDate = date('01.m.Y');
            $endDate = date('d.m.Y');
            $this->dateRange = "$startDate dan $endDate";
        }

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'policy_accident.id' => $this->id,
            'policy_accident.type' => $this->type,
            'policy_accident.start_date' => $this->start_date,
            'policy_accident.end_date' => $this->end_date,
            'policy_accident.amount_uzs' => $this->amount_uzs,
            'amount_usd' => $this->amount_usd,
            'region_id' => $this->region_id,
            'district' => $this->district,
            'app_birthday' => $this->app_birthday,
            'app_pass_issue_date' => $this->app_pass_issue_date,
            'source' => $this->source,
            'bot_user_id' => $this->bot_user_id,
            'ins_anketa_id' => $this->ins_anketa_id,
            'ins_agent_id' => $this->ins_agent_id,
            'ins_policy_id' => $this->ins_policy_id,
            'policy_accident.status' => $this->status,
            'policy_accident.created_by' => $this->created_by,
            'policy_accident.updated_by' => $this->updated_by,
        ]);

        if (!empty($this->dateRange)) {
            list($this->pickerStartDate, $this->pickerEndDate) = explode(Yii::t('app', ' dan '), $this->dateRange);
            $query->andFilterWhere([
                'between', "policy_accident.created_at", 
                date('Y-m-d H:i:s', strtotime($this->pickerStartDate . ' 00:00:00')), 
                date('Y-m-d H:i:s', strtotime($this->pickerEndDate . ' 23:59:59'))
            ]);
        }

        $query->andFilterWhere(["DATE(policy_accident.created_at)" => $this->created_at]);

        $query->andFilterWhere(['ilike', 'policy_series', $this->policy_series])
            ->andFilterWhere(['ilike', 'policy_number', $this->policy_number])
            ->andFilterWhere(['ilike', 'app_first_name', $this->app_first_name])
            ->andFilterWhere(['ilike', 'app_last_name', $this->app_last_name])
            ->andFilterWhere(['ilike', 'app_middle_name', $this->app_middle_name])
            ->andFilterWhere(['ilike', 'app_pinfl', $this->app_pinfl])
            ->andFilterWhere(['ilike', 'app_pass_sery', $this->app_pass_sery])
            ->andFilterWhere(['ilike', 'app_pass_num', $this->app_pass_num])
            ->andFilterWhere(['ilike', 'app_pass_issued_by', $this->app_pass_issued_by])
            ->andFilterWhere(['ilike', 'app_phone', $this->app_phone])
            ->andFilterWhere(['ilike', 'app_email', $this->app_email])
            ->andFilterWhere(['ilike', 'app_address', $this->app_address])
            ->andFilterWhere(['ilike', 'app_gender', $this->app_gender])
            ->andFilterWhere(['ilike', 'uuid_ins', $this->uuid_ins])
            ->andFilterWhere(['ilike', 'ins_log', $this->ins_log]);

        return $dataProvider;
    }
}
