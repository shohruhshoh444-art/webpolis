<?php

use backend\models\menu\MenuItems;
use backend\models\menu\Menus;
use backend\models\post\ContestWinner;
use yii\helpers\Html;
use yii\helpers\Url;

$menus = Menus::findOne(['key' => 'agent_menu']);
$menusItems = !empty($menus) ? $menus->getMenuItemsByCondition(['parent_id' => null])->andWhere(['status' => MenuItems::STATUS_ACTIVE])->all() : [];
?>
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">

<div class="modern-sidebar d-flex flex-column">

    <!-- Sidebar Content -->
    <hr class="m-0 bg-light  ">
    <div class="sidebar-content  px-2 py-3"><!--flex-grow-1-->
        <nav class="sidebar-nav">
            <!-- Home Link -->
            <div class="nav-section mb-4">
                <a href="<?= Url::to(['index']) ?>" class="nav-item nav-link">
                    <div class="nav-icon">
                        <i class="bx bx-home"></i>
                    </div>
                    <span class="nav-text"><?= Yii::t('frontend', 'Home') ?></span>
                </a>
            </div>



            <!-- Menu Items -->
            <?php foreach ($menusItems as $key => $menu): ?>
                <?php /** @var MenuItems $menu */ ?>
                <?php if (!empty($items = $menu->menuItemsActive)): ?>
                    <div class="nav-section mb-3">
                        <div class="nav-group">
                            <button class="nav-group-toggle collapsed"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#menu-<?= mb_strtolower($menu->id) ?>"
                                    aria-expanded="false">
                                <div class="nav-icon">
                                    <i class="bx bx-folder"></i>
                                </div>
                                <span class="nav-text"><?= $menu->label ?></span>
                                <i class="nav-arrow bx bx-chevron-right"></i>
                            </button>

                            <div class="collapse nav-submenu" id="menu-<?= mb_strtolower($menu->id) ?>">
                                <?php foreach ($items as $index => $item): ?>
                                    <div class="submenu-item">
                                        <button class="submenu-toggle collapsed"
                                                data-bs-toggle="collapse"
                                                data-bs-target="#submenu-<?= mb_strtolower($item->id) ?>"
                                                aria-expanded="false">
                                            <div class="submenu-icon">
                                                <i class="bx bx-circle"></i>
                                            </div>
                                            <span class="submenu-text"><?= $item->label ?></span>
                                            <i class="submenu-arrow bx bx-chevron-right"></i>
                                        </button>

                                        <div class="collapse submenu-content"
                                             id="submenu-<?= mb_strtolower($item->id) ?>">
                                            <!-- Portfel Link -->
                                            <a href="<?= $item->url ?>" class="submenu-link">
                                                <div class="submenu-link-icon">
                                                    <i class="bx bxs-shopping-bag text-danger"></i>
                                                </div>
                                                <span class="submenu-link-text"><?= Yii::t('frontend', 'Portfel') ?></span>
                                            </a>

                                            <!-- Sub Items -->
                                            <?php if (!empty($subItems = $item->children)): ?>
                                                <?php foreach ($subItems as $subItem): ?>
                                                    <a href="<?= Url::to([strtolower($subItem->url)]); ?>"
                                                       class="submenu-link">
                                                        <div class="submenu-link-icon">
                                                            <i class="bx bx-plus-medical text-success"></i>
                                                        </div>
                                                        <span class="submenu-link-text"><?= $subItem->label ?></span>
                                                    </a>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="nav-section mb-2">
                        <a href="<?= $menu->url ?>" class="nav-item nav-link">
                            <div class="nav-icon">
                                <i class="<?=$menu->class?>"></i>
                            </div>
                            <span class="nav-text"><?= $menu->label ?></span>
                        </a>
                    </div>
                <?php endif; ?>
            <?php endforeach ?>
            <!-- ✅ YANGI: Mening sovrinlarim - CONDITIONAL -->
            <!--            --><?php //if (ContestWinner::hasWinnerHistory(Yii::$app->user->id)): ?>
            <div class="nav-section mb-4">
                <a href="<?= Url::to(['my-prizes']) ?>" class="nav-item nav-link">
                    <div class="nav-icon">
                        <i class="bx bx-trophy"></i>
                    </div>
                    <span class="nav-text"><?= Yii::t('frontend', 'Mening sovrinlarim') ?></span>
                    <div class="nav-badge">
                        <?php
                        $winCount = ContestWinner::find()->where(['user_id' => Yii::$app->user->id])->count();
                        if ($winCount > 0):
                            ?>
                            <span class="badge rounded-pill ms-2 "><?= $winCount ?></span>
                        <?php endif; ?>
                    </div>
                </a>
            </div>
            <!--            --><?php //endif; ?>
            <!-- ✅ YANGI: Konkurslar - HAMMA UCHUN -->
            <div class="nav-section mb-3">
                <a href="<?= Url::to(['contests']) ?>" class="nav-item nav-link">
                    <div class="nav-icon">
                        <i class="bx bx-award"></i>
                    </div>
                    <span class="nav-text"><?= Yii::t('frontend', 'Konkurslar') ?></span>
                </a>
            </div>
        </nav>
    </div>
