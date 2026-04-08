<?php

use backend\models\post\PostCategories;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model \backend\models\page\Pages */
/* @var $licence PostCategories */
/* @var $logo string */

$this->title = $model->name;
$this->params['breadcrumbs'][] = $model->name;

$this->params['meta_type'] = 'page';
$this->params['meta_url'] = Yii::$app->request->hostInfo . '/page/' . $model->url;
$this->params['meta_image'] = $logo;
if ($model->meta_keywords)
    $this->params['meta_keywords'] = $model->meta_keywords;
if ($model->meta_description)
    $this->params['meta_description'] = $model->meta_description;

$this->params['body_class'] = 'static-page';
$this->params['container_class'] = 'about-page';

?>

<div style="max-width: 1200px; margin: 0 auto; padding: 20px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
    <div style="background: #fff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); overflow: hidden; margin-bottom: 30px;">

        <?php if (!empty($model->image)):?>
            <!-- Image Section -->
            <div style="position: relative; overflow: hidden;">
                <?= Html::img($model->image, [
                    'alt' => $model->name,
                    'style' => 'width: 100%; height: 400px; object-fit: cover; display: block; transition: transform 0.3s ease;',
                    'onmouseover' => 'this.style.transform="scale(1.05)"',
                    'onmouseout' => 'this.style.transform="scale(1)"'
                ])?>
                <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(to bottom, rgba(0,0,0,0.1), rgba(0,0,0,0.3)); pointer-events: none;"></div>
            </div>
        <?php endif;?>

        <div style="padding: 40px 30px;">
            <div style="
                line-height: 1.8;
                color: #444;
                font-size: 16px;
                text-align: justify;
                word-spacing: 0.1em;
            ">
                <?= $model->body ?>
            </div>
        </div>

        <div class="flipbook-wrapper" style="width: 100%; height: 800px;">
            <iframe
                    src="https://heyzine.com/flip-book/2f68f03287.html"
                    width="100%"
                    height="100%"
                    style="border: none;"
                    allowfullscreen="true"
                    scrolling="no">
            </iframe>
        </div>

        <?php
        $modelItems = $licence->getActivePosts()->orderBy(['weight' => SORT_ASC, 'title' => SORT_ASC])->limit(PostCategories::ACTIVE_CHILD_LIMIT)->all();
        ?>
        <?php if (!empty($modelItems)): ?>
            <section style="background-color: #F3F6FF;" class="py-lg-5 py-4">
                <div class="container" style="display: flex">
                    <div class="row align-items-stretch">
                    <?php foreach ($modelItems as $item): ?>
                        <div class="col-4 ">
                            <div class="d-flex align-items-center flex-column h-100">
                            <h2 class="fw-bold mb-3 text-center" style="font-size: 2rem; font-weight: 700;">
                                <?= $item->title; ?>
                            </h2>
                            <p class="mb-4 text-center" style="max-width: 500px;">
                                <?= $item->summary; ?>
                            </p>
                            <img class="object-fit-contain w-100"
                                 src="<?= $item->image; ?>" alt="<?= $item->title; ?>">
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </div>

</div>

<style>
    .sp-text h1, .sp-text h2, .sp-text h3, .sp-text h4, .sp-text h5, .sp-text h6 {
        color: #333 !important;
        margin-top: 1.5em !important;
        margin-bottom: 0.8em !important;
        font-weight: 600 !important;
    }

    .sp-text p {
        margin-bottom: 1.2em !important;
        text-align: justify !important;
    }

    .sp-text img {
        border-radius: 8px !important;
        box-shadow: 0 2px 12px rgba(0,0,0,0.1) !important;
        margin: 20px 0 !important;
        max-width: 100% !important;
        height: auto !important;
    }

    .sp-text a {
        color: #007bff !important;
        text-decoration: none !important;
        border-bottom: 1px solid transparent !important;
        transition: border-color 0.3s ease !important;
    }

    .sp-text a:hover {
        border-bottom-color: #007bff !important;
    }

    .sp-text blockquote {
        border-left: 4px solid #007bff !important;
        padding-left: 20px !important;
        margin: 20px 0 !important;
        font-style: italic !important;
        color: #666 !important;
        background: #f8f9fa !important;
        padding: 15px 20px !important;
        border-radius: 0 8px 8px 0 !important;
    }

    .sp-text ul, .sp-text ol {
        padding-left: 25px !important;
        margin-bottom: 1.2em !important;
    }

    .sp-text li {
        margin-bottom: 0.5em !important;
    }

    @media (max-width: 768px) {
        .sp-text {
            padding: 20px 15px !important;
        }

        .sp-text h1 {
            font-size: 2em !important;
        }
    }
</style>