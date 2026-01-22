<?php

use common\library\payment\models\PaymentTransaction;
use common\models\User;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model \backend\modules\policy\models\PolicyOsgo */
/* @var $form yii\widgets\ActiveForm */
/* @var $response array */
/* @var $h array */

$this->title = Yii::t('policy', 'Policy info');
$this->params['breadcrumbs'][] = $this->title;

?>

<main class="middle">
    <div class="check-policy-page">
        <div class="container">

            <div class="flex-center-block mb-3">

                <?php if (!empty($model->policyOrder) && $model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID): ?>
                    <div class="small-block">
                        <table class="table">
                            <?php if (!empty($model->policy_series)): ?>
                                <tr>
                                    <th class="text-left"><?= Yii::t('policy', 'Policy number') ?></th>
                                    <td><?= $model->policy_series ?> <?= $model->policy_number ?></td>
                                </tr>
                            <?php endif; ?>
                            <?php if (!empty($model->vehicle_gov_number)): ?>
                                <tr>
                                    <th class="text-left"><?= $model->getAttributeLabel('vehicle_gov_number') ?></th>
                                    <td><?= $model->vehicle_gov_number ?></td>
                                </tr>
                            <?php elseif (!empty($model->app_phone)): ?>
                                <tr>
                                    <th class="text-left"><?= Yii::t('policy', 'Phone') ?></th>
                                    <td>+<?= $model->app_phone ?></td>
                                </tr>
                            <?php endif; ?>
                            <?php if (!empty($h)): ?>
                                <tr>
                                    <th class="text-left"><?= Yii::t('policy', 'Download policy') ?></th>
                                    <?php if ($model->formName() == 'PolicyOsgo') : ?>
                                        <td>
                                            <a href="<?= $model->getDownloadPolicyPdfLocalUrl() ?>" target="_blank">
                                                <?= Yii::t('policy', 'Download'); ?>
                                            </a>
                                        </td>
                                    <?php elseif ($model->formName() == 'PolicyTravel'): ?>
                                        <td>
                                            <a href="https://openapi.ksc.uz/p/<?= $model->ins_policy_id ?>/<?= $model->ins_anketa_id ?>" target="_blank" class="s-custom-btn s-custom-primary btn--sm s-custom-btn--icon text-capitalize">
                                                <?= Yii::t('policy', 'Download'); ?>
                                            </a>
                                        </td>
                                    <?php elseif ($model->formName() == 'PolicyAccident'): ?>
                                        <td>
                                            <a href="https://openapi.ksc.uz/p/<?= $model->ins_policy_id ?>/<?= $model->ins_anketa_id ?>" target="_blank" class="s-custom-btn s-custom-primary btn--sm s-custom-btn--icon text-capitalize">
                                                <?= Yii::t('policy', 'Download'); ?>
                                            </a>
                                        </td>
                                    <?php else: ?>
                                        <td>
                                            <a href="<?= Url::to(['/policy/default/download', 'h' => $h], 'https') ?>">
                                                <?= Yii::t('policy', 'Download'); ?>
                                            </a>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                                <?php if ($model->formName() == 'PolicyOsgo' && !empty($model->policyAccident) && !empty($model->policyAccident->policy_series)): ?>
                                    <tr>
                                        <th class="text-left"><?= Yii::t('policy', 'Download Document policy') ?></th>
                                        <td>
                                            <a href="https://openapi.ksc.uz/p/<?= $model->policyAccident->ins_policy_id ?>/<?= $model->policyAccident->ins_anketa_id ?>" target="_blank" class="s-custom-btn s-custom-primary btn--sm s-custom-btn--icon text-capitalize mt-4">
                                                <?= Yii::t('policy', 'Download'); ?>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endif; ?>

                        </table>
                    </div>
                <?php else: ?>
                    <div class="">
                        <div class="alert alert-danger">
                            <?= Yii::t('policy', 'Policy not payed yet') ?>
                        </div>
                    </div>
                    <?php
                    $_id = $h;
                    $url = '/policy/check/status';
                    $urlAjax = '/policy/check/check-payment';
                    $_url = Url::to([$url, 'h' => $h,]);
                    $_urlAjax = Url::to([$urlAjax, 'h' => $h,]);
                    $js = <<<JS