</div>
<!-- Sidebar Footer -->
<div class="sidebar-footer px-2 pb-3 mt-auto">
    <?php if (!Yii::$app->user->isGuest && Yii::$app->user->identity): ?>
    <div class="dropdown dropup w-100">
        <?= Html::button(
            '<div class="d-flex align-items-center w-100">
                    <div class="me-3">
                        <i class="bx bx-log-out fs-5"></i>
                    </div>
                    <div class="flex-grow-1 text-start">
                        <div class="fw-semibold">' . (Yii::$app->user->identity->first_name) . '</div>
                        <small class="text-muted">' . Yii::t('frontend', 'Sozlamalar') . '</small>
                    </div>
                    <i class="bx bx-dots-vertical-rounded fs-6"></i>
                </div>',
            [
                'class' => 'logout-button w-100 border-0 bg-transparent p-3 rounded-3',
                'data-bs-toggle' => 'dropdown',
                'aria-expanded' => 'false',
                'id' => 'logoutDropdown'
            ]
        ) ?>
        <?php else: ?>
        <!-- Login tugmasini ko'rsating yoki boshqa UI -->
        <a href="/login" class="btn btn-primary w-100">
            <?= Yii::t('frontend', 'Kirish') ?>
        </a>
        <?php endif; ?>

        <ul class="dropdown-menu dropdown-menu-end w-100 shadow-lg border-0" aria-labelledby="logoutDropdown">
            <li class="dropdown-header px-md-3 px-2 py-2">
                <div class="d-flex align-items-center">
                    <i class="bx bx-user-circle fs-4 text-primary me-2"></i>
                    <div>
                        <div class="fw-semibold"><?= Yii::t('frontend', 'Hisob sozlamalari') ?></div>
                    </div>
                </div>
            </li>
            <li>
                <hr class="dropdown-divider my-2">
            </li>

            <li>
                <?= Html::a(
                    '<div class="d-flex align-items-center">
            <i class="bx bx-key fs-5 text-primary me-3"></i>
            <div>
                <div class="fw-medium">' . Yii::t('frontend', 'Parolni o\'zgartirish') . '</div>
                <small class="text-muted">' . Yii::t('frontend', 'Xavfsizlik sozlamalari') . '</small>
            </div>
        </div>',
                    ['/site/request-password-reset'],
                    ['class' => 'dropdown-item px-md-3 px-1 py-3 border-0']
                ) ?>
            </li>

            <li>
                <?= Html::a(
                    '<div class="d-flex align-items-center">
            <i class="bx bx-cog fs-5 text-secondary me-3"></i>
            <div>
                <div class="fw-medium">' . Yii::t('frontend', 'Profil sozlamalari') . '</div>
                <small class="text-muted">' . Yii::t('frontend', 'Shaxsiy ma\'lumotlar') . '</small>
            </div>
        </div>',
                    ['#'],
                    ['class' => 'dropdown-item px-md-3 px-1 py-3 border-0']
                ) ?>
            </li>

            <li>
                <hr class="dropdown-divider my-2">
            </li>

            <li>
                <?= Html::a(
                    '<div class="d-flex align-items-center">
            <i class="bx bx-log-out fs-5 text-danger me-3"></i>
            <div>
                <div class="fw-medium text-danger">' . Yii::t('frontend', 'Chiqishni tasdiqlash') . '</div>
                <small class="text-muted">' . Yii::t('frontend', 'Tizimdan chiqish') . '</small>
            </div>
        </div>',
                    '#',
                    [
                        'class' => 'dropdown-item px-md-3 px-1 py-3 border-0',
                        'data-bs-toggle' => 'modal',
                        'data-bs-target' => '#confirmLogoutModal'
                    ]
                ) ?>
            </li>

        </ul>
    </div>
</div>


