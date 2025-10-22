<?php

/* @var $this \yii\web\View */

use backend\models\post\Posts;
use backend\modules\handbook\models\HandbookFondRegion;
use common\widgets\LanguageSwitcherWidget;
use yii\helpers\Url;
use yii\helpers\Html;
use rmrevin\yii\fontawesome\FA;
use common\components\languagepicker\widgets\LanguagePicker;

$currentDate = date('Y-m-d');
$user = Yii::$app->user->identity;

$regionId = null;

if ($user && $user->district_id) {
    $regionId = HandbookFondRegion::find()
        ->select('parent_id')
        ->where(['ins_id' => $user->district_id])
        ->scalar();

}
$latestPost = null;

if ($regionId) {
    $latestPosts = Posts::find()
        ->joinWith(['postCategory', 'postRegions'])
        ->where(['post_categories.key' => 'elon'])
        ->andWhere(['posts.status' => 1])
        ->andWhere(['<=', 'posts.published_date', $currentDate])
        ->andWhere([
            'OR',
            ['IS', 'posts.end_date', null],
            ['>', 'posts.end_date', $currentDate]
        ])
        ->andWhere(['post_regions.regions' => $regionId])
        ->orderBy(['posts.id' => SORT_DESC])
        ->limit(5)
        ->all();
}



$marqueeText = '';
if (!empty($latestPosts)) {
    $titles = array_map(fn($post) => '<span style="margin-right:30px;">' . Html::encode($post->title) . '</span>', $latestPosts);
    $marqueeText = implode('', $titles);
}

?>

<header class="main-header">

    <?= Html::a('<span class="logo-mini"><i class="fa fa-dashboard"></i></span><span class="logo-lg"><i class="fa fa-dashboard"></i>&nbsp;'
        . Yii::$app->name . '</span>', Yii::$app->homeUrl, ['class' => 'logo']) ?>

    <nav class="navbar navbar-static-top" role="navigation">

        <?= Html::button('<span class="sr-only"></span>', [
            'role' => 'button',
            'class' => 'sidebar-toggle py-1 px-3',
            'data-toggle' => 'offcanvas',
            'onclick' => '$.ajax({type : "GET", url : "' . Url::to(['/site/session-sidebar']) . '"}); return false;',
        ]) ?>
        <?php if (!empty($marqueeText)): ?>
            <li class="marquee-container" style="flex-grow: 1; display: flex; align-items: center; margin: 0 15px;">
                <marquee style="color: #fff; font-weight: bold; width: 1250px"><?= $marqueeText ?></marquee>
            </li>
        <?php endif; ?>
        <div class="navbar-custom-menu">
            <ul class="nav navbar-nav">
                <?php if (Yii::$app->params['multiLanguages']) { ?>
                    <li class="dropdown lang-menu">
                        <div class="header-language-picker">
                            <?= LanguagePicker::widget([
                                'skin' => LanguagePicker::SKIN_DROPDOWN,
                                'size' => LanguagePicker::SIZE_LARGE,
                                'iconOnly' => true
                            ]) ?>
                        </div>
                    </li>
                <?php } ?>

                <?php if (!Yii::$app->user->isGuest) { ?>
                    <li class="dropdown user user-menu">
                        <a href="javascript:void(0)" id="dropdownMenuButton1" data-bs-toggle="dropdown" class="dropdown-toggle" data-toggle="dropdown">
                            <i class="fa fa-user"></i>
                            <span class="hidden-xs">
                                <?php echo Yii::t('frontend', "Xush kelibsiz <b>{username}</b>",[
                                    'username' => Yii::$app->user->identity['first_name']. ' '. Yii::$app->user->identity['last_name'],
                                ]); ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><?= Html::a('<i class="far fa-address-card"></i>' . Yii::t('views', 'Profile'),
                                    ['/admin/user/profile']) ?></li>
                            <li><?= Html::a('<i class="fa fa-exchange"></i>' . Yii::t('views', 'Change password'),
                                    ['/admin/user/change-password']) ?></li>
                            <li><?= Html::a('<i class="fa fa-sign-out"></i>' . Yii::t('views', 'Sign out'),
                                    ['/site/logout'], ['data-method' => 'POST']) ?></li>
                        </ul>
                    </li>
                <?php } ?>
            </ul>
        </div>
    </nav>
</header>