$(function () {
    setInterval(function(){
        var response = myCheckTransAjaxCall('$_urlAjax','$h');
        if (response.status) {
            window.location.href = "$_url";
        } else {
            console.log(response);
        }
    }, 5000);
});
JS;
                    $this->registerJs($js);

                    ?>
                <?php endif; ?>

                <?php if (!Yii::$app->user->isGuest && !empty(User::checkIsAgent()) && !empty($model->policyOrder)): ?>
                    <!-- Coin Animation Container -->
                    <div id="coin-animation-container" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 9999; display: none;"></div>

                    <?php
                    $checkCoinsUrl = Url::to(['/agent/coin/check-new-coins', 'orderId' => $model->policyOrder->id]);
                    $coinAnimationJs = <<<JS
                    $(function() {
                        // Check for new coins
                        $.ajax({
                            url: '$checkCoinsUrl',
                            type: 'GET',
                            success: function(response) {
                                console.log("Hi")
                                console.log(response)
                                if (response.success && response.newCoins > 0) {
                                    startCoinAnimation(response.newCoins, response.totalBalance);
                                }
                            }
                        });
                        
                        function startCoinAnimation(amount, newTotal) {
                            const container = $('#coin-animation-container');
                            const target = $('#agent-coin-display img'); // Target the coin icon in navbar
                            
                            if (target.length === 0) return;
                            
                            container.show();
                            
                            const targetPos = target.offset();
                            const targetWidth = target.width();
                            const targetHeight = target.height();
                            const targetCenterX = targetPos.left + targetWidth / 2;
                            const targetCenterY = targetPos.top + targetHeight / 2;
                            
                            // Center of screen
                            const startX = window.innerWidth / 2;
                            const startY = window.innerHeight / 2;
                            
                            // Create coins
                            const coinCount = Math.min(amount, 20); // Max 20 coins for animation
                            
                            for (let i = 0; i < coinCount; i++) {
                                setTimeout(() => {
                                    const coin = $('<img src="/themes/v1/img/coin-gold.png" onerror="this.src=\'https://cdn-icons-png.flaticon.com/512/217/217853.png\'">');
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
                                    
                                    // Animate appearing
                                    setTimeout(() => {
                                        coin.css({
                                            opacity: 1,
                                            transform: 'scale(1)'
                                        });
                                        
                                        // Animate moving to target
                                        setTimeout(() => {
                                            coin.css({
                                                left: targetCenterX + 'px',
                                                top: targetCenterY + 'px',
                                                width: '20px',
                                                height: '20px',
                                                opacity: 0,
                                                transaction: 'all 0.8s ease-in'
                                            });
                                            
                                            // Cleanup
                                            setTimeout(() => {
                                                coin.remove();
                                                if (i === coinCount - 1) {
                                                    // Update balance text at the end
                                                    $('#coin-balance-value').text(newTotal.toLocaleString('ru-RU').replace(/,/g, ' '));
                                                    
                                                    // Add pulse effect to balance
                                                    $('#agent-coin-display').addClass('animate__animated animate__pulse');
                                                    setTimeout(() => {
                                                        $('#agent-coin-display').removeClass('animate__animated animate__pulse');
                                                        container.hide();
                                                    }, 1000);
                                                }
                                            }, 800);
                                        }, 1000 + (i * 100)); // Delay move
                                    }, 50);
                                }, i * 150); // Stagger start
                            }
                            
                            // Show "Earned +X Coins" text in center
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
                    });
JS;
                    $this->registerJs($coinAnimationJs);
                    ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
