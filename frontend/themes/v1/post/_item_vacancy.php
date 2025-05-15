<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model \backend\models\post\Posts */

?>

<div class="card-general d-block rounded-3 box-shadow-primary overflow-hidden h-100">
    <a href="<?= Url::to(['/post/view', 'slug' => $model->slug])?>" class="splide__slide section-latest-news__col m-0 w-100" data-aos="fade-up" data-aos-anchor-placement="top-bottom" data-aos-delay="300" data-pjax="0">
        <img class="card-custom--img" src="<?= $model->image; ?>" alt="<?= $model->title; ?>">
        <div class="bg-white shadow-sm px-3 py-3">
            <div class="card-custom--info">
                <div class="card-info--data"><?= Yii::$app->formatter->asDate($model->created_at)?></div>
            </div>
            <h2 class="section-latest-news__box-title"><?= mb_substr($model->title,0,40)?><?= mb_strlen($model->title)>40 ? '...' : ''?></h2>
            <p class="section-latest-news__paragraf">
                <?php $summary = Html::encode($model->summary);?>
                <?= mb_substr($summary,0, 65); ?>...
            </p>
        </div>
    </a>
</div>