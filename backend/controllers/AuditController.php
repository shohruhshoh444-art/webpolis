<?php

namespace backend\controllers;

use backend\models\post\ContestWinnersAudit;
use common\models\User;
use backend\models\post\Posts;
use backend\models\post\PostCategories;
use Yii;
use yii\data\ActiveDataProvider;
use yii\web\Controller;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\web\Response;

/**
 * AuditController - Contest Winners Audit Trail
 * Professional audit logging and monitoring system
 */
class AuditController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['administrator', 'admin'],
                    ],
                    [
                        'allow' => false,
                        'roles' => ['?', '@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'export' => ['POST', 'GET'],
                ],
            ],
        ];
    }

    /**
     * Main audit trail page
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new ContestWinnersAudit();

        // ✅ Query parameters
        $queryParams = Yii::$app->request->queryParams;

        // ✅ Build search query
        $query = ContestWinnersAudit::find()
            ->with(['post', 'user', 'actionBy'])
            ->orderBy(['action_at' => SORT_DESC]);

        // ✅ Apply filters
        if (!empty($queryParams['action'])) {
            $query->andWhere(['action' => $queryParams['action']]);
        }

        if (!empty($queryParams['action_by'])) {
            $query->andWhere(['action_by' => $queryParams['action_by']]);
        }

        if (!empty($queryParams['post_id'])) {
            $query->andWhere(['post_id' => $queryParams['post_id']]);
        }

        if (!empty($queryParams['user_id'])) {
            $query->andWhere(['user_id' => $queryParams['user_id']]);
        }

        // ✅ Date range filter
        if (!empty($queryParams['date_from'])) {
            $dateFrom = strtotime($queryParams['date_from'] . ' 00:00:00');
            $query->andWhere(['>=', 'action_at', $dateFrom]);
        }

        if (!empty($queryParams['date_to'])) {
            $dateTo = strtotime($queryParams['date_to'] . ' 23:59:59');
            $query->andWhere(['<=', 'action_at', $dateTo]);
        }

        // ✅ Data provider
        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 25,
            ],
            'sort' => [
                'defaultOrder' => ['action_at' => SORT_DESC],
            ],
        ]);

        // ✅ Statistics
        $stats = $this->getAuditStatistics();

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'searchModel' => $searchModel,
            'queryParams' => $queryParams,
            'stats' => $stats,
        ]);
    }

    /**
     * Admin activity report
     * @return string
     */
    public function actionActivity()
    {
        $queryParams = Yii::$app->request->queryParams;

        // ✅ Admin activity query
        $query = ContestWinnersAudit::find()
            ->select([
                'action_by',
                'COUNT(*) as total_actions',
                'COUNT(CASE WHEN action=\'create\' THEN 1 END) as creates',
                'COUNT(CASE WHEN action=\'update\' THEN 1 END) as updates',
                'COUNT(CASE WHEN action=\'delete\' THEN 1 END) as deletes',
                'MIN(action_at) as first_action',
                'MAX(action_at) as last_action'
            ])
            ->with(['actionBy'])
            ->groupBy(['action_by'])
            ->orderBy(['total_actions' => SORT_DESC]);

        // ✅ Date range filter
        if (!empty($queryParams['date_from'])) {
            $dateFrom = strtotime($queryParams['date_from'] . ' 00:00:00');
            $query->andWhere(['>=', 'action_at', $dateFrom]);
        }

        if (!empty($queryParams['date_to'])) {
            $dateTo = strtotime($queryParams['date_to'] . ' 23:59:59');
            $query->andWhere(['<=', 'action_at', $dateTo]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query->asArray(),  // ✅ ->asArray() QO'SHILDI
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        return $this->render('activity', [
            'dataProvider' => $dataProvider,
            'queryParams' => $queryParams,
        ]);
    }

    /**
     * Contest timeline - specific contest's full audit history
     * @param int $postId
     * @return string
     */
    public function actionContest($postId)
    {
        $post = Posts::findOne($postId);

        if (!$post) {
            throw new \yii\web\NotFoundHttpException('Konkurs topilmadi');
        }

        $query = ContestWinnersAudit::find()
            ->with(['user', 'actionBy'])
            ->where(['post_id' => $postId])
            ->orderBy(['action_at' => SORT_ASC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 50,
            ],
        ]);

        // ✅ Contest stats
        $contestStats = [
            'total_actions' => $query->count(),
            'unique_admins' => $query->select('action_by')->distinct()->count(),
            'unique_agents' => $query->select('user_id')->distinct()->count(),
            'first_action' => $query->min('action_at'),
            'last_action' => $query->max('action_at'),
        ];

        return $this->render('contest', [
            'post' => $post,
            'dataProvider' => $dataProvider,
            'contestStats' => $contestStats,
        ]);
    }

    /**
     * Agent history - specific agent's audit trail
     * @param int $userId
     * @return string
     */
    public function actionAgent($userId)
    {
        $user = User::findOne($userId);

        if (!$user) {
            throw new \yii\web\NotFoundHttpException('Agent topilmadi');
        }

        $query = ContestWinnersAudit::find()
            ->with(['post', 'actionBy'])
            ->where(['user_id' => $userId])
            ->orderBy(['action_at' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 30,
            ],
        ]);

        // ✅ Agent stats
        $agentStats = [
            'total_actions' => $query->count(),
            'wins_count' => $query->where(['action' => 'create'])->count(),
            'removes_count' => $query->where(['action' => 'delete'])->count(),
            'updates_count' => $query->where(['action' => 'update'])->count(),
            'first_win' => $query->where(['action' => 'create'])->min('action_at'),
            'last_action' => $query->max('action_at'),
        ];

        return $this->render('agent', [
            'user' => $user,
            'dataProvider' => $dataProvider,
            'agentStats' => $agentStats,
        ]);
    }

    /**
     * Export audit data to CSV
     * @return Response
     */
    public function actionExport()
    {
        $queryParams = Yii::$app->request->queryParams;

        // ✅ Build export query (similar to index)
        $query = ContestWinnersAudit::find()
            ->with(['post', 'user', 'actionBy'])
            ->orderBy(['action_at' => SORT_DESC]);

        // Apply same filters as index
        if (!empty($queryParams['action'])) {
            $query->andWhere(['action' => $queryParams['action']]);
        }
        // ... other filters

        $audits = $query->limit(1000)->all(); // Limit for performance

        // ✅ Generate CSV
        $csv = "ID,Vaqt,Harakat,Admin,Konkurs,Agent,Sabab,IP Address\n";

        foreach ($audits as $audit) {
            $csv .= sprintf(
                '"%s","%s","%s","%s","%s","%s","%s","%s"' . "\n",
                $audit->id,
                date('Y-m-d H:i:s', $audit->action_at),
                $audit->action,
                $audit->actionBy ? $audit->actionBy->username : 'N/A',
                $audit->post ? $audit->post->title : 'N/A',
                $audit->user ? $audit->user->getContestDisplayName() : 'N/A',
                $audit->action_reason ?: '',
                $audit->ip_address ?: ''
            );
        }

        // ✅ Send CSV response
        Yii::$app->response->format = Response::FORMAT_RAW;
        Yii::$app->response->headers->add('Content-Type', 'text/csv; charset=utf-8');
        Yii::$app->response->headers->add('Content-Disposition', 'attachment; filename="audit_trail_' . date('Y-m-d') . '.csv"');

        return $csv;
    }

    /**
     * Ajax - Get action details
     * @param int $id
     * @return array
     */
    public function actionDetails($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $audit = ContestWinnersAudit::find()
            ->with(['post', 'user', 'actionBy'])
            ->where(['id' => $id])
            ->one();

        if (!$audit) {
            return ['success' => false, 'message' => 'Audit record topilmadi'];
        }

        return [
            'success' => true,
            'data' => [
                'id' => $audit->id,
                'action' => $audit->action,
                'action_at' => date('Y-m-d H:i:s', $audit->action_at),
                'action_by' => $audit->actionBy ? $audit->actionBy->username : 'N/A',
                'action_reason' => $audit->action_reason,
                'post_title' => $audit->post ? $audit->post->title : 'N/A',
                'user_name' => $audit->user ? $audit->user->getContestDisplayName() : 'N/A',
                'old_data' => $audit->old_data ? json_decode($audit->old_data, true) : null,
                'new_data' => $audit->new_data ? json_decode($audit->new_data, true) : null,
                'ip_address' => $audit->ip_address,
                'user_agent' => $audit->user_agent,
                'session_id' => $audit->session_id,
            ]
        ];
    }

    /**
     * Ajax - Get filter options
     * @return array
     */
    public function actionFilterOptions()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        try {
            // ✅ Admins who performed actions
            $admins = User::find()
                ->innerJoin('contest_winners_audit', 'contest_winners_audit.action_by = user.id')
                ->select(['user.id', 'user.username', 'user.first_name', 'user.last_name'])
                ->distinct()
                ->orderBy(['user.username' => SORT_ASC])
                ->asArray()
                ->all();

            // ✅ Contests that have audit records
            $contests = Posts::find()
                ->innerJoin('contest_winners_audit', 'contest_winners_audit.post_id = posts.id')
                ->select(['posts.id', 'posts.title'])
                ->distinct()
                ->orderBy(['posts.title' => SORT_ASC])
                ->asArray()
                ->all();

            // ✅ Actions
            $actions = [
                'create' => 'G\'olib belgilash',
                'update' => 'O\'zgartirish',
                'delete' => 'O\'chirish',
                'restore' => 'Qayta tiklash'
            ];

            return [
                'success' => true,
                'admins' => $admins,
                'contests' => $contests,
                'actions' => $actions,
            ];

        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get audit statistics
     * @return array
     */
    private function getAuditStatistics()
    {
        try {
            // ✅ Basic stats
            $totalActions = ContestWinnersAudit::find()->count();
            $todayActions = ContestWinnersAudit::find()
                ->where(['>=', 'action_at', strtotime('today')])
                ->count();

            $weekActions = ContestWinnersAudit::find()
                ->where(['>=', 'action_at', strtotime('-7 days')])
                ->count();

            // ✅ Action breakdown
            $actionStats = ContestWinnersAudit::find()
                ->select(['action', 'COUNT(*) as count'])
                ->groupBy(['action'])
                ->asArray()
                ->all();

            // ✅ Top admins
            $topAdmins = ContestWinnersAudit::find()
                ->select(['action_by', 'COUNT(*) as count'])
                ->with(['actionBy'])
                ->groupBy(['action_by'])
                ->orderBy(['count' => SORT_DESC])
                ->limit(5)
                ->asArray()
                ->all();

            return [
                'total_actions' => $totalActions,
                'today_actions' => $todayActions,
                'week_actions' => $weekActions,
                'action_stats' => $actionStats,
                'top_admins' => $topAdmins,
            ];

        } catch (\Exception $e) {
            Yii::error('Audit statistics error: ' . $e->getMessage());
            return [
                'total_actions' => 0,
                'today_actions' => 0,
                'week_actions' => 0,
                'action_stats' => [],
                'top_admins' => [],
            ];
        }
    }
}