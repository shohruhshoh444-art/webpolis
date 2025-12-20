<?php

namespace backend\modules\user\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\User;
use yii\db\Query;

/**
 * AgentSearch for Curator's agents
 */
class AgentSearch extends User
{
    public $curator_id; // Kurator ID filter uchun
    public $curator_name;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'district_id', 'status', 'created_at', 'updated_at', 'curator_id'], 'integer'],
            [['username', 'first_name', 'last_name', 'middle_name', 'phone', 'address', 'curator_name'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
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

        $userID = Yii::$app->user->id;

        $role = User::getRoleName($userID);
        if (in_array($role, [User::USER_ROLE_CURATOR,User::USER_ROLE_AGENT,])) {
            $this->curator_id = $userID;
        }
        // Faqat agent rolini olish
        //        $agentIds = (new Query())
        //            ->select(['user_id'])
        //            ->from('auth_assignment')
        //            ->where(['item_name' => 'agent'])
        //            ->column();

        //        $agentIds = (new Query())
        //            ->select(['aa.user_id::integer'])
        //            ->from('auth_assignment aa')
        //            ->where(['aa.item_name' => 'agent'])
        //            ->column();

        // YANGI KOD (TO'G'RI):
        $agentIds = (new Query())
            ->select(['user_id'])  // ⭐ ODDIY user_id
            ->from('auth_assignment')
            ->where(['item_name' => 'agent'])
            ->column();

        $query = User::find()
            ->where(['in', 'id', $agentIds]);

        // Agar curator_id berilgan bo'lsa, faqat o'sha kurator agentlari
        //        if (!empty($this->curator_id)) {
        //            $query->andWhere(['user_id' => $this->curator_id]);
        //        }
        // YANGI KOD (TO'G'RI):
        if (!empty($this->curator_id)) {
            $query->andWhere(['user_id' => $this->curator_id]);  // user.user_id = kurator ID
        }

        $this->load($params);

        if (!empty($this->curator_name)) {
            $query->andWhere([
                'in',
                'user_id',
                (new \yii\db\Query())
                    ->select('id')
                    ->from('user')
                    ->where([
                        'or',
                        ['ilike', 'first_name', $this->curator_name],
                        ['ilike', 'last_name', $this->curator_name],
                    ])
            ]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => [
                    'created_at' => SORT_DESC,
                ]
            ],
        ]);


        if (!$this->validate()) {
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'district_id' => $this->district_id,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ]);

        $query->andFilterWhere(['ilike', 'username', $this->username])
            ->andFilterWhere(['ilike', 'first_name', $this->first_name])
            ->andFilterWhere(['ilike', 'last_name', $this->last_name])
            ->andFilterWhere(['ilike', 'middle_name', $this->middle_name])
            ->andFilterWhere(['ilike', 'phone', $this->phone])
            ->andFilterWhere(['ilike', 'address', $this->address]);

        return $dataProvider;
    }
}

