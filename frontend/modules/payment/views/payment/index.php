<?php

use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyAccident;
use backend\modules\policy\models\PolicyOsgo;
use backend\modules\policy\models\PolicyTravel;
use common\library\payment\models\PaymentTransaction;
use common\models\User;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\Breadcrumbs;

/* @var $this yii\web\View */
/* @var $payment_type_list array */
/* @var $program array */
/* @var $h string */
/* @var $model backend\modules\policy\models\PolicyOsgo */
/* @var $handBookDocType \backend\modules\handbook\models\HandbookDocType */

$this->title = Yii::t('policy', 'Выберите способ оплаты');
$this->registerJsFile('@web/js/qrcode.js');
$product_name = $model->policyOrder->productName;
$this->params['breadcrumbs'][] = $this->title;
?>
<main class="middle">
    <div class="policy-payment">
        <div class="container mt-3 pt-3">
            <div class="flex-center-block bg-white p-4 rounded-3 payment-page__container mb-3">
                <div class="payment-page__container" style="">
                    <div class="payment-page">
                        <div class="payment-page__info modal-cont-alt">

                            <?php if (!empty($model->company->id)): ?>
                                <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                    <div class="col-6 calculator-card__label fw-bold">
                                        <?=Yii::t('policy','Страховая компания')?>
                                    </div>
                                    <div class="col-6 calculator-card__value text-danger">
                                        <span><?= $model->company->name ?></span>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                <div class="col-6 calculator-card__label fw-bold">
                                    <?= Yii::t('policy', 'ORDER ID'); ?>
                                </div>
                                <div class="col-6 calculator-card__value text-danger">
                                    <?php if (!empty($model->company_id) && $model->company_id == Company::COMPANY_EUROASIA): ?>
                                        <span><?= $model->ins_policy_id; ?></span>
                                    <?php else: ?>
                                        <span><?= $model->ins_anketa_id; ?></span>
                                    <?php endif;?>
                                </div>
                            </div>

                                <?php if (($model instanceof PolicyTravel || $model instanceof PolicyAccident) && !empty($model->app_first_name)): ?>
                                    <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                        <div class="col-6 calculator-card__label fw-bold">
                                            <?= Yii::t('policy', 'FIO'); ?>
                                        </div>
                                        <div class="col-6 calculator-card__value text-danger">
                                            <span><?= $model->appFullName ?></span>
                                        </div>
                                    </div>
                                <?php elseif(!empty($model->owner_orgname)): ?>
                                    <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                        <div class="col-6 calculator-card__label fw-bold">
                                            <?= Yii::t('policy', 'FIO'); ?>
                                        </div>
                                        <div class="col-6 calculator-card__value text-danger">
                                            <span><?= $model->owner_orgname ?></span>
                                        </div>
                                    </div>
                                <?php endif; ?>

                            <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                <div class="col-6 calculator-card__label fw-bold">
                                    <?= Yii::t('policy', 'PHONE'); ?>
                                </div>
                                <div class="col-6 calculator-card__value text-danger">
                                    <span><?= mask_to_phone_format($model->app_phone); ?></span>
                                </div>
                            </div>

                            <?php if (!empty($model->policyAccident->ins_anketa_id)): ?>
                                <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                    <div class="col-6 calculator-card__label fw-bold">
                                        <?= Yii::t('policy', 'Period'); ?>
                                    </div>
                                    <div class="col-6 calculator-card__value text-danger">
                                        <span><?= date('d.m.Y', strtotime($model->start_date)) ?> -
                                            <?= date('d.m.Y', strtotime($model->end_date)) ?></span>
                                    </div>
                                </div>
                            <?php endif; ?>

                        </div>
                        <div class="payment-page__info modal-cont-alt">

