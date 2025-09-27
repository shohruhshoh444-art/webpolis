<?php

use yii\helpers\Url;
use yii\widgets\Pjax;

/* @var $modelOsgo \backend\modules\policy\models\PolicyOsgo */
/* @var $modelTravel \backend\modules\policy\models\PolicyTravel */
/* @var $companies \backend\modules\policy\models\Company */
/* @var $company \backend\modules\policy\models\Company */
/* @var $result array */
/* @var $type string */
/* @var $litro_model string */
/* @var $services string */

?>
<?php if (!empty($companies) || 1): ?>
    <!--==================== CALCULATOR | Shohrux ====================-->
    <section class="calculator-section py-lg-5" id="purchase">
        <div class="container">
            <div class="calculator-box mx-auto">
                <?php Pjax::begin(['id' => 'pjax_policy_osgo_calc_result', 'enablePushState' => false, 'clientOptions' => ['url' => Url::to(['calculate'])]]); ?>
                <h4 class="text-black fw-bold fs-3 text-center"><?= Yii::t('policy', 'Calculator') ?></h4>
                <div class="mt-md-4 mt-3 row align-items-center justify-content-center">
                    <div class="tab-content mt-0" id="myTabContent">
                        <div class="tab-pane fade <?= ($type == 'osgo') ? 'show active' : '' ?>" id="profile-tab-pane"
                             role="tabpanel" aria-labelledby="profile-tab" tabindex="0">
                            <?php if (!empty($companies) || 1): ?>
                                <!--SECTION LATEST NEWS-->
                                <?= $this->render('_form_osgo', [
                                    'model' => $modelOsgo,
                                    'companies' => $companies,
                                    'result' => $result,
                                ]) ?>
                                <!--SECTION LATEST NEWS END-->
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php Pjax::end(); ?>
            </div>
        </div>
    </section>

<?php else: ?>

<section class="calculator-section py-5" id="purchase">
    <div class="container">
        <div class="calculator-box p-5 mx-auto">
            <h4 class="text-black fw-bold fs-3 text-center"><?= Yii::t('policy', 'Yuqoridagi shartlarga mos sug`urta kompaniyasi topilmadi!') ?></h4>
        </div>
    </div>
</section>
<?php endif; ?>

<?php
$progressValue = 0;

$is_tg_bot = is_mobile_app() ? 1 : 0;

$JS = <<<JS

    $(document).ready(function() { 
        
        if ($is_tg_bot) {
            window.Telegram.WebApp.expand();
        }
    
    })
        var error_message = \$('#error_message').val();

        let isLoading = false;
        var overlay = jQuery('.overlay');
        jQuery(document).on('pjax:start', '#pjax_policy_osgo_calc_result', function () {
            overlay.fadeIn('slow');
            isLoading = true;
        });
        

        jQuery(document).on('pjax:complete', '#pjax_policy_osgo_calc_result', function () {
            overlay.fadeOut('slow');
            \$('#submitInput').val(0);
            isLoading = false
        });
        
        jQuery(document).on('pjax:error', '#pjax_policy_osgo_calc_result', function (event) {
            overlay.fadeOut('slow');
            event.preventDefault();
            isLoading = false;
            if (error_message) {
                alert(error_message);
            }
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
        border: 3px solid #2b3e71;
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
    /*overlay spinner end*/
    .select2-container {
        width: 100% !important;
    }
    .travel-multiple-check {
        border: 1px solid #aaa !important;
        padding: 12px 16px !important;
    }
CSS;

$this->registerCss($CSS);
?>

