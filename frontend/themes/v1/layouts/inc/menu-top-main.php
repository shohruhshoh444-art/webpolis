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
    <ul class="d-lg-flex d-none align-items-center column-gap-2 ms-auto">
        <?php foreach ($menuItems as $key_item => $item) : ?>
            <?php if (!empty($item->menuItemsActive)): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link-md dropdown-toggle dropdown-arrow dropdown-toggle-not position-relative pe-3 "
                       href="javascript:void(0)" id="navbarDropdown-<?= $key_item ?>" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <?= $item->label ?>
                    </a>
                    <ul class="dropdown-menu dropdown-transition" aria-labelledby="navbarDropdown-<?= $key_item ?>">
                        <?php foreach ($item->menuItemsActive as $item2) : ?>
                            <li>
                                <?= Html::a($item2->label, '#', ['class' => 'dropdown-item']) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            <?php else: ?>
                <li class="nav-item position-relative">
                    <?php if ($item->url === '#'): ?>
                        <p class="fs-9 bg-danger-subtle rounded-3 px-1 text-danger fw-normal position-absolute" style="right: 15px; top: -8px;">
                            <?= Yii::t('frontend', 'Скоро!') ?>
                        </p>
                    <?php endif; ?>
                    <?= Html::a($item->svg . '' . $item->label, $item->url, ['class' => 'primary-hover transition opacity-7 fs-7 fw-bold text-white d-flex align-items-center column-gap-2 rounded-3 px-3 py-2']) ?>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ul>
<?php } ?>
