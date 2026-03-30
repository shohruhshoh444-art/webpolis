<?php

namespace backend\modules\user\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\User;

/**
 * UserSearch represents the model behind the search form of `common\models\User`.
 */
class UserSearch extends User
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'expire_at', 'district_id', 'status', 'status_profile', 'created_at', 'updated_at', 'balance_payment_available'], 'integer'],
            [['username', 'auth_key', 'password_hash', 'password_reset_token', 'verification_token', 'access_token', 'email', 'phone', 'first_name', 'last_name', 'middle_name', 'image', 'info', 'address', 'github', 'google', 'facebook'], 'safe'],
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
        $query = User::find()->andWhere(['not in','id',[1]]);

        // add conditions that should always apply here

//        if (!Yii::$app->user->can('accessAdmin')) {
//            $userID = Yii::$app->user->id;
//            $query->andWhere(['user_id' => $userID]);
//        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'expire_at' => $this->expire_at,
            'district_id' => $this->district_id,
            'status' => $this->status,
            'status_profile' => $this->status_profile,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'balance_payment_available' => $this->balance_payment_available,
        ]);

        $query->andFilterWhere(['ilike', 'username', $this->username])
            ->andFilterWhere(['ilike', 'auth_key', $this->auth_key])
            ->andFilterWhere(['ilike', 'password_hash', $this->password_hash])
            ->andFilterWhere(['ilike', 'password_reset_token', $this->password_reset_token])
            ->andFilterWhere(['ilike', 'verification_token', $this->verification_token])
            ->andFilterWhere(['ilike', 'access_token', $this->access_token])
            ->andFilterWhere(['ilike', 'email', $this->email])
            ->andFilterWhere(['ilike', 'phone', $this->phone])
            ->andFilterWhere(['ilike', 'first_name', $this->first_name])
            ->andFilterWhere(['ilike', 'last_name', $this->last_name])
            ->andFilterWhere(['ilike', 'middle_name', $this->middle_name])
            ->andFilterWhere(['ilike', 'image', $this->image])
            ->andFilterWhere(['ilike', 'info', $this->info])
            ->andFilterWhere(['ilike', 'address', $this->address])
            ->andFilterWhere(['ilike', 'github', $this->github])
            ->andFilterWhere(['ilike', 'google', $this->google])
            ->andFilterWhere(['ilike', 'facebook', $this->facebook]);

        return $dataProvider;
    }
}
