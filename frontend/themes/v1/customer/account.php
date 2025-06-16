<?php

use frontend\controllers\CustomerController;
use kartik\file\FileInput;
use yii\bootstrap\ActiveForm;
use yii\bootstrap\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model \frontend\models\Account */
/* @var $modelOrders \frontend\models\Account */

$this->title = Yii::t('frontend', 'Учетная запись');
$this->params['breadcrumbs'][] = $this->title;

/*dd($modelOrders);*/
?>
<!--================ EDIT MODAL | Shohrux ================-->
<div class="modal fade" id="exampleModalEdit" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-body bg-white rounded-4 p-md-5 p-4">
                <div class="container-sm container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <?php $form = ActiveForm::begin(['id' => 'form-account-update', 'options' => ['class' => '', 'enctype' => 'multipart/form-data']]); ?>

                            <div class="mb-3">
                                <?= $form->field($model, 'firstName', ['labelOptions' =>
                                    ['class' => 'form-label fs-base']])->textInput(['class' => 'form-control form-control-lg', 'autofocus' => true])->label(false) ?>
                            </div>
                            <div class="mb-3">
                                <?= $form->field($model, 'lastName', ['labelOptions' =>
                                    ['class' => 'form-label fs-base']])->textInput(['class' => 'form-control form-control-lg'])->label(false) ?>
                            </div>
                            <div class="d-flex w-100 column-gap-2">
                                <button type="button" data-bs-dismiss="modal"
                                        aria-label="Close"
                                        class="w-50 text-primary bg-transparent border border-1 border-primary rounded-3 fs-7 fw-bold py-2 px-4 mt-2">
                                    <?= Yii::t('frontend', 'Chiqish') ?>
                                </button>
                                <?= Html::submitButton(Yii::t('frontend', 'Сохранить'), ['class' => 'w-50 btn-primary fs-7 fw-bold py-2 px-4 mt-2 rounded-3', 'name' => 'update-button']) ?>
                            </div>
                            <?php ActiveForm::end(); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!--================ PROFILE | Shohrux ================-->
