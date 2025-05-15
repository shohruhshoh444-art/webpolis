<?php

use yii\helpers\Html;
use backend\models\menu\Menus;
use yii\helpers\Url;
?>
<?php if ((($menuInfo = Menus::findOne(['key' => 'front_footer', 'status' => Menus::STATUS_ACTIVE])) !== null) && !empty($menuInfo->menuItemsActive)) : ?>
    <ul class="d-flex flex-wrap justify-content-center column-gap-4 column-gap-lg-5 row-gap-3">
        <?php foreach ($menuInfo->menuItemsActive as $menuItems): ?>
            <li class="nav-item position-relative">
                <?php if ($menuItems->url === '#' || $menuItems->url === null): ?>
                    <span class="fs-9 bg-danger-subtle rounded-3 px-1 text-danger fw-normal position-absolute" style="right: 15px; top: -8px;">
                        <?= Yii::t('frontend', 'Скоро!') ?>
                    </span>
                <?php endif; ?>
                <?= Html::a($menuItems->svg . ' ' . $menuItems->label, [$menuItems->url], ['class' => 'primary-hover transition fs-7 opacity-7 fw-bold text-white d-flex align-items-center column-gap-2 rounded-3 px-3 py-2']) ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>