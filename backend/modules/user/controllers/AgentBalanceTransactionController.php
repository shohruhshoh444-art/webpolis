<?php

namespace backend\modules\user\controllers;

use backend\modules\user\models\AgentBalanceTransaction;
use backend\modules\user\models\AgentBalanceTransactionSearch;
use common\models\User;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

class AgentBalanceTransactionController extends Controller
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
     * Lists all AgentBalanceTransaction models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new AgentBalanceTransactionSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Manage balance transactions for a specific agent.
     * Displays transaction history and allows adding credit/debit adjustments.
     *
     * @param int $id Agent user ID
     * @return mixed
     * @throws NotFoundHttpException
     */
    public function actionManage($id)
    {
        $agent = User::findOne((int) $id);
        if (!$agent) {
            throw new NotFoundHttpException(Yii::t('model', 'The requested page does not exist.'));
        }

        // post: add adjustment transaction
        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post();
            $adjustmentType = $post['adjustment_type'] ?? null;
            $rawAmount = (float) ($post['amount'] ?? 0);
            $description = trim($post['description'] ?? '');

            if ($rawAmount > 0 && in_array($adjustmentType, ['credit', 'debit']) && $description !== '') {
                // debit means negative amount
                $amount = ($adjustmentType === 'debit') ? -$rawAmount : $rawAmount;

                $transaction = AgentBalanceTransaction::createAdjustmentTransaction(
                    $agent->id,
                    $amount,
                    $description,
                    Yii::$app->user->id
                );

                if ($transaction) {
                    Yii::$app->session->addFlash('success', Yii::t('backend', 'Operatsiya muvaffaqiyatli qo\'shildi.'));
                } else {
                    Yii::$app->session->addFlash('error', Yii::t('backend', 'Xatolik yuz berdi. Qayta urinib ko\'ring.'));
                }
            } else {
                Yii::$app->session->addFlash('error', Yii::t('backend', 'Barcha maydonlarni to\'g\'ri to\'ldiring.'));
            }

            return $this->redirect(['manage', 'id' => $id]);
        }

        // get: just show history
        $dataProvider = new ActiveDataProvider([
            'query' => AgentBalanceTransaction::find()
                ->where(['user_id' => $agent->id])
                ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]),
            'pagination' => ['pageSize' => 20],
        ]);

        $currentBalance = AgentBalanceTransaction::getUserCurrentBalance($agent->id);

        return $this->render('manage', [
            'agent' => $agent,
            'dataProvider' => $dataProvider,
            'currentBalance' => $currentBalance,
        ]);
    }
}
