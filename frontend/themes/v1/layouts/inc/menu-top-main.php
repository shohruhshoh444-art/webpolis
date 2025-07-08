<?php

use backend\models\menu\MenuItems;
use backend\models\menu\Menus;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $item MenuItems */
$menu_front_header = Menus::findOne(['key' => 'front_header', 'status' => Menus::STATUS_ACTIVE]);
?>

<?php if ((($menuItems = $menu_front_header->getMenuItemsActive()->all()) !== null)) { ?>
    <ul class="navbar-nav d-xl-flex align-items-start gap-3 ms-auto me-auto my-md-2 my-lg-0 navbar-nav-scroll">
        <?php foreach ($menuItems as $key_item => $item) : ?>
            <?php if (empty($item->menuItemsActive)): ?>
                <li class="nav-item mx-md-3 d-flex align-items-center">
                    <a class="colors position-relative fw-medium ps-1"
                       href="" id="navbarDropdown-<?= $key_item ?>" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <img src="<?= Yii::getAlias('@web') ?><?= $item->svg ?>">
                        <?= $item->label ?>
                    </a>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ul>
<?php } ?>