<!--                            --><?php //if (!empty($program['name'])): ?>
<!--                                <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">-->
<!--                                    <div class="col-6 calculator-card__label fw-bold">-->
<!--                                        --><?php //= Yii::t('policy', 'Program'); ?>
<!--                                    </div>-->
<!--                                    <div class="col-6 calculator-card__value text-danger">-->
<!--                                        <span>-->
<!--                                            --><?php //= ($program['name']) ?: Yii::t('policy', 'Program not selected') ?>
<!--                                        </span>-->
<!--                                    </div>-->
<!--                                </div>-->
<!--                            --><?php //endif; ?>

                            <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                <div class="col-6 calculator-card__label fw-bold">
                                    <?= Yii::t('policy', 'Полис нархи'); ?>
                                </div>
                                <div class="col-6 calculator-card__value text-danger">
                                    <span id="policy_price"><?= number_format($model->amount_uzs, 2, '.', ' ') ?></span>
                                    <span class="currency"><?= Yii::t('policy', 'сўм'); ?></span>
                                </div>
                            </div>


                            <?php if (!empty($model->policyAccident->ins_anketa_id)): ?>

                                <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                    <div class="col-6 calculator-card__label fw-bold">
                                        <?= Yii::t('policy', '{product_name} страховая цена', [
                                            'product_name' => !empty($handBookDocType) ? $handBookDocType->nameLocale : null
                                        ]); ?>
                                    </div>
                                    <div class="col-6 calculator-card__value text-danger">
                                        <span
                                            id="policy_price"><?= number_format($model->policyAccident->amount_uzs, 2, '.', ' ') ?></span>
                                        <span class="currency"><?= Yii::t('policy', 'сўм'); ?></span>
                                    </div>
                                </div>

                                <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                    <div class="col-6 calculator-card__label fw-bold">
                                        <?= Yii::t('policy', 'Итого:'); ?>
                                    </div>
                                    <div class="col-6 calculator-card__value text-danger">
                                        <span
                                            id="policy_price"><?= number_format(($model->policyOrder->totalAmountPolicy), 2, '.', ' ') ?></span>
                                        <span class="currency"><?= Yii::t('policy', 'сўм'); ?></span>
                                    </div>
                                </div>

                            <?php else: ?>
                                <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                    <div class="col-6 calculator-card__label fw-bold">
                                        <?= Yii::t('policy', 'Period'); ?>
                                    </div>
                                    <div class="col-6 calculator-card__value text-danger">
                                        <span><?= date('d.m.Y', strtotime($model->start_date)) ?>
                                            <?php if (!($model instanceof PolicyOsgo && $model->product_type == PolicyOsgo::PRODUCT_MINIKASKO)): ?>
                                                - <?= date('d.m.Y', strtotime($model->end_date)) ?>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>

                            <?php endif; ?>


                        </div>
                    </div>

                    <div class="modal__container">
                        <div>
                            <div class="text-start payment-page__label">
                                <p class="fw-bold my-2"><?= Yii::t('policy', 'Оплатите через'); ?>:</p>
                            </div>
                            <div
                                class="row gap-2 gap-md-0">
                                <?php foreach ($payment_type_list as $key => $item): ?>
                                    <?php $uniqueId = 'qrcode-' . $key; ?>
                                    <div class="d-flex flex-column gap-2 col-md-3 col-sm-6 col-12 align-items-center border-dashed py-2">
                                        <label class="d-flex checkbox w-200 modal-img justify-content-center my-2" style="height: 60px">
                                            <a href="<?= $item['url'] ?>" target="_blank"
                                                class="d-flex align-items-center shadow p-3 bg-light rounded shadow-hover transition-ease-in-out card justify-content-center "
                                                style="width: 10rem;">
                                                <?= $item['name'] ?>
                                            </a>
                                        </label>
                                        <div id="<?= $uniqueId ?>" class="qrcode"></div>
                                        <div class="invoice-form">
                                            <?php if (!empty($model->company_id) && $model->company_id == Company::COMPANY_MY && in_array($key,PaymentTransaction::getPaymentTypeForInvoice())):?>

                                                <?php $form = ActiveForm::begin([
                                                    'id' => 'payment-subscribe-form-'.$key,
                                                    'options' => [
                                                        'data-pjax' => false
                                                    ]
                                                ]); ?>

                                                <div class="flex-row">
                                                    <div class="contact-us-page__left">
                                                        <?php
                                                        $title = Yii::t('policy','Telefon raqamga to`lovga hisob jo`natish');
                                                        ?>
                                                        <div class="branch__title"><?= $title ?></div>

                                                        <div class="contact-us-page__info mr-2">
                                                            <div class="modal__container">
                                                                <div class="field  modal__field modal__field my-1">
                                                                    <?php $label = $model->getAttributeLabel('app_phone');?>
                                                                    <?= $form->field($model, 'app_phone',['options' => ['class' => 'form-group']])->textInput([
                                                                        'maxlength' => true,
                                                                        'class' => 'field__input form-control mask-phone',
                                                                        'oninput' => 'this.value = this.value.toUpperCase()',
                                                                        'placeholder' => Yii::t('frontend','+998 (00) 000-00-00'),
                                                                    ])->label(false) ?>
                                                                </div>
                                                            </div>

                                                            <div class="field modal__field">
                                                                <div class="page-footer-button">
                                                                    <div class="form-group mt-2">
                                                                        <?= Html::hiddenInput('type',$key)?>
                                                                        <?= Html::submitButton(Yii::t('policy','Jo`natish'), ['class' => 'btn btn-success w-100']) ?>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>


                                                    </div>
                                                </div>

                                                <?php ActiveForm::end(); ?>
                                            <?php endif;?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <?php
                            $js = '';
                            foreach ($payment_type_list as $key => $item) {
                                $divId = 'qrcode-' . $key;
                                $url = addslashes($item['url']);
                                $js .= "if ('$url' !== '') {\n";
                                $js .= "    new QRCode(document.getElementById('$divId'), {\n";
                                $js .= "        text: '$url',\n";
                                $js .= "        width: 200,\n";
                                $js .= "        height: 200,\n";
                                $js .= "        correctLevel: QRCode.CorrectLevel.L\n";
                                $js .= "    });\n";
                                $js .= "}\n";
                            }
                            $this->registerJs($js);
                            $_id = $h;
                            $url = '/policy/check/status';
                            $urlAjax = '/policy/check/check-payment';
                            $_url = Url::to([$url, 'h' => $h,]);
                            $_urlAjax = Url::to([$urlAjax, 'h' => $h,]);
                            $is_tg_bot = !empty($model->botUser->t_id) ? 1 : 0;
                            $checkCoinsUrl = Url::to(['/agent/coin/check-new-coins', 'orderId' => $model->policyOrder->id]);
                            $isAgent = !Yii::$app->user->isGuest && !empty(User::checkIsAgent()) ? 1 : 0;
                            $js = <<<JS


