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
<!--================ MENUS MODAL | Omonjon ================-->
<div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <div class="container-sm container-fluid d-flex">
                    <button type="button" class="btn-close box-shadow-none text-black px-0" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body bg-white pt-md-5 pt-sm-3 pt-3">
                <div class="container-sm container-fluid">
                    <div class="row row-gap-3">
                        <div class="col-12">
                            <div class="d-flex flex-column align-items-center row-gap-2">
                                <h3 class="fs-5 text-black">
                                    <?= Yii::$app->name; ?>
                                </h3>
                                <?= $this->render('inc/menu-top-mobile') ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!--==================== HEADER | Omonjon ====================-->
<header class="header">
    <nav class="py-3 <?= isAgentModule() ? 'bg-white':'bg-dark' ?> " id="myHeader">
        <div class=" <?= isAgentModule() ? 'container-fluid':'container' ?> ">
            <div class="d-flex align-items-center justify-content-between">
                <?= Html::a(Html::img(Settings::getLogoValue(),
                    ['class' => 'header-nav-logo me-3', 'alt' => 'logo']),
                    [isAgentModule() ? Url::to("/agent/dashboard") : Yii::$app->homeUrl],
                    ['class' => 'd-flex align-items-center column-gap-2']) ?>
                <?= $this->render('inc/menu-top-main') ?>
                <div class="d-flex align-items-center column-gap-sm-3 column-gap-2 ms-3">
                    <div class="nav-item-top dropdown">
                        <!-- Language -->
                        <?= \common\widgets\LanguageSwitcherWidget::widget(['is_front' => true, 'flag' => true, 'container_tag' => 'a', 'container_class' => 'dropdown-item dropdown-item-language', 'anchor_class' => isAgentModule() ? 'text-black' : 'text-white ']) ?>
                        <!-- End Language -->
                    </div>
                    <?php if (Yii::$app->user->isGuest): ?>
                        <a href="<?= Url::to('/customer/login') ?>" class="btn btn-primary py-sm-2 px-sm-3 py-1 px-2">
                            <span class="d-lg-block d-none"><?= Yii::t('frontend', 'Kirish') ?></span>
                            <i class="bx bx-user d-lg-none d-block"></i>
                        </a>
                    <?php else: ?>
                        <a href="<?= Url::to(['/agent/dashboard']) ?>"
                           class="btn btn-primary py-sm-2 px-sm-3 py-1 px-2 d-flex justify-content-center align-items-center"
                           rel="noopener">
                            <i class="bx bx-user fs-5 lh-1 me-1 d-sm-block"></i>
                            <span class="d-lg-block d-md-none d-none">
                                <?php echo Yii::t('frontend', "Xush kelibsiz <b>{username}</b>",[
                                    'username' => Yii::$app->user->identity['first_name']. ' '. Yii::$app->user->identity['last_name'],
                                ]); ?>
                            </span>
                        </a>
                    <?php endif; ?>
                </div>
                <button type="button"
                        class="outline-none border-none bg-transparent d-lg-none d-flex align-items-center justify-content-center"
                        data-bs-toggle="modal" data-bs-target="#exampleModal">
                    <i class="fs-3 text-primary bx bx-menu"></i>
                </button>
            </div>
        </div>
    </nav>
</header>