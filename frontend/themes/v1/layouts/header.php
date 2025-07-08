<?php


use backend\models\post\Posts;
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

$currentDate = date('Y-m-d');

$latestPost = Posts::find()
    ->joinWith('postCategory') 
    ->where(['post_categories.key' => 'elon'])
    ->andWhere(['posts.status' => 1])
    ->andWhere(['<=', 'posts.published_date', $currentDate])
    ->andWhere([
        'OR',
        ['IS', 'posts.end_date', null],
        ['>', 'posts.end_date', $currentDate]
    ])
    ->orderBy(['posts.id' => SORT_DESC])
    ->one();

$marqueeText = $latestPost ? $latestPost->title : '';
?>
<style>
    .lang-switcher {
        gap: 5px;
    }
</style>
<div class="modal fade" id="confirmLogoutModal" tabindex="-1" aria-labelledby="confirmLogoutModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 pb-2">
                <div class="d-flex align-items-center">
                    <div class="modal-icon me-3">
                        <i class="bx bx-log-out fs-2 text-danger"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0" id="confirmLogoutModalLabel">
                            <?= Yii::t('frontend', 'Chiqishni tasdiqlash ') ?>
                        </h5>
                        <small class="text-muted"><?= Yii::t('frontend', 'Tizimdan chiqish jarayoni') ?></small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="alert alert-warning border-0 d-flex align-items-center" role="alert">
                    <i class="bx bx-info-circle fs-4 me-3"></i>
                    <div>
                        <div class="fw-medium mb-1"><?= Yii::t('frontend', 'Diqqat!') ?></div>
                        <div><?= Yii::t('frontend', 'Haqiqatan ham tizimdan chiqishni xohlaysizmi?') ?></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 px-4 pb-4">
                <button type="button" class="btn btn-light me-2" data-bs-dismiss="modal">
                    <i class="bx bx-x me-2"></i>
                    <?= Yii::t('frontend', 'Bekor qilish') ?>
                </button>
                <?= Html::a(
                    '<i class="bx bx-check me-2"></i>' . Yii::t('frontend', 'Ha, chiqish'),
                    ['/site/logout'],
                    [
                        'data-method' => 'POST',
                        'class' => 'btn btn-danger'
                    ]
                ) ?>
            </div>
        </div>
    </div>
</div>
<?php if (!empty($marqueeText) && isAgentModule()): ?>
    <li class="marquee-container" style="flex-grow: 1; display: flex; align-items: center; margin: 0 15px;">
        <marquee style="color: var(--primary-red); font-weight: bold;"><?= Html::encode($marqueeText) ?></marquee>
    </li>
<?php endif; ?>
<nav class="navbar navbar-expand-lg" id="myHeader">
    <div class=" justify-content-between <?=  (isAgentModule()) ? ' container-fluid' : ' container-lg container-fluid' ?>">
        <div class="logo mb-md-4 mb-sm-0 mb-0">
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
        <a href="https://t.me/+Bb1AbILVmmM0Yzgy" target="_blank">
            <button class="header-navbar-button fw-medium me-4" data-bs-toggle="modal"
                    data-bs-target="#SendmessageModal" data-bs-whatever="@fat">
                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/teligram-logo.svg" class="me-2" alt="">
                <?= Yii::t('frontend', 'Biz bilan bog‘lanish') ?>
            </button>
        </a>
        <div class="nav-header-info justify-content-between d-flex align-items-center">
            <?php if (Yii::$app->user->isGuest): ?>
                <button onclick="window.location.href='<?= Url::to('/customer/login') ?>'" class="header-exit-button bg-transparent fw-medium me-sm-4 me-1 d-flex align-items-center justify-content-center gap-1">
                    <i class="bx bx-user d-lg-none d-block"></i>
                    <span class="d-lg-block d-md-block d-sm-block d-none">
                        <?= Yii::t('frontend', 'Kirish') ?>
                    </span>
                </button>
            <?php else: ?>
                <a href="<?= Url::to(['/agent/dashboard']) ?>"
                   class="header-exit-button bg-transparent fw-medium me-sm-4 me-2 d-flex align-items-center justify-content-center"
                   style=""
                   rel="noopener">
                    <i class="bx bx-user fs-5 lh-1 me-1 d-sm-block"></i>
                    <span class="d-lg-block d-md-block d-sm-none d-none">
                        <?= Yii::t('frontend', "Agent"); ?>
                    </span>
                </a>

            <?php endif; ?>
            <div class="d-flex align-items-center lang-selector">
                <div class="dropdown">
                    <?= \common\widgets\LanguageSwitcherWidget::widget(['is_front' => true, 'flag' => true, 'container_tag' => 'a', 'container_class' => 'laguage dropdown-item d-flex align-items-center lang-switcher']) ?>
                </div>
            </div>
        </div>
    </div>
</nav>


