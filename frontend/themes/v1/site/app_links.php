<?php

/* @var $this yii\web\View */
/* @var $menuItems \backend\models\menu\MenuItems */

use yii\helpers\Html;

$this->title = Yii::t('frontend','Карта сайта');
$this->params['breadcrumbs'][] = $this->title;
d($menuItems);
?>
<div class="site-map">
    <?php if (!empty($menuItems)):?>
        <ul class="row">
            <?php foreach ($menuItems as $menuItem) : ?>
                <?php foreach ($menuItem as $item) : ?>
                    <li class="col-md-4  my-3">
                        <?= Html::a($item['text'], [$item['web_app']['url']], ['class' => 'nav-link-sitemap fw-bold']) ?>
                    </li>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </ul>
    <?php endif;?>
</div>
