<?php

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\policy\models\PolicyOsgo;
use frontend\modules\policy\assets\OsgoAsset;
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\widgets\Breadcrumbs;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyOsgo */
/* @var $modelPaymentForm \frontend\models\PaymentForm */

OsgoAsset::register($this);
$this->title = Yii::t('policy', 'Проверьте данные');
//$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Calculate Policy'), 'url' => ['calculate']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);

?>

<?php if (!empty($modelPage->body)):?>
    <?php $this->params['footer_text'] = $modelPage->body; ?>
<?php endif;?>

<?php if (!empty($modelPage->image)):?>
    <?php $this->params['header_bg_image'] = $modelPage->image; ?>
<?php endif;?>

<main class="middle">
    <div class="policy-page">
        <div class="container">

            <div class="flex-center-block mb-3">

                <?php $form = ActiveForm::begin([
                    'action' =>['gas/confirm','h' => _model_encrypt($model)],
                    'id' => 'policy-osgo-form-approve',
                    'options' => [
                        'data-pjax' => false,
                        'class' => 'v-form',
                    ]
                ]); ?>
                <div class="policy-driver-view calculator-card mt-5 overflow-hidden">
                    <div class="bg-white rounded-4 p-3 table-responsive">
                        <table class="table table-striped table-bordered detail-view">
                            <?php if ($model->owner_fy == PolicyOsgo::LEGAL_TYPE_FIZ):?>
                            <tr>
                                <th colspan="2" class="text-center fs-md bg-light text-dark py-3"><?=Yii::t('policy','Ваши данные')?></th>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','Полное имя')?>
                                </th>
                                <td class="text-muted">
                                    <?= $model->appFullName; ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','Дата рождения')?>
                                </th>
                                <td class="text-muted">
                                    <?= (!empty($model->app_birthday) && strtotime($model->app_birthday)) ? date('d.m.Y', strtotime($model->app_birthday)) : ''; ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','Паспорт / ID карта')?>
                                </th>
                                <td class="text-muted">
                                    <?= $model->appFullPassNumber; ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','ПИНФЛ')?>
                                </th>
                                <td class="text-muted">
                                    <?= $model->app_pinfl; ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','Область')?>
                                </th>
                                <td class="text-muted">
                                    <?php
                                    $region = HandbookFondRegion::_getByInsId($model->app_region);
                                    echo $region ? $region->shortName : $model->app_region;
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','Район')?>
                                </th>
                                <td class="text-muted">
                                    <?php
                                    $district = HandbookFondRegion::_getByInsId($model->app_district);
                                    echo $district ? $district->shortName : $model->app_district;
                                    ?>
                                </td>
                            </tr>
                            <?php endif;?>
                            <tr>
                                <th colspan="2" class="text-center fs-md bg-light text-dark py-3"><?=Yii::t('policy','Владелец транспортного средства')?></th>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','Полное имя')?>
                                </th>
                                <td class="text-muted">
                                    <?= $model->owner_orgname; ?>
                                </td>
                            </tr>
                            <?php if ($model->owner_fy == PolicyOsgo::LEGAL_TYPE_FIZ):?>
                                <tr>
                                    <th class="fw-bold text-dark">
                                        <?=Yii::t('policy','Паспорт / ID карта')?>
                                    </th>
                                    <td class="text-muted">
                                        <?= $model->ownerFullPassNumber; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th class="fw-bold text-dark">
                                        <?=Yii::t('policy','ПИНФЛ')?>
                                    </th>
                                    <td class="text-muted">
                                        <?= $model->owner_pinfl; ?>
                                    </td>
                                </tr>
                            <?php else:?>
                                <tr>
                                    <th class="fw-bold text-dark">
                                        <?=Yii::t('policy','Номер телефона')?>
                                    </th>
                                    <td class="text-muted">
                                        <?= mask_to_phone_format($model->app_phone); ?>
                                    </td>
                                </tr>

                                <tr>
                                    <th class="fw-bold text-dark">
                                        <?=Yii::t('policy','ИНН')?>
                                    </th>
                                    <td class="text-muted">
                                        <?= $model->owner_inn; ?>
                                    </td>
                                </tr>
                            <?php endif;?>


                            <tr>
                                <th colspan="2" class="text-center fs-md bg-light text-dark py-3"><?=Yii::t('policy','Информация о транспортном средстве')?></th>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','Тип, марка и модель ТС')?>
                                </th>
                                <td class="text-muted">
                                    <?= $model->getVehicleTypesList($model->vehicle_type_id); ?>, <?= $model->vehicle_model_name?>
                                </td>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','Год изготовления')?>
                                </th>
                                <td class="text-muted">
                                    <?= $model->vehicle_issue_year; ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','Государственный регистрационный номер')?>
                                </th>
                                <td class="text-muted">
                                    <?= $model->vehicle_gov_number; ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','Номер кузова (шасси) ТС')?>
                                </th>
                                <td class="text-muted">
                                    <?= $model->vehicle_body_number; ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','Номер двигателя ТС')?>
                                </th>
                                <td class="text-muted">
                                    <?= $model->vehicle_engine_number; ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','Технический паспорт	')?>
                                </th>
                                <td class="text-muted">
                                    <?= $model->fullTechPassNumber; ?> <?php if (!empty($model->tech_pass_issue_date) && strtotime($model->tech_pass_issue_date)): ?>(<?= date('d.m.Y', strtotime($model->tech_pass_issue_date))?>)<?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="fw-bold text-dark">
                                    <?=Yii::t('policy','Period')?>
                                </th>
                                <td class="text-muted">
                                    <?= $model->start_date ?> - <?= $model->end_date ?>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="row align-items-center mx-0 modal__container mt-5 w-100"><!--modal__mid-->
                        <div class="col-xl-6 col-lg-6 col-md-6 col-12 field  modal__field d-flex justify-content-center me-auto"><!--modal__field-col-->
                            <?= Html::a(Yii::t('policy', 'Изменить данные'), ['/policy/gas/form', 'h' => _model_encrypt($model)], ['class' => 's-custom-btn s-custom-link cursor-pointer btn btn-secondary']) ?>
                        </div>

                        <div class="col-xl-6 col-lg-6 col-md-6 field col-12  modal__field ms-auto"><!--modal__field-col-->
                            <?= Html::submitButton(Yii::t('policy', 'Перейти к оплате'), ['class' => 'btn s-custom-btn s-custom-primary btn-danger mt-md-2 w-100 ', 'data-pjax' => false,]) ?>
                        </div>
                    </div>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
</main>
