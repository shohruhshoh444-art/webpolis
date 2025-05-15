<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $socialNetworks yii\web\View */
/* @var $is_mobile yii\web\View */
/* @var $has_image yii\web\View */
/* @var $tag_class yii\web\View */
/* @var $item_class yii\web\View */
/* @var $item_class_has yii\web\View */

?>

<?php if ($has_image): ?>
    <ul class="<?= $tag_class ?>">
        <?php foreach ($socialNetworks as $id => $object): ?>
            <li>
                <?php
                $_name = Html::img($object['image'], ['alt' => $object['name'], 'class' => 'social-icons--svg']);
                ?>
                <?= Html::a($_name, Url::to($object['url']), ['target' => '_blank', 'class' => 'footer-linkBg d-flex align-items-center justify-content-center rounded-2', 'rel' => 'nofollow']); ?>
            </li>

        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <ul class="<?= $tag_class ?>">
        <?php foreach ($socialNetworks as $id => $object): ?>
            <li class="<?= $item_class ?>">
                <?php
                $_name = Html::tag('i', '', ['class' => $object['fa_icon']]);
                ?>
                <?= Html::a($_name, Url::to($object['url']), ['target' => '_blank', 'class' => ($item_class_has) ? $object['html_item_class'] : '']); ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
