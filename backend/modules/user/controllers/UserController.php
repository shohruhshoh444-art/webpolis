<?php

namespace backend\modules\user\controllers;

use backend\models\insurance\InsuranceProduct;
use backend\modules\policy\models\Company;
use backend\modules\policy\models\search\PolicyOrderSearch;
use backend\modules\user\models\SignupForm;
use backend\modules\user\models\UserFiles;
use backend\modules\user\models\UserProduct;
use common\base\Model;
use Exception;
use Yii;
use common\models\User;
use backend\modules\user\models\UserSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use backend\modules\handbook\models\HandbookFondRegion;

// Import qo'shish kerak
use kartik\depdrop\DepDrop;
use backend\modules\user\models\UserCard;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

// Import qo'shing

/**
 * UserController implements the CRUD actions for User model.
 */
class UserController extends Controller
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
                    'bulk-delete' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all User models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new UserSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionAllFiles()
    {
        $model = new UserFiles();

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post('UserFiles');

            $userIds = (new \yii\db\Query())
                ->select('user_id')
                ->from('auth_assignment')
                ->where(['item_name' => 'agent'])
                ->column();

            $users = User::find()->where(['id' => $userIds])->all();

            $existingFileMap = [];
            if (!empty($userIds)) {
                $existingFiles = UserFiles::find()
                    ->where(['user_id' => $userIds])
                    ->select(['user_id', 'file_path'])
                    ->asArray()
                    ->all();

                foreach ($existingFiles as $file) {
                    $existingFileMap[$file['user_id']][] = $file['file_path'];
                }
            }

            $log = [];

            if (!empty($post['file_path'])) {
                foreach ($post['file_path'] as $key => $filePath) {
                    if (empty($filePath) || empty($post['file_name'][$key])) {
                        continue;
                    }

                    $fileName = $post['file_name'][$key];
                    $added = 0;
                    $skipped = 0;

                    foreach ($users as $user) {
                        $exists = isset($existingFileMap[$user->id]) && in_array($filePath, $existingFileMap[$user->id]);

                        if (!$exists) {
                            $file = new UserFiles();
                            $file->user_id = $user->id;
                            $file->file_name = $fileName;
                            $file->file_path = $filePath;

                            if ($file->save(false)) {
                                $added++;
                            }
                        } else {
                            $skipped++;
                        }
                    }

                    $log[] = Yii::t('backend', '{file} → Qo‘shildi: {added}, O‘tkazib yuborildi: {skipped}', [
                        'file' => $fileName,
                        'added' => $added,
                        'skipped' => $skipped
                    ]);
                }
            }

            $message = '<div class="alert alert-success"><b>' . Yii::t('backend', 'Operatsiya natijasi:') . '</b><ul>';
            foreach ($log as $row) {
                $message .= "<li>{$row}</li>";
            }
            $message .= '</ul></div>';

            Yii::$app->session->setFlash('success', $message);
            return $this->redirect(['all-files']);
        }

        $allFiles = UserFiles::find()->select(['file_name', 'file_path'])->distinct()->all();

        return $this->render('all-files', [
            'model' => $model,
            'allFiles' => $allFiles,
        ]);
    }



    public function actionBulkDelete()
    {
        $filePaths = Yii::$app->request->post('file_paths', []);

        if (empty($filePaths)) {
            Yii::$app->session->setFlash('error', Yii::t('backend', "Hech narsa tanlanmagan."));
            return $this->redirect(['all-files']);
        }

        $models = UserFiles::findAll(['file_path' => $filePaths]);
        $deletedCount = 0;

        foreach ($models as $model) {
            $fullPath = Yii::getAlias('@webroot/' . $model->file_path);

            if ($model->delete()) {
                if (file_exists($fullPath)) {
                    @unlink($fullPath);
                }
                $deletedCount++;
            }
        }

        Yii::$app->session->setFlash('success', Yii::t('backend', '{count} ta fayl o‘chirildi.', [
            'count' => $deletedCount
        ]));

        return $this->redirect(['all-files']);
    }
    /**
     * Displays a single User model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        // ⭐ AGENT TAQIQLASH
        if (
            Yii::$app->user->can('agent') &&
            !Yii::$app->user->can('accessAdmin') &&
            !Yii::$app->user->can('accessCurator')
        ) {

            throw new \yii\web\ForbiddenHttpException(
                'Agent uchun boshqa user\'larni ko\'rish taqiqlangan!'
            );
        }

        $searchModel = new PolicyOrderSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $id);

        // User kartalarini olish - YANGI
        $userCards = UserCard::find()->where(['user_id' => $id])->all();
        return $this->render('view', [
            'model' => $this->findModel($id),
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'userCards' => $userCards, // BU QATOR BOR LEKIN ISHLATILMAYAPTI
        ]);
    }

    public function actionFile($id)
    {
        $model = new UserFiles();

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post('UserFiles');

            foreach ($post['file_name'] as $key => $fileName) {
                if (!empty($fileName) && !empty($post['file_path'][$key])) {
                    $file = new UserFiles();
                    $file->user_id = $id;
                    $file->file_name = $fileName;
                    $file->file_path = $post['file_path'][$key];
                    $file->save(false);
                }
            }

            return $this->redirect(['file-view', 'id' => $id]);
        }

        return $this->render('file', [
            'model' => $model,
        ]);
    }

    public function actionFileView($id)
    {
        $model = User::findOne($id);
        if (!$model) {
            throw new NotFoundHttpException("Foydalanuvchi topilmadi.");
        }

        $files = $model->userFiles;

        return $this->render('file-view', [
            'model' => $model,
            'files' => $files,
        ]);
    }

    public function actionDeleteFile($id)
    {
        $file = UserFiles::findOne($id);
        if (!$file) {
            throw new NotFoundHttpException("Fayl topilmadi.");
        }

        $userId = $file->user_id;

        $filePath = Yii::getAlias('@webroot/' . ltrim($file->file_path, '/'));
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $file->delete();

        return $this->redirect(['user/file-view', 'id' => $userId]);
    }


    /**
     * Creates a new User model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        $model = new SignupForm();
        $products = InsuranceProduct::find()->where(['status' => InsuranceProduct::STATUS_ACTIVE])->orderBy(['weight' => SORT_ASC])->all();
        $companies = Company::find()->where(['status' => Company::STATUS_ACTIVE])->orderBy(['weight' => SORT_ASC])->all();
        $modelItems = null;
        if (!empty($products)) {
            foreach ($products as $key => $product) {
                $modelItems[$key] = new UserProduct(['product_id' => $product->id, 'agent_percent' => 0]);
                $modelItems[$key]->loadDefaultValues();
            }
        }

        if ($model->load(Yii::$app->request->post())) {
            // Kartalar ma'lumotini olish
            $model->cards = Yii::$app->request->post('cards', []);


            $modelItems = Model::createMultiple(UserProduct::classname());
            Model::loadMultiple($modelItems, Yii::$app->request->post());

            // validate all models
            $valid = $model->validate();
            $valid = Model::validateMultiple($modelItems) && $valid;

            if ($valid) {
                $title_error = Yii::t('policy', 'Хатолик юз берди биз оздан сўнг қайта уриниб кўринг');
                $transaction = \Yii::$app->db->beginTransaction();
                try {
                    if (($user = $model->signup())) {
                        if (Yii::$app->user->can('accessAdmin') || Yii::$app->user->can('administrator')) {
                            // Shartni faqat model formdan kelgan role'ga qarab qilish yaxshiroq, 
                            // lekin bu yerda barcha yangi userlarni Agent qilyapti.
                            // CRM agent ajratish uchun qo'shimcha logic yozish mumkin:
                            if (Yii::$app->request->post('role') == User::USER_ROLE_CRM_AGENT) {
                                $user->assignCrmAgentRole();
                            } else {
                                $user->assignAgentRole();
                            }
                        } elseif (Yii::$app->user->can('agent')) {
                            // Agent subagent yarata oladi (hozir disable qilindi, lekin kelajakda kerak bo'lishi mumkin)
                            // $user->assignSubAgentRole(); // Comment qilib qo'yamiz
                            throw new Exception('Hozircha subagent yaratish imkoniyati mavjud emas');
                        } else {
                            // Boshqa rolelar agent yarata olmaydi
                            throw new Exception('Sizga agent yaratish huquqi berilmagan');
                        }

                        // Kartalarni saqlash
                        $this->saveUserCards($user->id, $model->cards);

                        $flag = true;

                        if ($flag) {
                            $transaction->commit();
                            return $this->redirect(['view', 'id' => $user->id], 301);
                        } else {
                            $session->addFlash('error', _generate_error($model->errors));
                            $transaction->rollBack();
                        }
                    } else {
                        $session->addFlash('error', _generate_error($model->errors));
                        $session->addFlash('error', $title_error);
                        $transaction->rollBack();
                    }
                } catch (Exception $e) {
                    _send_error($title_error, $e->getMessage());
                    $session->addFlash('error', $title_error);
                    $transaction->rollBack();
                }
            } else {
                $session->addFlash('error', _generate_error($model->errors));
            }
        }

        return $this->render('create', [
            'model' => $model,
            'products' => $products,
            'modelItems' => $modelItems,
            'companies' => $companies,
            'oldData' => null,
            'existingCards' => [], // Bo'sh array create uchun
        ]);
    }

    /**
     * Updates an existing User model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $session = Yii::$app->session;
        if (!$session->isActive) $session->open();

        $user = $this->findModel($id);
        $model = new SignupForm(['scenario' => SignupForm::SCENARIO_USER_UPDATE]);
        $model->loadUpdateInformation($user);

        // CURRENT USER O'ZINI YANGILAYOTGANINI ANIQLASH
        $isCurrentUser = ($user->id == Yii::$app->user->getId());
        $oldAuthKey = $user->auth_key; // Eski auth key'ni saqlash

        // DEBUG - User ID va kartalarni tekshirish

        // Mavjud kartalarni olish - DEBUG bilan
        $existingCards = [];
        try {
            // 1. UserCard modelni tekshirish
            if (!class_exists('backend\modules\user\models\UserCard')) {
                throw new Exception('UserCard class not found');
            }

            // 2. Database'dan olish
            $userCards = UserCard::find()->where(['user_id' => $id])->all();

            // 4. Kartalarni array'ga o'girish
            foreach ($userCards as $card) {
                $cardData = [
                    'number' => $card->card_number,
                    'name' => $card->card_name ?: 'Номсиз карта',
                ];
                $existingCards[] = $cardData;
            }
        } catch (Exception $e) {
            $existingCards = [];
        }


        if ($model->load(Yii::$app->request->post())) {
            // POST logic...
            // Kartalar ma'lumotini modelga yuklash
            Yii::warning(Yii::$app->request->post());
            $model->cards = Yii::$app->request->post('cards', []);

            if ($model->updateUserInformation($user)) {
                //LOGOUT MUAMMOSINI HAL QILISH
                if ($isCurrentUser && $user->auth_key !== $oldAuthKey) {
                    // Agar current user'ning auth key'i o'zgargan bo'lsa, session'ni qayta tiklash
                    Yii::$app->user->login($user, 3600 * 24 * 30); // 30 kun
                    Yii::info("Auth key changed for current user, session refreshed", 'auth-debug');
                }
                return $this->redirect(['view', 'id' => $user->id], 301);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'existingCards' => $existingCards, // Muhim!
        ]);
    }

    public function actionUpdateProducts($id)
    {
        $user = $this->findModel($id);

        $userProducts = \yii\helpers\ArrayHelper::index($user->userProducts, 'id');
        $existingIds = array_keys($userProducts);

        Yii::$app->session->set('userProductIds_' . $user->id, $existingIds);

        $modelsForView = empty($user->userProducts) ? [new UserProduct()] : array_values($user->userProducts);

        if (Yii::$app->request->isPost) {
            $postData = Yii::$app->request->post('UserProduct', []);
            $postedIds = array_filter(ArrayHelper::getColumn($postData, 'id'));
            $originalIds = Yii::$app->session->get('userProductIds_' . $user->id, []);

            $deletedIDs = array_diff($originalIds, $postedIds);

            $modelsToSave = [];
            $keptIds = [];

            if (is_array($postData) || is_object($postData)) {
                foreach ($postData as $item) {
                    $modelId = $item['id'] ?? null;

                    if ($modelId && isset($userProducts[$modelId])) {
                        $model = $userProducts[$modelId];
                        $keptIds[] = $modelId;
                    } else {
                        $model = new UserProduct(['user_id' => $user->id]);
                    }

                    $model->load($item, '');
                    $modelsToSave[] = $model;
                }
            }

            if (!empty($deletedIDs)) {
                UserProduct::deleteAll(['id' => $deletedIDs]);
            }

            if (Model::validateMultiple($modelsToSave)) {
                $transaction = \Yii::$app->db->beginTransaction();
                try {
                    foreach ($modelsToSave as $model) {
                        if (!$model->save()) {
                            $errors = $model->getFirstErrors();
                            throw new \Exception(implode("\n", $errors));
                        }
                    }
                    $transaction->commit();

                    Yii::$app->session->remove('userProductIds_' . $user->id);
                    Yii::$app->session->addFlash('success', 'User products updated successfully!');
                    return $this->redirect(['update-products', 'id' => $user->id]);
                } catch (\Exception $e) {
                    $transaction->rollBack();
                    Yii::$app->session->addFlash('error', $e->getMessage());

                    $modelsForView = $modelsToSave;
                }
            } else {
                $modelsForView = $modelsToSave;
                $errorMessages = [];
                foreach ($modelsToSave as $i => $model) {
                    if ($model->hasErrors()) {
                        $errorMessages[] = "Item " . ($i + 1) . ": " . implode(', ', $model->getFirstErrors());
                    }
                }
                Yii::$app->session->addFlash('error', implode('<br>', $errorMessages));
            }
        }

        $products = InsuranceProduct::find()->where(['status' => InsuranceProduct::STATUS_ACTIVE])->all();
        $companies = Company::find()->where(['status' => Company::STATUS_ACTIVE])->all();
        $regions = HandbookFondRegion::getTerritoryList();

        return $this->render('update-products', [
            'user' => $user,
            'modelsUserProduct' => $modelsForView,
            'products' => \yii\helpers\ArrayHelper::map($products, 'id', 'subtitle'),
            'companies' => \yii\helpers\ArrayHelper::map($companies, 'id', 'name'),
            'regions' => $regions,
        ]);
    }
    /**
     * Ko'p karta saqlash - oddiy va ishonchli
     */
    private function saveUserCards($userId, $cardsData)
    {
        try {
            if (empty($cardsData)) {
                return true; // Bo'sh data ham OK
            }

            foreach ($cardsData as $cardData) {
                $cardNumber = $cardData['number'] ?? '';
                $cardName = $cardData['name'] ?? '';

                // Faqat 16 honalik raqam bo'lsa saqlash
                if (strlen($cardNumber) === 16 && ctype_digit($cardNumber)) {
                    $card = new UserCard();
                    $card->user_id = $userId;
                    $card->card_number = $cardNumber;
                    $card->card_name = $cardName;

                    if (!$card->save()) {
                        // Log error lekin davom et
                        Yii::error('Card save error: ' . json_encode($card->errors));
                    }
                }
            }

            return true;
        } catch (Exception $e) {
            Yii::error('Exception saving cards: ' . $e->getMessage());
            return true; // Karta saqlamaslik user yaratishga to'sqinlik qilmasin
        }
    }

    /**
     * Deletes an existing User model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        // ⭐ AGENT TAQIQLASH
        if (
            Yii::$app->user->can('agent') &&
            !Yii::$app->user->can('accessAdmin') &&
            !Yii::$app->user->can('accessCurator')
        ) {

            throw new \yii\web\ForbiddenHttpException(
                'Agent uchun user o\'chirish taqiqlangan!'
            );
        }

        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }


    public function actionGetHandbookDistrict(): array
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $out = [];

        if ($post = Yii::$app->request->post()) {
            // Owner region uchun (eski kod)
            if (!empty($post['depdrop_all_params']['policyosgo-owner_region'])) {
                if (($_id = (int)$post['depdrop_all_params']['policyosgo-owner_region']) > 0) {
                    if (!empty($out = HandbookFondRegion::_getItemsListByInsParam($_id, false))) {
                        return ['output' => $out, 'selected' => ''];
                    }
                }
            }

            // App region uchun (eski kod)
            if (!empty($post['depdrop_all_params']['policyosgo-app_region'])) {
                if (($_id = (int)$post['depdrop_all_params']['policyosgo-app_region']) > 0) {
                    if (!empty($out = HandbookFondRegion::_getItemsListByInsParam($_id, false))) {
                        return ['output' => $out, 'selected' => ''];
                    }
                }
            }

            // User region uchun (yangi qo'shamiz)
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

    /**
     * Finds the User model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return User the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        $userID = Yii::$app->user->id;
        if (Yii::$app->user->can('accessAdmin') && ($model = User::findOne($id)) !== null) {
            return $model;
        } elseif (Yii::$app->user->can('agent') && ($model = User::findOne(['id' => $id, 'user_id' => $userID])) !== null) {
            return $model;
        } elseif (($model = User::findOne($id)) !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('model', 'The requested page does not exist.'));
    }
}