<!--<div class="modal fade" id="confirmLogoutModal" tabindex="-1" aria-labelledby="confirmLogoutModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 pb-2">
                <div class="d-flex align-items-center">
                    <div class="modal-icon me-3">
                        <i class="bx bx-log-out fs-2 text-danger"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0" id="confirmLogoutModalLabel">
                            <?php /*= Yii::t('frontend', 'Chiqishni tasdiqlash ') */?>
                        </h5>
                        <small class="text-muted"><?php /*= Yii::t('frontend', 'Tizimdan chiqish jarayoni') */?></small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="alert alert-warning border-0 d-flex align-items-center" role="alert">
                    <i class="bx bx-info-circle fs-4 me-3"></i>
                    <div>
                        <div class="fw-medium mb-1"><?php /*= Yii::t('frontend', 'Diqqat!') */?></div>
                        <div><?php /*= Yii::t('frontend', 'Haqiqatan ham tizimdan chiqishni xohlaysizmi?') */?></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 px-4 pb-4">
                <button type="button" class="btn btn-light me-2" data-bs-dismiss="modal">
                    <i class="bx bx-x me-2"></i>
                    <?php /*= Yii::t('frontend', 'Bekor qilish') */?>
                </button>
                <?php /*= Html::a(
                    '<i class="bx bx-check me-2"></i>' . Yii::t('frontend', 'Ha, chiqish'),
                    ['/site/logout'],
                    [
                        'data-method' => 'POST',
                        'class' => 'btn btn-danger'
                    ]
                ) */?>
            </div>
        </div>
    </div>
</div>-->

