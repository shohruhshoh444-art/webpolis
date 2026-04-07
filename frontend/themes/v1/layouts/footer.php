<?php

use backend\models\menu\Menus;
use backend\models\parts\HtmlParts;
use common\models\Settings;
use frontend\widgets\SocialNetworksWidget;
use frontend\widgets\SubscribeWidget;
use yii\helpers\Html;
use yii\helpers\Url;

$phone = Settings::getValueByKey(Settings::KEY_MAIN_PHONE);
$email = Settings::getValueByKey(Settings::KEY_MAIN_EMAIL);
$location = HtmlParts::getItemByKey(HtmlParts::KEY_MAIN_LOCATION);
$menu_front_header = Menus::findOne(['key' => 'front_footer', 'status' => Menus::STATUS_ACTIVE]);

?>
<!--================| FOOTER |================-->
<footer>
    <section class="footer">
        <div class="container-lg container-fluid d-flex align-items-center justify-content-center">
            <div class="footer-menu">
                <div class="row">
                    <div class="col-xl-3 col-md-4 col-sm-7 col-12 mb-sm-5 mb-3">
                        <div class="footer-logo">
                            <?= Html::a(Html::img(Settings::getLogoValue(),
                                ['class' => 'header-nav-logo me-3', 'alt' => 'logo']),
                                [isAgentModule() ? Url::to("/agent/dashboard") : Yii::$app->homeUrl],
                                ['class' => 'd-flex align-items-center column-gap-2']) ?>
                            <p class="fw-medium"><?= Yii::t('frontend', 'Siz hayotingizga ishonch bilan <br> qarang, biz sizni himoya qilamiz.') ?></p>
                        </div>

                        <div class="footer-contact-info mt-3">
                            <a href="tel:<?= $phone ?>" target="_blank" class="d-block mb-2 text-decoration-none text-dark fw-medium">
                                <i class="fa fa-phone me-2" style="color: var(--primary-red);"></i> <?= $phone ?>
                            </a>
                            <a href="mailto:<?= $email ?>" target="_blank" class="d-block text-decoration-none text-dark fw-medium">
                                <i class="fa fa-envelope me-2" style="color: var(--primary-red);"></i> <?= $email ?>
                            </a>
                        </div>


                    </div>
                    <div class="col-lg-3 col-md-3 col-sm-5 col-12 mb-5">
                        <?php if ((($menuItems = $menu_front_header->getMenuItemsActive()->all()) !== null)) { ?>
                                <h4 class="mb-3 fw-medium footer-menu-link"><?=Yii::t('frontend','Tezkor havolalar')?></h4>
                            <ul class="navbar-nav d-xl-flex align-items-start gap-3 ms-auto me-auto my-md-2 my-lg-0 navbar-nav-scroll">
                                <?php foreach ($menuItems as $key_item => $item) : ?>
                                    <?php if (empty($item->menuItemsActive)): ?>
                                        <li class="">
                                            <a class=""
                                               href="<?= $item->url ?>" style="color: var(--primary-red);font-size: 18px;">
                                                <?= $item->label ?>
                                                <img style="width: 50px; height: 40px" src="<?= $item->svg ?>">
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>

                                <li>
                                    <a href="/site/prices" style="color: var(--primary-red);font-size: 18px;"><?=Yii::t('frontend','Sug\'urta narxlari')?></a>
                                </li>
                            </ul>
                        <?php } ?>
                    </div>
                    <div class="col-lg-3 col-md-5 col-12 mb-4 ">
                        <a href="https://t.me/webpolisbot" target="_blank">
                        <button class="header-navbar-button fw-medium me-4" data-bs-toggle="modal" data-bs-target="#SendmessageModal" data-bs-whatever="@fat">
                            <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/teligram-logo.svg" class="me-2" alt="">
                            <?=Yii::t('frontend','Biz bilan bog‘lanish')?>
                        </button>
                        </a><br><br>
                        <a href="<?= Url::to(['/rule/privacy'])?>" target="_blank" style="color: var(--primary-red);font-size: 18px;"><?=Yii::t('frontend','Maxfiylik siyosati')?></a> <br><br>
                        <a href="<?= Url::to(['/rule/offer'])?>" target="_blank" style="color: var(--primary-red);font-size: 18px;"><?=Yii::t('frontend','Ommaviy oferta')?></a>
                    </div>

                    <div class="col-xl-3 col-lg-4 col-12 mb-5">
                        <div class="icone-groups">
                            <div class="icons d-flex align-items-center mb-3">
                                <a href="https://www.facebook.com/share/1AWwu3Pzar/?mibextid=wwXIfr" target="_blank">
                                    <i class="fa-brands fa-facebook-f text-black  d-flex align-items-center justify-content-center me-3"></i>
                                </a>
                                <a href="https://www.instagram.com/webpolis.uz" target="_blank">
                                    <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/Social.svg" class="me-3" alt="">
                                </a>
                                <a href="https://x.com/webpolisuz" target="_blank">
                                    <i class="fa-brands fa-x-twitter text-black d-flex align-items-center justify-content-center"></i>
                                </a>
                            </div>

                            <div class="application">
                                <h4 class="mb-3 fw-medium"><?=Yii::t('frontend','Mobil ilovani yuklab oling!')?></h4>
                                <div class="application-text">
                                    <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/Google Play.svg"
                                         alt="">
                                    <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/Play Store.svg"
                                         alt="">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!--            --><?php //= $this->render('inc/menu-footer-links') ?>
            <!--            <ul class="d-flex flex-wrap justify-content-center column-gap-3 row-gap-3 mb-5">-->
            <!--                --><?php //= SocialNetworksWidget::widget(['has_image' => true]) ?>
            <!--                <li class="d-flex align-items-center">-->
            <!--                    <a href="--><?php //= Url::to(['/page/view/privacy']) ?><!--"-->
            <!--                       class="primary-hover transition fs-7 fw-bold text-white">-->
            <?php //= Yii::t('footer', 'Политика конфиденциальности') ?><!--</a>-->
            <!--                </li>-->
            <!--                <li class="d-flex align-items-center ms-md-3 ms-0">-->
            <!--                    <a href="--><?php //= Url::to(['/page/view/terms_of_service']) ?><!--"-->
            <!--                       class="primary-hover transition fs-7 fw-bold text-white">-->
            <?php //= Yii::t('footer', 'Условия обслуживания') ?><!--</a>-->
            <!--                </li>-->
            <!--            </ul>-->
        </div>
    </section>
    <div class="container">
        <div class="web-polis-footer mb-4 ">
            <ul class="">
                <li class="" style="">
                    &copy; <?= Html::encode(Yii::$app->name) ?> <?= date('Y') ?>
                    . <?= Yii::t('app', 'Все права защищены.') ?>
                </li>
            </ul>
            <ul class="">
                <li class="">
                    <a href="http://triger.uz/"
                       class=""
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