<section class="profile py-5">
    <div class="container px-xl-5 row-gap-5">
        <div class="d-flex flex-wrap justify-content-md-between justify-content-center align-items-center column-gap-2 row-gap-3 mx-xl-5 px-xl-4 mb-5">
            <div class="d-flex column-gap-4">
                <div class="d-flex flex-column justify-content-center">
                    <h5 class="fs-4 text-black fw-bold">
                        <?= !empty($model->firstName) ? $model->firstName : 'User' ?>
                    </h5>

                    <?php if (!empty($model->phone)) : ?>
                        <p class="fs-7 fw-normal text-gray my-2 d-flex align-items-center gap-2">
                            <i class='bx bx-phone-call bx-sm'></i>
                            <?= mask_to_phone_format($model->phone) ?>
                        </p>
                    <?php else: ?>
                        <p class="fs-7 fw-normal text-gray my-2 fst-italic d-flex align-items-center gap-2">
                            <?= Yii::t('', '(telefon raqami kiritilmagan)') ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex align-items-center column-gap-3">
                <a href="#!" data-bs-toggle="modal" data-bs-target="#exampleModalEdit"
                   class="fs-7 d-flex align-items-center text-primary fw-bold border border-1 border-primary rounded-3 py-2 px-4"><img
                            src="/themes/v1/images/oson/svg/pencil.svg" class="me-2" alt="Pencil">
                    <?= Yii::t('frontend', 'Tahrirlash') ?>
                </a>
                <?= Html::a('<i class="bx bx-log-out fs-xl opacity-60 me-2"></i>' . Yii::t('frontend', 'Chiqish'),
                    ['/site/logout'], ['data-method' => 'POST', 'class' => 'fs-7 d-flex align-items-center text-danger fw-bold border border-1 border-danger rounded-3 py-2 px-4']) ?>
            </div>
        </div>
        <div class="mx-xl-5 px-xl-4">
            <div class="d-flex flex-column justify-content-md-between justify-content-center bg-white primary-shadow rounded-4 row-gap-4 p-5">
                <h4 class="fw-bold text-black fs-5 text-center text-sm-start">
                    <?= Yii::t('frontend', 'Sug\'urta ma\'lumotlari') ?>:
                </h4>
                <?php if (!empty($modelOrders)) : ?>
                    <?php foreach ($modelOrders as $key => $modelOrder): ?>
                        <div class="d-flex align-items-center flex-wrap justify-content-lg-between justify-content-center row-gap-4 column-gap-2 my-3">
                            <div class="d-flex flex-wrap justify-content-center column-gap-3 row-gap-4">
                                <div class="d-flex justify-content-center align-items-center primary-shadow p-lg-5 p-md-4 p-sm-2 p-4 rounded-3">
                                    <img class="w-100" src="<?= $modelOrder->company->logo; ?>" alt="Avatar">
                                </div>
                                <div class="d-flex flex-column justify-content-center align-items-center align-items-sm-start row-gap-2"<?= ($modelOrder->status === CustomerController::STATUS_ACTIVE) ? 'style="width: 320px; max-width: 100%;"' : '' ?> >
                                    <h5 class="fs-5 text-black fw-bold d-flex align-items-center column-gap-2">
                                        <!-- TODO: OSAGO bu yerda static holatda agar product osogodan boshqasi bo'lsa bu yerdagi -->
                                        <!-- TODO: product nomi OSOGO ligicha qolib ketishi mumkin -->
                                        <?= Yii::t('policy', 'OSAGO') ?>
                                        <?php $date = Yii::$app->formatter->asDatetime('now', 'php:Y-m-d H:i:s'); ?>

                                        <?php if ($modelOrder->status === CustomerController::STATUS_INACTIVE) : ?>

                                            <?php if ($modelOrder->end_date < $date) : ?>
                                                <span style="background: darkred;"
                                                      class="fw-normal text-white fs-8 rounded-2 px-2 py-1">
                                                <?= Yii::t('frontend', 'Muddati o\'tgan') ?>
                                            </span>
                                            <?php else: ?>
                                                <span style="background: #ccc;"
                                                      class="fw-normal text-white fs-8 rounded-2 px-2 py-1">
                                                <?= Yii::t('frontend', 'Nofaol') ?>
                                            </span>
                                            <?php endif; ?>
                                        <?php else: ?>

                                            <?php if ($modelOrder->end_date < $date) : ?>
                                                <span style="background: darkred;"
                                                      class="fw-normal text-white fs-8 rounded-2 px-2 py-1">
                                                <?= Yii::t('frontend', 'Muddati o\'tgan') ?>
                                            </span>
                                            <?php else: ?>
                                                <span style="background: #22C55E;"
                                                      class="fw-normal text-white fs-8 rounded-2 px-2 py-1">
                                                <?= Yii::t('frontend', 'Faol') ?>
                                            </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </h5>
                                    <p class="fs-7 fw-normal text-gray">
                                        <?= $modelOrder->vehicle_model_name; ?>
                                        /
                                        <?= $modelOrder->vehicle_gov_number; ?>
                                    </p>
                                    <p class="fs-7 fw-normal text-gray">
                                        <?= $modelOrder->getFullPolicyNumber(); ?>
                                    </p>
                                    <p class="fs-7 fw-normal text-gray">
                                    <span class="mask-date">
                                        <?= Yii::$app->formatter->asDate($modelOrder->start_date, 'dd.MM.Y') ?>
                                    </span>
                                        -
                                        <span class="mask-date">
                                        <?= Yii::$app->formatter->asDate($modelOrder->end_date, 'dd.MM.Y') ?>
                                    </span>
                                    </p>
                                </div>
                            </div>
                            <?php if ($modelOrder->status === CustomerController::STATUS_ACTIVE) : ?>
                                <div class="d-flex align-items-start">
                                    <a href="
<!--                                    --><?php //= $modelOrder->sendNewPolicyInfoMessage() ?>
"
                                       class="fs-7 d-flex align-items-center text-primary fw-bold border border-1 border-primary rounded-3 py-2 px-4">
                                        <img src="/themes/v1/images/oson/svg/download.svg" class="me-2" alt="Pencil">
                                        <?= Yii::t('frontend', 'Yuklab olish') ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <div class="d-flex flex-wrap flex-column align-items-center justify-content-center gap-2">
                        <span class="text-secondary-emphasis fs-4 fst-italic">
                            <?= Yii::t('frontend', '(Sizda hech qanday sug\'urta mavjud emas!)') ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>