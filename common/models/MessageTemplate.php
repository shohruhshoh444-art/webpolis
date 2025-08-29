<?php

namespace common\models;

use backend\modules\policy\traits\LoadableDtoTrait;
use Yii;

/**
 * This is the model class for table "message_templates".
 *
 * @property int $id
 * @property string|null $title
 * @property string $body
 * @property string $key
 */

class MessageTemplatePayload extends \yii\base\Model
{
    public string $first_name;
    public string $last_name;
    public string $middle_name;
    public string $full_name;
    public string $rank;
    public string $prize;

    public function rules()
    {
        return [
            [['first_name', 'last_name', 'middle_name', 'full_name', 'rank', 'prize'], 'safe']
        ];
    }
}

class MessageTemplate extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'message_templates';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['body', 'key'], 'required'],
            [['body'], 'string'],
            [['title', 'key'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => Yii::t('backend', 'ID'),
            'title' => Yii::t('backend', 'Title'),
            'body' => Yii::t('backend', 'Body'),
            'key' => Yii::t('backend', 'Key'),
        ];
    }

    static public function render(string $template, array $payload): string
    {
        $search = [];
        $replace = [];

        foreach ($payload as $key => $value) {
            $search[] = '{' . $key . '}';
            $replace[] = (string)$value;
        }

        return str_replace($search, $replace, $template);
    }

    public static function createPayloadInstance(): MessageTemplatePayload
    {
        return new MessageTemplatePayload();
    }
}
