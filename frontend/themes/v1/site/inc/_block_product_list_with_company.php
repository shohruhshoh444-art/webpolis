
<section class="polisi">
    <div class="container-lg container-fluid">
        <div class="d-flex flex-column align-items-center justify-content-between">
            <div class="kalkulator-title text-center mb-4">
                <h1 class="fw-bold"><?=Yii::t('frontend','5 daqiqada polisni rasmiylashtirish')?></h1>
            </div>

            <div class="row justify-content-between">
                <div class="col-xl-3 col-lg-4 col-md-6 col-12 mb-4">
                    <div class="polisi-card d-flex flex-column align-items-center justify-content-center">
                        <div class="polisi-image pb-4">
                            <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/polisi-person.svg" alt="">
                        </div>
                        <div class="plisi-body text-center">
                            <h4 class="pb-2 fw-semibold"><?=Yii::t('frontend','Shaxsiy ma’lumotlar')?></h4>
                            <p class="fw-normal"><?=Yii::t('frontend','Avtomobil va haydovchi ma\'lumotlarini kiriting')?></p>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-lg-4 col-md-6 col-12 mb-4">
                    <div class="polisi-card d-flex flex-column align-items-center justify-content-center">
                        <div class="polisi-image pb-4">
                            <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/polisi-prise.svg" alt="">
                        </div>
                        <div class="plisi-body text-center">
                            <h4 class="pb-2 fw-semibold"><?=Yii::t('frontend','Narxlarni tanlash')?></h4>
                            <p class="fw-normal"><?=Yii::t('frontend','Narxlarni solishtiring va eng yaxshisini tanlang')?></p>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-lg-4 col-md-6 col-12 mb-4">
                    <div class="polisi-card d-flex flex-column align-items-center justify-content-center">
                        <div class="polisi-image pb-4">
                            <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/polisi-pay.svg" alt="">
                        </div>
                        <div class="plisi-body text-center">
                            <h4 class="pb-2 fw-semibold"><?=Yii::t('frontend','To‘lov jarayoni')?></h4>
                            <p class="fw-normal"><?=Yii::t('frontend','Polisga to\'lov qiling')?></p>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-lg-4 col-md-6 col-12 mb-4">
                    <div class="polisi-card d-flex flex-column align-items-center justify-content-center">
                        <div class="polisi-image pb-4">
                            <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/polisi-take.svg" alt="">
                        </div>
                        <div class="plisi-body text-center">
                            <h4 class="pb-2 fw-semibold"><?=Yii::t('frontend','Polisni olish')?></h4>
                            <p class="fw-normal"><?=Yii::t('frontend','To\'lovdan so\'ng darhol polisni oling')?></p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>
<section class="online-polisi">
    <div class="container-lg container-fluid d-flex justify-content-center">
        <div class="online-polisi-in">
            <div class="header-text-in d-flex align-items-center mb-4 align-items-sm-start">
                <h6 class="header-title fw-bold text-center text-sm-start"><?=Yii::t('frontend','Onlayn sug‘urta afzalliklari')?></h6>
            </div>

            <div class="row align-items-center justify-content-between">
                <div class="col-12 col-lg-6 d-md-flex flex-lg-column">
                    <div class="flex-columns me-sm-4 me-lg-0 mb-4">
                        <div class="online-image me-4 mb-3 mb-lg-0">
                            <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/time.svg" alt="">
                        </div>
                        <div class="online-title ">
                            <h4 class="fw-semibold mb-2"><?=Yii::t('frontend','Vaqt tejalishi')?></h4>
                            <p class="fw-normal"><?=Yii::t('frontend','Onlayn sug‘urta polisi rasmiylashtirilishiga o‘rtacha 3 daqiqa
                                kifoya. Eskichasiga polis sotib olinishiga 2 soatgacha vaqt yo‘qotilishi mumkin')?>
                            </p>
                        </div>
                    </div>

                    <div class="flex-columns me-4 me-lg-0 mb-4">
                        <div class="online-image me-sm-4 mb-3 mb-lg-0">
                            <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/comfortable.svg" alt="">
                        </div>
                        <div class="online-title ">
                            <h4 class="fw-semibold mb-2"><?=Yii::t('frontend','Ortiqcha bosimsiz va yugur yugurlarsiz')?></h4>
                            <p class="fw-normal"><?=Yii::t('frontend','Onlayn polisga nima yetsin! Qimmat tarifni tiqishtiradigan
                                agentlardan sizni holi qilamiz. Xohlagan tarifingizni tanlang')?></p>
                        </div>
                    </div>

                    <div class="flex-columns mb-4">
                        <div class="online-image me-sm-4 mb-3 mb-lg-0">
                            <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/disappear.svg" alt="">
                        </div>
                        <div class="online-title ">
                            <h4 class="fw-semibold mb-2"><?=Yii::t('frontend','Polis yo\'qolmaydi')?></h4>
                            <p class="fw-normal"><?=Yii::t('frontend','Polisingiz har doim siz bilan. Endi, kerakli vaqt uni
                                qidirishga hojat yo\'q. Shaxsiy kabinetingizda kiring, u sizni intizorlik bilan
                                kutadi')?></p>
                        </div>
                    </div>
                </div>

                <div class="col-6">
                    <div class="online-polisi-right ">
                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets//image/mask-group.svg" class="" alt="">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
$progressValue = 0;
$JS = <<<JS

    var error_message = $('#error_message').val();

    $(document).on('keyup', '#policyosgo-vehicle_gov_number', function(e) {
        let maxLength = $(this).attr('maxlength');
        if ($(this).val().length >= maxLength) {
            $('#policyosgo-tech_pass_series').focus();
        }
    })

    $(document).on('keyup', '#policyosgo-tech_pass_series', function(e) {
        let maxLength = $(this).attr('maxlength');
        if ($(this).val().length >= maxLength) {
            $('#policyosgo-tech_pass_number').focus();
        }
    })

    let isLoading = false;
    var overlay = jQuery('.overlay');
    jQuery(document).on('pjax:start', '#pjax_policy_osgo_calc_result', function () {
        overlay.fadeIn('slow');
        isLoading = true;
    });
    

    jQuery(document).on('pjax:complete', '#pjax_policy_osgo_calc_result', function () {
        overlay.fadeOut('slow');
        // overlay.hide('slow');
        isLoading = false
    });
    
    jQuery(document).on('pjax:error', '#pjax_policy_osgo_calc_result', function () {
        alert(error_message);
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

CSS;

$this->registerCss($CSS);
?>
