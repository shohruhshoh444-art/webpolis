<?php

namespace backend\modules\user\models;

use backend\models\insurance\InsuranceProduct;
use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\Company;
use common\models\User;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "{{%user_product}}".
 *
 * @property int $id
 * @property int|null $user_id
 * @property int|null $product_id
 * @property int|null $company_id
 * @property float|null $agent_percent
 * @property string|null $created_at
 * @property int|null $region_id
 *
 * @property InsuranceProduct $product
 * @property Company $company
 * @property User $user
 * @property array $currentUserProductsAsArray
 */
class UserProduct extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%user_product}}';
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::className(),
                'attributes' => [
                    ActiveRecord::EVENT_BEFORE_INSERT => ['created_at'],
                    ActiveRecord::EVENT_BEFORE_UPDATE => false,
                ],
                'value' => _date_current(),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id', 'product_id', 'company_id', 'region_id'], 'default', 'value' => null],
            [['user_id', 'product_id', 'company_id', 'region_id', 'coin_amount'], 'integer'],
            [['agent_percent'], 'number'],
            [['created_at'], 'safe'],
            [['company_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::className(), 'targetAttribute' => ['company_id' => 'id']],
            [['product_id'], 'exist', 'skipOnError' => true, 'targetClass' => InsuranceProduct::className(), 'targetAttribute' => ['product_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['user_id' => 'id']],
            [['region_id'], 'exist', 'skipOnError' => true, 'targetClass' => HandbookFondRegion::className(), 'targetAttribute' => ['region_id' => 'id']],
            [['region_id', 'user_id', 'product_id','company_id'], 'unique', 'message' => Yii::t('model', 'This product already exists for this user'), 'targetAttribute' => ['region_id', 'user_id', 'product_id', 'company_id']]
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('model', 'ID'),
            'user_id' => Yii::t('model', 'User ID'),
            'product_id' => Yii::t('model', 'Product ID'),
            'company_id' => Yii::t('model', 'Company ID'),
            'agent_percent' => Yii::t('model', 'Mukofot (%)'),
            'coin_amount' => Yii::t('model', 'Coin Amount'),
            'created_at' => Yii::t('model', 'Created At'),
        ];
    }

    /**
     * Gets query for [[Product]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProduct()
    {
        return $this->hasOne(InsuranceProduct::className(), ['id' => 'product_id']);
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::className(), ['id' => 'user_id']);
    }
    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCompany()
    {
        return $this->hasOne(Company::className(), ['id' => 'company_id']);
    }

    /**
     * @param $userID
     * @return array|\yii\db\ActiveRecord[]
     */
    public static function getCurrentUserProductsAsArray($userID = null, $filter = true)
    {
        if (empty($userID)) {
            $userID = Yii::$app->user->id;
        }
        $data = self::find()->where(['user_id' => $userID])->asArray()->all();
        $filtered_data = [];
        if ($filter && !empty($data)) {
            foreach ($data as $key => $value) {
                $filtered_data[$value['product_id']]['id'] = $value['id'];
                $filtered_data[$value['product_id']][$value['company_id']] = $value['agent_percent'];
            }
        } else {
            $filtered_data = $data;
        }
//        dd($filtered_data);
        return $filtered_data;
    }
    /**
     * @param $userID
     * @return array|\yii\db\ActiveRecord[]
     */
    public static function getCurrentUserProductsIdAsArray($userID = null)
    {
        if (empty($userID)) {
            $userID = Yii::$app->user->id;
        }
        $data = self::find()->where(['user_id' => $userID])->asArray()->all();
        $filtered_data = [];
        if (!empty($data)) {
            $filtered_data = ArrayHelper::map($data, 'id', 'id');
        } else {
            $filtered_data = $data;
        }
//        d($filtered_data);
        return $filtered_data;
    }
}