<!-- Modern Sidebar CSS -->
<style>

    /* ✅ YANGI: Prize badge styling */
    .nav-badge {
        margin-left: auto;
    }

    .nav-badge .badge {
        font-size: 0.7rem;
        padding: 3px 7px;
        font-weight: 600;
        min-width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;

        /* Default state - subtle and professional */
        background: #f8f9fa;
        color: #6c757d;
        border: 1px solid #e9ecef;

        /* Smooth transitions */
        transition: all 0.3s ease;

        /* Typography */
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        letter-spacing: 0.02em;
    }

    /* Badge on hover (when parent nav item is hovered) */
    .nav-item:hover .nav-badge .badge {
        background: rgba(220, 53, 69, 0.5);
        color: #dc3545;
        border-color: rgba(220, 53, 69, 0.6);
        transform: scale(1.05);
    }
    /* Badge when parent nav item is active */
    .nav-item.active .nav-badge .badge {
        background: rgba(255, 255, 255, 0.5);
        color: #ffffff;
        border-color: rgba(255, 255, 255, 0.6);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.45);
    }

    /* Special styling for high counts (10+) */
    .nav-badge .badge[data-count="high"] {
        background: linear-gradient(135deg, #dc3545, #c82333);
        color: white;
        border: none;
        animation: pulse 2s infinite;
    }

    /* Pulse animation for important badges */
    @keyframes pulse {
        0% {
            box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.4);
        }
        70% {
            box-shadow: 0 0 0 6px rgba(220, 53, 69, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
        }
    }
    /* Responsive adjustments */
    @media (max-width: 768px) {
        .nav-badge .badge {
            font-size: 0.65rem;
            padding: 2px 6px;
            min-width: 18px;
            height: 18px;
            border-radius: 9px;
        }
    }
    /* Focus states for accessibility */
    .nav-item:focus-within .nav-badge .badge {
        outline: 2px solid rgba(220, 53, 69, 0.5);
        outline-offset: 2px;
    }

    /* Dark mode support (if needed) */
    @media (prefers-color-scheme: dark) {
        .nav-badge .badge {
            background: #343a40;
            color: #adb5bd ;
            border-color: #495057;
        }

        .nav-item:hover .nav-badge .badge {
            background: rgba(220, 53, 69, 0.2);
            color: #dc3545;
        }
    }

    /* Sidebar Container */
    .modern-sidebar {
        /*background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);*/
        border-right: 1px solid #e9ecef;
        /*min-height: 70vh;*/
        position: relative;
    }

    /* Sidebar Header */
    .sidebar-header {
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(10px);
    }

    .sidebar-logo i {
        background: linear-gradient(135deg, #dc3545, #fd7e14);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .sidebar-brand h5 {
        color: #2c3e50;
    }

    /* Navigation Styles */
    .nav-item {
        display: flex;
        align-items: center;
        padding: 12px 16px;
        border-radius: 12px;
        text-decoration: none;
        color: #6c757d;
        transition: all 0.3s ease;
        margin-bottom: 8px;
        background: transparent;
        border: none;
        /*width: 100%;*/
    }

    .nav-item:hover {
        background: linear-gradient(135deg, rgba(220, 53, 69, 0.1), rgba(253, 126, 20, 0.1));
        color: #dc3545;
        transform: translateX(4px);
    }

    .nav-item.active {
        background: var(--primary-red);
        color: white;
        box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
    }

    .nav-icon {
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 12px;
    }

    .nav-icon i {
        font-size: 1.2rem;
    }

    /* Group Styles */
    .nav-group-toggle {
        display: flex;
        align-items: center;
        width: 100%;
        padding: 12px 16px;
        border: none;
        background: transparent;
        color: #495057;
        border-radius: 12px;
        transition: all 0.3s ease;
        text-align: left;
    }

    .nav-group-toggle:hover {
        background: rgba(108, 117, 125, 0.1);
        color: #dc3545;
    }

    .nav-arrow {
        margin-left: auto;
        transition: transform 0.3s ease;
    }

    .nav-group-toggle:not(.collapsed) .nav-arrow {
        transform: rotate(90deg);
    }

    /* Submenu Styles */
    .nav-submenu {
        margin-left: 16px;
        border-left: 2px solid #e9ecef;
        padding-left: 16px;
        margin-top: 8px;
    }

    .submenu-toggle {
        display: flex;
        align-items: center;
        width: 100%;
        padding: 10px 12px;
        border: none;
        background: transparent;
        color: #6c757d;
        border-radius: 8px;
        transition: all 0.3s ease;
        text-align: left;
        margin-bottom: 4px;
    }

    .submenu-toggle:hover {
        background: rgba(108, 117, 125, 0.08);
        color: #495057;
    }

    .submenu-icon {
        width: 16px;
        height: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 8px;
    }

    .submenu-arrow {
        margin-left: auto;
        font-size: 0.8rem;
        transition: transform 0.3s ease;
    }

    .submenu-toggle:not(.collapsed) .submenu-arrow {
        transform: rotate(90deg);
    }

    .submenu-content {
        margin-top: 8px;
        margin-left: 20px;
    }

    .submenu-link {
        display: flex;
        align-items: center;
        padding: 8px 12px;
        color: #6c757d;
        text-decoration: none;
        border-radius: 8px;
        transition: all 0.3s ease;
        margin-bottom: 4px;
    }

    .submenu-link:hover {
        background: rgba(220, 53, 69, 0.08);
        color: #dc3545;
        transform: translateX(4px);
    }

    .submenu-link-icon {
        width: 16px;
        height: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 8px;
    }

    /* Logout Button */
    .logout-button {
        transition: all 0.3s ease;
        /*transform: translateY(0px);*/
        border: 1px solid #e9ecef !important;
        box-shadow: 0 4px 12px transparent;
    }

    .logout-button:hover {
        /*background: linear-gradient(135deg, rgba(220, 53, 69, 0.1), rgba(253, 126, 20, 0.1)) !important;*/
        background: rgba(182, 55, 52, 0.1) !important;
        border-color: #dc3545 !important;
        /*transform: translateY(-2px);*/
        box-shadow: 0 4px 12px rgba(220, 53, 69, 0.2);
    }

    /* Dropdown Menu */
    .dropdown-menu {
        border: none;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        border-radius: 16px;
        overflow: hidden;
        backdrop-filter: blur(10px);
        background: rgba(255, 255, 255, 0.95);
    }

    .dropdown-item {
        transition: all 0.3s ease;
        border-radius: 8px;
        margin: 4px 8px;
    }

    .dropdown-item:hover {
        background: linear-gradient(135deg, rgba(220, 53, 69, 0.1), rgba(253, 126, 20, 0.1));
        transform: translateX(4px);
    }

    /* Modal Styles */
    .modal-content {
        border-radius: 20px;
        overflow: hidden;
        backdrop-filter: blur(10px);
    }

    .modal-icon {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, rgba(220, 53, 69, 0.1), rgba(253, 126, 20, 0.1));
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .alert {
        border-radius: 12px;
        background: linear-gradient(135deg, rgba(255, 193, 7, 0.1), rgba(253, 126, 20, 0.1));
    }

    /* Responsive */
    @media (max-width: 768px) {
        .modern-sidebar {
            border-right: none;
            border-bottom: 1px solid #e9ecef;
        }

        .sidebar-header {
            padding: 1rem;
        }

        .nav-item, .nav-group-toggle {
            padding: 10px 12px;
        }
    }

    /* Animation */
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(-20px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    .nav-section {
        animation: slideIn 0.3s ease forwards;
    }

    .nav-section:nth-child(1) {
        animation-delay: 0.1s;
    }

    .nav-section:nth-child(2) {
        animation-delay: 0.2s;
    }

    .nav-section:nth-child(3) {
        animation-delay: 0.3s;
    }

    .nav-section:nth-child(4) {
        animation-delay: 0.4s;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Collapse toggle functionality
        document.querySelectorAll('[data-bs-toggle="collapse"]').forEach(toggle => {
            const icon = toggle.querySelector('.nav-arrow, .submenu-arrow');
            const target = document.querySelector(toggle.getAttribute('data-bs-target'));

            if (target && icon) {
                target.addEventListener('show.bs.collapse', () => {
                    toggle.classList.remove('collapsed');
                });

                target.addEventListener('hide.bs.collapse', () => {
                    toggle.classList.add('collapsed');
                });
            }
        });

        // Active nav item detection based on current URL
        const currentPath = window.location.pathname;
        document.querySelectorAll('.nav-item, .submenu-link').forEach(link => {
            if (link.getAttribute('href') === currentPath) {
                link.classList.add('active');
            }
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });
    });
</script>