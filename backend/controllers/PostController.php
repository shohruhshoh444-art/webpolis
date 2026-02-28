<?php

namespace backend\controllers;

use backend\models\post\ContestWinnerSearch;
use backend\models\post\PostRegions;
use common\actions\AgentListAction;
use common\actions\UserListAction;
use common\components\UserUpdate;
use console\jobs\DataImportMasterJob;
use Yii;
use yii\data\ActiveDataProvider;
use yii\db\Exception;
use yii\db\StaleObjectException;
use yii\imagine\Image;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\NotFoundHttpException;
use backend\models\post\Posts;
use backend\models\post\PostsSearch;
use backend\models\post\ProductToPost;
use backend\models\post\PostCategories;
use backend\models\post\PostCategoriesSearch;
use yii\web\Response;
use yii\web\UploadedFile;
use backend\models\post\ContestWinner;
use common\models\MessageTemplate;
use common\models\MessageTemplatePayload;
use common\models\Notification;
use common\models\User;
use Faker\Container\NotInContainerException;

/**
 * PostController implements the CRUD actions for PostCategories model.
 */
class PostController extends Controller
{
    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                    'save-winners' => ['POST'],
                ],
            ],
        ];
    }
    // ========== POST CATEGORIES ACTIONS ==========

    public function actions(): array
    {
        return [
            'users-list' => UserListAction::class,
            'agents-list' => AgentListAction::class,
        ];
    }

    /**
     * Lists all PostCategories models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new PostCategoriesSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }
    //    /**
    //     * Lists all PostCategories models.
    //     * @return mixed
    //     */
    //    public function actionIndex()
    //    {
    //        $searchModel = new PostCategoriesSearch();
    //        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    //        $model = new PostCategories();
    //
    //        return $this->render('index', [
    //            'searchModel' => $searchModel,
    //            'dataProvider' => $dataProvider,
    //            'model' => $model,
    //        ]);
    //    }

    /**
     * Displays a single PostCategories model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        $searchModel = new PostsSearch(['category_id' => $id]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        // Konkurs kategoriyasini olish
        $konkursCategory = \backend\models\post\PostCategories::findOne(['key' => 'konkurs']);
        // Konkurs kategoriyasiga filter qo'shish
        if (!isset($queryParams['PostSearch']['category_id'])) {
            $queryParams['PostSearch']['category_id'] = $konkursCategory->id;
        }

        // ✅ Winner model - har doim yaratish (view.php da ishlatiladi)
        $winnerModel = new ContestWinner();

        return $this->render('view', [
            'model' => $this->findModel($id),
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'winnerModel' => $winnerModel, // ✅ QO'SHILDI
        ]);
    }

    /**
     * Creates a new PostCategories model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     * @throws Exception
     */
    public function actionCreate()
    {
        $model = new PostCategories();

        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            } else {
                Yii::$app->session->addFlash('error', _generate_error($model->errors));
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing PostCategories model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws Exception
     * @throws NotFoundHttpException
     */
    public function actionUpdate(int $id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            } else {
                Yii::$app->session->addFlash('error', _generate_error($model->errors));
            }
        }
        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing PostCategories model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     */
    public function actionDelete(int $id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the PostCategories model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return PostCategories the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel(int $id): PostCategories
    {
        if (($model = PostCategories::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }



    // ========== POSTS ACTIONS ==========

    /**
     * Video posts
     */
    public function actionVideo()
    {
        $posts = Posts::find()
            ->where(['status' => 1])
            ->andWhere(['!=', 'video_url', ''])
            ->andWhere(['is not', 'video_url', null])
            ->all();

        return $this->render('video', [
            'posts' => $posts
        ]);
    }

    /**
     * Displays a single Posts model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException
     */
    public function actionViewItem($id)
    {
        $model = $this->findModelItem($id);

        $searchModel = new ContestWinnerSearch(['post_id' => $id]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('item/view', [
            'model' => $model,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Creates a new Posts model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @param integer $category_id
     * @return mixed
     */
    public function actionCreateItem($category_id)
    {
        $modelCategory = $this->findModel($category_id);
        $key_type = PostCategories::getKeyTypeArray($modelCategory->key);
        $model = new Posts(['category_id' => $category_id, 'category_key' => $key_type]);

        if ($model->load(Yii::$app->request->post())) {
            if (!empty($model->published_date)) {
                $model->published_date = date('Y-m-d', strtotime($model->published_date));
            }
            if ($model->save()) {

                if ($modelCategory->key == PostCategories::KEY_DATA_VEHICLE || $modelCategory->key == PostCategories::KEY_DATA_PERSON) {

                    $model->updateAttributes(['import_status' => Posts::STATUS_ACTIVE]);

                    Yii::$app->session->addFlash('success', "Yuklash jarayoni boshlandi");

                    $filePath = Yii::getAlias('@rootDir') . $model->file;
                    if (!is_file($filePath)) {
                        throw new BadRequestHttpException("File not found: $filePath");
                    }

                    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                    if (!in_array($ext, ['csv'])) {
                        throw new BadRequestHttpException("Unsupported extension: $ext");
                    }

                    $priority = ($modelCategory->key == PostCategories::KEY_DATA_VEHICLE) ? 10000 : 15000;
                    Yii::$app->queue->priority($priority)->push(new DataImportMasterJob([
                        'filePath' => $model->file,
                        'postId' => $model->id,
                        'type' => ($modelCategory->key == PostCategories::KEY_DATA_VEHICLE) ? 'vehicle' : 'person'
                    ]));
                    sleep(5);

                }

                if ($modelCategory->key == PostCategories::KEY_UPDATE_USER) {

                    $model->updateAttributes(['import_status' => Posts::STATUS_ACTIVE]);

                    $filePath = Yii::getAlias('@rootDir') . $model->file;
                    if (!is_file($filePath)) {
                        throw new BadRequestHttpException("File not found: $filePath");
                    }
                    UserUpdate::updateUser($model->file);
                }

                if (!empty($model->regions) && is_array($model->regions)) {
                    foreach ($model->regions as $regionId) {
                        $postRegion = new PostRegions();
                        $postRegion->post_id = $model->id;
                        $postRegion->regions = $regionId;
                        $postRegion->save(false);
                    }
                }
                return $this->redirect(['view-item', 'id' => $model->id]);
            } else {
                Yii::$app->session->addFlash('error', _generate_error($model->errors));
            }
        }
        return $this->render('item/create', [
            'model' => $model,
            'modelCategory' => $modelCategory,
        ]);
    }

    /**
     * Updates an existing Posts model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     */
    public function actionUpdateItem($id)
    {
        $model = $this->findModelItem($id);
        $modelCategory = $this->findModel($model->category_id);
        $key_type = PostCategories::getKeyTypeArray($modelCategory->key);
        $model->category_key = $key_type;

        $model->regions = PostRegions::find()->select('regions')->where(['post_id' => $model->id])->column();
        if ($model->load(Yii::$app->request->post())) {
            if (!empty($model->published_date)) {
                $model->published_date = date('Y-m-d', strtotime($model->published_date));
            }
            if ($model->save()) {
                PostRegions::deleteAll(['post_id' => $model->id]);
                if (!empty($model->regions) && is_array($model->regions)) {
                    foreach ($model->regions as $regionId) {
                        $postRegion = new PostRegions();
                        $postRegion->post_id = $model->id;
                        $postRegion->regions = $regionId;
                        $postRegion->save(false);
                    }
                }
                return $this->redirect(['view-item', 'id' => $model->id]);
            } else {
                Yii::$app->session->addFlash('error', _generate_error($model->errors));
            }
        }
        return $this->render('item/update', [
            'model' => $model,
            'modelCategory' => $modelCategory,
        ]);
    }

    public function actionCreateWinner($id)
    {
        $modelPost = $this->findModelItem($id);
        $model = new ContestWinner(['post_id' => $modelPost->id, 'status' => ContestWinner::STATUS_ACTIVE]);

        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {

                $target_user = User::findOne($model->user_id);
                $rank = $model->weight;
                $prize = $model->prize_text;

                $notification = new Notification();

                $payload = MessageTemplate::createPayloadInstance();
                $payload->load([
                    'MessageTemplatePayload' => [
                        'first_name' => $target_user->first_name,
                        'last_name' => $target_user->last_name,
                        'middle_name' => $target_user->middle_name,
                        'full_name' => $target_user->getFullName(),
                        'rank' => $rank,
                        'prize' => $prize
                    ]
                ]);

                $notification->loadFromTemplate($payload);
                $notification->to_user_id = $target_user->id;
                $notification->from_user_id = Yii::$app->user->id;
                $notification->revision_model_id = $model->id;

                if (!$notification->save()) {
                    Yii::warning("Notification did not get saved. Error was: $notification->errors");
                }

                Yii::$app->session->addFlash('success', Yii::t('views', "G'olib belgilandi"));
                return $this->redirect(['view-item', 'id' => $modelPost->id]);
            } else {
                Yii::$app->session->addFlash('error', _generate_error($model->errors));
            }
        }
        return $this->render('item/create-winner', [
            'model' => $model,
            'modelPost' => $modelPost,
        ]);
    }

    public function actionUpdateWinner($id)
    {
        $model = $this->findModelItemWinner($id);
        $modelPost = $this->findModelItem($model->post_id);

        if ($model->load(Yii::$app->request->post())) {
            if ($model->save()) {
                Yii::$app->session->addFlash('success', Yii::t('views', "G'olib yangilandi"));
                return $this->redirect(['view-item', 'id' => $modelPost->id]);
            } else {
                Yii::$app->session->addFlash('error', _generate_error($model->errors));
            }
        }
        return $this->render('item/update-winner', [
            'model' => $model,
            'modelPost' => $modelPost,
        ]);
    }

    public function actionDeleteWinner($id)
    {
        $model = $this->findModelItemWinner($id);
        $parent_id = $model->post_id;
        $model->delete();

        return $this->redirect(['view-item', 'id' => $parent_id]);
    }

    /**
     * Deletes an existing Posts model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     */
    public function actionDeleteItem($id)
    {
        $model = $this->findModelItem($id);
        $categoryId = $model->category_id;
        $model->delete();

        return $this->redirect(['view', 'id' => $categoryId]);
    }

    /**
     * Delete or Update an existing Posts model.
     * The browser will be redirected to the 'index' page.
     * @param integer $category_id
     * @return mixed
     */
    public function actionApplyItems($category_id)
    {
        if ($post = Yii::$app->request->post()) {
            if (isset($post['selection'])) {

                $condition = [
                    'id' => array_map(function ($value) {
                        return (int) $value;
                    }, $post['selection'])
                ];

                switch ($post['action']) {
                    case 'deactivate':
                        Posts::updateAll(['status' => Posts::STATUS_INACTIVE], $condition);
                        Yii::$app->session->setFlash('warning', Yii::t('yii', 'Selected items <b>DEACTIVATED</b>.'));
                        break;
                    case 'activate':
                        Posts::updateAll(['status' => Posts::STATUS_ACTIVE], $condition);
                        Yii::$app->session->setFlash('success', Yii::t('yii', 'Selected items <b>ACTIVATED</b>.'));
                        break;
                    case 'delete':
                        Posts::deleteAll($condition);
                        Yii::$app->session->setFlash('error', Yii::t('yii', 'Selected items <b>DELETED</b>.'));
                        break;
                }
            }
        }

        return $this->redirect(['view', 'id' => $category_id]);
    }

    /**
     * Finds the Posts model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Posts the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModelItem($id)
    {
        if (($model = Posts::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    protected function findModelItemWinner($id)
    {
        if (($model = ContestWinner::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested winner does not exist.');
        }
    }

    /**
     * ProductToPost
     * @param $id
     * @return \yii\web\Response
     */
    public function actionProductToPost($id)
    {
        if ($post = Yii::$app->request->post()) {
            if (isset($post['selection'])) {
                $productIds = array_map(function ($value) {
                    return (int) $value;
                }, $post['selection']);

                if (!empty($productIds)) {
                    ProductToPost::deleteAll(['post_id' => $id, 'product_id' => $productIds]);
                    foreach ($productIds as $productId) {
                        $relation = new ProductToPost([
                            'product_id' => $productId,
                            'post_id' => $id
                        ]);
                        $relation->save();
                    }
                }
            }
        }

        return $this->redirect(['view-item', 'id' => $id]);
    }


    // ========== UPLOAD ACTIONS ==========

    /**
     * Upload Post Image.
     * @return object
     */
    public function actionUploadImage()
    {
        $data = [];

        if ($file_image = UploadedFile::getInstancesByName('_image')) {
            foreach ($file_image as $file) {
                $folder = '/post/images/';
                $directory = Yii::getAlias('@uploadsPath' . $folder);
                if (!is_dir($directory)) {
                    \yii\helpers\FileHelper::createDirectory($directory);
                }
                $ext = pathinfo($file->name, PATHINFO_EXTENSION);
                $name = pathinfo($file->name, PATHINFO_FILENAME);
                $generateName = Yii::$app->security->generateRandomString() . ".{$ext}";
                $path = Yii::getAlias('@uploadsPath') . $folder . $generateName;

                if ($file->saveAs($path)) {
                    $path = Yii::getAlias('@uploadsUrl') . $folder . $generateName;
                    $data = [
                        'generate_name' => $generateName,
                        'name' => $name,
                        'path' => $path,
                    ];
                }
            }
        }

        return json_encode($data);
    }

    /**
     * Delete Post Image.
     * @return object
     */
    public function actionDeleteImage()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        return ($post = Yii::$app->request->post()) ? $post['key'] : null;
    }


    // ========== AJAX ACTIONS ==========

    /**
     * PostgreSQL uchun optimallashtirilgan Konkurs search
     * ✅ Faqat g'olibsiz konkurslarni qaytaradi
     */
    public function actionSearchContests()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $search = trim(Yii::$app->request->get('search', ''));

        try {
            $contestCategory = \backend\models\post\PostCategories::findOne(['key' => 'konkurs']);
            if (!$contestCategory) {
                return ['results' => []];
            }

            // ✅ Faqat g'olibsiz konkurslarni qidirish
            $query = \backend\models\post\Posts::find()
                ->leftJoin('contest_winners cw', 'cw.post_id = posts.id')
                ->where(['posts.category_id' => $contestCategory->id])
                ->andWhere(['posts.status' => \backend\models\post\Posts::STATUS_ACTIVE])
                ->andWhere(['cw.id' => null]) // ✅ G'olibi yo'q konkurslar
                ->groupBy('posts.id'); // Duplicate'larni oldini olish

            if (!empty($search)) {
                $searchWords = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY);

                if (!empty($searchWords)) {
                    $conditions = ['OR'];

                    // 1. To'liq search term (eng yuqori priority)
                    $conditions[] = ['ILIKE', 'posts.title', '%' . $search . '%', false];

                    // 2. Har bir word uchun qidirish
                    foreach ($searchWords as $word) {
                        $word = trim($word);
                        if (strlen($word) >= 2) { // 2 harfdan kam bo'lsa ignore
                            $conditions[] = ['ILIKE', 'posts.title', '%' . $word . '%', false];
                            $conditions[] = ['ILIKE', 'posts.summary', '%' . $word . '%', false];
                        }
                    }

                    $query->andWhere($conditions);
                }
            }

            $contests = $query
                ->limit(10)
                ->orderBy(['posts.id' => SORT_DESC])
                ->all();

            $results = [];
            foreach ($contests as $contest) {
                $results[] = [
                    'id' => $contest->id,
                    'text' => $contest->title . ' (G\'olibsiz)'
                ];
            }

            return ['results' => $results];
        } catch (Exception $e) {
            Yii::error("Search contests error: " . $e->getMessage(), 'contest-search');
            return ['results' => []];
        }
    }

    /**
     * PostgreSQL uchun optimallashtirilgan Agent search
     */
    public function actionSearchAgents()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $search = trim(Yii::$app->request->get('search', ''));

        try {
            $agentIds = (new \yii\db\Query())
                ->select('user_id')
                ->from('auth_assignment')
                ->where(['item_name' => 'agent'])
                ->column();

            if (empty($agentIds)) {
                return ['results' => []];
            }

            $query = \common\models\User::find()
                ->where(['status' => \common\models\User::STATUS_ACTIVE])
                ->andWhere(['IN', 'id', $agentIds]);

            if (!empty($search)) {
                // PostgreSQL textsearch ga o'xshash, lekin oddiy
                $searchWords = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY);

                if (!empty($searchWords)) {
                    $conditions = ['OR'];

                    // 1. To'liq ism qidiruvi (eng yuqori priority)
                    $fullName = "CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, ''))";
                    $conditions[] = ['ILIKE', $fullName, '%' . $search . '%', false];

                    // 2. Har bir word uchun qidirish
                    foreach ($searchWords as $word) {
                        $word = trim($word);
                        if (strlen($word) >= 2) { // 2 harfdan kam bo'lsa ignore
                            $conditions[] = ['ILIKE', 'first_name', '%' . $word . '%', false];
                            $conditions[] = ['ILIKE', 'last_name', '%' . $word . '%', false];
                            $conditions[] = ['ILIKE', 'username', '%' . $word . '%', false];
                        }
                    }

                    $query->andWhere($conditions);
                }
            }

            $users = $query
                ->limit(10)
                ->orderBy([
                    'first_name' => SORT_ASC,
                    'last_name' => SORT_ASC
                ])
                ->all();

            $results = [];
            foreach ($users as $user) {
                $fullName = trim($user->first_name . ' ' . $user->last_name);
                $displayName = !empty($fullName) ? $fullName : $user->username;

                $results[] = [
                    'id' => $user->id,
                    'text' => $displayName
                ];
            }
            // ✅ DEBUG: Faol userlarni tekshirish
            $activeUsers = \common\models\User::find()
                ->where(['status' => \common\models\User::STATUS_ACTIVE])
                ->andWhere(['IN', 'id', $agentIds])
                ->count();
            return [
                'debug' => [
                    'agent_ids_count' => count($agentIds),
                    'agent_ids' => array_slice($agentIds, 0, 5), // Birinchi 5ta
                    'active_users_count' => $activeUsers,
                    'status_active_constant' => \common\models\User::STATUS_ACTIVE
                ],
                'results' => $results
            ];
        } catch (Exception $e) {
            Yii::error("Search agents error: " . $e->getMessage(), 'agent-search');
            return ['results' => []];
        }
    }

    /**
     * Ajax - Konkurs agentlarini reyting bo'yicha olish
     */
    public function actionContestAgentsList($id, $q = null)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $out = ['results' => []];

        try {
            $post = \backend\models\post\Posts::findOne($id);
            if (!$post || $post->category->key !== 'konkurs') {
                return $out;
            }

            $startDate = $post->published_date ? strtotime($post->published_date . ' 00:00:00') : 0;
            $endDate = $post->end_date ? strtotime($post->end_date . ' 23:59:59') : time();

            $query = (new \yii\db\Query())
                ->select(['user_id', 'total_revenue' => 'SUM(total_amount)'])
                ->from('policy_order')
                ->where(['payment_status' => 2])
                ->andWhere(['>=', 'created_at', $startDate])
                ->andWhere(['<=', 'created_at', $endDate])
                ->groupBy('user_id')
                ->orderBy(['total_revenue' => SORT_DESC])
                ->limit(3);

            $topAgents = $query->all();
            $rank = 1;
            foreach ($topAgents as $agentData) {
                $user = \common\models\User::findOne($agentData['user_id']);
                if ($user) {
                    $fullName = trim($user->first_name . ' ' . $user->last_name);
                    $displayName = !empty($fullName) ? $fullName : $user->username;
                    $revenue = number_format($agentData['total_revenue'], 0, '', ' ');
                    $out['results'][] = ['id' => $user->id, 'text' => $rank . ' - ' . $displayName . ' (' . $revenue . ' UZS)', 'rank' => $rank];
                    $rank++;
                }
            }
        } catch (\Exception $e) {
            Yii::error("Contest agents list error: " . $e->getMessage(), 'contest');
        }
        return $out;
    }

    /**
     * Auto Assign Winners based on revenue
     */
    public function actionAutoAssignWinners($id)
    {
        if (!Yii::$app->request->isPost) {
            return $this->redirect(['view-item', 'id' => $id]);
        }

        try {
            $post = \backend\models\post\Posts::findOne($id);
            if (!$post || $post->category->key !== 'konkurs') {
                Yii::$app->session->addFlash('error', Yii::t('views', 'Konkurs topilmadi yoki bu post konkurs emas.'));
                return $this->redirect(['index']);
            }

            $startDate = $post->published_date ? strtotime($post->published_date . ' 00:00:00') : 0;
            $endDate = $post->end_date ? strtotime($post->end_date . ' 23:59:59') : time();

            $eligibleAgents = (new \yii\db\Query())
                ->select(['user_id', 'total_revenue' => 'SUM(total_amount)'])
                ->from('policy_order')
                ->where(['payment_status' => 2])
                ->andWhere(['>=', 'created_at', $startDate])
                ->andWhere(['<=', 'created_at', $endDate])
                ->groupBy('user_id')
                ->having('SUM(total_amount) > 0')
                ->orderBy(['total_revenue' => SORT_DESC])
                ->limit(100)
                ->all();

            if (empty($eligibleAgents)) {
                Yii::$app->session->addFlash('warning', Yii::t('views', 'Ushbu konkurs davrida birorta ham agent sotuvni amalga oshirmagan.'));
                return $this->redirect(['view-item', 'id' => $post->id]);
            }

            $userIds = array_column($eligibleAgents, 'user_id');
            $users = User::find()
                ->where(['id' => $userIds])
                ->indexBy('id')
                ->all();

            $existingWinnerIds = ContestWinner::find()
                ->select('user_id')
                ->where(['post_id' => $post->id])
                ->andWhere(['user_id' => $userIds])
                ->column();

            $existingWinnerIds = array_flip($existingWinnerIds);

            $template = MessageTemplate::findOne(['key' => 'contest_winner']);
            $templateText = $template ? $template->body : "Tabriklaymiz {full_name}, Siz '{prize}' yutib oldingiz o'rningiz: {rank}";
            $winnerRows = [];
            $notificationRows = [];
            $successCount = 0;
            $rank = 1;
            $now = time();
            $currentUserId = Yii::$app->user->id;

            foreach ($eligibleAgents as $agentData) {
                $userId = $agentData['user_id'];

                if (!isset($users[$userId]) || isset($existingWinnerIds[$userId])) {
                    if (isset($existingWinnerIds[$userId])) {
                        $rank++;
                    }
                    continue;
                }

                $user = $users[$userId];
                $prizeText = MessageTemplate::render($templateText, [
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'middle_name' => $user->middle_name,
                    'full_name' => $user->getFullName(),
                    'rank' => $rank,
                    'prize' => "Konkurs G'olibi Mukofoti"
                ]);

                $winnerRows[] = [
                    'post_id' => $post->id,
                    'user_id' => $userId,
                    'weight' => $rank,
                    'prize_text' => $prizeText,
                    'status' => ContestWinner::STATUS_ACTIVE,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $payload = MessageTemplate::createPayloadInstance();
                $payload->load([
                    'MessageTemplatePayload' => [
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'middle_name' => $user->middle_name,
                        'full_name' => $user->getFullName(),
                        'rank' => $rank,
                        'prize' => "Konkurs G'olibi Mukofoti"
                    ]
                ], 'MessageTemplatePayload');

                $notificationRows[] = [
                    'to_user_id' => $userId,
                    'from_user_id' => $currentUserId,
                    'payload' => json_encode($payload->toArray()), // Adjust based on your schema
                    'created_at' => $now,
                ];

                $successCount++;
                $rank++;
            }

            // 6. Batch insert winners
            if (!empty($winnerRows)) {
                Yii::$app->db->createCommand()
                    ->batchInsert(ContestWinner::tableName(), array_keys($winnerRows[0]), $winnerRows)
                    ->execute();

                // Get inserted IDs if needed for notifications
                $firstWinnerId = Yii::$app->db->getLastInsertID();

                // 7. Batch insert notifications
                if (!empty($notificationRows) && method_exists(Notification::class, 'batchInsert')) {
                    // If Notification supports batch insert
                    Yii::$app->db->createCommand()
                        ->batchInsert(Notification::tableName(), array_keys($notificationRows[0]), $notificationRows)
                        ->execute();
                } else {
                    // Fallback: individual inserts in transaction
                    $transaction = Yii::$app->db->beginTransaction();
                    try {
                        foreach ($notificationRows as $i => $notifData) {
                            $notification = new Notification();
                            $notification->loadFromTemplate($payload); // You may need to adjust this
                            $notification->attributes = $notifData;
                            $notification->revision_model_id = $firstWinnerId + $i; // Approximate mapping
                            $notification->save();
                        }
                        $transaction->commit();
                    } catch (\Exception $e) {
                        $transaction->rollBack();
                        throw $e;
                    }
                }
            }

            Yii::$app->session->addFlash('success', Yii::t('views', "Avtomatik tarzda {count} ta g'olib belgilandi.", ['count' => $successCount]));

        } catch (\Exception $e) {
            Yii::error("Auto assign winners error: " . $e->getMessage(), 'contest');
            Yii::$app->session->addFlash('error', Yii::t('views', "Avtomatik g'olib tanlashda xatolik yuz berdi: " . $e->getMessage()));
        }

        return $this->redirect(['view-item', 'id' => $id]);
    }

    /**
     * Ajax - G'olib belgilash (JSON response)
     */
    public function actionSetWinner()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return [
                'success' => false,
                'message' => 'Faqat POST so\'rov qabul qilinadi'
            ];
        }

        try {
            $model = new \backend\models\post\ContestWinner();

            if ($model->load(Yii::$app->request->post())) {

                // Custom validation - agent va contest mavjudligini tekshirish
                if (empty($model->post_id)) {
                    return [
                        'success' => false,
                        'message' => 'Konkurs tanlanmagan'
                    ];
                }

                if (empty($model->user_id)) {
                    return [
                        'success' => false,
                        'message' => 'Agent tanlanmagan'
                    ];
                }

                // Check if already winner
                $existingWinner = \backend\models\post\ContestWinner::findOne([
                    'post_id' => $model->post_id,
                    'user_id' => $model->user_id
                ]);

                if ($existingWinner) {
                    return [
                        'success' => false,
                        'message' => 'Bu agent allaqachon ushbu konkursda g\'olib!'
                    ];
                }

                // Save
                if ($model->save()) {

                    // Get winner info for message
                    $user = \common\models\User::findOne($model->user_id);
                    $post = \backend\models\post\Posts::findOne($model->post_id);

                    $userName = $user ? $user->getContestDisplayName() : 'N/A';
                    $postTitle = $post ? $post->title : 'N/A';

                    return [
                        'success' => true,
                        'message' => $userName . ' "' . $postTitle . '" konkursida g\'olib belgilandi!',
                        'data' => [
                            'winner_id' => $model->id,
                            'user_name' => $userName,
                            'post_title' => $postTitle,
                            'prize_text' => $model->prize_text
                        ]
                    ];
                } else {
                    // Validation errors
                    $errorMessages = [];
                    foreach ($model->errors as $fieldName => $fieldErrors) {
                        foreach ($fieldErrors as $error) {
                            $errorMessages[] = $error;
                        }
                    }

                    return [
                        'success' => false,
                        'message' => 'Validation xatolik: ' . implode('; ', $errorMessages)
                    ];
                }
            } else {
                return [
                    'success' => false,
                    'message' => 'Ma\'lumotlar to\'liq emas'
                ];
            }
        } catch (\Exception $exception) {
            Yii::error('Set winner error: ' . $exception->getMessage(), 'winner');

            return [
                'success' => false,
                'message' => 'Server xatoligi: ' . $exception->getMessage()
            ];
        }
    }

    /**
     * Ajax - Konkurs agentlari sonini olish
     */
    public function actionGetContestParticipantsCount()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        try {
            // Parametr yo'q - faqat agentlar
            $participants = \common\models\User::getContestParticipants();

            return [
                'success' => true,
                'count' => count($participants),
                'type' => 'agents_only' // Fixed value
            ];
        } catch (Exception $e) {
            Yii::error("Contest participants error: " . $e->getMessage(), 'contest');

            return [
                'success' => false,
                'message' => 'Xatolik yuz berdi',
                'count' => 0
            ];
        }
    }

    /**
     * Ajax - G'oliblar ro'yxatini yuklash
     */
    public function actionGetWinnersList()
    {
        try {
            $winners = ContestWinner::find()
                ->with(['user', 'post'])
                ->orderBy(['created_at' => SORT_DESC])
                ->limit(20)
                ->all();

            return $this->renderPartial('_winners_list', [
                'winners' => $winners
            ]);
        } catch (\Exception $e) {
            return '<div class="alert alert-danger">Xatolik: ' . $e->getMessage() . '</div>';
        }
    }

    // ========== KONKURS SPECIFIC ACTIONS ==========

    //    /**
    //     * Konkurs sahifasi - Posts model'lari + Winner form
    //     * URL: /post/konkurs
    //     */
    //    public function actionKonkurs()
    //    {
    //        // Konkurs kategoriyasini olish
    //        $model = PostCategories::findOne(['key' => 'konkurs']);
    //
    //        if (!$model) {
    //            throw new NotFoundHttpException('Konkurs kategoriyasi topilmadi');
    //        }
    //
    //        // Posts search model
    //        $searchModel = new PostsSearch();
    //
    //        // Faqat konkurs postlarini olish
    //        $queryParams = Yii::$app->request->queryParams;
    //        $queryParams['PostsSearch']['category_id'] = $model->id;
    //
    //        $dataProvider = $searchModel->search($queryParams);
    //
    //        // Winner form uchun model
    //        $winnerModel = new ContestWinner();
    //
    //        return $this->render('konkurs', [
    //            'searchModel' => $searchModel,
    //            'dataProvider' => $dataProvider,
    //            'model' => $model,
    //            'winnerModel' => $winnerModel,
    //        ]);
    //    }

    /**
     * G'olibni o'chirish
     */
    public function actionRemoveWinner($winnerId)
    {
        $winner = ContestWinner::findOne($winnerId);

        if ($winner) {
            // Faqat admin o'chira oladi
            if (Yii::$app->user->can('admin') || Yii::$app->user->can('administrator')) {
                if ($winner->delete()) {
                    Yii::$app->session->setFlash('success', 'G\'olib o\'chirildi');
                } else {
                    Yii::$app->session->setFlash('error', 'O\'chirishda xatolik yuz berdi');
                }
            } else {
                Yii::$app->session->setFlash('error', 'Ruxsat berilmagan');
            }
        } else {
            Yii::$app->session->setFlash('error', 'G\'olib topilmadi');
        }

        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    /**
     * Ajax - Agent ma'lumotlarini olish (kelajakda kerak bo'lishi mumkin)
     */
    public function actionGetAgentInfo($userId)
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $user = User::findOne($userId);

        if ($user) {
            return [
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'full_name' => $user->first_name . ' ' . $user->last_name,
                ]
            ];
        }

        return ['success' => false, 'message' => 'Agent topilmadi'];
    }

    /**
     * Test action - oddiy test
     */
    public function actionTestAjax()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        return [
            'success' => true,
            'message' => 'Test action ishlayapti!',
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }

    public function actionSaveWinners()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        try {

            // ✅ DEBUG - incoming data
            $postId = Yii::$app->request->post('post_id');
            $agentIds = Yii::$app->request->post('agent_ids');
            $weight = Yii::$app->request->post('weight');
            $prizeText = Yii::$app->request->post('prize_text', '');

            // ✅ DEBUG - check post exists
            $post = Posts::findOne($postId);
            if (!$post) {
                return ['success' => false, 'message' => 'DEBUG: Post topilmadi', 'debug' => compact('postId', 'agentIds', 'prizeText')];
            }
            $model = new ContestWinner([
                'post_id' => $postId,
                'user_id' => $agentIds,
                'prize_text' => $prizeText,
                'weight' => $prizeText,
            ]);
            // ✅ DEBUG - log all data
            Yii::info("SaveWinners DEBUG: post_id={$postId}, agent_ids=" . json_encode($agentIds) . ", prize_text={$prizeText}", 'debug');

            // ✅ DEBUG - validate inputs
            if (empty($postId)) {
                return ['success' => false, 'message' => 'DEBUG: post_id bo\'sh', 'debug' => compact('postId', 'agentIds', 'prizeText')];
            }

            if (!is_array($agentIds) || empty($agentIds)) {
                return ['success' => false, 'message' => 'DEBUG: agent_ids bo\'sh yoki array emas', 'debug' => compact('postId', 'agentIds', 'prizeText')];
            }


            // ✅ DEBUG - try save with detailed error
            $success = \backend\models\post\ContestWinner::setMultipleWinners($postId, $agentIds, $prizeText);

            if ($success) {
                return [
                    'success' => true,
                    'message' => 'AGENT: Muvaffaqiyatli saqlandi!',
                    'debug' => compact('postId', 'agentIds', 'prizeText')
                ];
            } else {
                // ✅ DEBUG - detailed error from model
                return [
                    'success' => false,
                    'message' => 'AGENT: saqlanishda hatolik mavjud polyalar bosh qolishi kerak emas',
                    'debug' => compact('postId', 'agentIds', 'prizeText')
                ];
            }
        } catch (\Exception $e) {
            // ✅ DEBUG - catch any exception
            Yii::error('SaveWinners Exception: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString(), 'debug');

            return [
                'success' => false,
                'message' => 'DEBUG Exception: ' . $e->getMessage(),
                'debug' => [
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]
            ];
        }
    }

    /**
     * ✅ NEW ACTION - Remove single winner with audit trail
     * @param int $winnerId
     * @return array
     */
    public function actionRemoveWinnerAjax()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            return ['success' => false, 'message' => 'Faqat POST so\'rov qabul qilinadi'];
        }

        try {
            $winnerId = Yii::$app->request->post('winner_id');
            $reason = Yii::$app->request->post('reason', '');

            if (empty($winnerId)) {
                return ['success' => false, 'message' => 'Winner ID kiritilmagan'];
            }

            $winner = \backend\models\post\ContestWinner::findOne($winnerId);

            if (!$winner) {
                return ['success' => false, 'message' => 'G\'olib topilmadi'];
            }

            // ✅ Check permissions
            if (!Yii::$app->user->can('administrator') && !Yii::$app->user->can('admin')) {
                return ['success' => false, 'message' => 'Ruxsat berilmagan'];
            }

            $agentName = $winner->user ? $winner->user->getContestDisplayName() : 'N/A';
            $contestTitle = $winner->post ? $winner->post->title : 'N/A';

            // ✅ Delete with audit trail
            if ($winner->safeDelete($reason ?: 'Admin tomonidan g\'olib maqomi olib tashlandi')) {
                return [
                    'success' => true,
                    'message' => "{$agentName} \"{$contestTitle}\" konkursidan g\'olib maqomi olib tashlandi",
                    'audit_logged' => true,
                    'data' => [
                        'winner_id' => $winnerId,
                        'agent_name' => $agentName,
                        'contest_title' => $contestTitle,
                        'reason' => $reason
                    ]
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'G\'olibni o\'chirishda xatolik yuz berdi',
                    'audit_logged' => false
                ];
            }
        } catch (\Exception $e) {
            Yii::error('Remove winner error: ' . $e->getMessage(), 'winners-error');
            return [
                'success' => false,
                'message' => 'Server xatoligi: ' . $e->getMessage(),
                'audit_logged' => false
            ];
        }
    }

    /**
     * ✅ NEW ACTION - Get winner audit trail
     * @param int $winnerId
     * @return array
     */
    public function actionWinnerAuditTrail()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        try {
            $winnerId = Yii::$app->request->get('winner_id');
            $postId = Yii::$app->request->get('post_id');
            $userId = Yii::$app->request->get('user_id');

            if (empty($winnerId) && (empty($postId) || empty($userId))) {
                return ['success' => false, 'message' => 'Kerakli parametrlar kiritilmagan'];
            }

            $query = \backend\models\post\ContestWinnersAudit::find()
                ->with(['actionBy', 'post', 'user'])
                ->orderBy(['action_at' => SORT_ASC]);

            if (!empty($winnerId)) {
                $query->where(['winner_id' => $winnerId]);
            } else {
                $query->where(['post_id' => $postId, 'user_id' => $userId]);
            }

            $auditRecords = $query->all();

            $timeline = [];
            foreach ($auditRecords as $audit) {
                $timeline[] = [
                    'id' => $audit->id,
                    'action' => $audit->getActionName(),
                    'action_at' => date('Y-m-d H:i:s', $audit->action_at),
                    'action_by' => $audit->actionBy ? $audit->actionBy->username : 'N/A',
                    'reason' => $audit->action_reason,
                    'changes' => $audit->getChangesSummary(),
                    'ip_address' => $audit->ip_address,
                    'color_class' => $audit->getActionColorClass(),
                    'icon_class' => $audit->getActionIconClass(),
                ];
            }

            return [
                'success' => true,
                'timeline' => $timeline,
                'total_records' => count($timeline)
            ];
        } catch (\Exception $e) {
            Yii::error('Winner audit trail error: ' . $e->getMessage(), 'audit-error');
            return [
                'success' => false,
                'message' => 'Audit trail yuklanmadi: ' . $e->getMessage()
            ];
        }
    }
}
