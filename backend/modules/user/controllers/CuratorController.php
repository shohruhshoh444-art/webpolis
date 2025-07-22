<?php

namespace backend\modules\user\controllers;

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\search\PolicyOrderSearch;
use backend\modules\user\models\SignupForm;
use backend\modules\user\models\CuratorSearch;
use backend\modules\user\models\AgentSearch;
use common\base\Model;
use common\models\UserCompany;
use Exception;
use Yii;
use common\models\User;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use backend\modules\user\models\UserCard;

/**
 * CuratorController implements the CRUD actions for Curator User model.
 */
class CuratorController extends Controller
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
                    'delete-agent' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * ADMIN UCHUN: Barcha kuratorlar ro'yxati
     * Lists all Curator models.
     * @return mixed
     */
    public function actionIndex()
    {
        // Faqat administrator ko'ra oladi
        if (!Yii::$app->user->can('accessAdmin')) {
            throw new \yii\web\ForbiddenHttpException('Access denied');
        }

        $searchModel = new CuratorSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }


    /**
     * KURATOR UCHUN: O'zi yaratgan agentlar ro'yxati
     * @return mixed
     */
    public function actionMyAgents()
    {
        // Kurator yoki Admin ko'ra oladi
        if (!Yii::$app->user->can('accessCurator') && !Yii::$app->user->can('accessAdmin')) {
            throw new \yii\web\ForbiddenHttpException('Access denied');
        }

        $searchModel = new AgentSearch();

        // Agar kurator bo'lsa, faqat o'zi yaratgan agentlar
        if (Yii::$app->user->can('accessCurator') && !Yii::$app->user->can('accessAdmin')) {
            $searchModel->curator_id = Yii::$app->user->getId();
        }

        //        $searchModel->curator_id = Yii::$app->user->getId(); // Faqat o'zi yaratgan agentlar
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('my-agents', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * KURATOR UCHUN: Agent yaratish
     * @return mixed
     */
    public function actionCreateAgent()
    {

        // FAQAT kurator yarata oladi (admin emas!)
        if (!Yii::$app->user->can('accessCurator') || Yii::$app->user->can('accessAdmin')) {
            throw new \yii\web\ForbiddenHttpException('Faqat kuratorlar agent yarata oladi');
        }

        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        $model = new SignupForm(['scenario' => SignupForm::SCENARIO_AGENT_CREATE]);

        if ($model->load(Yii::$app->request->post())) {
            $model->cards = Yii::$app->request->post('cards', []);
            $userProducts = Yii::$app->request->post('UserProduct', []); // ⭐ QOSHILDI
            $valid = $model->validate();

            if (!empty($model->phone)) {
                $username = clear_phone_full($model->phone);
                if (User::find()->where(['username' => $username])->exists()) {
                    $session->addFlash('error', 'Bu telefon raqami allaqachon ishlatilgan!');
                    return $this->render('create-agent', ['model' => $model, 'existingCards' => []]);
                }
            }

            if ($valid) {
                $transaction = \Yii::$app->db->beginTransaction();
                try {
                    if (($user = $model->signup())) {
                        // MUHIM: user_id = kurator ID
                        $user->user_id = Yii::$app->user->getId();
                        $user->save(false);

                        // Agent roli berish
                        $user->assignAgentRole();

                        // Kartalarni saqlash
                        $this->saveUserCards($user->id, $model->cards);

                        // ⭐ USERPRODUCT SAQLASH - QOSHILDI
                        $this->saveUserProducts($user->id, $userProducts);

                        $transaction->commit();
                        $session->addFlash('success', 'Agent muvaffaqiyatli yaratildi!');
                        return $this->redirect(['view-agent', 'id' => $user->id]);
                    }
                } catch (Exception $e) {
                    $transaction->rollBack();
                    $session->addFlash('error', 'Xatolik: ' . $e->getMessage());
                }
            } else {
                $session->addFlash('error', _generate_error($model->errors));
            }
        }

        return $this->render('create-agent', [
            'model' => $model,
            'existingCards' => [],
        ]);
    }

    /**
     * ⭐ YANGI METHOD: UserProduct ma'lumotlarini saqlash
     */
    private function saveUserProducts($userId, $userProductsData)
    {
        try {
            if (empty($userProductsData)) {
                //                Yii::info("No UserProduct data to save for user $userId", 'user-products');
                return true;
            }

            //            Yii::info("Saving UserProducts for user $userId: " . json_encode($userProductsData), 'user-products');

            foreach ($userProductsData as $productId => $productData) {
                if (!is_array($productData)) continue;

                foreach ($productData as $companyId => $companyData) {
                    if (!is_array($companyData)) continue;

                    $agentPercent = isset($companyData['agent_percent']) ? (float)$companyData['agent_percent'] : 0;

                    // Faqat 0 dan katta foizlarni saqlash
                    if ($agentPercent > 0) {
                        $userProduct = new \backend\modules\user\models\UserProduct();
                        $userProduct->user_id = $userId;
                        $userProduct->product_id = $productId;
                        $userProduct->company_id = $companyId;
                        $userProduct->agent_percent = $agentPercent;

                        if (!$userProduct->save()) {
                            //                            Yii::error("Failed to save UserProduct: " . json_encode($userProduct->errors), 'user-products');
                            throw new Exception("UserProduct save error: " . json_encode($userProduct->errors));
                        }
                    }
                }
            }

            return true;
        } catch (Exception $e) {
            //            Yii::error('UserProducts save error: ' . $e->getMessage(), 'user-products');
            throw $e;
        }
    }


    /**
     * KURATOR UCHUN: Agent ko'rish
     */
    public function actionViewAgent($id)
    {
        //        if (!Yii::$app->user->can('accessCurator')) {
        //            throw new \yii\web\ForbiddenHttpException('Access denied');
        //        }
        // Kurator yoki Admin ko'ra oladi
        if (!Yii::$app->user->can('accessCurator') && !Yii::$app->user->can('accessAdmin')) {
            throw new \yii\web\ForbiddenHttpException('Access denied');
        }

        // Admin bo'lsa, har qanday agentni ko'ra oladi
        if (Yii::$app->user->can('accessAdmin')) {
            $model = $this->findAgentModelForAdmin($id);
        } else {
            // Kurator bo'lsa, faqat o'zi yaratgan agentni ko'ra oladi
            $model = $this->findAgentModel($id);
        }

        $userCards = UserCard::find()->where(['user_id' => $id])->all();

        return $this->render('view-agent', [
            'model' => $model,
            'userCards' => $userCards,
        ]);
    }

    /**
     * ADMIN UCHUN: Kurator agentlarini ko'rish
     */
    public function actionViewCuratorAgents($id)
    {
        if (!Yii::$app->user->can('accessAdmin')) {
            throw new \yii\web\ForbiddenHttpException('Access denied');
        }

        $curator = $this->findModel($id);

        $searchModel = new AgentSearch();
        $searchModel->curator_id = $id; // Kurator ID
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('view-curator-agents', [
            'curator' => $curator,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * KURATOR UCHUN: Agent yangilash
     */
    public function actionUpdateAgent($id)
    {

        // FAQAT kurator yangilay oladi (admin emas!)
        if (!Yii::$app->user->can('accessCurator') || Yii::$app->user->can('accessAdmin')) {
            throw new \yii\web\ForbiddenHttpException('Faqat kuratorlar agent yangilay oladi');
        }

        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        $user = $this->findAgentModel($id);
        $model = new SignupForm(['scenario' => SignupForm::SCENARIO_AGENT_UPDATE]);
        $model->loadUpdateInformation($user);

        // Mavjud kartalarni olish
        $existingCards = [];
        try {
            $userCards = UserCard::find()->where(['user_id' => $id])->all();
            foreach ($userCards as $card) {
                $existingCards[] = [
                    'number' => $card->card_number,
                    'name' => $card->card_name ?: 'Номсиз карта',
                ];
            }
        } catch (Exception $e) {
            $existingCards = [];
        }

        // ⭐ MAVJUD USER PRODUCTS NI OLISH - QOSHILDI
        $existingUserProducts = [];
        try {
            $userProducts = \backend\modules\user\models\UserProduct::find()
                ->where(['user_id' => $id])
                ->all();

            foreach ($userProducts as $up) {
                $existingUserProducts[$up->product_id][$up->company_id] = $up->agent_percent;
            }

            //            Yii::info("Loaded existing UserProducts for user $id: " . json_encode($existingUserProducts), 'user-products');
        } catch (Exception $e) {
            //            Yii::error("Error loading existing UserProducts: " . $e->getMessage(), 'user-products');
            $existingUserProducts = [];
        }

        if ($model->load(Yii::$app->request->post())) {
            $model->cards = Yii::$app->request->post('cards', []);
            $userProducts = Yii::$app->request->post('UserProduct', []); // ⭐ QOSHILDI

            if ($model->updateUserInformation($user)) {
                $transaction = \Yii::$app->db->beginTransaction();
                try {
                    // Kartalarni yangilash
                    UserCard::deleteAll(['user_id' => $user->id]);
                    $this->saveUserCards($user->id, $model->cards);

                    // UserProduct yangilash
                    \backend\modules\user\models\UserProduct::deleteAll(['user_id' => $user->id]);
                    $this->saveUserProducts($user->id, $userProducts);

                    $transaction->commit();
                    $session->addFlash('success', 'Agent ma\'lumotlari yangilandi!');
                    return $this->redirect(['view-agent', 'id' => $user->id]);
                } catch (Exception $e) {
                    $transaction->rollBack();
                    $session->addFlash('error', 'Xatolik: ' . $e->getMessage());
                }
            }
        }

        return $this->render('update-agent', [
            'model' => $model,
            'existingCards' => $existingCards,
            'existingUserProducts' => $existingUserProducts, // ⭐ QOSHILDI
        ]);
    }

    /**
     * ⭐ KURATOR AGENT O'CHIRA OLMAYDI!
     * Bu action faqat exception throw qiladi
     */
    public function actionDeleteAgent($id)
    {
        throw new \yii\web\ForbiddenHttpException('Agent o\'chirish taqiqlangan!');

        $this->findAgentModel($id)->delete();
        Yii::$app->session->addFlash('success', 'Agent muvaffaqiyatli o\'chirildi!');
        return $this->redirect(['my-agents']);
    }

    /**
     * ADMIN UCHUN: Kurator yaratish
     */
    public function actionCreate()
    {
        if (!Yii::$app->user->can('accessAdmin')) {
            throw new \yii\web\ForbiddenHttpException('Access denied');
        }

        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        $model = new SignupForm(['scenario' => SignupForm::SCENARIO_CURATOR_CREATE]);

        if ($model->load(Yii::$app->request->post())) {
            $valid = $model->validate();

            if ($valid) {
                $transaction = \Yii::$app->db->beginTransaction();
                try {
                    if (($user = $model->signup())) {
                        $user->assignCuratorRole();
                        $transaction->commit();
                        $session->addFlash('success', 'Kurator muvaffaqiyatli yaratildi!');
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
            'existingCards' => [],
        ]);
    }

    /**
     * ADMIN UCHUN: Kurator ko'rish
     */
    public function actionView($id)
    {
        if (!Yii::$app->user->can('accessAdmin')) {
            throw new \yii\web\ForbiddenHttpException('Access denied');
        }

        $model = $this->findModel($id);

        // Agentlar sonini hisoblash:
        $agentsCount = User::find()
            ->where(['user_id' => $id])   // user.user_id = kurator ID
            ->andWhere([
                'id' => (new \yii\db\Query())
                    ->select(['user_id'])
                    ->from('auth_assignment')
                    ->where(['item_name' => 'agent'])
            ])
            ->count();

        return $this->render('view', [
            'model' => $model,
            'agentsCount' => $agentsCount,
        ]);
    }

    /**
     * ADMIN UCHUN: Kurator yangilash
     */
    public function actionUpdate($id)
    {
        if (!Yii::$app->user->can('accessAdmin')) {
            throw new \yii\web\ForbiddenHttpException('Access denied');
        }

        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        $user = $this->findModel($id);
        $model = new SignupForm(['scenario' => SignupForm::SCENARIO_CURATOR_UPDATE]);
        $model->loadUpdateInformation($user);

        if ($model->load(Yii::$app->request->post())) {
            if ($model->updateUserInformation($user)) {
                $session->addFlash('success', 'Kurator ma\'lumotlari yangilandi!');
                return $this->redirect(['view', 'id' => $user->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'existingCards' => [],
        ]);
    }

    /**
     * ADMIN UCHUN: Kurator o'chirish
     */
    public function actionDelete($id)
    {
        // HECH KIM kurator o'chira olmaydi!
        throw new \yii\web\ForbiddenHttpException('Kurator o\'chirish taqiqlangan!');
    }


    /**
     * Kartalarni saqlash
     */
    private function saveUserCards($userId, $cardsData)
    {
        try {
            if (empty($cardsData)) return true;

            foreach ($cardsData as $cardData) {
                $cardNumber = $cardData['number'] ?? '';
                $cardName = $cardData['name'] ?? '';

                if (strlen($cardNumber) === 16 && ctype_digit($cardNumber)) {
                    $card = new UserCard();
                    $card->user_id = $userId;
                    $card->card_number = $cardNumber;
                    $card->card_name = $cardName;
                    $card->save();
                }
            }
            return true;
        } catch (Exception $e) {
            Yii::error('Cards save error: ' . $e->getMessage());
            return true;
        }
    }

    /**
     * Kurator modelini topish (faqat admin uchun)
     */
    protected function findModel($id)
    {
        $userIds = (new \yii\db\Query())
            ->select(['user_id'])
            ->from('auth_assignment')
            ->where(['item_name' => 'curator'])
            ->column();

        $model = User::find()
            ->where(['id' => $id])
            ->andWhere(['in', 'id', $userIds])
            ->one();

        if ($model !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Kurator topilmadi.');
    }

    /**
     * Agent modelini topish (faqat o'zi yaratgan agentlar)
     */
    protected function findAgentModel($id)
    {
        // YANGI KOD (TO'G'RI):
        $curatorId = Yii::$app->user->getId();

        // 1. Agent borligini tekshirish
        $agent = User::findOne($id);
        if (!$agent) {
            throw new NotFoundHttpException('Agent topilmadi.');
        }

        // 2. Agent kurator'ga tegishli ekanligini tekshirish
        if ($agent->user_id != $curatorId) {
            throw new NotFoundHttpException('Agent sizga tegishli emas.');
        }

        // 3. Agent roli borligini tekshirish
        $hasAgentRole = (new \yii\db\Query())
            ->from('auth_assignment')
            ->where(['user_id' => $id, 'item_name' => 'agent'])
            ->exists();

        if (!$hasAgentRole) {
            throw new NotFoundHttpException('Foydalanuvchi agent emas.');
        }

        return $agent;
    }

    /**
     * Agent modelini topish (admin uchun - har qanday agent)
     */
    protected function findAgentModelForAdmin($id): User
    {
        // 1. Agent borligini tekshirish
        $agent = User::findOne($id);
        if (!$agent) {
            throw new NotFoundHttpException('Agent topilmadi.');
        }

        // 2. Agent roli borligini tekshirish
        $hasAgentRole = (new \yii\db\Query())
            ->from('auth_assignment')
            ->where(['user_id' => $id, 'item_name' => 'agent'])
            ->exists();

        if (!$hasAgentRole) {
            throw new NotFoundHttpException('Foydalanuvchi agent emas.');
        }

        return $agent;
    }

    public function actionAgentCompanies($agent_id)
    {
        $companies = Company::getCompanyList();
        $agent = $this->findAgentModelForAdmin($agent_id);
        //blacklist
        $user_companies_map = UserCompany::find()
            ->where(['user_id' => $agent_id])
            ->indexBy('company_id')
            ->all();


        if (Yii::$app->request->isPost) {
            $transaction = Yii::$app->db->beginTransaction();
            try {
                $selectedCompanies = Yii::$app->request->post('company_status', []);

                UserCompany::deleteAll(['user_id' => $agent_id]);

                $allCompanyIds = array_map(fn($c) => $c->id, $companies);
                $blockedCompanies = array_diff($allCompanyIds, $selectedCompanies);

                if (!empty($blockedCompanies)) {
                    $rows = [];
                    foreach ($blockedCompanies as $companyId) {
                        $rows[] = [$agent_id, $companyId];
                    }

                    Yii::$app->db->createCommand()
                        ->batchInsert(
                            UserCompany::tableName(),
                            ['user_id', 'company_id'],
                            $rows
                        )
                        ->execute();
                }

                $transaction->commit();
                Yii::$app->session->setFlash('success', Yii::t('backend', 'Companies updated successfully'));
            } catch (\Throwable $e) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', Yii::t('backend', 'Error updating companies: {error}', ['error' => $e->getMessage()]));
            }

            return $this->redirect(['agent-companies', 'agent_id' => $agent_id]);
        }

        return $this->render('agent-companies', [
            'companies' => $companies,
            'agent' => $agent,
            'user_companies_map' => $user_companies_map,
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
            // Kurator uchun region
            if (!empty($post['depdrop_all_params']['curator-region_id'])) {
                if (($_id = (int)$post['depdrop_all_params']['curator-region_id']) > 0) {
                    if (!empty($out = HandbookFondRegion::_getItemsListByInsParam($_id, false))) {
                        return ['output' => $out, 'selected' => ''];
                    }
                }
            }

            // Agent uchun region
            if (!empty($post['depdrop_all_params']['agent-region_id'])) {
                if (($_id = (int)$post['depdrop_all_params']['agent-region_id']) > 0) {
                    if (!empty($out = HandbookFondRegion::_getItemsListByInsParam($_id, false))) {
                        return ['output' => $out, 'selected' => ''];
                    }
                }
            }

            // User uchun region (eski)
            if (!empty($post['depdrop_all_params']['user-region_id'])) {
                if (($_id = (int)$post['depdrop_all_params']['user-region_id']) > 0) {
                    if (!empty($out = HandbookFondRegion::_getItemsListByInsParam($_id, false))) {
                        return ['output' => $out, 'selected' => ''];
                    }
                }
            }
        }

        return ['output' => '', 'selected' => ''];
    }
}

