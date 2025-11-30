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

<?php if (!empty($modelPage->image)):?>
    <?php $this->params['header_bg_image'] = $modelPage->image; ?>
<?php endif;?>

<main class="middle">
    <div class="policy-page">
        <div class="container px-0">
            <div class="flex-center-block mb-3">
                <div class="policy-driver-view calculator-card mt-5 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered detail-view bg-white rounded-4">
                            <thead>
                                <tr>
                                    <th colspan="2" class="text-center fs-5 fw-bold bg-light text-dark py-3">
                                        <?=Yii::t('policy','Ваши данные')?>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <th class="fw-bold text-dark" style="width: 40%;">
                                        <?=Yii::t('policy','Полное имя')?>
                                    </th>
                                    <td class="text-muted">
                                        <?= $model->appFullName; ?>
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
                                        <?=Yii::t('policy','Номер телефона')?>
                                    </th>
                                    <td class="text-muted">
                                        <?= mask_to_phone_format($model->app_phone); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th class="fw-bold text-dark">
                                        <?= $model->getAttributeLabel('app_address')?>
                                    </th>
                                    <td class="text-muted">
                                        <?= $model->app_address; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th class="fw-bold text-dark">
                                        <?= $model->getAttributeLabel('app_birthday')?>
                                    </th>
                                    <td class="text-muted">
                                        <?= $model->app_birthday; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th class="fw-bold text-dark">
                                        <?= Yii::t('policy', 'Hudud')?>
                                    </th>
                                    <td class="text-muted">
                                        <?= $model->region->shortName . ', ' . $model->district->shortName; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th class="fw-bold text-dark">
                                        <?= $model->getAttributeLabel('doc_type')?>
                                    </th>
                                    <td class="text-muted">
                                        <?php
                                        if (!empty($model->doc_type)) {
                                            $docTypes = \backend\modules\handbook\models\HandbookDocType::find()->where(['in', 'id', $model->doc_type])->all();
                                            foreach ($docTypes as $docType) {
                                                echo $docType->nameLocale . '<br>';
                                            }
                                        }
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th class="fw-bold text-dark">
                                        <?= Yii::t('policy', 'Amal qilish muddati')?>
                                    </th>
                                    <td class="text-muted">
                                        <?= $model->start_date . ' - ' . $model->end_date; ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="row align-items-center mx-0 modal__container mt-3 w-100 px-3 pb-3">
                        <div class="col-sm-6 col-12 field modal__field d-flex justify-content-center me-auto order-2 order-md-1 px-0Mb ps-sm-0">
                            <?= Html::a(Yii::t('policy', 'Изменить данные'), ['/policy/document/form', 'h' => _model_encrypt($model)], ['class' => 'cursor-pointer btn btn-secondary mt-md-2 w-100 mt-2 run-loader']) ?>
                        </div>

                        <div class="col-sm-6 field col-12 modal__field ms-auto order-1 order-md-2 px-0Mb pe-sm-0">
                            <?= Html::a(Yii::t('policy', 'Перейти к оплате'), ['/policy/document/confirm', 'h' => _model_encrypt($model)], ['class' => 'cursor-pointer btn btn-danger mt-md-2 w-100 mt-2 submitForm pay_link run-loader']) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
