<?php


use backend\models\review\Contact;
use common\widgets\CustomAlert;
use yii\helpers\Html;
use yii\bootstrap\ActiveForm;
use yii\captcha\Captcha;
use yii\widgets\Pjax;
use kartik\typeahead\Typeahead;
use yii\helpers\Url;
use common\models\Settings;

/* @var $this yii\web\View */
/* @var $phone string */
/* @var $logo yii\web\View */
/* @var $message array */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $modelFuel \backend\models\review\Contact */
/* @var $modelEvakuator \backend\models\review\Contact */
/* @var $modelEuroprotokol \backend\models\review\Contact */
/* @var $modelEvaluation \backend\models\review\Contact */
/* @var $modelPage \backend\models\page\Pages */


$phone = Settings::getValueByKey(Settings::KEY_MAIN_PHONE);
function isAgentModule()
{
    return Yii::$app->controller->module->id == "agent";

}

function isUrl()
{
    return Url::to("/agent/dashboard");

}

?>
<style>
    .lang-switcher {
        gap: 5px;
    }
</style>
<nav class="navbar navbar-expand-lg" id="myHeader">
    <div class="container-lg container-fluid justify-content-between">
        <div class="logo mb-4 mb-sm-0">
            <?= Html::a(Html::img(Settings::getLogoValue(),
                ['class' => 'header-nav-logo me-3', 'alt' => 'logo']),
                [isAgentModule() ? Url::to("/agent/dashboard") : Yii::$app->homeUrl],
                ['class' => 'd-flex align-items-center column-gap-2']) ?>
        </div>
        <ul class="navbar-nav d-xl-flex align-items-start gap-3 ms-auto me-auto my-md-2 my-lg-0 navbar-nav-scroll">
            <li class="nav-item mx-md-3 d-flex align-items-center">
                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/kasko-logo.svg" alt="">
                <a class="colors position-relative fw-medium active ps-1" aria-current="page"
                   href=""><?= Yii::t('frontend', 'OSAGO') ?></a>
            </li>
            <li class="nav-item mx-md-3 d-flex align-items-center">
                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/osago-logo.svg" alt="">
                <a class="colors position-relative fw-medium ps-1" href=""><?= Yii::t('frontend', 'OSGOR') ?></a>
            </li>
            <li class="nav-item mx-md-3 d-flex align-items-center">
                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/sayohat-logo.svg" alt="">
                <a class="colors position-relative fw-medium ps-1" href=""><?= Yii::t('frontend', 'Sayohat') ?></a>
            </li>
        </ul>
        <!--            --><?php //= $this->render('inc/menu-top-main') ?>
        <a href="https://www.t.me/Otabek_071" target="_blank">
            <button class="header-navbar-button fw-medium me-4" data-bs-toggle="modal"
                    data-bs-target="#SendmessageModal" data-bs-whatever="@fat">
                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/teligram-logo.svg" class="me-2" alt="">
                <?= Yii::t('frontend', 'Biz bilan bog‘lanish') ?>
            </button>
        </a>
        <div class="nav-header-info justify-content-between d-flex align-items-center">
<!--            --><?php //if (Yii::$app->user->isGuest): ?>
<!--                <button class="header-exit-button bg-transparent fw-medium me-4"-->
<!--                        onclick="window.location.href='--><?php //= Url::to('/customer/login') ?>
<!--//                    --><?php ////= Yii::t('frontend', 'Kirish') ?>
<!--                    <i class="bx bx-user d-lg-none d-block"></i>-->
<!--                </button>-->
<!--            --><?php //else: ?>
<!--                <a href="--><?php //= Url::to(['/agent/dashboard']) ?><!--"-->
<!--                   class="header-exit-button bg-transparent fw-medium me-4 d-flex align-items-center justify-content-center"-->
<!--                   style="height: 40px; width: 100px; border: 1px solid #000; border-radius: 6px;"-->
<!--                   rel="noopener">-->
<!--                    <i class="bx bx-user fs-5 lh-1 me-1 d-sm-block"></i>-->
<!--                    <span class="d-lg-block d-md-none d-none">-->
<!--                        --><?php //= Yii::t('frontend', "Agent"); ?>
<!--                    </span>-->
<!--                </a>-->
<!---->
<!--            --><?php //endif; ?>
            <div class="d-flex align-items-center lang-selector">
                        <div class="dropdown">
                            <?= \common\widgets\LanguageSwitcherWidget::widget(['is_front' => true, 'flag' => true, 'container_tag' => 'a', 'container_class' => 'laguage dropdown-item d-flex align-items-center lang-switcher']) ?>
                        </div>
            </div>
        </div>
    </div>
</nav>


