<?php

namespace backend\models\post;

use common\models\User;
use yii\db\ActiveRecord;
use Yii;

/**
 * This is the model class for table "contest_winners_audit".
 *
 * Complete audit trail for contest winners - every action tracked
 *
 * @property int $id
 * @property int|null $winner_id Contest winner ID (agar o'chirilsa null)
 * @property int $post_id Konkurs post ID
 * @property int $user_id Agent ID
 * @property string $action create, update, delete, restore
 * @property int $action_by Kim qilgan (Admin/Moderator ID)
 * @property int $action_at Qachon qilingan
 * @property string|null $action_reason Nima uchun qilingan (sabab)
 * @property string|null $old_data Avvalgi holat (JSON)
 * @property string|null $new_data Yangi holat (JSON)
 * @property string|null $ip_address IP address
 * @property string|null $user_agent Browser info
 * @property string|null $session_id Session ID
 *
 * @property Posts $post
 * @property User $user
 * @property User $actionBy
 * @property ContestWinner $winner
 */
class ContestWinnersAudit extends ActiveRecord
{
    // ✅ ACTION CONSTANTS
    const ACTION_CREATE = 'create';
    const ACTION_UPDATE = 'update';
    const ACTION_DELETE = 'delete';
    const ACTION_RESTORE = 'restore';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'contest_winners_audit';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['post_id', 'user_id', 'action', 'action_by', 'action_at'], 'required'],
            [['winner_id', 'post_id', 'user_id', 'action_by', 'action_at'], 'integer'],
            [['action_reason', 'old_data', 'new_data', 'user_agent'], 'string'],
            [['action'], 'string', 'max' => 20],
            [['action'], 'in', 'range' => [self::ACTION_CREATE, self::ACTION_UPDATE, self::ACTION_DELETE, self::ACTION_RESTORE]],
            [['ip_address'], 'string', 'max' => 45],
            [['session_id'], 'string', 'max' => 255],

            // ✅ JSON validation
            [['old_data', 'new_data'], 'validateJson'],
        ];
    }

    /**
     * Validate JSON fields
     * @param string $attribute
     * @param array $params
     */
    public function validateJson($attribute, $params)
    {
        if (!empty($this->$attribute)) {
            $decoded = json_decode($this->$attribute, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->addError($attribute, 'Invalid JSON format');
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'winner_id' => 'Winner ID',
            'post_id' => 'Konkurs',
            'user_id' => 'Agent',
            'action' => 'Harakat',
            'action_by' => 'Kim qildi',
            'action_at' => 'Vaqt',
            'action_reason' => 'Sabab',
            'old_data' => 'Avvalgi holat',
            'new_data' => 'Yangi holat',
            'ip_address' => 'IP Address',
            'user_agent' => 'Browser',
            'session_id' => 'Session ID',
        ];
    }

    /**
     * Gets query for [[Post]].
     * @return \yii\db\ActiveQuery
     */
    public function getPost()
    {
        return $this->hasOne(Posts::class, ['id' => 'post_id']);
    }

    /**
     * Gets query for [[User]] (Agent).
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Gets query for [[ActionBy]] (Admin who performed action).
     * @return \yii\db\ActiveQuery
     */
    public function getActionBy()
    {
        return $this->hasOne(User::class, ['id' => 'action_by']);
    }

    /**
     * Gets query for [[Winner]].
     * @return \yii\db\ActiveQuery
     */
    public function getWinner()
    {
        return $this->hasOne(ContestWinner::class, ['id' => 'winner_id']);
    }

    /**
     * ✅ MAIN LOGGING METHOD - Log any contest winner action
     * @param string $action
     * @param int $postId
     * @param int $userId
     * @param int|null $winnerId
     * @param array|null $oldData
     * @param array|null $newData
     * @param string|null $reason
     * @return bool
     */
    public static function logAction($action, $postId, $userId, $winnerId = null, $oldData = null, $newData = null, $reason = null)
    {
        try {
            $audit = new self();
            $audit->action = $action;
            $audit->post_id = $postId;
            $audit->user_id = $userId;
            $audit->winner_id = $winnerId;
            $audit->action_by = Yii::$app->user->id;
            $audit->action_at = time();
            $audit->action_reason = $reason;

            // ✅ JSON encode data
            $audit->old_data = $oldData ? json_encode($oldData, JSON_UNESCAPED_UNICODE) : null;
            $audit->new_data = $newData ? json_encode($newData, JSON_UNESCAPED_UNICODE) : null;

            // ✅ Request info
            $request = Yii::$app->request;
            $audit->ip_address = $request->userIP;
            $audit->user_agent = $request->userAgent;
            $audit->session_id = Yii::$app->session->id;

            return $audit->save();

        } catch (\Exception $e) {
            Yii::error('Audit log error: ' . $e->getMessage(), 'audit');
            return false;
        }
    }

    /**
     * ✅ LOG CREATE ACTION
     * @param ContestWinner $winner
     * @param string|null $reason
     * @return bool
     */
    public static function logCreate(ContestWinner $winner, $reason = null)
    {
        $newData = [
            'prize_text' => $winner->prize_text,
            'status' => 'active'
        ];

        return self::logAction(
            self::ACTION_CREATE,
            $winner->post_id,
            $winner->user_id,
            $winner->id,
            null,
            $newData,
            $reason ?: 'G\'olib belgilandi'
        );
    }

    /**
     * ✅ LOG UPDATE ACTION
     * @param ContestWinner $winner
     * @param array $oldAttributes
     * @param string|null $reason
     * @return bool
     */
    public static function logUpdate(ContestWinner $winner, $oldAttributes, $reason = null)
    {
        // ✅ Track only changed fields
        $oldData = [];
        $newData = [];

        if (isset($oldAttributes['prize_text']) && $oldAttributes['prize_text'] !== $winner->prize_text) {
            $oldData['prize_text'] = $oldAttributes['prize_text'];
            $newData['prize_text'] = $winner->prize_text;
        }

        if (isset($oldAttributes['user_id']) && $oldAttributes['user_id'] !== $winner->user_id) {
            $oldData['user_id'] = $oldAttributes['user_id'];
            $newData['user_id'] = $winner->user_id;
        }

        // Only log if there are actual changes
        if (!empty($oldData) || !empty($newData)) {
            return self::logAction(
                self::ACTION_UPDATE,
                $winner->post_id,
                $winner->user_id,
                $winner->id,
                $oldData,
                $newData,
                $reason ?: 'G\'olib ma\'lumotlari yangilandi'
            );
        }

        return true;
    }

    /**
     * ✅ LOG DELETE ACTION
     * @param ContestWinner $winner
     * @param string|null $reason
     * @return bool
     */
    public static function logDelete(ContestWinner $winner, $reason = null)
    {
        $oldData = [
            'prize_text' => $winner->prize_text,
            'status' => 'active'
        ];

        $newData = [
            'status' => 'deleted'
        ];

        return self::logAction(
            self::ACTION_DELETE,
            $winner->post_id,
            $winner->user_id,
            $winner->id,
            $oldData,
            $newData,
            $reason ?: 'G\'olib maqomi olib tashlandi'
        );
    }

    /**
     * ✅ LOG BULK DELETE ACTION (multiple winners)
     * @param int $postId
     * @param array $deletedWinners
     * @param string|null $reason
     * @return bool
     */
    public static function logBulkDelete($postId, $deletedWinners, $reason = null)
    {
        $success = true;

        foreach ($deletedWinners as $winner) {
            if (!self::logDelete($winner, $reason ?: 'Barcha g\'oliblar o\'chirildi')) {
                $success = false;
            }
        }

        return $success;
    }

    /**
     * Get formatted action name
     * @return string
     */
    public function getActionName()
    {
        $actions = [
            self::ACTION_CREATE => 'G\'olib belgilash',
            self::ACTION_UPDATE => 'O\'zgartirish',
            self::ACTION_DELETE => 'O\'chirish',
            self::ACTION_RESTORE => 'Qayta tiklash',
        ];

        return $actions[$this->action] ?? $this->action;
    }

    /**
     * Get formatted date/time
     * @return string
     */
    public function getFormattedTime()
    {
        return date('Y-m-d H:i:s', $this->action_at);
    }

    /**
     * Get old data as array
     * @return array|null
     */
    public function getOldDataArray()
    {
        return $this->old_data ? json_decode($this->old_data, true) : null;
    }

    /**
     * Get new data as array
     * @return array|null
     */
    public function getNewDataArray()
    {
        return $this->new_data ? json_decode($this->new_data, true) : null;
    }

    /**
     * Get changes summary
     * @return string
     */
    public function getChangesSummary()
    {
        $oldData = $this->getOldDataArray();
        $newData = $this->getNewDataArray();

        if (!$oldData && !$newData) {
            return 'Ma\'lumot yo\'q';
        }

        $changes = [];

        if ($this->action === self::ACTION_CREATE) {
            if (isset($newData['prize_text'])) {
                $changes[] = 'Sovrin: ' . $newData['prize_text'];
            }
        } elseif ($this->action === self::ACTION_UPDATE) {
            if (isset($oldData['prize_text']) && isset($newData['prize_text'])) {
                $changes[] = 'Sovrin: "' . $oldData['prize_text'] . '" → "' . $newData['prize_text'] . '"';
            }
            if (isset($oldData['user_id']) && isset($newData['user_id'])) {
                $changes[] = 'Agent o\'zgartirildi';
            }
        } elseif ($this->action === self::ACTION_DELETE) {
            $changes[] = 'G\'olib maqomi olib tashlandi';
        }

        return !empty($changes) ? implode('; ', $changes) : 'O\'zgarish ma\'lumotlari yo\'q';
    }

    /**
     * Get action color class for UI
     * @return string
     */
    public function getActionColorClass()
    {
        $colors = [
            self::ACTION_CREATE => 'success',
            self::ACTION_UPDATE => 'warning',
            self::ACTION_DELETE => 'danger',
            self::ACTION_RESTORE => 'info',
        ];

        return $colors[$this->action] ?? 'default';
    }

    /**
     * Get action icon class
     * @return string
     */
    public function getActionIconClass()
    {
        $icons = [
            self::ACTION_CREATE => 'fa-plus-circle',
            self::ACTION_UPDATE => 'fa-edit',
            self::ACTION_DELETE => 'fa-trash',
            self::ACTION_RESTORE => 'fa-undo',
        ];

        return $icons[$this->action] ?? 'fa-question';
    }

    /**
     * Search by date range
     * @param string $from
     * @param string $to
     * @return \yii\db\ActiveQuery
     */
    public static function findByDateRange($from, $to)
    {
        $query = self::find();

        if ($from) {
            $query->andWhere(['>=', 'action_at', strtotime($from . ' 00:00:00')]);
        }

        if ($to) {
            $query->andWhere(['<=', 'action_at', strtotime($to . ' 23:59:59')]);
        }

        return $query;
    }

    /**
     * Get daily statistics
     * @param int $days
     * @return array
     */
    public static function getDailyStats($days = 30)
    {
        $from = strtotime("-{$days} days");

        return self::find()
            ->select([
                "DATE(to_timestamp(action_at)) as date",
                'COUNT(*) as count',
                'action'
            ])
            ->where(['>=', 'action_at', $from])
            ->groupBy(['date', 'action'])
            ->orderBy(['date' => SORT_ASC])
            ->asArray()
            ->all();
    }

    /**
     * ✅ Get total actions by action type
     * @return array
     */
    public static function getTotalActionsByType()
    {
        return self::find()
            ->select(['action', 'COUNT(*) as count'])
            ->groupBy('action')
            ->asArray()
            ->all();
    }

    /**
     * ✅ Get recent actions count (last 24 hours)
     * @return int
     */
    public static function getRecentActionsCount()
    {
        $yesterday = time() - 86400; // 24 hours ago

        return self::find()
            ->where(['>=', 'action_at', $yesterday])
            ->count();
    }

    /**
     * ✅ Get total actions for a specific post
     * @param int $postId
     * @return int
     */
    public static function getTotalActionsForPost($postId)
    {
        return self::find()
            ->where(['post_id' => $postId])
            ->count();
    }

    /**
     * ✅ Get actions summary for dashboard
     * @return array
     */
    public static function getActionsSummary()
    {
        $total = self::find()->count();
        $recent = self::getRecentActionsCount();
        $byType = self::getTotalActionsByType();

        return [
            'total' => $total,
            'recent_24h' => $recent,
            'by_type' => $byType
        ];
    }
    /**
     * ✅ Get total actions count (for audit activity page)
     * @return int
     */
    public function getTotalActions()
    {
        // Agar bu aggregate query natijasi bo'lsa
        return $this->getAttribute('total_actions');
    }

//    /**
//     * ✅ Get total actions count (for audit activity page)
//     * @return int
//     */
//    public function getTotalActions()
//    {
//        return self::find()->count();
//    }

}