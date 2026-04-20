<?php

namespace backend\modules\policy\models\search;

use backend\modules\policy\models\PolicyOrder;
use backend\modules\user\models\AgentBalanceTransaction;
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

    public function rules()
    {
        return [
            [['agent_id', 'date_range', 'company_id', 'type'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'date_range' => Yii::t('policy', 'Date range'),
            'agent_id' => Yii::t('policy', 'Agent'),
            'company_id' => Yii::t('policy', 'Company'),
            'type' => Yii::t('policy', 'Insurance Type'),
        ];
    }

    public function search($params)
    {
        $this->load($params);

        if (empty($this->date_range)) {
            $startDate = date('01.m.Y');
            $endDate = date('d.m.Y');
            $this->date_range = "$startDate - $endDate";
        }

        $query = (new Query())
            ->select([
                "po.user_id AS agent_id",
                'COUNT(po.id) AS policy_count',
                'SUM(po.total_amount) AS total_sold',
                "SUM(CASE 
                    WHEN po.parent_user_id IS NULL OR po.agent_percent_parent = 0 
                    THEN 0  
                    ELSE (po.total_amount * (po.agent_percent_parent/100)) 
                END) AS total_earning",
                "SUM(CASE 
                    WHEN po.user_id IS NULL OR po.agent_percent = 0 
                    THEN 0  
                    ELSE (po.total_amount * (po.agent_percent/100)) 
                END) AS total_agent_earning"
            ])
            ->from('policy_order po')
            ->where(['po.payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID])
            ->andWhere(['IS NOT', 'po.user_id', null]);

        $currentUser = Yii::$app->user->identity;
        $role = $currentUser->getRoleName();

        switch ($role) {
            case 'curator':
                $query->andWhere(['po.parent_user_id' => $currentUser->id]);
                break;
            case 'agent':
                $query->andWhere(['po.user_id' => $currentUser->id]);
                break;
        }

        if (!empty($this->agent_id)) {
            $query->andWhere(['po.user_id' => $this->agent_id]);
        }
        if (!empty($this->date_range)) {
            $separator = Yii::t('app', ' dan ');
            if (strpos($this->date_range, $separator) === false) {
                $separator = ' - ';
            }
            list($startDate, $endDate) = explode($separator, $this->date_range);
            $query->andWhere([
                'between', "po.created_at", strtotime($startDate . ' 00:00:00'), strtotime($endDate . ' 23:59:59')
            ]);
        }
        if (!empty($this->company_id)) {
            $query->andWhere(['po.company_id' => $this->company_id]);
        }
        if (!empty($this->type)) {
            $query->andWhere(['po.type' => $this->type]);
        }

        $query->groupBy(['po.user_id']);
        $data = $query->all();

        foreach ($data as $key => $row) {
            if (empty($row['agent_id'])) continue;
            $data[$key]['rents_amount'] = (new Query())
                ->from('policy_order')
                ->where([
                    'user_id' => $row['agent_id'],
                    'type' => 'rent',
                    'payment_status' => PaymentTransaction::STATUS_PAYMENT_PAID,
                ])
                ->sum('total_amount');

            $userId = $row['agent_id'];
            if (!empty($this->date_range)) {
                $separator = Yii::t('app', ' dan ');
                if (strpos($this->date_range, $separator) === false) {
                    $separator = ' - ';
                }
                list($startDateStr, $endDateStr) = explode($separator, $this->date_range);
                $startDate = strtotime($startDateStr . ' 00:00:00');
                $endDate = strtotime($endDateStr . ' 23:59:59');

                $data[$key]['balance_start'] = AgentBalanceTransaction::getUserCurrentBalanceWithDate($userId, $startDate - 1);
                $data[$key]['earnings'] = User::getTotalEarnings($userId, $startDate, $endDate);
                $data[$key]['spending'] = User::getTotalSpending($userId, $startDate, $endDate);
                $data[$key]['balance_end'] = $data[$key]['balance_start'] + $data[$key]['earnings'] - $data[$key]['spending'];
            } else {
                $data[$key]['balance_start'] = AgentBalanceTransaction::getUserCurrentBalance($userId);
                $data[$key]['earnings'] = 0;
                $data[$key]['spending'] = 0;
                $data[$key]['balance_end'] = $data[$key]['balance_start'];
            }
        }

        return new ArrayDataProvider([
            'allModels' => $data,
            'pagination' => ['pageSize' => 50],
        ]);
    }

    public static function getAgentsList()
    {
        $currentUser = Yii::$app->user->identity;
        $role = User::getRoleName($currentUser->id);

        $query = new Query();
        $query->select(['id', "CONCAT(id, ' - ', first_name, ' ', last_name, ' ', middle_name) AS name"])
            ->from('user');

        switch($role) {
            case 'admin':
            case 'administrator':
                $agentIds = (new Query())->select('user_id')->from('auth_assignment')->where(['item_name' => User::USER_ROLE_AGENT])->column();
                $query->where(['id' => $agentIds]);
                break;
            case 'curator':
                $agentIds = ArrayHelper::getColumn(User::getAgentsByCurator($currentUser->id), 'id');
                $query->where(['id' => $agentIds]);
                break;
            case 'agent':
                $query->where(['id' => $currentUser->id]);
                break;
        }

        return ArrayHelper::map($query->orderBy(['id' => SORT_ASC])->all(), 'id', 'name');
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

