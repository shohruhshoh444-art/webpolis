<?php

namespace backend\modules\policy\models\search;

use common\library\payment\models\PaymentTransaction;
use common\models\User;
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
            [['company_id', 'start_date', 'end_date', 'policy_series', 'policy_number', 'app_first_name', 'app_last_name', 'app_middle_name', 'app_birthday', 'app_pinfl', 'app_pass_sery', 'app_pass_num', 'app_pass_issued_by', 'app_pass_issue_date', 'app_phone', 'app_email', 'app_address', 'app_gender', 'uuid_ins', 'ins_log', 'created_at', 'updated_at'], 'safe'],
            [['amount_uzs', 'amount_usd'], 'number'],
            [['created_at', 'updated_at', 'company_id', 'dateRange', ], 'safe'],
            [['payment_type', 'payment_status', 'sub_agent'], 'safe'],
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
    public function search($params, $type = PolicyAccident::TYPE_ACCIDENT, $returnQuery = false, $useAliases = false)
    {
        $tableAlias = $useAliases ? 'policy' : 'policy_accident';
        $orderAlias = $useAliases ? 'po' : 'policy_order';

        $query = PolicyAccident::find()->alias($tableAlias)->andWhere([$tableAlias . '.type' => $type]);

        // add conditions that should always apply here
        $query->joinWith(['policyOrder']);
        if (!$useAliases) {
            $query->andWhere(['policy_order.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]);
        }


        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort'=> ['defaultOrder' => ['id' => SORT_DESC]],
        ]);

        // Lets do the same with country now
        $dataProvider->sort->attributes['payment_type'] = [
            'asc' => [$orderAlias . '.payment_type' => SORT_ASC],
            'desc' => [$orderAlias . '.payment_type' => SORT_DESC],
        ];

        // Lets do the same with country now
        $dataProvider->sort->attributes['payment_status'] = [
            'asc' => [$orderAlias . '.payment_status' => SORT_ASC],
            'desc' => [$orderAlias . '.payment_status' => SORT_DESC],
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

        // `created_by` filteri
        if ($this->created_by) {
            $user = User::findOne($this->created_by);
            if ($user && User::getRoleName($user->id) === 'agent') {
                // Agar tanlangan user agent bo‘lsa, sub_agent IDlarini topamiz
                $subAgentIds = User::find()
                    ->select('id')
                    ->where(['user_id' => $user->id]) // user_id agentni sub-agentlarini bildiradi
                    ->column();

                $query->andWhere([
                    'or',
                    [$tableAlias . '.created_by' => $this->created_by], // O‘zi yaratganlar
                    [$tableAlias . '.created_by' => $subAgentIds] // Uning sub-agentlari yaratganlar
                ]);

                // Agar `sub_agent` filteri ham tanlangan bo‘lsa, faqat shu sub_agent ma’lumotlarini olib kelamiz
                if ($this->sub_agent) {
                    $query->andWhere([$tableAlias . '.created_by' => $this->sub_agent]);
                }
            } else {
                // Agar user agent bo‘lmasa, faqat `created_by` bo‘yicha filtr
                $query->andWhere([$tableAlias . '.created_by' => $this->created_by]);
            }
        }

        if (!empty($this->dateRange)) {
            list($this->pickerStartDate, $this->pickerEndDate) = explode(Yii::t('app', ' dan '), $this->dateRange);
            $query->andFilterWhere([
                'between', $orderAlias . ".created_at", strtotime($this->pickerStartDate . ' 00:00:00'), strtotime($this->pickerEndDate . ' 23:59:59')
            ]);
        }

        // grid filtering conditions
        $query->andFilterWhere([
            $tableAlias . '.id' => $this->id,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'amount_uzs' => $this->amount_uzs,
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
            $tableAlias . '.status' => $this->status,
        ]);

        if ($useAliases) {
            $query->andFilterWhere([
                $orderAlias . '.payment_type' => $this->payment_type,
                $orderAlias . '.payment_status' => $this->payment_status,
            ]);
        } else {
            $query->andFilterWhere(["DATE(" . $tableAlias . ".created_at)" => $this->created_at])
                ->andFilterWhere([
                    'policy_order.payment_type' => $this->payment_type,
                    'policy_order.payment_status' => $this->payment_status,
                ]);
        }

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

        if ($returnQuery) {
            return $query;
        }

        return $dataProvider;
    }
}
