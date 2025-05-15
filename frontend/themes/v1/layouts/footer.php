<?php

use backend\models\parts\HtmlParts;
use common\models\Settings;
use frontend\widgets\SocialNetworksWidget;
use frontend\widgets\SubscribeWidget;
use yii\helpers\Html;
use yii\helpers\Url;

$phone = Settings::getValueByKey(Settings::KEY_MAIN_PHONE);
$email = Settings::getValueByKey(Settings::KEY_MAIN_EMAIL);
$location = HtmlParts::getItemByKey(HtmlParts::KEY_MAIN_LOCATION);

?>
<!--================| FOOTER |================-->
<footer class="footer py-5 bg-light">
    <div class="container">
        <div class="d-flex flex-column align-items-center row-gap-4">
            <a href="#!" class="mb-4">
                <?= Html::img(Settings::getLogoValue(), ['class' => 'header-nav-logo d-none', 'alt' => 'footer-logo']) ?>
            </a>
            <?= $this->render('inc/menu-footer-links') ?>
            <ul class="d-flex flex-wrap justify-content-center column-gap-3 row-gap-3 mb-5">
                <?= SocialNetworksWidget::widget(['has_image' => true]) ?>
                <li class="d-flex align-items-center">
                    <a href="<?= Url::to(['/page/view/privacy']) ?>"
                       class="primary-hover transition fs-7 fw-bold text-white"><?= Yii::t('footer', 'Политика конфиденциальности') ?></a>
                </li>
                <li class="d-flex align-items-center ms-md-3 ms-0">
                    <a href="<?= Url::to(['/page/view/terms_of_service']) ?>"
                       class="primary-hover transition fs-7 fw-bold text-white"><?= Yii::t('footer', 'Условия обслуживания') ?></a>
                </li>
            </ul>
        </div>
    </div>
    <div class="container">
        <div class="row my-3 row-gap-2">
            <ul class="col-md-6">
                <li class="fs-8 text-light fw-normal text-center" style="max-width: 855px;width: 100%;">
                    &copy; <?= Html::encode(Yii::$app->name) ?> <?= date('Y') ?>
                    . <?= Yii::t('app', 'Все права защищены.') ?>
                </li>
            </ul>
            <ul class="col-md-6">
                <li class="d-flex justify-content-center w-100">
                    <a href="http://triger.uz/"
                       class="primary-hover transition fs-7 fw-bold text-white"
                       rel="nofollow"
                       target="_blank"><?= Yii::t('footer', 'Developed by {companyName}', ['companyName' => 'TRIGGER']) ?></a>
                </li>
            </ul>
        </div>
    </div>
</footer>
<!--================| SCROLL UP |================-->
<a href="#" class="scroll_up" id="scroll-up">
    <i class="bx bx-up-arrow-alt"></i>
</a>