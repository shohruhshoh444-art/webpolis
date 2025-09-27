<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "sms_otp".
 *
 * @property int $id
 * @property string $phone
 * @property string $code
 * @property int|null $status
 * @property int $created_at
 * @property int $updated_at
 */
class SmsOtp extends \yii\db\ActiveRecord
{
    public const STATUS_NEW = 0;
    public const STATUS_VERIFIED = 1;
    public const STATUS_EXPIRED = 2;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'sms_otp';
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
            [['phone', 'code'], 'required'],
            [['status', 'created_at', 'updated_at'], 'integer'],
            [['phone', 'code'], 'string', 'max' => 255],
            ['status', 'default', 'value' => self::STATUS_NEW],
            ['status', 'in', 'range' => [self::STATUS_NEW, self::STATUS_VERIFIED, self::STATUS_EXPIRED]],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'phone' => 'Phone',
            'code' => 'Code',
            'status' => 'Status',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    public function isExpired()
    {
        return ($this->created_at + 300) < time(); // 5 minutes
    }
}
