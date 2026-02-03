<?php

use yii\helpers\Url;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyAccident */
/* @var $companies backend\modules\policy\models\Company[] */
/* @var $result array */
/* @var $tariffs array */

$this->title = Yii::t('policy', 'Baxtsiz hodisadan sug\'urtalash');
$this->params['breadcrumbs'][] = $this->title;
?>

<?php if (!empty($companies)): ?>
    <section class="calculator-section py-5" id="purchase">
        <div class="container">
            <div class="calculator-box p-5 mx-auto shadow rounded-4 bg-white">
                <?php Pjax::begin(['id' => 'pjax_accident_calc', 'enablePushState' => false, 'clientOptions' => ['url' => Url::to(['accident/calculate'])]]); ?>
                
                <h4 class="text-black fw-bold fs-3 text-center mb-4">
                    <?= Yii::t('policy', 'Baxtsiz hodisadan sug\'urtalash kalkulyatori') ?>
                </h4>
                
                <?= $this->render('_form_calc', [
                    'model' => $model,
                    'companies' => $companies,
                    'result' => $result,
                    'tariffs' => $tariffs,
                ]) ?>
                
                <?php Pjax::end(); ?>
            </div>
        </div>
    </section>
<?php else: ?>
    <section class="calculator-section py-5">
        <div class="container">
            <div class="calculator-box p-5 mx-auto">
                <h4 class="text-black fw-bold fs-3 text-center">
                    <?= Yii::t('policy', 'Mavjud sug\'urta kompaniyasi topilmadi!') ?>
                </h4>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php
$JS = <<<JS

var overlay = jQuery('.overlay');
jQuery(document).on('pjax:start', '#pjax_accident_calc', function () {
    overlay.fadeIn('slow');
});

jQuery(document).on('pjax:complete', '#pjax_accident_calc', function () {
    overlay.fadeOut('slow');
});

jQuery(document).on('pjax:error', '#pjax_accident_calc', function (event) {
    overlay.fadeOut('slow');
    event.preventDefault();
});

JS;

$this->registerJs($JS);

$CSS = <<<CSS

.overlay {
    position: fixed;
    z-index: 10001;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(255, 255, 255, 0.7);
    display: none;
}

.overlay .spinner {
    height: 30px;
    width: 30px;
    animation: rotate .8s infinite linear;
    border: 3px solid #dc3545;
    border-right-color: transparent;
    border-radius: 50%;
    left: 50%;
    top: 50%;
    position: absolute;
}

@keyframes rotate {
    0% {
        transform: rotate(0deg);
    }
    100% {
        transform: rotate(360deg);
    }
}

.select2-container {
    width: 100% !important;
}

.calculator-box {
    max-width: 1200px;
}

CSS;

$this->registerCss($CSS);
?>
