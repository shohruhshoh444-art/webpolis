<?php

use backend\models\menu\MenuItems;
use backend\models\menu\Menus;
use yii\helpers\Html;
use yii\helpers\Url;

$menus = Menus::findOne(['key' => 'agent_menu']);
$menusItems = $menus->getMenuItemsByCondition(['parent_id' => null])->andWhere(['status' => MenuItems::STATUS_ACTIVE])->all();
?>
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
<div class="flex-shrink-0 py-3 px-2">
    <ul class="list-unstyled ps-0">
        <li class="mb-1">
            <a href="<?= Url::to(['index']) ?>" class="align-items-center pb-3 mb-3 link-body-emphasis">
                <svg class="d-none" width="30" height="24">
                    <use xlink:href="#bootstrap"/>
                </svg>
                <span class="fs-6 fw-semibold text-danger ms-2">
                    <i class="bx bx-home fs-5 lh-1 me-1"></i>
                    <?= Yii::t('frontend', 'Home') ?>
                </span>
            </a>
        </li>
        <?php foreach ($menusItems as $key => $menu): ?>
            <?php /** @var MenuItems $menu */ ?>
            <?php if (!empty($items = $menu->menuItemsActive)): ?>
                <li class="mb-1">
                    <button class="btn btn-toggle d-inline-flex align-items-center rounded border-0 collapsed position-relative px-2 w-100"
                            data-bs-toggle="collapse" data-bs-target="#menu-<?= mb_strtolower($menu->id) ?>"
                            aria-expanded="true">
                            <?= $menu->label ?>
                    </button>
                    <div class="collapse show" id="menu-<?= mb_strtolower($menu->id) ?>">
                        <ul class="btn-toggle-nav list-unstyled fw-normal pb-1 small d-flex flex-column row-gap-2 ps-3 pt-3">
                            <?php foreach ($items as $index => $item): ?>
                                <li>
                                    <a href="#"
                                       class="link-body-emphasis d-inline-flex m-0 w-100 py-2 text-decoration-none rounded text-danger"
                                       data-bs-toggle="collapse"
                                       data-bs-target="#submenu-<?= mb_strtolower($item->id) ?>"
                                       aria-expanded="false">
                                        <?= $item->label ?>
                                        <i class="bx bx-chevron-right ms-auto"></i>
                                    </a>
                                    <div class="collapse" id="submenu-<?= mb_strtolower($item->id) ?>">
                                        <ul class="list-unstyled ps-3">
                                            <li class="py-1" style="cursor: pointer;">
                                                <a href="<?= $item->url ?>" class="text-muted text-decoration-none d-flex align-items-center ">
                                                    <box-icon type="solid" name="shopping-bag" size="1.1em" color="rgba(182, 55, 52, 1)" style="margin-bottom: 5px;"></box-icon>
                                                    <span class="ms-2" style="display: inline-flex; align-items: center;"><?= Yii::t('frontend', 'Portfel') ?></span>
                                                </a>
                                            </li>
                                            <?php if (!empty($subItems = $item->children)): ?>
                                                <?php foreach ($subItems as $subItem): ?>
                                                    <li class="py-1" style="cursor: pointer;">
                                                        <a href="<?= Url::to([strtolower($subItem->url)]); ?>"
                                                           class="text-muted text-decoration-none d-flex align-items-center ">
                                                            <box-icon name="plus-medical" size="1.1em" color="rgba(24,166,57,0.78)" style="margin-bottom: 5px;"></box-icon>
                                                            <span class="ms-2" style="display: inline-flex; align-items: center;"><?= $subItem->label ?></span>
                                                        </a>
                                                    </li>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </li>
            <?php else: ?>
                <li class="mb-1">
                    <a href="<?= $menu->url ?>" class="btn btn-toggle d-inline-flex align-items-center position-relative rounded border-0 collapse w-100 px-2" style="font-weight: 600;">
                        <?= $menu->label ?>
                    </a>
                </li>
            <?php endif; ?>
        <?php endforeach ?>
    </ul>

</div>
<div class="mt-auto px-2 pb-3">
    <?= Html::a(
        '<i class="bx bx-log-out fs-xl opacity-60 me-2"></i>' . Yii::t('frontend', 'Chiqish'),
        ['/site/logout'],
        [
            'data-method' => 'POST',
            'class' => 'fs-7 d-flex align-items-center text-danger fw-bold border border-1 border-danger rounded-3 py-2 px-4 w-100 text-center'
        ]
    ) ?>
</div>

<div class="b-example-divider b-example-vr"></div>

<script>
    document.querySelectorAll('[data-bs-toggle="collapse"]').forEach(toggle => {
        const icon = toggle.querySelector('i');
        const target = document.querySelector(toggle.getAttribute('data-bs-target'));

        target.addEventListener('show.bs.collapse', () => {
            icon.classList.replace('bx-chevron-right', 'bx-chevron-down');
        });

        target.addEventListener('hide.bs.collapse', () => {
            icon.classList.replace('bx-chevron-down', 'bx-chevron-right');
        });
    });
</script>