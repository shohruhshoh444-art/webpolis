<?php

/* @var $this \yii\web\View */
/* @var $content string */

use yii\helpers\Html;
use backend\assets\AppAsset;
use backend\extensions\adminlte\components\AdminLteHelper;
use yii\helpers\Url;

AppAsset::register($this);

?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?></title>
<!--    <link rel="shortcut icon" type="image/png" href="--><?//= Url::base() ?><!--/favicon.ico">-->
    <?php $this->head() ?>
<!--    <link rel="stylesheet" href="//maxcdn.bootstrapcdn.com/font-awesome/4.3.0/css/font-awesome.min.css">-->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" integrity="sha512-SfTiTlX6kk+qitfevl/7LibUOeJWlt9rbyDn92a1DqWOw9vWG2MFoays0sgObmWazO5BQPiFucnnEAjpAB+/Sw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- Google Fonts preload qilish -->
    <link rel="preload" href="https://fonts.gstatic.com/s/sourcesanspro/v22/6xK3dSBYKcSV-LCoeQqfX1RYOo3qOK7l.woff2" as="font" type="font/woff2" crossorigin>

</head>

<?php if (Yii::$app->controller->action->id === 'login') { ?>

    <body class="login-page">
    <?php $this->beginBody() ?>

    <?= $this->render('login.php', ['content' => $content]) ?>

    <?php $this->endBody() ?>
    </body>

<?php } else { ?>

    <?php $sidebar = Yii::$app->session['sidebar'] ? ' sidebar-collapse' : ''; ?>
    <body class="<?= AdminLteHelper::skinClass() . $sidebar ?> sidebar-mini">
    <?php $this->beginBody() ?>
    <div class="wrapper">

        <?= $this->render('header.php') ?>
        <?= $this->render('left.php') ?>
        <?= $this->render('content.php', ['content' => $content]) ?>
        <div class="overlay">
            <div class="spinner"></div>
        </div>

    </div>
    <div id="overlay"></div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <?php $this->endBody() ?>
    </body>

<?php } ?>

</html>
<?php $this->endPage() ?>
