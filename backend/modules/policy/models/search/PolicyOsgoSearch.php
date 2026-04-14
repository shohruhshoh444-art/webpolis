<?php

namespace backend\modules\policy\models\search;

use common\models\User;
use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use backend\modules\policy\models\PolicyOsgo;
use yii\db\Expression;

/**
 * PolicyOsgoSearch represents the model behind the search form of `backend\modules\policy\models\PolicyOsgo`.
 */
class PolicyOsgoSearch extends PolicyOsgo
{
    public $payment_type = null;
    public $payment_status = null;
    public $source_type = null;
    public $buyer_type = null;

    public $dateRange;
    public $pickerStartDate;
    public $pickerEndDate;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'region_id', 'period_id', 'driver_limit_id', 'discount_id', 'citizenship_id', 'owner_is_pensioner', 'owner_fy', 'legal_type', 'vehicle_marka_id', 'vehicle_model_id', 'vehicle_type_id', 'vehicle_issue_year', 'ins_anketa_id', 'ins_policy_id', 'status', 'created_by', 'updated_by', 'sub_agent'], 'integer'],
            [['start_date', 'end_date', 'policy_series', 'policy_number', 'owner_orgname', 'owner_first_name', 'owner_last_name', 'owner_middle_name', 'owner_birthday', 'owner_pinfl', 'owner_inn', 'owner_pass_sery', 'owner_pass_num', 'owner_pass_issued_by', 'owner_pass_issue_date', 'owner_region', 'owner_district', 'app_first_name', 'app_last_name', 'app_middle_name', 'app_birthday', 'app_pinfl', 'app_pass_sery', 'app_pass_num', 'app_pass_issued_by', 'app_pass_issue_date', 'app_phone', 'app_email', 'app_region', 'app_district', 'app_address', 'app_gender', 'vehicle_gov_number', 'tech_pass_series', 'tech_pass_number', 'tech_pass_issue_date', 'vehicle_model_name', 'vehicle_body_number', 'vehicle_engine_number', 'source', 'uuid_fond', 'ins_log'], 'safe'],
            [['amount_uzs', 'amount_usd'], 'number'],
            [['owner_is_driver', 'owner_is_applicant'], 'boolean'],
            [['created_at', 'updated_at', 'created_date', 'company_id', 'dateRange',], 'safe'],
            [['payment_type', 'payment_status', 'source_type', 'buyer_type'], 'safe'],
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
    public function search($params, $productType = 'osgo', $returnQuery = false, $useAliases = false)
    {
        $query = PolicyOsgo::find()
            ->andWhere(['product_type' => $productType]);
        $tableAlias = $useAliases ? 'policy' : 'policy_osgo';
        $orderAlias = $useAliases ? 'po' : 'policy_order';

        if (!\Yii::$app->user->can('accessAdministrator')) {
            $query->andWhere(['!=', $tableAlias . '.status', self::STATUS_DELETED]);
        }
        $currentUserId = Yii::$app->user->id;
        $currentUserRole = User::getRoleName($currentUserId);

        if (Yii::$app->user->can('accessAdministrator') || Yii::$app->user->can('accessAdmin')) {
            // Admins can see all policies
        } elseif ($productType === PolicyOsgo::PRODUCT_TYPE_OSGOP && Yii::$app->user->can('/policy/policy-osgo/index?product_type=osgop')) {
            // Users with specific access to OSGOP index can see all OSGOP policies
        } elseif ($currentUserRole === User::USER_ROLE_CURATOR) {
            $subAgentIds = User::find()
                ->select('id')
                ->where(['user_id' => $currentUserId])
                ->column();

            $query->andWhere([
                'or',
                [$tableAlias . '.created_by' => $currentUserId],
                [$tableAlias . '.created_by' => $subAgentIds]
            ]);
        } elseif ($currentUserRole === User::USER_ROLE_AGENT) {
            $query->andWhere([$tableAlias . '.created_by' => $currentUserId]);
        }
        // add conditions that should always apply here
        $query->joinWith(['policyOrder']);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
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
            if ($user && User::getRoleName($user->id) === User::USER_ROLE_CURATOR) {
                // Agar tanlangan user agent bo‘lsa, sub_agent IDlarini topamiz
                $subAgentIds = User::find()
                    ->select('id')
                    ->where(['user_id' => $user->id]) // user_id agentni sub-agentlarini bildiradi
                    ->column();

                $query->andWhere([
                    'or',
                    [$tableAlias . '.created_by' => $this->created_by], // O‘zi yaratganlar
                    [$tableAlias . 'policy_osgo.created_by' => $subAgentIds] // Uning sub-agentlari yaratganlar
                ]);

                // Agar `sub_agent` filteri ham tanlangan bo‘lsa, faqat shu sub_agent ma’lumotlarini olib kelamiz
                if ($this->sub_agent && ($user_sub_agent = User::findOne(['username' => $this->sub_agent]))) {
                    $query->andWhere([$tableAlias . '.created_by' => $user_sub_agent->id]);
                }
            } else {
                // Agar user agent bo‘lmasa, faqat `created_by` bo‘yicha filtr
                $query->andWhere([$tableAlias . '.created_by' => $this->created_by]);
            }
        } elseif ($this->sub_agent && ($user_sub_agent = User::findOne(['username' => $this->sub_agent]))) {
            $query->andWhere([$tableAlias . '.created_by' => $user_sub_agent->id]);
        }

        if (!empty($this->dateRange)) {
            list($this->pickerStartDate, $this->pickerEndDate) = explode(Yii::t('app', ' dan '), $this->dateRange);
            $query->andFilterWhere([
                'between',
                $orderAlias . ".created_at",
                strtotime($this->pickerStartDate . ' 00:00:00'),
                strtotime($this->pickerEndDate . ' 23:59:59')
            ]);
        }

        // grid filtering conditions
        $query->andFilterWhere([
            $tableAlias . '.id' => $this->id,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'amount_uzs' => $this->amount_uzs,
            'amount_usd' => $this->amount_usd,
            $tableAlias . '.company_id' => $this->company_id,
            'region_id' => $this->region_id,
            'period_id' => $this->period_id,
            'driver_limit_id' => $this->driver_limit_id,
            'discount_id' => $this->discount_id,
            'citizenship_id' => $this->citizenship_id,
            'owner_birthday' => $this->owner_birthday,
            'owner_pass_issue_date' => $this->owner_pass_issue_date,
            'owner_is_driver' => $this->owner_is_driver,
            'owner_is_applicant' => $this->owner_is_applicant,
            'owner_is_pensioner' => $this->owner_is_pensioner,
            'owner_fy' => $this->owner_fy,
            'app_birthday' => $this->app_birthday,
            'app_pass_issue_date' => $this->app_pass_issue_date,
            'legal_type' => $this->legal_type,
            'tech_pass_issue_date' => $this->tech_pass_issue_date,
            'vehicle_marka_id' => $this->vehicle_marka_id,
            'vehicle_model_id' => $this->vehicle_model_id,
            'vehicle_type_id' => $this->vehicle_type_id,
            'vehicle_issue_year' => $this->vehicle_issue_year,
            'ins_anketa_id' => $this->ins_anketa_id,
            'ins_policy_id' => $this->ins_policy_id,
            $tableAlias . '.status' => $this->status,
            $tableAlias . '.updated_by' => $this->updated_by,
        ])
            ->andFilterWhere(["to_timestamp($orderAlias.created_at)::date" => $this->created_at])
            ->andFilterWhere([
                "$orderAlias.payment_type" => $this->payment_type,
                "$orderAlias.payment_status" => $this->payment_status,
            ]);

        if ($this->source_type === 'telegram') {
            $query->andWhere(['IS NOT', $tableAlias . '.bot_user_id', null]);
        } elseif ($this->source_type === 'website') {
            $query->andWhere(['IS', $tableAlias . '.bot_user_id', null]);
        }

        // Buyer type filter
        if (!empty($this->buyer_type)) {
            if ($this->buyer_type === 'guest') {
                $query->andWhere(['IS', "$orderAlias.user_id", null]);
            } elseif ($this->buyer_type === 'agent') {
                $query->innerJoin('user u2', "u2.id = $orderAlias.user_id")
                      ->andWhere(['IS NOT', "$orderAlias.user_id", null])
                      ->andWhere(['IS NOT', 'u2.user_id', null]);
            } elseif ($this->buyer_type === 'registered') {
                $query->innerJoin('user u2', "u2.id = $orderAlias.user_id")
                      ->andWhere(['IS NOT', "$orderAlias.user_id", null])
                      ->andWhere(['IS', 'u2.user_id', null]);
            }
        }

        $query->andFilterWhere(['ilike', 'policy_series', $this->policy_series])
            ->andFilterWhere(['ilike', 'policy_number', $this->policy_number])
            ->andFilterWhere(['ilike', 'owner_orgname', $this->owner_orgname])
            ->andFilterWhere(['ilike', 'owner_first_name', $this->owner_first_name])
            ->andFilterWhere(['ilike', 'owner_last_name', $this->owner_last_name])
            ->andFilterWhere(['ilike', 'owner_middle_name', $this->owner_middle_name])
            ->andFilterWhere(['ilike', 'owner_pinfl', $this->owner_pinfl])
            ->andFilterWhere(['ilike', 'owner_inn', $this->owner_inn])
            ->andFilterWhere(['ilike', 'owner_pass_sery', $this->owner_pass_sery])
            ->andFilterWhere(['ilike', 'owner_pass_num', $this->owner_pass_num])
            ->andFilterWhere(['ilike', 'owner_pass_issued_by', $this->owner_pass_issued_by])
            ->andFilterWhere(['ilike', 'owner_region', $this->owner_region])
            ->andFilterWhere(['ilike', 'owner_district', $this->owner_district])
            ->andFilterWhere(['ilike', 'app_first_name', $this->app_first_name])
            ->andFilterWhere(['ilike', 'app_last_name', $this->app_last_name])
            ->andFilterWhere(['ilike', 'app_middle_name', $this->app_middle_name])
            ->andFilterWhere(['ilike', 'app_pinfl', $this->app_pinfl])
            ->andFilterWhere(['ilike', 'app_pass_sery', $this->app_pass_sery])
            ->andFilterWhere(['ilike', 'app_pass_num', $this->app_pass_num])
            ->andFilterWhere(['ilike', 'app_pass_issued_by', $this->app_pass_issued_by])
            ->andFilterWhere(['ilike', 'app_phone', $this->app_phone])
            ->andFilterWhere(['ilike', 'app_email', $this->app_email])
            ->andFilterWhere(['ilike', 'app_region', $this->app_region])
            ->andFilterWhere(['ilike', 'app_district', $this->app_district])
            ->andFilterWhere(['ilike', 'app_address', $this->app_address])
            ->andFilterWhere(['ilike', 'app_gender', $this->app_gender])
            ->andFilterWhere(['ilike', 'vehicle_gov_number', $this->vehicle_gov_number])
            ->andFilterWhere(['ilike', 'tech_pass_series', $this->tech_pass_series])
            ->andFilterWhere(['ilike', 'tech_pass_number', $this->tech_pass_number])
            ->andFilterWhere(['ilike', 'vehicle_model_name', $this->vehicle_model_name])
            ->andFilterWhere(['ilike', 'vehicle_body_number', $this->vehicle_body_number])
            ->andFilterWhere(['ilike', 'vehicle_engine_number', $this->vehicle_engine_number])
            ->andFilterWhere(['ilike', 'source', $this->source])
            ->andFilterWhere(['ilike', 'uuid_fond', $this->uuid_fond])
            ->andFilterWhere(['ilike', 'ins_log', $this->ins_log])
            ->andFilterWhere(['ilike', 'created_date', $this->created_date]);

        if ($returnQuery) {
            return $query;
        }

        return $dataProvider;
    }
}
