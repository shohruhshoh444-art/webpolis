<?php

namespace backend\modules\user\controllers;

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\user\models\SignupForm;
use Exception;
use Yii;
use common\models\User;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * CrmAgentController - Admin uchun CRM Agent CRUD
 */
class CrmAgentController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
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
     * Barcha CRM Agentlar ro'yxati
     */
    public function actionIndex()
    {
        $agentIds = (new \yii\db\Query())
            ->select(['user_id'])
            ->from('auth_assignment')
            ->where(['item_name' => User::USER_ROLE_CRM_AGENT])
            ->column();

        $dataProvider = new \yii\data\ActiveDataProvider([
            'query' => User::find()
                ->where(['id' => $agentIds])
                ->orderBy(['last_name' => SORT_ASC, 'first_name' => SORT_ASC]),
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * CRM Agent yaratish
     */
    public function actionCreate()
    {
        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        $model = new SignupForm(['scenario' => SignupForm::SCENARIO_CRM_AGENT_CREATE]);

        if ($model->load(Yii::$app->request->post())) {
            $valid = $model->validate();

            if (!empty($model->phone)) {
                $username = clear_phone_full($model->phone);
                if (User::find()->where(['username' => $username])->exists()) {
                    $session->addFlash('error', 'Bu telefon raqami allaqachon ishlatilgan!');
                    return $this->render('create', ['model' => $model]);
                }
            }

            if ($valid) {
                $transaction = \Yii::$app->db->beginTransaction();
                try {
                    if (($user = $model->signup())) {
                        $user->assignCrmAgentRole();
                        $transaction->commit();
                        $session->addFlash('success', 'CRM Agent muvaffaqiyatli yaratildi!');
                        return $this->redirect(['view', 'id' => $user->id]);
                    }
                } catch (Exception $e) {
                    $transaction->rollBack();
                    $session->addFlash('error', 'Xatolik: ' . $e->getMessage());
                }
            } else {
                $session->addFlash('error', _generate_error($model->errors));
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * CRM Agent ko'rish
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * CRM Agent yangilash
     */
    public function actionUpdate($id)
    {
        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        $user = $this->findModel($id);
        $model = new SignupForm(['scenario' => SignupForm::SCENARIO_CRM_AGENT_UPDATE]);
        $model->loadUpdateInformation($user);

        if ($model->load(Yii::$app->request->post())) {
            if ($model->updateUserInformation($user)) {
                $session->addFlash('success', 'CRM Agent ma\'lumotlari yangilandi!');
                return $this->redirect(['view', 'id' => $user->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'user'  => $user,
        ]);
    }

    /**
     * District ma'lumotlarini olish (DepDrop uchun)
     */
    public function actionGetHandbookDistrict(): array
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $out = [];
        if ($post = Yii::$app->request->post()) {
            if (!empty($post['depdrop_all_params']['crm-agent-region_id'])) {
                if (($_id = (int)$post['depdrop_all_params']['crm-agent-region_id']) > 0) {
                    if (!empty($out = HandbookFondRegion::_getItemsListByInsParam($_id, false))) {
                        return ['output' => $out, 'selected' => ''];
                    }
                }
            }
        }

        return ['output' => '', 'selected' => ''];
    }

    /**
     * CRM Agent modelini topish
     */
    protected function findModel($id): User
    {
        $model = User::findOne($id);
        if (!$model) {
            throw new NotFoundHttpException('CRM Agent topilmadi.');
        }

        $hasCrmRole = (new \yii\db\Query())
            ->from('auth_assignment')
            ->where(['user_id' => $id, 'item_name' => User::USER_ROLE_CRM_AGENT])
            ->exists();

        if (!$hasCrmRole) {
            throw new NotFoundHttpException('Foydalanuvchi CRM Agent emas.');
        }

        return $model;
    }
}