$(function () {
    var coinAnimationShown = false; // Track if animation has been shown in this session
    
    // Helper to check if animation was already shown for this transaction
    function isAnimationShown(transactionId) {
        var shownAnimations = JSON.parse(localStorage.getItem('shownCoinAnimations') || '[]');
        return shownAnimations.includes(transactionId);
    }
    
    // Helper to mark animation as shown
    function markAnimationShown(transactionId) {
        var shownAnimations = JSON.parse(localStorage.getItem('shownCoinAnimations') || '[]');
        if (!shownAnimations.includes(transactionId)) {
            shownAnimations.push(transactionId);
            // Keep only last 100 transaction IDs to prevent localStorage bloat
            if (shownAnimations.length > 100) {
                shownAnimations = shownAnimations.slice(-100);
            }
            localStorage.setItem('shownCoinAnimations', JSON.stringify(shownAnimations));
        }
    }
    
    setInterval(function(){
        var response = myCheckTransAjaxCall('$_urlAjax','$h');
        if (response.status) {
            // Payment successful - check for coins if user is agent
            if ($isAgent && !coinAnimationShown) {
                $.ajax({
                    url: '$checkCoinsUrl',
                    type: 'GET',
                    success: function(coinResponse) {
                        if (coinResponse.success && coinResponse.newCoins > 0) {
                            // Check if animation was already shown for this transaction
                            if (isAnimationShown(coinResponse.transactionId)) {
                                // Animation already shown, just redirect
                                if ($is_tg_bot) {
                                    window.Telegram.WebApp.close();
                                }
                                window.location.href = "$_url";
                            } else {
                                // Show animation and mark as shown
                                coinAnimationShown = true;
                                markAnimationShown(coinResponse.transactionId);
                                startCoinAnimation(coinResponse.newCoins, coinResponse.totalBalance, function() {
                                    // Redirect after animation completes
                                    if ($is_tg_bot) {
                                        window.Telegram.WebApp.close();
                                    }
                                    window.location.href = "$_url";
                                });
                            }
                        } else {
                            // No coins, just redirect normally
                            if ($is_tg_bot) {
                                window.Telegram.WebApp.close();
                            }
                            window.location.href = "$_url";
                        }
                    },
                    error: function() {
                        // On error, just redirect
                        if ($is_tg_bot) {
                            window.Telegram.WebApp.close();
                        }
                        window.location.href = "$_url";
                    }
                });
            } else {
                // Not an agent or animation already shown, redirect normally
                if ($is_tg_bot) {
                    window.Telegram.WebApp.close();
                }
                window.location.href = "$_url";
            }
        } else {
            console.log(response);
        }
    }, 10000);
    
    // Coin animation function (only included if user is agent)
    if ($isAgent) {
        function startCoinAnimation(amount, newTotal, callback) {
            // Create animation container if not exists
            var container = $('#coin-animation-container');
            if (container.length === 0) {
                container = $('<div id="coin-animation-container" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 9999;"></div>');
                $('body').append(container);
            }
            
            const target = $('#agent-coin-display img');
            if (target.length === 0) {
                // No target, skip animation and call callback
                if (callback) callback();
                return;
            }
            
            container.show();
            
            const targetPos = target.offset();
            const targetWidth = target.width();
            const targetHeight = target.height();
            const targetCenterX = targetPos.left + targetWidth / 2;
            const targetCenterY = targetPos.top + targetHeight / 2;
            
            const startX = window.innerWidth / 2;
            const startY = window.innerHeight / 2;
            
            const coinCount = Math.min(amount, 20);
            var completedCoins = 0;
            
            for (let i = 0; i < coinCount; i++) {
                setTimeout(() => {
                    const coin = $('<img src="/img/coin-gold.png" onerror="this.src=\'https://cdn-icons-png.flaticon.com/512/217/217853.png\'">');
                    coin.css({
                        position: 'absolute',
                        left: startX + (Math.random() * 100 - 50) + 'px',
                        top: startY + (Math.random() * 100 - 50) + 'px',
                        width: '50px',
                        height: '50px',
                        opacity: 0,
                        transform: 'scale(0.5)',
                        transition: 'all 1s cubic-bezier(0.68, -0.55, 0.265, 1.55)'
                    });
                    
                    container.append(coin);
                    
                    setTimeout(() => {
                        coin.css({
                            opacity: 1,
                            transform: 'scale(1)'
                        });
                        
                        setTimeout(() => {
                            coin.css({
                                left: targetCenterX + 'px',
                                top: targetCenterY + 'px',
                                width: '20px',
                                height: '20px',
                                opacity: 0,
                                transition: 'all 0.8s ease-in'
                            });
                            
                            setTimeout(() => {
                                coin.remove();
                                completedCoins++;
                                if (completedCoins === coinCount) {
                                    $('#coin-balance-value').text(newTotal.toLocaleString('ru-RU').replace(/,/g, ' '));
                                    $('#agent-coin-display').addClass('animate__animated animate__pulse');
                                    setTimeout(() => {
                                        $('#agent-coin-display').removeClass('animate__animated animate__pulse');
                                        container.hide();
                                        if (callback) callback();
                                    }, 1000);
                                }
                            }, 800);
                        }, 1000 + (i * 100));
                    }, 50);
                }, i * 150);
            }
            
            const earnedText = $('<div class="earned-text">+' + amount + ' Coins!</div>');
            earnedText.css({
                position: 'absolute',
                left: '50%',
                top: '40%',
                transform: 'translate(-50%, -50%)',
                color: '#FFD700',
                fontSize: '48px',
                fontWeight: 'bold',
                textShadow: '2px 2px 4px rgba(0,0,0,0.5)',
                opacity: 0,
                transition: 'all 0.5s ease-out',
                zIndex: 10000
            });
            
            container.append(earnedText);
            
            setTimeout(() => {
                earnedText.css({
                    opacity: 1,
                    top: '35%'
                });
                
                setTimeout(() => {
                    earnedText.css({
                        opacity: 0,
                        top: '30%'
                    });
                    setTimeout(() => earnedText.remove(), 500);
                }, 2000);
            }, 100);
        }
    }
});
JS;
                            $this->registerJs($js);

                            ?>
                        </div>
                    </div>

                </div>
            </div>
            <div class="row align-items-center mx-0 modal__container mt-3 w-100"><!--modal__mid-->
                <div class="col-xl-6 col-lg-6 col-md-6 field col-12  modal__field ms-auto  order-1 order-md-1">
                    <?= Html::a(Yii::t('policy', 'Проверить оплату'), Url::current(), ['class' => 'cursor-pointer btn btn-primary mt-md-2 w-100 mt-2 run-loader rounded-3',]) ?>
                </div>
                <div class="col-xl-6 col-lg-6 col-md-6 field col-12  modal__field ms-auto  order-2 order-md-1">
                    <?= Html::a(Yii::t('policy', 'Служба поддержки'), 'https://t.me/webpolisbot', ['target' => '_blank', 'class' => 'cursor-pointer btn btn-secondary mt-md-2 w-100 mt-2 rounded-3',]) ?>
                </div>
            </div>
        </div>
</main>
