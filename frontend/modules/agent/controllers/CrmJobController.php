<?php

namespace frontend\modules\agent\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use common\models\crm\CrmJob;
use common\models\crm\CrmJobItem;
use common\models\crm\CrmStatus;
use common\models\data\DataPolicy;
use common\models\Settings;

/**
 * CrmJobController — agent-facing CRM job management.
 * Items are now sourced from `data_policy` instead of `policy_order`.
 */
class CrmJobController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::className(),
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['crm_agent', 'administrator'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'request-job' => ['POST'],
                    'close' => ['POST'],
                ],
            ],
        ];
    }

    // ─── Index ────────────────────────────────────────────────────────────────

    public function actionIndex()
    {
        $userId = Yii::$app->user->id;

        $activeJobs = CrmJob::find()
            ->where(['agent_id' => $userId, 'status' => CrmJob::STATUS_ACTIVE])
            ->orderBy(['id' => SORT_DESC])
            ->all();

        return $this->render('index', [
            'activeJobs' => $activeJobs,
        ]);
    }

    // ─── Request a new job ────────────────────────────────────────────────────

    public function actionRequestJob()
    {
        $userId = Yii::$app->user->id;
        /** @var \common\models\User $user */
        $user = Yii::$app->user->identity;

        $maxJobs = Settings::getSettingValue('crm_max_unclosed_jobs') ?: 3;
        $ordersCount = Settings::getSettingValue('crm_orders_per_job') ?: 10;

        $activeCount = CrmJob::find()
            ->where(['agent_id' => $userId, 'status' => CrmJob::STATUS_ACTIVE])
            ->count();

        if ($activeCount >= $maxJobs) {
            Yii::$app->session->setFlash(
                'error',
                Yii::t('app', 'You have reached the maximum number of open jobs ({n}). Please close existing ones first.', ['n' => $maxJobs])
            );
            return $this->redirect(['index']);
        }

        $regionId = $user->region_id;
        if (empty($regionId)) {
            Yii::$app->session->setFlash(
                'error',
                Yii::t('app', 'Your profile has no region assigned. Please contact the administrator.')
            );
            return $this->redirect(['index']);
        }

        // Already locked in an active job
        $activeJobIds = CrmJob::find()->select('id')->where(['status' => CrmJob::STATUS_ACTIVE]);
        $lockedPolicyIds = CrmJobItem::find()->select('policy_id')->where(['job_id' => $activeJobIds])->andWhere(['not', ['policy_id' => null]]);

        // Already handled with a passive (terminal) status
        $passiveStatusIds = CrmStatus::find()->select('id')->where(['type' => CrmStatus::TYPE_PASSIVE]);
        $finishedPolicyIds = CrmJobItem::find()->select('policy_id')->where(['crm_status_id' => $passiveStatusIds])->andWhere(['not', ['policy_id' => null]]);

        // Cutoff: allow up to 1 month past expiry, ignore anything older
        $cutoffDate = date('Y-m-d', strtotime('-1 month'));

        /** @var DataPolicy[] $policies */
        $policies = DataPolicy::find()
            ->where(['region_id' => $regionId])
            ->andWhere(['not in', 'id', $lockedPolicyIds])
            ->andWhere(['not in', 'id', $finishedPolicyIds])
            ->andWhere(['>=', 'end_date', $cutoffDate])   // not expired more than 1 month ago
            ->orderBy(['end_date' => SORT_ASC])            // nearest expiry first
            ->limit($ordersCount)
            ->all();

        if (empty($policies)) {
            Yii::$app->session->setFlash(
                'info',
                Yii::t('app', 'No available policies for your region at the moment.')
            );
            return $this->redirect(['index']);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $job = new CrmJob();
            $job->agent_id = $userId;
            $job->status = CrmJob::STATUS_ACTIVE;

            if ($job->save()) {
                foreach ($policies as $policy) {
                    $item = new CrmJobItem();
                    $item->job_id = $job->id;
                    $item->policy_id = $policy->id;
                    if (!$item->save()) {
                        throw new \Exception('Error saving job item: ' . json_encode($item->errors));
                    }
                }
                $transaction->commit();
                Yii::$app->session->setFlash('success', Yii::t('app', 'New job created!'));
                return $this->redirect(['view', 'id' => $job->id]);
            } else {
                throw new \Exception('Error saving job: ' . json_encode($job->errors));
            }
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::$app->session->setFlash('error', $e->getMessage());
        }
        return $this->redirect(['index']);
    }

    // ─── View ─────────────────────────────────────────────────────────────────

    public function actionView($id)
    {
        $job = $this->findModel($id);

        if ($job->agent_id !== Yii::$app->user->id && !Yii::$app->user->can('administrator')) {
            throw new \yii\web\ForbiddenHttpException(Yii::t('app', 'You are not authorised to view this job.'));
        }

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post('CrmJobItem');
            if ($post) {
                foreach ($post as $itemId => $data) {
                    $item = CrmJobItem::findOne(['id' => $itemId, 'job_id' => $job->id]);
                    if ($item && isset($data['crm_status_id'])) {
                        $item->crm_status_id = $data['crm_status_id'] ?: null;
                        $item->comment = $data['comment'] ?? null;
                        $item->save(false);
                    }
                }
                Yii::$app->session->setFlash('success', Yii::t('app', 'Changes saved.'));
                return $this->refresh();
            }
        }

        $statuses = CrmStatus::find()->where(['status' => 1])->all();

        return $this->render('view', [
            'model' => $job,
            'statuses' => $statuses,
        ]);
    }

    // ─── Close ────────────────────────────────────────────────────────────────

    public function actionClose($id)
    {
        $job = $this->findModel($id);

        if ($job->agent_id !== Yii::$app->user->id && !Yii::$app->user->can('administrator')) {
            throw new \yii\web\ForbiddenHttpException(Yii::t('app', 'You are not authorised to close this job.'));
        }

        if (!$job->isFullyProcessed()) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'All items must have a status before closing.'));
            return $this->redirect(['view', 'id' => $job->id]);
        }

        $job->status = CrmJob::STATUS_CLOSED;
        $job->closed_at = time();
        $job->save(false);

        Yii::$app->session->setFlash('success', Yii::t('app', 'Job closed successfully.'));
        return $this->redirect(['index']);
    }

    // ─── History ──────────────────────────────────────────────────────────────

    public function actionHistory()
    {
        $userId = Yii::$app->user->id;

        $query = CrmJobItem::find()
            ->alias('cji')
            ->innerJoinWith('job cj', false)
            ->joinWith('dataPolicy dp', true)      // eager-load + join for sort
            ->where(['cj.agent_id' => $userId])
            ->andWhere(['not', ['cji.policy_id' => null]])
            ->orderBy(['dp.end_date' => SORT_ASC]); // nearest expiry first

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['dp.end_date' => SORT_ASC],
                'attributes' => [
                    'end_date' => [
                        'asc' => ['dp.end_date' => SORT_ASC],
                        'desc' => ['dp.end_date' => SORT_DESC],
                    ],
                ],
            ],
        ]);

        return $this->render('history', [
            'dataProvider' => $dataProvider,
        ]);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    protected function findModel($id)
    {
        if (($model = CrmJob::findOne($id)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException(Yii::t('app', 'Job not found.'));
    }
}
