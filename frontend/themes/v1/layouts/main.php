<?php

/* @var $this \yii\web\View */

/* @var $content string */

use common\models\Settings;
use common\widgets\CustomAlert;
use yii\helpers\Html;
use yii\helpers\Url;

\frontend\assets\V1AssetMobile::register($this);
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
          integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg=="
          crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!--========== CDN FANCYBOX ANIMATION INTRO EFECT ==========-->
    <link href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@4.0/dist/fancybox.css" rel="stylesheet">
    <!--    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>-->
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!--    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>-->
    <!-- Link for Swiper JS css -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.css"/>

    <script src="https://api-maps.yandex.ru/2.1/?apikey=cc87bf35-4ea9-4fd1-83dc-e5a7ac3821a4&lang=ru-RU" type="text/javascript"></script>
    <?php $this->head() ?>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>

    <!-- Meta Pixel Code -->
    <script>
        !function(f,b,e,v,n,t,s)
        {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};
            if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
            n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];
            s.parentNode.insertBefore(t,s)}(window, document,'script',
            'https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', '1183221383759353');
        fbq('track', 'PageView');
    </script>
    <noscript><img height="1" width="1" style="display:none"
                   src="https://www.facebook.com/tr?id=1183221383759353&ev=PageView&noscript=1"
        /></noscript>
    <!-- End Meta Pixel Code -->

</head>
<body id="body"
      class="webview <?= (is_front()) ? 'front' : 'not-front'; ?> <?= (isset($this->params['body_class'])) ? $this->params['body_class'] : ''; ?> <?= Yii::$app->controller->module->id ?>-<?= Yii::$app->controller->id ?>  <?= (Yii::$app->controller->id == 'page') ? 'static-page' : '' ?> ">
<?php $this->beginBody() ?>

<?= $this->render('header') ?>
<!-- content -->
<?= $this->render('content', ['content' => $content]) ?>
<div class="overlay">
    <img src="<?= Url::base() ?>/themes/v1/images/circle.png" class="loader-img" alt="loading...">
</div>
<!-- //content -->
<?= $this->render('footer') ?>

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
<script>
    $(document).ready(function () {
        $('.select2').select2({
            maximumSelectionLength: 6,
        });
        /*$('.select2-travel').select2({
            maximumSelectionLength: 6,
            dropdownCssClass  : 'form-control',
        });*/

        $('[data-toggle="datepicker"]').datepicker({
            autoHide: true,
            format: 'dd.mm.yyyy'
        });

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
