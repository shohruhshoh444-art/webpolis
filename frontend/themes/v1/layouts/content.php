<?php

/* @var $this yii\web\View */

use common\models\Settings;
use common\widgets\CustomAlert;
use yii\helpers\Html;
use yii\widgets\Breadcrumbs;
use yii2mod\notify\BootstrapNotify;

/* @var $content string */
?>

<main style="min-height:50vh;">
    <?php if ((is_front())): ?>
        <?= $content ?>
        <?= \lavrentiev\widgets\toastr\NotificationFlash::widget() ?>
    <?php else: ?>
    <section class="other-inner-page px-xxl-4 px-3 <?= !empty($this->params['parent-line-class']) ?  $this->params['parent-line-class'] : '' ?> py-3"
                           style="background-color: #efefef;min-height: 100vh">
        <?php if (!is_mobile_app() && empty($this->params['only_content'])):?>
                <div class="container px-xxl-0 px-0">
                    <nav aria-label="breadcrumb">
                        <?= Breadcrumbs::widget([
                            'links' => isset($this->params['breadcrumbs']) ? $this->params['breadcrumbs'] : [],
                            'tag' => 'ol',
                            'options' => ['class' => 'breadcrumb'],
                            'itemTemplate' => "<li class='breadcrumb-item'>{link}</li>",
                            'activeItemTemplate' => "<li class='breadcrumb-item active'>{link}</li>\n",
                        ]) ?>
                    </nav>
                    <?php if (!empty($this->title)): ?>
                        <h1 class="main-title mt-3 text-center <?= !empty($this->params['customer']) ? 'd-none' : ''; ?>"><?= $this->title ?></h1>
                    <?php endif; ?>
                    <?= \lavrentiev\widgets\toastr\NotificationFlash::widget() ?>
                    <?= $content ?>
                </div>

        <?php else: ?>
            <?= Html::a(Html::img(Settings::getLogoValue(),
                ['class' => 'header-nav-logo', 'alt' => 'logo']),
                [Yii::$app->homeUrl],
                ['class' => 'd-flex align-items-center justify-content-center column-gap-2 mb-3']) ?>
            <?= \lavrentiev\widgets\toastr\NotificationFlash::widget() ?>
            <?= $content ?>
        <?php endif;?>
    </section>
    <?php endif; ?>
</main>
