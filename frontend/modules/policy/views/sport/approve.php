<?php

use backend\modules\policy\models\PolicyOsgo;
use frontend\modules\policy\assets\AccidentAsset;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyAccident */

AccidentAsset::register($this);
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
        <div class="container px-0">
            <div class="flex-center-block mb-3">
                <div class="policy-driver-view calculator-card mt-5 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered detail-view bg-white">
                            <tr>
                                <th colspan="2" class="text-center fs-md"><?=Yii::t('policy','Ваши данные')?></th>
                            </tr>
                            <tr>
                                <th>
                                    <?=Yii::t('policy','Полное имя')?>
                                </th>
                                <td>
                                    <?= $model->appFullName; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>
                                    <?=Yii::t('policy','Паспорт / ID карта')?>
                                </th>
                                <td>
                                    <?= $model->appFullPassNumber; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>
                                    <?=Yii::t('policy','ПИНФЛ')?>
                                </th>
                                <td>
                                    <?= $model->app_pinfl; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>
                                    <?=Yii::t('policy','Номер телефона')?>
                                </th>
                                <td>
                                    <?= mask_to_phone_format($model->app_phone); ?>
                                </td>
                            </tr>

                            <tr>
                                <th>
                                    <?= $model->getAttributeLabel('app_address')?>
                                </th>
                                <td>
                                    <?= $model->app_address; ?>
                                </td>
                            </tr>
                            <?php if (!empty($model->policyAccidentInsurers)):?>

                                <tr>
                                    <th colspan="2" class="text-center fs-md"><?= Yii::t('policy', 'Sug\'urtalanuvchi shahs') ?></th>
                                </tr>
                                <?php foreach ($model->policyAccidentInsurers as $accidentInsurer):?>
                                    <tr>
                                        <th>
                                            <?=Yii::t('policy','Полное имя')?>
                                        </th>
                                        <td>
                                            <?= $accidentInsurer->fullName; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>
                                            <?=Yii::t('policy','Pasport/ID karta yoki tu’gilganlik haqidagi guvohnoma seriya va raqami')?>
                                        </th>
                                        <td>
                                            <?= $accidentInsurer->fullPassNumber; ?>
                                        </td>
                                    </tr>
                                <?php endforeach;?>
                            <?php endif;?>

                        </table>
                    </div>

                    <div class="row align-items-center mx-0 modal__container mt-3 w-100"><!--modal__mid-->
                        <div class="col-sm-6 col-12 field  modal__field d-flex justify-content-center me-auto order-2 order-md-1 px-0Mb ps-sm-0"><!--modal__field-col-->
                            <?= Html::a(Yii::t('policy', 'Изменить данные'), ['/policy/accident/form', 'h' => _model_encrypt($model)], ['class' => 'cursor-pointer btn btn-secondary mt-md-2 w-100 mt-2 run-loader']) ?>
                        </div>

                        <div class="col-sm-6 field col-12  modal__field ms-auto order-1 order-md-2 px-0Mb pe-sm-0"><!--modal__field-col-->
                            <?= Html::a(Yii::t('policy', 'Перейти к оплате'), ['/policy/accident/confirm', 'h' => _model_encrypt($model)], ['class' => 'cursor-pointer  btn btn-success mt-md-2 w-100 mt-2 submitForm pay_link run-loader']) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
</main>
