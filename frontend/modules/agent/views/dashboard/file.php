<?php

use backend\modules\user\models\UserFiles;
use yii\helpers\Html;
use yii\data\ActiveDataProvider;

$this->title = 'Mening fayllarim';
$this->params['breadcrumbs'][] = $this->title;

$userId = Yii::$app->user->id;

$dataProvider = new ActiveDataProvider([
    'query' => UserFiles::find()->where(['user_id' => $userId]),
    'pagination' => ['pageSize' => 20],
]);

$baseDownloadUrl = Yii::getAlias('@web')  ;

?>

<h3><?= Html::encode($this->title) ?></h3>

<?php foreach ($dataProvider->getModels() as $model): ?>
    <?php
    $downloadUrl = $baseDownloadUrl . $model->file_path;
    ?>
    <div class="file-item" style="margin-bottom: 15px; padding: 10px; border: 1px solid #ccc;">
        <strong><?= Html::encode($model->file_name) ?></strong><br>
        <?= Html::a('Yuklab olish', $downloadUrl, [
            'class' => 'btn btn-success',
            'style' => 'margin-top: 5px;',
        ]) ?>
    </div>
<?php endforeach; ?>

<?= \yii\widgets\LinkPager::widget([
    'pagination' => $dataProvider->pagination,
]) ?>
