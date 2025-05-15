<?php

use yii\helpers\Html;
use yii\helpers\Url;

/**
 * This is the model class for table "posts".
 *
 * * @property string $image
 */

/* @var $this yii\web\View */
/* @var $model \backend\models\post\Posts */
?>

    <!-- Accordion: Alternative style -->
    <!--        --><?php //$i = 0 ?>
    <!--        --><?php //$i++ ?>
<?php if (!$model->id) {
    $isShow = ' show ';
} else {
    $isShow = '';
}
if (!$isShow) {
    $isCollapse = '  collapsed ';
} else {
    $isCollapse = '';
}
if (!$model->id) {
    $isTrue = 'true';
} else {
    $isTrue = 'false';
}
?>
    <div class="accordion-item border-0">
        <h2 class="accordion-header" id="heading-<?= $model->id; ?>">
            <button class="accordion-button rounded-0 border-bottom align-items-start gap-2 text-white fs-7 fw-bold collapsed bg-primary box-shadow-none <?= $isCollapse; ?>"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#collapse-<?= $model->id; ?>"
                    aria-expanded="<?= $isTrue ?>"
                    aria-controls="collapse-<?= $model->id; ?>">
                <?= $model->title; ?>
                <i class="bx bx-chevron-down ms-auto p-1 bg-dark rounded-circle transition"></i>
            </button>
        </h2>

        <div class="accordion-collapse bg-primary rounded-0 collapse <?= $isShow; ?>"
             id="collapse-<?= $model->id; ?>"
             aria-labelledby="heading-<?= $model->id; ?>"
             data-bs-parent="#accordionCollapseExample">
            <div class="accordion-body text-white opacity-7 fs-7">
                <?= $model->summary; ?>
            </div>
        </div>
    </div>
