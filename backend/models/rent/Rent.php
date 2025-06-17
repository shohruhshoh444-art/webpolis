<?php

namespace backend\models\rent;

use Yii;
use common\models\User;

/**
 * This is the model class for table "rent".
 *
 * @property int $id
 * @property string|null $item_name
 * @property int|null $item_price
 * @property string|null $due_date
 * @property string|null $given_date
 * @property int|null $to_user_id
 * @property int|null $from_user_id
 *
 * @property User $toUser
 * @property User $fromUser
 */
class Rent extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'rent';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['item_price', 'to_user_id', 'from_user_id'], 'default', 'value' => null],
            [['item_price', 'item_name', 'from_user_id', 'to_user_id'], 'required'],
            [['id'], 'integer'],
            [['item_name'], 'required', 'message' => Yii::t('backend', 'Item Name cannot be blank.')],
            [['item_price', 'to_user_id', 'from_user_id'], 'integer'],
            [['due_date', 'given_date'], 'safe'],
            [['item_name'], 'string', 'max' => 255],
            [['to_user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['to_user_id' => 'id']],
            [['from_user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['from_user_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('backend', 'ID'),
            'item_name' => Yii::t('backend', 'Item Name'),
            'item_price' => Yii::t('backend', 'Item Price'),
            'due_date' => Yii::t('backend', 'Due Date'),
            'given_date' => Yii::t('backend', 'Given Date'),
            'to_user_id' => Yii::t('backend', 'To User ID'),
            'from_user_id' => Yii::t('backend', 'From User ID'),
        ];
    }

    /**
     * Gets query for [[ToUser]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getToUser()
    {
        return $this->hasOne(User::className(), ['id' => 'to_user_id']);
    }

    /**
     * Gets query for [[FromUser]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFromUser()
    {
        return $this->hasOne(User::className(), ['id' => 'from_user_id']);
    }
}
