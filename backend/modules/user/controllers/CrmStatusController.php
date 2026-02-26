<?php

namespace backend\modules\user\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\VerbFilter;
use common\models\crm\CrmStatus;
use yii\data\ActiveDataProvider;
use yii\web\NotFoundHttpException;

/**
 * CrmStatusController - Admin uchun CRM Status CRUD
 * URL: /user/crm-status/*
 */
class CrmStatusController extends Controller
{
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => ['delete' => ['POST']],
            ],
        ];
    }

    /**
     * Barcha CrmStatus ro'yxati
     */
    public function actionIndex()
    {
        $dataProvider = new ActiveDataProvider([
            'query' => CrmStatus::find(),
            'sort'  => ['defaultOrder' => ['id' => SORT_DESC]],
        ]);

        return $this->render('index', ['dataProvider' => $dataProvider]);
    }

    /**
     * Yangi CrmStatus yaratish
     */
    public function actionCreate()
    {
        $model = new CrmStatus();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->addFlash('success', 'Status yaratildi!');
            return $this->redirect(['index']);
        }

        return $this->render('create', ['model' => $model]);
    }

    /**
     * CrmStatus tahrirlash
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->addFlash('success', 'Status yangilandi!');
            return $this->redirect(['index']);
        }

        return $this->render('update', ['model' => $model]);
    }

    /**
     * CrmStatus o'chirish
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();
        Yii::$app->session->addFlash('success', 'Status o\'chirildi!');
        return $this->redirect(['index']);
    }

    protected function findModel($id): CrmStatus
    {
        if (($model = CrmStatus::findOne($id)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException('Status topilmadi.');
    }
}
