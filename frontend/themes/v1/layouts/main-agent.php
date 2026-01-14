<?php

/* @var $this \yii\web\View */

/* @var $content string */

use common\models\Settings;
use common\widgets\CustomAlert;
use frontend\assets\AgentAsset;
use yii\helpers\Html;
use yii\helpers\Url;

AgentAsset::register($this);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="dataFont"><!-- onload="fnBrowserDetect2()" -->
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php $this->registerCsrfMetaTags() ?>
    <title><?= !empty($this->title) ? Html::encode($this->title) : Settings::getValueByKey(Settings::KEY_SITE_NAME) ?></title>
    <link rel="shortcut icon" type="image/png" href="<?= Url::base() ?>/favicon.png">
    <?php
    if (isset($this->params['meta_keywords']))
        $this->registerMetaTag(['name' => 'keywords', 'content' => $this->params['meta_keywords']]);
    if (isset($this->params['meta_description']))
        $this->registerMetaTag(['name' => 'description', 'content' => $this->params['meta_description']]);

    $this->registerMetaTag(['property' => 'og:site_name', 'content' => Yii::$app->name]);
    $this->registerMetaTag(['property' => 'og:title', 'content' => $this->title]);
    $this->registerMetaTag(['property' => 'og:locale', 'content' => Yii::$app->language]);
    if (isset($this->params['meta_type']))
        $this->registerMetaTag(['property' => 'og:type', 'content' => $this->params['meta_type']]);
    if (isset($this->params['meta_url']))
        $this->registerMetaTag(['property' => 'og:url', 'content' => $this->params['meta_url']]);
    if (isset($this->params['meta_image'])) {
        $this->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary_large_image']);
        $this->registerMetaTag(['name' => 'twitter:image', 'content' => $this->params['meta_image']]);
        $this->registerMetaTag(['property' => 'og:image:width', 'content' => 1000]);
        $this->registerMetaTag(['property' => 'og:image:height', 'content' => 1000]);
        $this->registerMetaTag(['property' => 'og:image', 'content' => $this->params['meta_image']]);
        $this->registerMetaTag(['itemprop' => 'image', 'content' => $this->params['meta_image']]);
    } else {
        $logo = Yii::$app->request->hostInfo . Settings::getValueByKey(Settings::KEY_MAIN_LOGO_META_PNG);
        $this->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary_large_image']);
        $this->registerMetaTag(['name' => 'twitter:image', 'content' => $logo]);
        $this->registerMetaTag(['property' => 'og:image:width', 'content' => 1000]);
        $this->registerMetaTag(['property' => 'og:image:height', 'content' => 1000]);
        $this->registerMetaTag(['property' => 'og:image', 'content' => $logo]);
        $this->registerMetaTag(['itemprop' => 'image', 'content' => $logo]);
    }
    if (isset($this->params['meta_description']))
        $this->registerMetaTag(['property' => 'og:description', 'content' => $this->params['meta_description']]);
    ?>

    <!--========== CDN FANCYBOX ANIMATION INTRO EFECT ==========-->
    <link href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@4.0/dist/fancybox.css" rel="stylesheet">
    <!--    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>-->
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!--    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>-->
    <!-- Link for Swiper JS css -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.css"/>

    <?php $this->head() ?>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>

</head>
<body id="body"
      class="webview <?= (is_front()) ? 'front' : 'not-front'; ?> <?= (isset($this->params['body_class'])) ? $this->params['body_class'] : ''; ?> <?= Yii::$app->controller->module->id ?>-<?= Yii::$app->controller->id ?>  <?= (Yii::$app->controller->id == 'page') ? 'static-page' : '' ?> ">
<?php $this->beginBody() ?>

<?= $this->render('header') ?>
<div class="container-fluid">
    <div class="row px-0">
        <?php
        $userRole = \common\models\User::getRoleName();
        $hasRole = !empty($userRole) && $userRole !== 'guest';
        ?>

        <?php if ($hasRole): ?>
        <div class="col-xxl-2 col-lg-3 pe-lg-0 pe-0 d-flex flex-column sidebar-self" style="">
            <?= $this->render('sidebar') ?>
        </div>
        <div class="col-xxl-10 col-lg-9 px-0 main-self">
        <?php else: ?>
        <div class="col-12 px-0 main-self">
        <?php endif; ?>
            <!-- content -->
            <?= $this->render('content', ['content' => $content]) ?>
        </div>
    </div>
</div>

<div class="overlay">
    <img src="<?= Url::base() ?>/themes/v1/images/circle.png" class="loader-img" alt="loading...">
</div>
<!-- //content -->
<?php //= $this->render('footer') ?>

<!--================| SCROLL UP |======================-->
<a href="#" class="scroll_up btn" id="scroll-up">
    <i class='bx bx-up-arrow-alt bx-sm'></i>
</a>
<?php $this->endBody() ?>
<!--========== CDN AOS FANCYBOX ==========-->
<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@4.0/dist/fancybox.umd.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function (eventObject) {
        $('.loader-general').fadeIn();
    })
    window.addEventListener("load", function (eventObject) {
        $('.loader-general').fadeOut("slow");

    });
</script>
<script src="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@4.0/dist/fancybox.umd.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    $(document).ready(function () {
        $('.select2').select2({
            maximumSelectionLength: 6,
        });
        /*$('.select2-travel').select2({
            maximumSelectionLength: 6,
            dropdownCssClass  : 'form-control',
        });*/

        // ✅ TO'G'IRLANGAN: Datepicker conditional check
        if (typeof $.fn.datepicker !== 'undefined' && $('[data-toggle="datepicker"]').length > 0) {
            $('[data-toggle="datepicker"]').datepicker({
                autoHide: true,
                format: 'dd.mm.yyyy'
            });
        }
    })

    const swiper = new Swiper('.partnerSwiper', {
        grabCursor: true,
        loop: false,
        speed: 700,
        autoplay: {
            disableOnInteraction: false,
            pauseOnMouseEnter: true,
            delay: 3000,
        },
        breakpoints: {
            // when window width is >= 320px
            320: {
                slidesPerView: 1,
                spaceBetween: 25,
            },
            // when window width is >= 576px
            576: {
                slidesPerView: 3,
                spaceBetween: 25,
            },
        }
    });
</script>
<script>
    //---------------------------------------------------------
    // open modal
    //---------------------------------------------------------

    $('.open-modal').on('click', function () {
// fade in filter layer and modal
        $('.filter, .modal').fadeIn(200);
    });

    //---------------------------------------------------------
    // close modal
    //---------------------------------------------------------

    // close modal by clicking the "close" button or background (outside modal)
    $('.modal-close, .filter').on('click', function () {
// fade out filter layer and modal
        $('.filter, .modal').fadeOut(200);
    });
</script>
</body>
</html>
<?php $this->endPage() ?>
