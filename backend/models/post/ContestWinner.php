<?php

namespace backend\models\post;

use common\components\behaviors\AuthorBehavior;
use common\models\User;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use Yii;

/**
 * This is the model class for table "contest_winners".
 *  ✅ ENHANCED with automatic audit trail logging
 *
 * @property int $id
 * @property int $post_id
 * @property int $user_id
 * @property string|null $prize_text
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $created_at
 * @property int|null $updated_at
 * @property int|null $weight
 *
 * @property PostFile $contestImageWin
 * @property Posts $post
 * @property User $user
 * @property User $createdBy
 * @property User $updatedBy
 */
class ContestWinner extends ActiveRecord
{
    const STATUS_ACTIVE = 1;
    const STATUS_INACTIVE = 0;
    const STATUS_DELETED = -1;

    /**
     * Vaqtinchalik property - database field emas
     * @var string
     */
    public $contest_title;

    /**
     * ✅ AUDIT TRAIL - Store old attributes for logging
     * @var array
     */
    private $_oldAttributes = [];

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'contest_winners';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
            AuthorBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['post_id', 'user_id','prize_text', 'weight'], 'required'],
            [['post_id', 'user_id', 'weight', 'created_by', 'updated_by', 'created_at', 'updated_at'], 'integer'],
            [['prize_text'], 'string'],
            [['prize_text'], 'string', 'max' => 1000], // Max 1000 characters
            [['weight'], 'integer', 'min' => 1], // Max 1 place
            [['weight'], 'integer', 'max' => !empty($this->post->postFiles) ? count($this->post->postFiles) : 100], // Max count image files
            [['post_id'], 'exist', 'skipOnError' => true, 'targetClass' => Posts::class, 'targetAttribute' => ['post_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['created_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['created_by' => 'id']],
            [['updated_by'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['updated_by' => 'id']],

            // Unique constraint - bir postda bir agent faqat bir marta g'olib bo'lishi mumkin
            [['post_id', 'user_id'], 'unique', 'targetAttribute' => ['post_id', 'user_id'], 'message' => 'Bu agent allaqachon ushbu konkursda g\'olib!'],
            [['post_id', 'weight'], 'unique', 'targetAttribute' => ['post_id', 'weight'], 'message' => 'Bu o\'rin allaqachon boshqa agentga berilgan.'],

            // ✅ Agent validation qo'shish
            [['user_id'], 'validateAgentRole'],
        ];
    }

    /**
     * ✅ Agent rolini tekshirish - TO'G'RILANGAN
     */
    public function validateAgentRole($attribute, $params)
    {
        if (!empty($this->user_id)) {
            try {
                // ✅ Tanlangan user'ning rolini to'g'ri tekshirish
                $userRole = Yii::$app->db->createCommand(
                    "SELECT item_name FROM auth_assignment WHERE user_id = :user_id"
                )->bindValue(':user_id', $this->user_id)->queryScalar();

                if ($userRole !== 'agent') {
                    $this->addError($attribute, 'Faqat agent ro\'lga ega foydalanuvchilar g\'olib bo\'lishi mumkin');
                }
            } catch (\Exception $e) {
                $this->addError($attribute, 'User rolini tekshirishda xatolik');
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
            'post_id' => 'Konkurs',
            'user_id' => 'G\'olib agent',
            'prize_text' => 'Sovrin tavsifi',
            'created_by' => 'Belgilagan',
            'updated_by' => 'O\'zgartirgan',
            'created_at' => 'Yaratilgan',
            'updated_at' => 'O\'zgartirilgan',
            'weight' =>Yii::t('post',"Yutilgan o'rni")
        ];
    }

    /**
     * ✅ AUDIT TRAIL - Store old attributes after finding
     */
    public function afterFind()
    {
        parent::afterFind();
        $this->_oldAttributes = $this->attributes;
    }

    /**
     * ✅ beforeSave - soddalashtirilgan + audit preparation
     */
    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            // Konkurs mavjudligini tekshirish
            if ($this->post_id) {
                $post = Posts::findOne($this->post_id);
                if ($post && !$post->isContest()) {
                    $this->addError('post_id', 'Faqat konkurs postlari uchun g\'olib belgilash mumkin');
                    return false;
                }
            }

            // ✅ Store old attributes for audit (only for updates)
            if (!$insert) {
                $this->_oldAttributes = $this->oldAttributes;
            }

            return true;
        }
        return false;
    }

    /**
     * ✅ AUDIT TRAIL - Auto-log after save
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        try {
            if ($insert) {
                // ✅ Log CREATE action
                ContestWinnersAudit::logCreate($this);
                Yii::info("Audit logged: Winner created - Post:{$this->post_id}, User:{$this->user_id}", 'audit');
            } else {
                // ✅ Log UPDATE action (only if there are actual changes)
                if (!empty($changedAttributes)) {
                    ContestWinnersAudit::logUpdate($this, $this->_oldAttributes);
                    Yii::info("Audit logged: Winner updated - ID:{$this->id}", 'audit');
                }
            }
        } catch (\Exception $e) {
            // ✅ Log error but don't fail the save operation
            Yii::error("Audit logging failed: " . $e->getMessage(), 'audit-error');
        }
    }

    /**
     * ✅ AUDIT TRAIL - Auto-log before delete
     */
    public function beforeDelete()
    {
        if (parent::beforeDelete()) {
            try {
                // ✅ Log DELETE action
                ContestWinnersAudit::logDelete($this);
                Yii::info("Audit logged: Winner deleted - ID:{$this->id}", 'audit');
            } catch (\Exception $e) {
                // ✅ Log error but don't fail the delete operation
                Yii::error("Audit logging failed: " . $e->getMessage(), 'audit-error');
            }
            return true;
        }
        return false;
    }

    /**
     * ✅ ENHANCED Safe delete with audit and reason
     * @param string|null $reason
     * @return bool
     */
    public function safeDelete($reason = null)
    {
        try {
            // ✅ Log with custom reason before delete
            if ($reason) {
                ContestWinnersAudit::logDelete($this, $reason);
            }

            return $this->delete();
        } catch (\Exception $e) {
            Yii::error('ContestWinner delete error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * ✅ ENHANCED Bulk delete with audit trail
     * @param int $postId
     * @param string|null $reason
     * @return bool
     */
    public static function deleteAllWinners($postId, $reason = null)
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            // ✅ Get all winners first for audit
            $winners = self::findAll(['post_id' => $postId]);

            if (!empty($winners)) {
                // ✅ Log bulk delete
                ContestWinnersAudit::logBulkDelete($postId, $winners, $reason);

                // ✅ Delete all winners
                $deletedCount = self::deleteAll(['post_id' => $postId]);

                Yii::info("Bulk delete completed: {$deletedCount} winners deleted from post {$postId}", 'audit');
            }

            $transaction->commit();
            return true;

        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Bulk delete failed: ' . $e->getMessage(), 'audit-error');
            return false;
        }
    }

    /**
     * ✅ ENHANCED Set winner with audit trail
     * @param int $postId
     * @param int $userId
     * @param string $prizeText
     * @param string|null $reason
     * @return ContestWinner|false
     */
    public static function setWinner($postId, $userId, $prizeText = null, $reason = null)
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            // ✅ Check if already exists
            $winner = self::findOne(['post_id' => $postId, 'user_id' => $userId]);

            if (!$winner) {
                $winner = new self();
                $winner->post_id = $postId;
                $winner->user_id = $userId;
            }

            $winner->prize_text = $prizeText;

            if ($winner->save()) {
                // ✅ Custom audit reason if provided
                if ($reason && $winner->isNewRecord) {
                    ContestWinnersAudit::logCreate($winner, $reason);
                }

                $transaction->commit();
                return $winner;
            } else {
                $transaction->rollBack();
                return false;
            }

        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error('Set winner failed: ' . $e->getMessage(), 'audit-error');
            return false;
        }
    }

