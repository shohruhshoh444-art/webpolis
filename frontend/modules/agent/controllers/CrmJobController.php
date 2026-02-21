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
use common\models\Settings;
use backend\modules\policy\models\PolicyOrder;

/**
 * CrmJobController implements the CRUD actions for CRM Jobs.
 */
class CrmJobController extends Controller
{
    /**
     * {@inheritdoc}
     */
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

    /**
     * Lists active jobs for the current agent.
     * @return mixed
     */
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

    /**
     * Requests a new job.
     */
    public function actionRequestJob()
    {
        $userId = Yii::$app->user->id;
        $user = Yii::$app->user->identity;
        
        $maxJobs = Settings::getSettingValue('crm_max_unclosed_jobs') ?: 3;
        $ordersCount = Settings::getSettingValue('crm_orders_per_job') ?: 10;
        
        $activeCount = CrmJob::find()
            ->where(['agent_id' => $userId, 'status' => CrmJob::STATUS_ACTIVE])
            ->count();
            
        if ($activeCount >= $maxJobs) {
            Yii::$app->session->setFlash('error', "Sizda maksimal ochilmagan vazifalar soni oshib ketdi ({$maxJobs}). Iltimos, oldin tugatilgan vazifalarni yoping.");
            return $this->redirect(['index']);
        }

        $regionId = $user->region_id;
        if (empty($regionId)) {
            Yii::$app->session->setFlash('error', "Sizning profilingizda viloyat tanlanmagan. Iltimos adminga murojaat qiling.");
            return $this->redirect(['index']);
        }

        // Find orders eligible for a new job.
        // Orders must match region and either:
        // 1) Have NO entry in crm_job_item
        // 2) Have entries in crm_job_item, but ONLY mapped to CrmStatus of TYPE_ACTIVE (try again)
        
        // Exclude orders that are currently in an Active CrmJob
        $activeJobIds = CrmJob::find()->select('id')->where(['status' => CrmJob::STATUS_ACTIVE]);
        $activeJobOrderIds = CrmJobItem::find()->select('order_id')->where(['job_id' => $activeJobIds]);

        // Exclude orders that have been marked with a Passive (Finished) status
        $passiveStatusIds = CrmStatus::find()->select('id')->where(['type' => CrmStatus::TYPE_PASSIVE]);
        $finishedOrderIds = CrmJobItem::find()->select('order_id')->where(['crm_status_id' => $passiveStatusIds]);

        $orders = PolicyOrder::find()
            ->alias('po')
            ->innerJoinWith([
                'policyOsgo' => function($q) use ($regionId) {
                    $q->where(['policy_osgo.region_id' => $regionId]);
                }
            ])
            ->where(['not in', 'po.id', $activeJobOrderIds])
            ->andWhere(['not in', 'po.id', $finishedOrderIds])
            ->orderBy(['po.id' => SORT_DESC])
            ->limit($ordersCount)
            ->all();
            
        if (empty($orders)) {
            Yii::$app->session->setFlash('info', "Ushbu viloyat bo'yicha hozircha bo'sh buyurtmalar mavjud emas.");
            return $this->redirect(['index']);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $job = new CrmJob();
            $job->agent_id = $userId;
            $job->status = CrmJob::STATUS_ACTIVE;
            $job->created_at = time();
            $job->updated_at = time();
            
            if ($job->save()) {
                foreach ($orders as $order) {
                    $item = new CrmJobItem();
                    $item->job_id = $job->id;
                    $item->order_id = $order->id;
                    $item->created_at = time();
                    $item->updated_at = time();
                    if (!$item->save()) {
                        throw new \Exception("Buyurtmani saqlashda xatolik: " . json_encode($item->errors));
                    }
                }
                $transaction->commit();
                Yii::$app->session->setFlash('success', "Yangi vazifa yaratildi!");
                return $this->redirect(['view', 'id' => $job->id]);
            } else {
                throw new \Exception("Vazifani saqlashda xatolik: " . json_encode($job->errors));
            }
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::$app->session->setFlash('error', $e->getMessage());
        }

        return $this->redirect(['index']);
    }

    /**
     * Views a single Job.
     */
    public function actionView($id)
    {
        $job = $this->findModel($id);
        
        if ($job->agent_id !== Yii::$app->user->id && !Yii::$app->user->can('administrator')) {
            throw new \yii\web\ForbiddenHttpException("Siz bu vazifani ko'rish huquqiga ega emassiz.");
        }

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post('CrmJobItem');
            if ($post) {
                foreach ($post as $itemId => $data) {
                    $item = CrmJobItem::findOne(['id' => $itemId, 'job_id' => $job->id]);
                    if ($item && isset($data['crm_status_id'])) {
                        $item->crm_status_id = $data['crm_status_id'] ?: null;
                        $item->comment = $data['comment'] ?? null;
                        $item->updated_at = time();
                        $item->save(false); // fast save
                    }
                }
                Yii::$app->session->setFlash('success', "O'zgarishlar saqlandi.");
                return $this->refresh();
            }
        }

        return $this->render('view', [
            'model' => $job,
        ]);
    }

    /**
     * Closes a job.
     */
    public function actionClose($id)
    {
        $job = $this->findModel($id);
        
        if ($job->agent_id !== Yii::$app->user->id && !Yii::$app->user->can('administrator')) {
            throw new \yii\web\ForbiddenHttpException("Siz bu vazifani yopish huquqiga ega emassiz.");
        }

        if (!$job->isFullyProcessed()) {
            Yii::$app->session->setFlash('error', "Barcha buyurtmalarga status belgilanishi shart!");
            return $this->redirect(['view', 'id' => $job->id]);
        }

        $job->status = CrmJob::STATUS_CLOSED;
        $job->closed_at = time();
        $job->updated_at = time();
        $job->save(false);

        Yii::$app->session->setFlash('success', "Vazifa muvaffaqiyatli yopildi.");
        return $this->redirect(['index']);
    }

    /**
     * History page.
     */
    public function actionHistory()
    {
        $userId = Yii::$app->user->id;

        $query = CrmJobItem::find()
            ->alias('cji')
            ->innerJoinWith('job cj', false)
            ->where(['cj.agent_id' => $userId]);

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
        ]);

        return $this->render('history', [
            'dataProvider' => $dataProvider,
        ]);
    }

    protected function findModel($id)
    {
        if (($model = CrmJob::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Vazifa topilmadi.');
    }
}
