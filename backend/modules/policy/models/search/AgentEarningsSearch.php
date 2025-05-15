<?php

namespace backend\modules\policy\models\search;

use backend\modules\policy\models\PolicyOrder;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use yii\base\Model;
use yii\data\ArrayDataProvider;
use yii\db\Query;
use Yii;
use yii\helpers\ArrayHelper;

class AgentEarningsSearch extends Model
{
    public $agent_id;
    public $date_range;
    public $company_id;
    public $type;
    public $user_id;

    public function rules()
    {
        return [
            [['agent_id', 'date_range', 'company_id', 'type', 'user_id'], 'safe'],
        ];
    }

    public function attributeLabels()
    {

        return [
            'date_range' => Yii::t('policy','Vaqt oralig`i'),
            'agent_id' => Yii::t('policy','Agent'),
            'company_id' => Yii::t('policy','Kompaniya'),
            'user_id' => Yii::t('policy','Subagent'),
            'type' => Yii::t('policy','Sug`urta turi'),
        ];
    }

    public function search($params, $role = 'agent')
    {
        $this->load($params);
        // Agar date_range bo'sh bo‘lsa, uni joriy oyning boshidan bugungi sanagacha o‘rnatamiz
        if (empty($this->date_range)) {
            $startDate = date('01.m.Y'); // Joriy oyning birinchi kuni
            $endDate = date('d.m.Y'); // Bugungi sana
            $this->date_range = "$startDate dan $endDate";
        }

        $filter = false;
        if (!empty($this->agent_id)) {
            $agent_id = $this->agent_id;
            $filter = true;
        } else {
            $agent_id = Yii::$app->user->getId();
        }

        if ($role == 'admin') {
            // Admin bo'lsa, guest user (user_id null) uchun agent_percent = 100
            $query = (new Query())
                ->select([
                    "parent_user_id AS agent_id",
                    'po.company_id',
                    'po.type',
                    'COUNT(po.id) AS policy_count',
                    'SUM(po.total_amount) AS total_sold',
                    "
                    SUM(
                        CASE 
                            WHEN po.parent_user_id IS NULL OR po.agent_percent_parent = 0 
                            THEN 0  
                            ELSE (po.total_amount * (po.agent_percent_parent/100)) 
                        END
                    ) AS total_earning",
                    "
                    SUM(
                        CASE 
                            WHEN po.parent_user_id IS NULL OR po.agent_percent = 0 
                            THEN 0  
                            ELSE (po.total_amount * (po.agent_percent/100)) 
                        END
                    ) AS total_agent_earning"
                ])
                ->from('policy_order po')
                ->where(['po.parent_user_id' => User::getSubAgentIds($agent_id, $filter), 'po.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]);

            if (!$filter) {
                $query->orWhere([
                    'and',
                    ['po.parent_user_id' => null],
                    ['po.agent_percent_parent' => 0],
                    ['po.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]
                ]);
            }

            $query->groupBy(['agent_id', 'po.company_id', 'po.type']);

        } else {

            $query = (new Query())
                ->select([
                    "user_id AS agent_id",
                    'po.company_id',
                    'po.type',
                    'COUNT(po.id) AS policy_count',
                    'SUM(po.total_amount) AS total_sold',
                    "
                SUM(
                    CASE 
                        WHEN po.user_id IS NULL OR po.agent_percent_parent = 0 
                        THEN 0  
                        ELSE (po.total_amount * (po.agent_percent_parent/100)) 
                    END
                ) AS total_earning",
                    "
                SUM(
                    CASE 
                        WHEN po.user_id IS NULL OR po.agent_percent = 0 
                        THEN 0  
                        ELSE (po.total_amount * (po.agent_percent/100)) 
                    END
                ) AS total_agent_earning"
                ])
                ->from('policy_order po')
                ->where(['po.user_id' => User::getSubAgentIds($agent_id, $filter)])
                ->andWhere(['>', 'po.agent_percent', 0])
                ->andWhere(['po.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID]) // Agentlar bilan ishlash
                ->groupBy(['agent_id', 'po.company_id', 'po.type']);

        }

        // **Filtrlar qo‘shish**
        if (!empty($this->date_range)) {
            list($tartDate, $endDate) = explode(Yii::t('app', ' dan '), $this->date_range);
            $query->andWhere([
                'between', "po.created_at", strtotime($tartDate . ' 00:00:00'), strtotime($endDate . ' 23:59:59')
            ]);
        }
        if (!empty($this->company_id)) {
            $query->andWhere(['po.company_id' => $this->company_id]);
        }
        if (!empty($this->type)) {
            $query->andWhere(['po.type' => $this->type]);
        }
        if (!empty($this->type)) {
            $query->andWhere(['po.type' => $this->type]);
        }
        if (!empty($this->user_id)) {
            $query->andWhere(['po.user_id' => $this->user_id]);
        }

        $data = $query->all();

        return new ArrayDataProvider([
            'allModels' => $data,
            'pagination' => ['pageSize' => 100],
        ]);
    }


    public static function getAgentsList()
    {
        return ArrayHelper::map(
            (new Query())->select(['id', "CONCAT(id, ' - ', first_name, ' ', last_name, ' ', middle_name) AS name"])
                ->from('user')
                ->where(['id' => User::getSubAgentIds(Yii::$app->user->getId())])
                ->orderBy(['id' => SORT_ASC])
                ->all(),
            'id',
            'name'
        );
    }

    public static function getCompanyList()
    {
        return ArrayHelper::map(
            (new Query())->select(['id', 'name'])
                ->from('company')
                ->orderBy(['weight' => SORT_ASC, 'name' => SORT_ASC])
                ->all(),
            'id',
            'name'
        );
    }

    public static function getPolicyTypes()
    {
        return PolicyOrder::getProductsListAsArray();
    }
}
