<?php

namespace backend\modules\policy\controllers;

use Yii;
use backend\modules\policy\models\PolicyAccident;
use backend\modules\policy\models\search\PolicyAccidentSearch;
use common\components\export\StreamDataExport;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * PolicyAccidentController implements the CRUD actions for PolicyAccident model.
 */
class PolicyAccidentController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all PolicyAccident models.
     * @return mixed
     */
    public function actionIndex($type = null)
    {
        $title = Yii::t('policy', 'Policy Accident');
        if ($type == PolicyAccident::TYPE_SPORT)
        {
            $title = Yii::t('policy', 'Policy Sport');
        }
        if ($type == PolicyAccident::TYPE_DOCUMENT)
        {
            $title = Yii::t('policy', 'Policy Document');
        }
        $searchModel = new PolicyAccidentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $type);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'title' => $title,
            'type' => $type,
        ]);
    }

    /**
     * Displays a single PolicyAccident model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new PolicyAccident model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new PolicyAccident();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing PolicyAccident model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing PolicyAccident model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    public function actionExportLarge($type = null, $format = 'xlsx')
    {
        @ini_set('display_errors', 0);
        @ini_set('log_errors', 0);
        error_reporting(0);
        Yii::$app->log->targets = [];

        @session_write_close();
        while (ob_get_level()) ob_end_clean();
        ob_start();
        Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;

        // Build a RAW query directly (not via ActiveQuery) to avoid alias/joinWith issues
        $rawQuery = (new \yii\db\Query())
            ->select([
                'policy.id',
                'policy.created_by',
                'policy.status',
                'policy.type',
                'policy.policy_series',
                'policy.policy_number',
                'policy.start_date',
                'policy.end_date',
                'policy.amount_uzs',
                'policy.app_first_name',
                'policy.app_last_name',
                'policy.app_middle_name',
                'policy.app_phone',
                'policy.ins_anketa_id',
                'policy.created_at',
                'u.username AS agent_username',
                'u.first_name AS agent_first_name',
                'u.last_name AS agent_last_name',
                'po.payment_type',
                'po.payment_status',
                'c.name AS company_name',
            ])
            ->from(['policy' => PolicyAccident::tableName()])
            ->leftJoin(['u' => 'user'], 'u.id = policy.created_by')
            ->leftJoin(['po' => 'policy_order'], "po.revision_id = policy.id AND po.revision_model = 'PolicyAccident'")
            ->leftJoin(['c' => 'company'], 'c.id = policy.company_id')
            ->orderBy(['policy.id' => SORT_DESC]);

        // Apply type filter
        if (!empty($type)) {
            $rawQuery->andWhere(['policy.type' => $type]);
        }

        // Load search model to read filter params
        $searchModel = new PolicyAccidentSearch();
        $searchModel->load(Yii::$app->request->queryParams);

        // Apply dateRange filter
        $dateRange = $searchModel->dateRange;
        if (empty($dateRange)) {
            $startDate = date('01.m.Y');
            $endDate = date('d.m.Y');
            $dateRange = "$startDate dan $endDate";
        }
        if (!empty($dateRange)) {
            $parts = explode(Yii::t('app', ' dan '), $dateRange);
            if (count($parts) === 2) {
                $rawQuery->andWhere([
                    'between', 'policy.created_at',
                    date('Y-m-d 00:00:00', strtotime($parts[0])),
                    date('Y-m-d 23:59:59', strtotime($parts[1]))
                ]);
            }
        }

        // Apply created_by filter (agent)
        if (!empty($searchModel->created_by)) {
            $user = User::findOne($searchModel->created_by);
            if ($user && User::getRoleName($user->id) === 'agent') {
                $subAgentIds = User::find()
                    ->select('id')
                    ->where(['user_id' => $user->id])
                    ->column();
                $rawQuery->andWhere([
                    'or',
                    ['policy.created_by' => $searchModel->created_by],
                    ['policy.created_by' => $subAgentIds]
                ]);
                if (!empty($searchModel->sub_agent)) {
                    $rawQuery->andWhere(['policy.created_by' => $searchModel->sub_agent]);
                }
            } else {
                $rawQuery->andWhere(['policy.created_by' => $searchModel->created_by]);
            }
        }

        // Apply grid filters
        $rawQuery->andFilterWhere(['policy.status' => $searchModel->status]);
        $rawQuery->andFilterWhere(['policy.company_id' => $searchModel->company_id]);
        $rawQuery->andFilterWhere(['ilike', 'policy.policy_series', $searchModel->policy_series]);
        $rawQuery->andFilterWhere(['ilike', 'policy.policy_number', $searchModel->policy_number]);
        $rawQuery->andFilterWhere(['ilike', 'policy.app_first_name', $searchModel->app_first_name]);
        $rawQuery->andFilterWhere(["DATE(policy.created_at)" => $searchModel->created_at]);

        // Apply payment filters
        $rawQuery->andFilterWhere(['po.payment_status' => $searchModel->payment_status]);
        $rawQuery->andFilterWhere(['po.payment_type' => $searchModel->payment_type]);

        $columns = [
            [
                'attribute' => 'id',
                'label' => Yii::t('policy', 'ID'),
                'value' => function ($row) {
                    return $row['id'];
                },
                'visible' => Yii::$app->user->can('administrator'),
            ],
            [
                'attribute' => 'created_by',
                'label' => Yii::t('model', 'Agent'),
                'value' => function ($row) {
                    return trim($row['agent_first_name'] . ' ' . $row['agent_last_name']) ?: $row['created_by'];
                },
            ],
            [
                'attribute' => 'sub_agent',
                'label' => Yii::t('model', 'Login'),
                'value' => function ($row) {
                    return $row['agent_username'] ?? $row['created_by'];
                },
            ],
            [
                'attribute' => 'policy_series',
                'label' => Yii::t('policy', 'Policy Series'),
                'value' => function ($row) {
                    return $row['policy_series'];
                },
            ],
            [
                'attribute' => 'policy_number',
                'label' => Yii::t('policy', 'Policy Number'),
                'value' => function ($row) {
                    return $row['policy_number'];
                },
            ],
            [
                'attribute' => 'start_date',
                'label' => Yii::t('policy', 'Start Date'),
                'value' => function ($row) {
                    return $row['start_date'];
                },
            ],
            [
                'attribute' => 'end_date',
                'label' => Yii::t('policy', 'End Date'),
                'value' => function ($row) {
                    return $row['end_date'];
                },
            ],
            [
                'attribute' => 'amount_uzs',
                'label' => Yii::t('policy', "Sug'urta mukofoti"),
                'value' => function ($row) {
                    return (float) $row['amount_uzs'];
                },
            ],
            [
                'attribute' => 'app_first_name',
                'label' => Yii::t('policy', 'Mijoz'),
                'value' => function ($row) {
                    return trim($row['app_first_name'] . ' ' . $row['app_last_name'] . ' ' . $row['app_middle_name']);
                },
            ],
            [
                'attribute' => 'app_phone',
                'label' => Yii::t('policy', 'Phone'),
                'value' => function ($row) {
                    return mask_to_phone_format($row['app_phone']);
                },
            ],
            [
                'attribute' => 'payment_type',
                'label' => Yii::t('policy', "To'lov turi"),
                'value' => function ($row) {
                    if (empty($row['payment_type'])) {
                        return null;
                    }
                    $payment_type = PaymentTransaction::getPaymentTypeImgArray($row['payment_type']);
                    return (!is_array($payment_type)) ? $payment_type : null;
                },
                'visible' => Yii::$app->user->can('administrator'),
            ],
            [
                'attribute' => 'payment_status',
                'label' => Yii::t('policy', "To'lov holati"),
                'value' => function ($row) {
                    return !empty($row['payment_status']) ? PaymentTransaction::getPaymentStatusArray($row['payment_status']) : null;
                },
            ],
            [
                'attribute' => 'company_id',
                'label' => Yii::t('policy', 'Kompaniya'),
                'value' => function ($row) {
                    return $row['company_name'];
                },
            ],
            [
                'attribute' => 'ins_anketa_id',
                'label' => Yii::t('policy', 'Anketa ID'),
                'value' => function ($row) {
                    return $row['ins_anketa_id'];
                },
            ],
            [
                'attribute' => 'status',
                'label' => Yii::t('model', 'Status'),
                'value' => function ($row) {
                    return PolicyAccident::getStatusArray($row['status']);
                },
                'visible' => Yii::$app->user->can('administrator'),
            ],
            [
                'attribute' => 'created_at',
                'label' => Yii::t('policy', 'Yaratilgan sana'),
                'value' => function ($row) {
                    return $row['created_at'];
                },
            ],
        ];

        $filename = 'policy-accident-' . date('Y-m-d-H-i-s') . '.' . $format;

        $buffer = ob_get_clean();
        if (!empty($buffer)) {
            file_put_contents('/tmp/debug_output.txt', $buffer);
            die("Something outputted! Check /tmp/debug_output.txt");
        }
        StreamDataExport::generate($rawQuery, $columns, $filename, $format);
    }

    /**
     * Finds the PolicyAccident model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return PolicyAccident the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = PolicyAccident::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('policy', 'The requested page does not exist.'));
    }
}
