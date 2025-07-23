<?php

/* @var $this yii\web\View */
/* @var $model backend\models\post\Posts */
/* @var $modelPost backend\models\post\Posts */

use backend\modules\admin\components\Helper;

$this->title = Yii::t('views', "{konkurs_name} uchun G'olibni yangilash", ['konkurs_name' => $modelPost->title]);

$this->params['breadcrumbs'][] = ['label' => $modelPost->category->name, 'url' => ['view', 'id' => $modelPost->category_id]];
if (Helper::checkRoute('view-item')) {
    $this->params['breadcrumbs'][] = ['label' => $modelPost->title, 'url' => ['view-item', 'id' => $modelPost->id]];
}
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="posts-create box box-success">

    <?= $this->render('_form_winner', [
        'model' => $model,
        'modelPost' => $modelPost,
    ]) ?>

</div>
