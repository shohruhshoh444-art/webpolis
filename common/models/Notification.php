<?php

namespace common\models;

use backend\models\post\ContestWinner;
use backend\modules\telegram\models\BotUser;
use Error;
use frontend\modules\sms\models\Sms;
use Yii;
use yii\behaviors\TimestampBehavior;

/**
 * This is the model class for table "notification".
 *
 * @property int $id
 * @property string|null $title
 * @property string|null $payload
 * @property int|null $to_user_id
 * @property bool|null $is_read
 * @property string|null $image
 * @property string|null $revision_model_id
 * @property string|null $topics
 * @property int|null $from_user_id
 * @property string|null $created_at
 * @property string|null $update_at
 *
 * @property User $toUser
 * @property User $fromUser
 */

class Notification extends \yii\db\ActiveRecord
{
    const IS_READ_TRUE = true;
    const IS_READ_FALSE = false;

    const WINNER_TEMPLATE_KEY = 'notify_winner_template';
    const WINNER_TEMPLATE_KEY_SMS = 'notify_winner_sms_template';
    const NEW_POST_TEMPLATE_KEY = 'notify_post_template';
    const NEW_POST_TEMPLATE_KEY_SMS = 'notify_post_sms_template';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'notification';
    }


    public function loadFromTemplate(MessageTemplatePayload $payload, $templateKey = Notification::WINNER_TEMPLATE_KEY)
    {
        $template = MessageTemplate::findOne(['key' => $templateKey]);

        if (!$template) {
            throw Error("Message template with '$templateKey' key not found");
        }

        $rendered_title = MessageTemplate::render($template->title, $payload->toArray());
        $rendered_payload = MessageTemplate::render($template->body, $payload->toArray());

        $this->title = $rendered_title;
        $this->payload = $rendered_payload;
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['payload'], 'string'],
            [['to_user_id', 'from_user_id'], 'default', 'value' => null],
            [['to_user_id', 'from_user_id'], 'integer'],
            [['is_read'], 'boolean'],
            [['created_at', 'update_at'], 'safe'],
            [['title', 'image', 'topics'], 'string', 'max' => 255],
            [['to_user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['to_user_id' => 'id']],
            [['from_user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::className(), 'targetAttribute' => ['from_user_id' => 'id']],
            [['revision_model_id'], 'exist', 'skipOnError' => true, 'targetClass' => ContestWinner::className(), 'targetAttribute' => ['revision_model_id' => 'id']],
        ];
    }

    public function behaviors()
    {
        return [
            TimestampBehavior::className(),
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
            'payload' => Yii::t('backend', 'Payload'),
            'to_user_id' => Yii::t('backend', 'To User ID'),
            'is_read' => Yii::t('backend', 'Is Read'),
            'image' => Yii::t('backend', 'Image'),
            'topics' => Yii::t('backend', 'Topics'),
            'from_user_id' => Yii::t('backend', 'From User ID'),
            'created_at' => Yii::t('backend', 'Created At'),
            'updated_at' => Yii::t('backend', 'Update At'),
        ];
    }

    public static function getAllNotification(): array
    {
        $response = self::getNotificationsAll();
        return $response;
    }

    public static function getNotificationsAll()
    {
        /** @var Notification $notification */
        $userID = Yii::$app->user->id;
        $notification = Notification::find()
            ->where(['to_user_id' => $userID])
            ->orderBy(['created_at'=>SORT_DESC])->all();

        $response = [];
        if (!empty($notification))
        {
            foreach ($notification as $notify)
            {
                /** @var $notify Notification */
                $response[] = [
                    'id' => $notify->id,
                    'title' => (string)$notify->title,
                    'summary' => (string)$notify->payload,
                    'description' => (string)$notify->payload,
                    'image' => '',
                    'is_read' => $notify->is_read,
                    'type' => !empty($notify->type) ? (int)$notify->type : 0,
                    'created_at' => (string)$notify->created_at
                ];
            }
        }
        return $response;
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

    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ($insert) {
            $recipient_user = $this->getToUser()->one();
            $contest_winner = ContestWinner::findOne($this->revision_model_id);
            if (!$recipient_user || !$contest_winner) return;

            $rank = $contest_winner->weight;
            $prize = $contest_winner->prize_text;

            $payload = MessageTemplate::createPayloadInstance();
            $payload->load([
                'MessageTemplatePayload' => [
                    'first_name' => $recipient_user->first_name,
                    'last_name' => $recipient_user->last_name,
                    'middle_name' => $recipient_user->middle_name,
                    'full_name' => $recipient_user->getFullName(),
                    'rank' => $rank,
                    'prize' => $prize
                ]
            ]);

            $sms = new Sms();
            $sms->loadFromTemplate($payload);
            $sms->recipient = $recipient_user->phone;

            if (!$sms->save()) {
                throw new Error('something is wrong on saving sms');
            }

            $sms->sendSMS($sms->recipient, $sms->text);

            $telegram_user = BotUser::find()->where(['phone' => $recipient_user->phone])->one();

            if ($telegram_user) {
                $telegram_user->sendMessageToUserCustom($sms->text);
            }
        }
    }
}
