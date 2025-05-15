<?php

use backend\models\menu\MenuItems;
use backend\models\menu\Menus;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $item MenuItems */
/* @var $menuItems MenuItems */
$menu_front_header = Menus::findOne(['key' => 'front_header', 'status' => Menus::STATUS_ACTIVE]);
?>

<?php

if ((($menuInfo = $menu_front_header->getMenuItemsActive()->all()) !== null)) { ?>
    <ul class="d-flex flex-column align-items-center row-gap-2">
        <?php foreach ($menuInfo as $index => $menuItems): ?>
            <?php if (!empty($menuItems->menuItemsActive)): ?>

                <li class="nav-submenu">
                    <a class="nav-link no-link">
                        <?= $menuItems->label; ?>
                    </a>
                    <ul class="d-flex flex-column align-items-center row-gap-2">
                        <?php foreach ($menuItems->menuItemsActive as $index_m => $menuItem): ?>
                            <?php /*$url = '#' */ ?><!--
                            <?php /*if (in_array($menuItem->id, _tmp_menus())):*/ ?>
                                <?php /*$url = $menuItem->url */ ?>
                            --><?php /*endif;*/ ?>
                            <li class="">
                                <?= Html::a($menuItem->label, $menuItem->url, ['class' => ($menuItem->type == MenuItems::TYPE_SUB_TITLE) ? ' ' : '', 'target' => _is_target($menuItem->url)]) ?>
                                <?php if (!empty($menuItem->menuItemsActive)): ?>
                                    <ul>
                                        <?php foreach ($menuItem->menuItemsActive as $index_m2 => $menuItem2): ?>
                                            <?php if (!empty($menuItem->menuItemsActive)): ?>
                                                <?php /*$url = '#' */ ?><!--
                                            <?php /*if (in_array($menuItem2->id, _tmp_menus())):*/ ?>
                                                <?php /*$url = $menuItem2->url */ ?>
                                            --><?php /*endif;*/ ?>
                                                <li class="">
                                                    <?= Html::a($menuItem2->label, $menuItem2->url, ['class' => 'toggle', 'target' => _is_target($menuItem->url)]) ?>
                                                </li>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>

            <?php else: ?>
                <?php /*$url = '#' */ ?><!--
                <?php /*if (in_array($menuItems->id, _tmp_menus())):*/ ?>
                    <?php /*$url = $menuItems->url */ ?>
                --><?php /*endif;*/ ?>
                <li>
                    <?= Html::a($menuItems->label, $menuItems->url, ['class' => 'text-black-50', 'target' => _is_target($menuItems->url)]) ?>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ul>
<?php } ?>