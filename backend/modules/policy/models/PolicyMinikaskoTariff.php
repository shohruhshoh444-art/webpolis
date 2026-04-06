<?php

namespace backend\modules\policy\models;

use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "{{%policy_minikasko_tariff}}".
 * Stores Neo MiniKasko tariff data cached nightly via cron job.
 *
 * @property int $id
 * @property int|null $api_id
 * @property string|null $name
 * @property string|null $color
 * @property int|null $price
 * @property int|null $liability
 * @property string|null $description_uz
 * @property string|null $description_ru
 * @property string|null $description_en
 * @property int $weight
 * @property int $status
 * @property int|null $created_at
 * @property int|null $updated_at
 */
class PolicyMinikaskoTariff extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%policy_minikasko_tariff}}';
    }

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            ['class' => TimestampBehavior::className()],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['api_id', 'price', 'liability', 'weight', 'status', 'created_at', 'updated_at'], 'integer'],
            [['name', 'color'], 'string', 'max' => 255],
            [['description_uz', 'description_ru', 'description_en'], 'string'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id'             => 'ID',
            'api_id'         => 'API ID',
            'name'           => 'Name',
            'color'          => 'Color',
            'price'          => 'Price (UZS)',
            'liability'      => 'Liability (UZS)',
            'description_uz' => 'Description (UZ)',
            'description_ru' => 'Description (RU)',
            'description_en' => 'Description (EN)',
            'weight'         => 'Weight',
            'status'         => 'Status',
            'created_at'     => 'Created At',
            'updated_at'     => 'Updated At',
        ];
    }

    /**
     * Get all active tariffs from DB formatted the same way as the Neo API response.
     * Format: [['id'=>..., 'name'=>..., 'color'=>..., 'price'=>..., 'liability'=>..., 'description_uz'=>..., 'description_ru'=>..., 'description_en'=>...], ...]
     *
     * @return array
     */
    public static function getAllActive(): array
    {
        $rows = self::find()
            ->where(['status' => 1])
            ->orderBy(['weight' => SORT_ASC])
            ->asArray()
            ->all();

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'id'             => (int)$row['api_id'],
                'name'           => $row['name'],
                'color'          => $row['color'] ?? '',
                'price'          => (int)$row['price'],
                'liability'      => (int)$row['liability'],
                'description_uz' => $row['description_uz'] ?? '',
                'description_ru' => $row['description_ru'] ?? '',
                'description_en' => $row['description_en'] ?? '',
            ];
        }

        return $result;
    }
}
