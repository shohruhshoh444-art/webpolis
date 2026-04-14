<?php

namespace backend\modules\user\controllers;

use Yii;
use yii\web\Controller;
use common\models\crm\CrmJob;
use common\models\crm\CrmJobItem;
use common\models\crm\CrmStatus;
use common\models\data\DataPolicy;
use common\models\User;
use backend\modules\user\models\search\DataPolicySearch;
use yii\data\ActiveDataProvider;

/**
 * CrmMonitorController - Admin uchun CRM Agent ishlari umumiy ko'rinishi
 * URL: /user/crm-monitor/*
 */
class CrmMonitorController extends Controller
{
    /**
     * Umumiy CRM holati: agent bo'yicha statistika va aktiv ish jarayonlari
     */
    public function actionIndex()
    {
        // All active jobs grouped by agent
        $activeJobs = CrmJob::find()
            ->where(['status' => CrmJob::STATUS_ACTIVE])
            ->with(['agent', 'crmJobItems.crmStatus'])
            ->orderBy(['id' => SORT_DESC])
            ->all();

        // Recent closed jobs
        $closedJobsProvider = new ActiveDataProvider([
            'query' => CrmJob::find()
                ->where(['status' => CrmJob::STATUS_CLOSED])
                ->with(['agent'])
                ->orderBy(['closed_at' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);

        // Per-agent summary
        $agentIds = (new \yii\db\Query())
            ->select(['user_id'])
            ->from('auth_assignment')
            ->where(['item_name' => User::USER_ROLE_CRM_AGENT])
            ->column();

        $agentStats = [];
        foreach ($agentIds as $agentId) {
            $agent = User::findOne($agentId);
            if (!$agent) continue;

            $totalJobs    = CrmJob::find()->where(['agent_id' => $agentId])->count();
            $activeCount  = CrmJob::find()->where(['agent_id' => $agentId, 'status' => CrmJob::STATUS_ACTIVE])->count();
            $closedCount  = CrmJob::find()->where(['agent_id' => $agentId, 'status' => CrmJob::STATUS_CLOSED])->count();

            // Items assigned to this agent - how many have a passive (finished) status
            $agentJobIds = CrmJob::find()->select('id')->where(['agent_id' => $agentId]);
            $totalItems     = CrmJobItem::find()->where(['job_id' => $agentJobIds])->count();
            $passiveStatIds = CrmStatus::find()->select('id')->where(['type' => CrmStatus::TYPE_PASSIVE]);
            $finishedItems  = CrmJobItem::find()
                ->where(['job_id' => $agentJobIds])
                ->andWhere(['crm_status_id' => $passiveStatIds])
                ->count();

            $agentStats[] = [
                'agent'         => $agent,
                'totalJobs'     => $totalJobs,
                'activeCount'   => $activeCount,
                'closedCount'   => $closedCount,
                'totalItems'    => $totalItems,
                'finishedItems' => $finishedItems,
            ];
        }

        return $this->render('index', [
            'activeJobs'          => $activeJobs,
            'closedJobsProvider'  => $closedJobsProvider,
            'agentStats'          => $agentStats,
        ]);
    }

    /**
     * Agent bo'yicha batafsil ko'rinish
     */
    public function actionAgent($id)
    {
        $agent = User::findOne($id);
        if (!$agent) {
            throw new \yii\web\NotFoundHttpException('Agent topilmadi.');
        }

        $jobsProvider = new ActiveDataProvider([
            'query' => CrmJob::find()
                ->where(['agent_id' => $id])
                ->with(['crmJobItems.crmStatus', 'crmJobItems.dataPolicy'])
                ->orderBy(['id' => SORT_DESC]),
            'pagination' => ['pageSize' => 10],
        ]);

        return $this->render('agent', [
            'agent'        => $agent,
            'jobsProvider' => $jobsProvider,
        ]);
    }

    /**
     * All DataPolicy items with CRM status — listing all ingested policies
     * with CRM job item status attached.
     * URL: /user/crm-monitor/items
     */
    public function actionItems()
    {
        $searchModel = new DataPolicySearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('items', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }
}
