<?php

namespace backend\modules\policy\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\User;
use backend\modules\policy\models\PolicyOrder;
use common\library\payment\models\PaymentTransaction;

class AgentPerformanceSearch extends Model
{
    public $date_range;

    public function rules()
    {
        return [
            [['date_range'], 'safe'],
        ];
    }

    public function search($params)
    {
        $query = User::find()->alias('u')
            ->leftJoin('auth_assignment', 'auth_assignment.user_id = u.id')
            ->where(['auth_assignment.item_name' => 'agent'])
            ->asArray();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort'=> [
                'defaultOrder' => [
                    'last_name' => SORT_ASC,
                    'first_name' => SORT_ASC,
                    'middle_name' => SORT_ASC,
                ],
                'attributes' => [
                    'last_name' => [
                        'asc' => ['u.last_name' => SORT_ASC],
                        'desc' => ['u.last_name' => SORT_DESC],
                    ],
                    'first_name' => [
                        'asc' => ['u.first_name' => SORT_ASC],
                        'desc' => ['u.first_name' => SORT_DESC],
                    ],
                    'middle_name' => [
                        'asc' => ['u.middle_name' => SORT_ASC],
                        'desc' => ['u.middle_name' => SORT_DESC],
                    ],
                    'phone' => [
                        'asc' => ['u.phone' => SORT_ASC],
                        'desc' => ['u.phone' => SORT_DESC],
                    ],
                ],
            ],
        ]);

        $this->load($params);

        $currentUser = \Yii::$app->user->identity;
        if ($currentUser->getRoleName() == 'curator') {
            $query->andWhere(['u.user_id' => $currentUser->id]);
        }

        if (empty($this->date_range)) {
            $this->date_range = date('d.m.Y', strtotime('-10 days')) . ' dan ' . date('d.m.Y');
        }

        if (!$this->validate()) {
            return $dataProvider;
        }

        list($startDate, $endDate) = explode(' dan ', $this->date_range);

        $startDate = \DateTime::createFromFormat('d.m.Y', $startDate)->format('Y-m-d');
        $endDate = \DateTime::createFromFormat('d.m.Y', $endDate)->format('Y-m-d');

        $query->select([
            'u.*',
            'current_policies' => $this->getPoliciesQuery($startDate, $endDate),
            'previous_policies' => $this->getPoliciesQuery(date('Y-m-d', strtotime($startDate . ' -1 month')), date('Y-m-d', strtotime($endDate . ' -1 month'))),
            'current_earnings' => $this->getEarningsQuery($startDate, $endDate),
            'previous_earnings' => $this->getEarningsQuery(date('Y-m-d', strtotime($startDate . ' -1 month')), date('Y-m-d', strtotime($endDate . ' -1 month'))),
            'rents_amount' => $this->getRentsAmount($startDate, $endDate)
        ]);

        return $dataProvider;
    }

    public function getRentsAmount($startDate, $endDate)
    {
        $endDate .= ' 23:59:59';
        return PolicyOrder::find()
            ->select('SUM(total_amount)')
            ->where('user_id = u.id')
            ->andWhere(['type' => 'rent'])
            ->andWhere(['!=', 'payment_status', PaymentTransaction::STATUS_PAYMENT_PAID])
            ->andWhere(['between', 'created_at', strtotime($startDate), strtotime($endDate)]);
    }

    private function getEarningsQuery($startDate, $endDate)
    {
        $endDate .= ' 23:59:59';
        return PolicyOrder::find()
            ->select('SUM(total_amount)')
            ->where('user_id = u.id')
            ->andWhere(['<>', 'type', 'rent'])
            ->andWhere(['=', 'payment_status', PaymentTransaction::STATUS_PAYMENT_PAID])
            ->andWhere(['between', 'created_at', strtotime($startDate), strtotime($endDate)]);
    }

    private function getPoliciesQuery($startDate, $endDate)
    {
        $endDate .= ' 23:59:59';
        return PolicyOrder::find()
            ->select('COUNT(*)')
            ->where('user_id = u.id')
            ->andWhere(['<>', 'type', 'rent'])
            ->andWhere(['=', 'payment_status', PaymentTransaction::STATUS_PAYMENT_PAID])
            ->andWhere(['between', 'created_at', strtotime($startDate), strtotime($endDate)]);
    }
}
