<?php

use backend\modules\policy\models\PolicyAccident;
use backend\modules\policy\models\PolicyTravel;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyOsgo */
/* @var $order backend\modules\policy\models\PolicyOrder */
/* @var $h string */
/* @var $availableBalance float */
/* @var $totalEarnings float */
/* @var $totalSpending float */

$this->title = Yii::t('policy', 'Balansedan to`lashni tasdiqlash');
$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Payment'), 'url' => ['/payment/payment/index', 'h' => $h]];
$this->params['breadcrumbs'][] = $this->title;
?>

<main class="middle">
    <div class="policy-payment">
        <div class="container mt-3 pt-3">
            <div class="flex-center-block bg-white p-4 rounded-3 payment-page__container mb-3">
                
                <!-- Header -->
                <div class="text-center mb-4">
                    <h3 class="fw-bold text-primary">
                        <i class="bx bx-wallet"></i>
                        <?= Yii::t('policy', 'Balansdan to`lash') ?>
                    </h3>
                    <p class="text-muted"><?= Yii::t('policy', 'Balansedan to`lashni tasdiqlang') ?></p>
                </div>

                <!-- Order Details -->
                <div class="payment-page__container">
                    <div class="payment-page">
                        <div class="payment-page__info modal-cont-alt">
                            <h5 class="fw-bold mb-3"><?= Yii::t('policy', 'Buyurtma tafsilotlari') ?></h5>

                            <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                <div class="col-6 calculator-card__label fw-bold">
                                    <?= Yii::t('policy', 'Anketa ID'); ?>
                                </div>
                                <div class="col-6 calculator-card__value text-danger">
                                    <span><?= $model->ins_anketa_id; ?></span>
                                </div>
                            </div>

                            <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                <div class="col-6 calculator-card__label fw-bold">
                                    <?= Yii::t('policy', 'FIO'); ?>
                                </div>
                                <?php if ($model instanceof PolicyTravel || $model instanceof PolicyAccident): ?>
                                    <div class="col-6 calculator-card__value text-danger">
                                        <span><?= $model->appFullName ?></span>
                                    </div>
                                <?php else: ?>
                                    <div class="col-6 calculator-card__value text-danger">
                                        <span><?= $model->owner_orgname ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                <div class="col-6 calculator-card__label fw-bold">
                                    <?= Yii::t('policy', 'Polis narxi'); ?>
                                </div>
                                <div class="col-6 calculator-card__value text-danger fw-bold">
                                    <span><?= number_format($order->total_amount, 2, '.', ' ') ?></span>
                                    <span class="currency"><?= Yii::t('policy', 'сўм'); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Balance Information -->
                        <div class="payment-page__info modal-cont-alt mt-4">
                            <h5 class="fw-bold mb-3"><?= Yii::t('policy', 'Sizning balansingiz') ?></h5>

                            <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                <div class="col-6 calculator-card__label">
                                    <?= Yii::t('policy', 'Jami daromadingiz'); ?>
                                </div>
                                <div class="col-6 calculator-card__value text-success">
                                    <span><?= number_format($totalEarnings, 2, '.', ' ') ?></span>
                                    <span class="currency"><?= Yii::t('policy', 'сўм'); ?></span>
                                </div>
                            </div>

                            <div class="calculator-card__item row g-2 pb-1 mb-2 border-bottom">
                                <div class="col-6 calculator-card__label">
                                    <?= Yii::t('policy', 'Qilgan jami sarfingiz'); ?>
                                </div>
                                <div class="col-6 calculator-card__value text-warning">
                                    <span><?= number_format($totalSpending, 2, '.', ' ') ?></span>
                                    <span class="currency"><?= Yii::t('policy', 'сўм'); ?></span>
                                </div>
                            </div>

                            <div class="calculator-card__item row g-2 pb-1 mb-3 border-bottom">
                                <div class="col-6 calculator-card__label fw-bold">
                                    <?= Yii::t('policy', 'Mavjud balans'); ?>
                                </div>
                                <div class="col-6 calculator-card__value text-primary fw-bold">
                                    <span><?= number_format($availableBalance, 2, '.', ' ') ?></span>
                                    <span class="currency"><?= Yii::t('policy', 'сўм'); ?></span>
                                </div>
                            </div>

                            <div class="calculator-card__item row g-2 pb-1 mb-2 bg-light p-2 rounded">
                                <div class="col-6 calculator-card__label fw-bold">
                                    <?= Yii::t('policy', 'To`lovdan keyingi balans'); ?>
                                </div>
                                <div class="col-6 calculator-card__value fw-bold <?= ($availableBalance - $order->total_amount) >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <span><?= number_format($availableBalance - $order->total_amount, 2, '.', ' ') ?></span>
                                    <span class="currency"><?= Yii::t('policy', 'сўм'); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="row align-items-center mx-0 modal__container mt-4 w-100">
                    <?= Html::beginForm(['balance-confirm', 'h' => $h], 'post', ['class' => 'row g-2 w-100']) ?>
                        <?= Html::hiddenInput('confirm', '1') ?>
                        
                        <div class="col-md-6 field modal__field">
                            <?= Html::a(
                                Yii::t('policy', 'Bekor qilish'),
                                ['/payment/payment/index', 'h' => $h],
                                ['class' => 'btn btn-secondary w-100 rounded-3']
                            ) ?>
                        </div>
                        
                        <div class="col-md-6 field modal__field">
                            <?= Html::submitButton(
                                '<i class="bx bx-check-circle"></i> ' . Yii::t('policy', 'To`lovni tasdiqlash'),
                                [
                                    'class' => 'btn btn-success w-100 rounded-3',
                                    'data-confirm' => Yii::t('policy', '{amount} miqdordagi to`lovni to`lashni tasdiqlaysizmi?', [
                                        'amount' => number_format($order->total_amount, 2, '.', ' ') . ' ' . Yii::t('policy', 'сўм')
                                    ])
                                ]
                            ) ?>
                        </div>
                    <?= Html::endForm() ?>
                </div>

                <!-- Help Text -->
                <div class="alert alert-info mt-3">
                    <i class="bx bx-info-circle"></i>
                    <?= Yii::t('policy', 'Tasdiqlaganingizdan keyin to`lov balans hisobingizdan yechiladi va polis shakllantiriladi.') ?>
                </div>

            </div>
        </div>
    </div>
</main>
