<?php

namespace backend\modules\user\models;

use Yii;
use yii\db\ActiveRecord;
use yii\behaviors\TimestampBehavior;
use common\models\User;

/**
 * UserCard model
 *
 * @property int $id
 * @property int $user_id
 * @property string $card_number
 * @property string $card_name
 * @property int $created_at
 * @property int $updated_at
 */
class UserCard extends ActiveRecord
{
    const CARD_TYPE_VISA = 'Visa';
    const CARD_TYPE_MASTERCARD = 'MasterCard';
    const CARD_TYPE_UZCARD = 'UzCard';
    const CARD_TYPE_HUMO = 'Humo';


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'user_card';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id', 'card_number'], 'required'],
            [['user_id'], 'integer'],
            [['card_number'], 'string', 'length' => 16],
            [['card_number'], 'match', 'pattern' => '/^\d{16}$/', 'message' => 'Карта рақами 16 та рақамдан иборат бўлиши керак'],
            [['card_name'], 'string', 'max' => 255],
            [['card_number'], 'unique', 'message' => 'Бу карта рақами аллақачон рўйхатдан ўтган'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'card_number' => 'Карта рақами',
            'card_name' => 'Карта номи',
            'created_at' => 'Яратилган',
            'updated_at' => 'Янгиланган',
        ];
    }

    /**
     * Get user
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Get masked card number
     */
    public function getMaskedNumber()
    {
        if (strlen($this->card_number) === 16) {
            return substr($this->card_number, 0, 4) . ' **** **** ' . substr($this->card_number, -4);
        }
        return $this->card_number;
    }
}