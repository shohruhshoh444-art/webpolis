<?php

use common\library\payment\models\PaymentTransaction;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\Breadcrumbs;

/* @var $this yii\web\View */
/* @var $model \backend\modules\policy\models\PolicyOsgo */
/* @var $form yii\widgets\ActiveForm */
/* @var $response array */
/* @var $h array */

$this->title = Yii::t('policy','Policy info');
$this->params['breadcrumbs'][] = $this->title;

?>

<main class="middle">
    <div class="check-policy-page">

        <div class="container">
            <?= Breadcrumbs::widget([
                'homeLink' => [
                    'label' => Yii::t('policy','Home page'),
                    'url' => Yii::$app->homeUrl,
                ],
                'links' => isset($this->params['breadcrumbs']) ? $this->params['breadcrumbs'] : [],
                'itemTemplate' => "<li  class='breadcrumbs__item'>{link}</li>\n",
                'activeItemTemplate' => "<li  class='breadcrumbs__item breadcrumbs__item--active'>{link}</li>\n",
            ]) ?>
        </div>
        <div class="container">
            <h1 class="title title--center news__title"><?= $this->title ?></h1>

            <div class="flex-center-block mb-3">



                <?php if (!empty($model->policyOrder) && $model->policyOrder->payment_status == PaymentTransaction::STATUS_PAYMENT_PAID):?>
                    <div class="small-block">
                        <table class="table">
                            <?php if (!empty($model->policy_series)):?>
                                <tr>
                                    <th class="text-left"><?= Yii::t('policy','Policy number')?></th>
                                    <td><?= $model->policy_series ?> <?= $model->policy_number ?></td>
                                </tr>
                            <?php endif;?>
                            <?php if (!empty($model->app_phone)):?>
                                <tr>
                                    <th class="text-left"><?= Yii::t('policy','Phone')?></th>
                                    <td>+<?= $model->app_phone ?></td>
                                </tr>
                            <?php endif;?>
                            <?php if (!empty($h)):?>
                                <tr>
                                    <th class="text-left"><?= Yii::t('policy','Download policy')?></th>
                                    <?php if ($model->formName() == 'PolicyOsgo') :?>
                                        <td>
                                            <a href="<?= $model->downloadPolicyFondUrl?>?id=<?= $model->uuid_fond?>" target="_blank">
                                                <?= Yii::t('policy','Download'); ?>
                                            </a>
                                        </td>
                                    <?php else:?>
                                        <td>
                                            <a href="<?= Url::to(['/policy/default/download','h' => $h], 'https')?>">
                                                <?= Yii::t('policy','Download'); ?>
                                            </a>
                                        </td>
                                    <?php endif;?>
                                </tr>
                            <?php endif;?>

                        </table>
                    </div>
                <?php else:?>
                    <div class="">
                        <div class="alert alert-danger">
                            <p class="mb-1"><b><?=Yii::t('policy','Policy not payed yet')?></b></p>
                            <ul class="mb-0 ps-3">
                                <?php if (empty($model->ins_anketa_id)): ?>
                                    <li><?= Yii::t('policy', 'Anketa sug‘urta kompaniyasida hali ro‘yxatdan o‘tmagan (Anketa ID yo‘q).') ?></li>
                                <?php endif; ?>

                                <?php if (strtotime($model->start_date) < strtotime(date('Y-m-d'))): ?>
                                    <li><?= Yii::t('policy', 'Polis boshlanish sanasi o‘tib ketgan ({date}). Iltimos, sanani yangilang.', ['date' => date('d.m.Y', strtotime($model->start_date))]) ?></li>
                                <?php endif; ?>

                                <?php if (!empty($response['ERROR_MESSAGE'])): ?>
                                    <li><?= $response['ERROR_MESSAGE'] ?></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        <div class="row align-items-center mx-0 modal__container mt-3 w-100"><!--modal__mid-->
                            <div class="col-xl-6 col-lg-6 col-md-6 field col-12  modal__field ms-auto  order-1 order-md-1">
                                <?= Html::a(Yii::t('policy', 'Проверить оплату'), Url::current(), ['class' => 'cursor-pointer btn btn-danger mt-md-2 w-100 mt-2 run-loader rounded-3',]) ?>
                            </div>
                            <div class="col-xl-6 col-lg-6 col-md-6 field col-12  modal__field ms-auto  order-2 order-md-1">
                                <?= Html::a(Yii::t('policy', 'Служба поддержки'), '', ['target' => '_blank', 'class' => 'cursor-pointer btn btn-secondary  mt-md-2 w-100 mt-2 rounded-3',]) ?>
                            </div>
                        </div>
                    </div>
                <?php endif;?>
            </div>
        </div>
    </div>
</main>