//    /**
//     * ✅ ENHANCED Multiple winners with audit trail
//     * @param int $postId
//     * @param array $agentIds
//     * @param string $prizeText
//     * @param string|null $reason
//     * @return bool
//     */
//    public static function setMultipleWinners($postId, $agentIds, $prizeText = '', $reason = null)
//    {
//        $transaction = Yii::$app->db->beginTransaction();
//
//        try {
//            // ✅ Delete existing winners first
//            $existingWinners = self::findAll(['post_id' => $postId]);
//            if (!empty($existingWinners)) {
//                ContestWinnersAudit::logBulkDelete($postId, $existingWinners, $reason ?: 'Yangi g\'oliblar belgilash uchun');
//                self::deleteAll(['post_id' => $postId]);
//            }
//
//            // ✅ Create new winners
//            $savedCount = 0;
//            foreach ($agentIds as $agentId) {
//                $winner = new self();
//                $winner->post_id = $postId;
//                $winner->user_id = $agentId;
//                $winner->prize_text = $prizeText;
//
//                if ($winner->save()) {
//                    $savedCount++;
//
//                    // ✅ Custom audit reason
//                    if ($reason) {
//                        ContestWinnersAudit::logCreate($winner, $reason);
//                    }
//                }
//            }
//
//            $transaction->commit();
//            return $savedCount === count($agentIds);
//
//        } catch (\Exception $e) {
//            $transaction->rollBack();
//            Yii::error('Multiple winners failed: ' . $e->getMessage(), 'audit-error');
//            return false;
//        }
//    }

    public static function setMultipleWinners($postId, $agentIds, $prizeText = '', $reason = null)
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            // ✅ DEBUG - log method start
            Yii::info("setMultipleWinners START: postId={$postId}, agentIds=" . json_encode($agentIds) . ", prizeText={$prizeText}", 'debug');

            // ✅ Create new winners
            $savedCount = 0;
            foreach ($agentIds as $agentId) {
                Yii::info("Creating winner for agent: {$agentId}", 'debug');

                $winner = new self();
                $winner->post_id = $postId;
                $winner->user_id = $agentId;
                $winner->prize_text = $prizeText;

                // ✅ DEBUG - check validation before save
                if (!$winner->validate()) {
                    Yii::error("Winner validation failed: " . json_encode($winner->errors), 'debug');
                    throw new \Exception('Winner validation failed: ' . json_encode($winner->errors));
                }

                if ($winner->save()) {
                    $savedCount++;
                    Yii::info("Winner saved successfully: ID {$winner->id}", 'debug');
                } else {
                    // ✅ DEBUG - detailed save error
                    Yii::error("Winner save failed: " . json_encode($winner->errors), 'debug');
                    throw new \Exception('Winner save failed: ' . json_encode($winner->errors));
                }
            }

            $transaction->commit();
            Yii::info("setMultipleWinners SUCCESS: {$savedCount} winners saved", 'debug');
            return $savedCount === count($agentIds);

        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error("setMultipleWinners ERROR: " . $e->getMessage(), 'debug');
            return false;
        }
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
     * Gets query for [[User]].
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Gets query for [[CreatedBy]].
     * @return \yii\db\ActiveQuery
     */
    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    /**
     * Gets query for [[UpdatedBy]].
     * @return \yii\db\ActiveQuery
     */
    public function getUpdatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'updated_by']);
    }

    /**
     * Gets query for [[ContestImage]].
     * @return \yii\db\ActiveQuery
     */
    public function getContestImageWin()
    {
        return $this->hasOne(PostFile::class, ['post_id' => 'post_id', 'position' => 'weight',]);
    }

    /**
     * Agent yutuqlarini olish
     * @param int $userId
     * @return ContestWinner[]
     */
    public static function getAgentWins($userId)
    {
        return self::find()
            ->with(['post', 'post.category'])
            ->where(['user_id' => $userId])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();
    }

    /**
     * Konkurs g'oliblari
     * @param int $postId
     * @return ContestWinner[]
     */
    public static function getContestWinners($postId)
    {
        return self::find()
            ->with(['user'])
            ->where(['post_id' => $postId])
            ->orderBy(['created_at' => SORT_ASC])
            ->all();
    }

    /**
     * Konkurs nomini olish (agar post relation mavjud bo'lsa)
     * @return string
     */
    public function getContestTitle()
    {
        return $this->post ? $this->post->title : 'N/A';
    }


    /**
     * ✅ Check if user has winner history
     * @param int $userId
     * @return bool
     */
    public static function hasWinnerHistory($userId)
    {
        return self::find()->where(['user_id' => $userId])->exists();
    }

    /**
     * ✅ Get audit trail for this winner
     * @return ContestWinnersAudit[]
     */
    public function getAuditTrail()
    {
        return ContestWinnersAudit::find()
            ->where(['winner_id' => $this->id])
            ->orWhere([
                'post_id' => $this->post_id,
                'user_id' => $this->user_id
            ])
            ->with(['actionBy'])
            ->orderBy(['action_at' => SORT_ASC])
            ->all();
    }

    /**
     * ✅ Get winner statistics
     * @param int $userId
     * @return array
     */
    public static function getWinnerStats($userId)
    {
        $stats = self::find()
            ->select([
                'COUNT(*) as total_wins',
                'MIN(created_at) as first_win',
                'MAX(created_at) as last_win'
            ])
            ->where(['user_id' => $userId])
            ->asArray()
            ->one();

        $stats['audit_count'] = ContestWinnersAudit::find()
            ->where(['user_id' => $userId])
            ->count();

        return $stats;
    }

    /**
     * ✅ YANGI: Barcha konkurslarni olish (Agent'lar uchun) - TO'G'IRLANGAN
     * @return array
     */
    public static function getAllContests()
    {
        // Konkurs category'sini topish
        $contestCategory = \backend\models\post\PostCategories::find()
            ->where(['key' => 'konkurs'])
            ->one();

        if (!$contestCategory) {
            return [];
        }

        // ✅ POSTS MODEL'DAGI MAVJUD METHOD'LARDAN FOYDALANISH
        $contests = \backend\models\post\Posts::find()
            ->with([
                'contestWinners' => function($query) {
                    $query->with(['user', 'createdBy']);
                },
                'category'
            ])
            ->where([
                'category_id' => $contestCategory->id,
                'status' => \backend\models\post\Posts::STATUS_ACTIVE
            ])
            ->orderBy(['created_at' => SORT_DESC])
            ->all();

        // Status calculation qo'shish
        $result = [];

        foreach ($contests as $contest) {
            $contestData = [
                'id' => $contest->id,
                'title' => $contest->title,
                'summary' => $contest->summary,
                'body' => $contest->body,
                'created_at' => $contest->created_at,
                'published_date' => $contest->published_date,  // ← Boshlanish sanasi
                'end_date' => $contest->end_date,              // ← Tugash sanasi
                'winners' => [],
                'status' => 'active',
                'status_text' => 'Faol',
                'winners_count' => 0
            ];

            // ✅ POSTS MODEL'DAGI METHOD'LARDAN FOYDALANISH - TO'G'IRLANGAN
            if ($contest->isContest()) {
                if ($contest->isContestComing()) {
                    $contestData['status'] = 'coming';
                    $contestData['status_text'] = 'Tez orada';
                } elseif ($contest->isContestActive()) {
                    $contestData['status'] = 'active';
                    $contestData['status_text'] = 'Faol';
                } elseif ($contest->isContestFinished()) {
                    $contestData['status'] = 'finished';
                    $contestData['status_text'] = 'Tugagan';
                } else {
                    // Fallback - agar boshqa holat bo'lsa
                    $contestData['status'] = 'active';
                    $contestData['status_text'] = 'Faol';
                }
            }

            // ✅ WINNERS PROCESSING (o'zgarmaydi)
            if (!empty($contest->contestWinners)) {
                foreach ($contest->contestWinners as $winner) {
                    $winnerData = [
                        'id' => $winner->user_id,
                        'name' => $winner->user ? $winner->user->first_name . ' ' . $winner->user->last_name : 'N/A',
                        'username' => $winner->user ? $winner->user->username : null,
                        'prize_text' => $winner->prize_text,
                        'created_at' => $winner->created_at,
                        'created_by' => null
                    ];

                    // Created by info
                    if ($winner->createdBy) {
                        $createdByUser = $winner->createdBy;
                        $firstName = strtolower($createdByUser->first_name ?? '');
                        $username = strtolower($createdByUser->username ?? '');

                        if ($firstName === 'administrator' || $username === 'administrator' || $username === 'admin') {
                            $winnerData['created_by'] = 'Administrator';
                        } else {
                            $fullName = trim($createdByUser->first_name . ' ' . $createdByUser->last_name);
                            $winnerData['created_by'] = $fullName ?: $createdByUser->username ?: 'Moderator';
                        }
                    }

                    $contestData['winners'][] = $winnerData;
                }
                $contestData['winners_count'] = count($contestData['winners']);
            }

            $result[] = $contestData;
        }

        return $result;
    }

    /**
     * ✅ NEW: Get CSS class for contest status badge
     * @param string $contestStatus (coming|active|finished)
     * @return string
     */
    public static function getStatusBadgeClass($contestStatus)
    {
        switch ($contestStatus) {
            case 'active':
                return 'badge-active';
            case 'finished':
                return 'badge-finished';
            case 'coming':
                return 'badge-coming';
            default:
                return 'badge-coming';
        }
    }
}