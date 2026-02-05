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
use common\models\User;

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

<header>
    <nav class="navbar navbar-expand-lg" id="myHeader">
        <div id="ghost" style="display: none;">
            <svg id="ghostImage" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px"
                y="0px" width="48px" height="48px" viewBox="0 0 48 48">
                <g transform="translate(0, 0)">
                    <path fill="#A67C52"
                        d="M46.79053,19.38721c-0.33887-0.43652-0.96826-0.51562-1.40332-0.17773l-3.13629,2.43121l-1.28363-4.89459 c-0.13965-0.53467-0.68604-0.85547-1.22119-0.71338c-0.53418,0.14014-0.85352,0.68652-0.71338,1.22119l1.49976,5.71887 l-4.08472,3.16638c-0.43652,0.33838-0.51611,0.9668-0.17773,1.40332c0.19727,0.25391,0.49268,0.38721,0.79102,0.38721 c0.21436,0,0.43018-0.06836,0.6123-0.20947l4.60425-3.56915l0.00055-0.00037l4.33466-3.36017 C47.04932,20.45215,47.12891,19.82373,46.79053,19.38721z">
                    </path>
                    <path fill="#A67C52"
                        d="M7.46521,22.98151l1.50208-5.7276c0.14014-0.53467-0.1792-1.08105-0.71338-1.22119 c-0.5376-0.14111-1.08105,0.18018-1.22119,0.71338l-1.2851,4.90027l-3.13385-2.43591 c-0.43604-0.33887-1.06445-0.26123-1.40332,0.17578c-0.33887,0.43604-0.26025,1.06445,0.17578,1.40332l8.93896,6.94824 c0.18262,0.1416,0.39844,0.21045,0.61328,0.21045c0.29785,0,0.59277-0.13281,0.79004-0.38623 c0.33887-0.43604,0.26025-1.06445-0.17578-1.40332L7.46521,22.98151z">
                    </path>
                    <path fill="#D3D3D3"
                        d="M24,47c-8.271,0-15-6.729-15-15c0-5.33838,2.87305-10.31689,7.49756-12.99268 c0.15234-0.08789,0.3252-0.13428,0.50098-0.13428l14.00293,0.00049c0.1748,0,0.34668,0.0459,0.49854,0.1333 C36.12598,21.66748,39,26.646,39,32C39,40.271,32.271,47,24,47z">
                    </path>
                    <path fill="#E6E6E6"
                        d="M24,25c-4.9624,0-9-4.0376-9-9c0-2.58008,1.11035-5.04053,3.0459-6.74951 C18.229,9.08887,18.46436,9,18.70801,9l0,0l10.58594,0.00195c0.24414,0,0.47949,0.08936,0.66211,0.25049 C31.89062,10.96094,33,13.42041,33,16C33,20.9624,28.9624,25,24,25z">
                    </path>
                    <path fill="#000)"
                        d="M35,9h-4V2c0-0.55225-0.44775-1-1-1H18c-0.55225,0-1,0.44775-1,1v7h-4c-0.55225,0-1,0.44775-1,1 s0.44775,1,1,1h22c0.55225,0,1-0.44775,1-1S35.55225,9,35,9z">
                    </path>
                    <circle fill="#444444" cx="21" cy="15" r="1"></circle>
                    <circle fill="#444444" cx="27" cy="15" r="1"></circle>
                    <path fill="#EA9860"
                        d="M22.92951,20.68949c-0.93294-0.59136-1.20984-1.82704-0.61848-2.75998 c0.59136-0.93294,1.82704-1.20984,2.75998-0.61848C26.00394,17.90239,31.59136,23.06706,31,24S23.86244,21.28084,22.92951,20.68949z ">
                    </path>
                </g>
            </svg>
        </div>
        <div class=" justify-content-between <?= (isAgentModule()) ? ' container-fluid' : ' container-lg container-fluid' ?>">
            <div class="logo mb-md-4 mb-sm-0 mb-0">
                <?= Html::a(
                    Html::img(
                        Settings::getLogoValue(),
                        ['class' => 'header-nav-logo me-3', 'alt' => 'logo']
                    ),
                    [isAgentModule() ? Url::to("/agent/dashboard") : Yii::$app->homeUrl],
                    ['class' => 'd-flex align-items-center column-gap-2']
                ) ?>
            </div>
            <?= $this->render('inc/menu-top-main') ?>
            <a href="https://t.me/webpolisbot" target="_blank" class="d-none d-lg-block">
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
                        class="bg-transparent fw-medium me-sm-4 me-2 d-flex align-items-center justify-content-center text-danger"
                        rel="noopener">
                        <i class="bx bx-user fs-5 lh-1 me-1 d-sm-block"></i>
                        <span class="d-lg-block">
                            <?php echo Yii::t('frontend', "<b>{username}</b>", [
                                'username' => Yii::$app->user->identity->getFullNameShort(),
                            ]); ?>
                        </span>
                    </a>
                    <?php if (!empty(User::checkIsAgent())): ?>
                        <?php
                        $coinBalance = \backend\modules\user\models\AgentCoinTransaction::getUserCurrentCoins(Yii::$app->user->id);
                        ?>

                        <!-- Top 3 Widget -->
                        <li class="nav-item mx-md-2 d-none d-lg-flex align-items-center" id="top-3-widget">
                            <div class="dropdown">
                                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" id="top3Dropdown" data-bs-toggle="dropdown" aria-expanded="false" style="padding: 0;">
                                    <div class="d-flex align-items-center bg-light rounded-pill px-3 py-1 border">
                                        <i class="fas fa-trophy text-warning me-2"></i>
                                        <span class="fw-bold text-dark small"><?= Yii::t('frontend', 'Top 3') ?></span>
                                    </div>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end shadow border-0" aria-labelledby="top3Dropdown" style="min-width: 250px;">
                                    <li>
                                        <h6 class="dropdown-header text-center fw-bold"><?= Yii::t('frontend', 'Leaders') ?></h6>
                                    </li>
                                    <div id="top-3-list">
                                        <li class="text-center py-2">
                                            <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                        </li>
                                    </div>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <li><a class="dropdown-item text-center small text-primary fw-bold" href="<?= Url::to(['/agent/coin/leaderboard']) ?>"><?= Yii::t('frontend', 'View Full Leaderboard') ?></a></li>
                                </ul>
                            </div>
                        </li>


                        <li class="nav-item mx-md-3 d-flex align-items-center" id="agent-coin-display">
                            <a class="colors position-relative fw-medium ps-1 d-flex align-items-center gap-2" href="<?= Url::to(['/agent/coin/leaderboard']) ?>">
                                <div class="coin-icon-wrapper" style="position: relative;">
                                    <!-- Coin Icon -->
                                    <img style="width: 30px; height: 30px; object-fit: contain;" src="/themes/v1/img/coin-gold.png" alt="Coins" onerror="this.src='https://cdn-icons-png.flaticon.com/512/217/217853.png'">
                                </div>
                                <span class="coin-balance-text fw-bold text-warning text-nowrap" id="coin-balance-value"><?= number_format($coinBalance, 0, '', ' ') ?></span>
                            </a>
                        </li>

                        <script>
                            document.addEventListener('DOMContentLoaded', function() {
                                fetch('/agent/coin/get-leaderboard')
                                    .then(response => response.json())
                                    .then(data => {
                                        if (data.success) {
                                            let html = '';
                                            data.leaderboard.slice(0, 3).forEach((user, index) => {
                                                let rankIcon = ['🥇', '🥈', '🥉'][index];
                                                html += `
                                                    <li>
                                                        <a class="dropdown-item d-flex align-items-center py-2" href="#">
                                                            <span class="me-2 fs-5">${rankIcon}</span>
                                                            <div class="d-flex flex-column line-height-normal">
                                                                <span class="fw-bold small text-truncate" style="max-width: 120px;">${user.name}</span>
                                                                <span class="text-muted x-small text-nowrap" style="font-size: 0.75rem;">🪙${new Intl.NumberFormat('ru-RU').format(user.total_earned)}</span>
                                                            </div>
                                                        </a>
                                                    </li>
                                                `;
                                            });
                                            document.getElementById('top-3-list').innerHTML = html;
                                        }
                                    });
                            });
                        </script>

                    <?php endif; ?>


                <?php endif; ?>
                <div class="d-flex align-items-center lang-selector">
                    <div class="dropdown">
                        <?= \common\widgets\LanguageSwitcherWidget::widget(['is_front' => true, 'flag' => true, 'container_tag' => 'a', 'container_class' => 'laguage dropdown-item d-flex align-items-center lang-switcher']) ?>
                    </div>
                </div>
            </div>
        </div>
    </nav>
</header>
