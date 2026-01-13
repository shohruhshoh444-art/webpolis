<?php

use backend\modules\policy\models\PolicyAccident;
use backend\modules\policy\models\PolicyOsgo;
use frontend\modules\policy\assets\OsgoAsset;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\Breadcrumbs;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyOsgo */

OsgoAsset::register($this);
$this->title = Yii::t('policy', 'Проверьте данные');
//$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Calculate Policy'), 'url' => ['calculate']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
$model->_ins_amount = PolicyOsgo::getCurrentInsuranceSum();
$model->_ins_docs_amount = PolicyOsgo::INSURANCE_DOCS_SUM;
$model->_ins_plus_amount = PolicyOsgo::INSURANCE_PLUS_SUM;

?>

<?php if (!empty($modelPage->image)):?>
    <?php $this->params['header_bg_image'] = $modelPage->image; ?>
<?php endif;?>

<main class="middle">
    <div class="policy-page">
        <div class="container px-0">

            <div class="flex-center-block mb-3">

                <?php $form = ActiveForm::begin([
                    'action' =>['osgo/confirm','h' => _model_encrypt($model)],
                    'id' => 'policy-osgo-form-approve',
                    'options' => [
                        'data-pjax' => false,
                        'class' => 'v-form',
                    ]
                ]); ?>
                <div class="policy-driver-view calculator-card mt-4 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered detail-view bg-white">
                            <?php if ($model->owner_fy == PolicyOsgo::LEGAL_TYPE_FIZ && !empty($model->app_first_name)):?>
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
<!--                                <tr>-->
<!--                                    <th>-->
<!--                                        --><?php //=Yii::t('policy','Паспорт / ID карта')?>
<!--                                    </th>-->
<!--                                    <td>-->
<!--                                        --><?php //= $model->appFullPassNumber; ?>
<!--                                    </td>-->
<!--                                </tr>-->
<!--                                <tr>-->
<!--                                    <th>-->
<!--                                        --><?php //=Yii::t('policy','ПИНФЛ')?>
<!--                                    </th>-->
<!--                                    <td>-->
<!--                                        --><?php //= $model->app_pinfl; ?>
<!--                                    </td>-->
<!--                                </tr>-->
                                <tr>
                                    <th>
                                        <?=Yii::t('policy','Номер телефона')?>
                                    </th>
                                    <td>
                                        <?= mask_to_phone_format($model->app_phone); ?>
                                    </td>
                                </tr>
                            <?php endif;?>

                            <?php if (!empty($model->owner_orgname)):?>
                                <tr>
                                    <th colspan="2" class="text-center fs-md"><?=Yii::t('policy','Владелец транспортного средства')?></th>
                                </tr>
                                <tr>
                                    <th>
                                        <?=Yii::t('policy','Полное имя')?>
                                    </th>
                                    <td>
                                        <?= $model->owner_orgname; ?>
                                    </td>
                                </tr>
                                <?php if ($model->owner_fy == PolicyOsgo::LEGAL_TYPE_FIZ && 0):?>
                                    <tr>
                                        <th>
                                            <?=Yii::t('policy','Паспорт / ID карта')?>
                                        </th>
                                        <td>
                                            <?= $model->ownerFullPassNumber; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>
                                            <?=Yii::t('policy','ПИНФЛ')?>
                                        </th>
                                        <td>
                                            <?= $model->owner_pinfl; ?>
                                        </td>
                                    </tr>
                                <?php elseif($model->owner_fy == PolicyOsgo::LEGAL_TYPE_YUR):?>
                                    <tr>
                                        <th>
                                            <?=Yii::t('policy','Номер телефона')?>
                                        </th>
                                        <td>
                                            <?= mask_to_phone_format($model->app_phone); ?>
                                        </td>
                                    </tr>
                                    <?php if (!empty($model->owner_inn)):?>
                                        <tr>
                                            <th>
                                                <?=Yii::t('policy','ИНН')?>
                                            </th>
                                            <td>
                                                <?= $model->owner_inn; ?>
                                            </td>
                                        </tr>
                                    <?php endif;?>
                                <?php endif;?>

                            <?php elseif($model->owner_fy == PolicyOsgo::LEGAL_TYPE_YUR):?>
                                <tr>
                                    <th>
                                        <?=Yii::t('policy','Номер телефона')?>
                                    </th>
                                    <td>
                                        <?= mask_to_phone_format($model->app_phone); ?>
                                    </td>
                                </tr>
                                <?php if (!empty($model->owner_inn)):?>
                                    <tr>
                                        <th>
                                            <?=Yii::t('policy','ИНН')?>
                                        </th>
                                        <td>
                                            <?= $model->owner_inn; ?>
                                        </td>
                                    </tr>
                                <?php endif;?>
                            <?php endif;?>


                            <tr>
                                <th colspan="2" class="text-center fs-md"><?=Yii::t('policy','Информация о транспортном средстве')?></th>
                            </tr>
                            <tr>
                                <th>
                                    <?=Yii::t('policy','Тип, марка и модель ТС')?>
                                </th>
                                <td>
                                    <?= $model->getVehicleTypesList($model->vehicle_type_id); ?>, <?= $model->vehicle_model_name?>
                                </td>
                            </tr>
<!--                            <tr>-->
<!--                                <th>-->
<!--                                    --><?php //=Yii::t('policy','Год изготовления')?>
<!--                                </th>-->
<!--                                <td>-->
<!--                                    --><?php //= $model->vehicle_issue_year; ?>
<!--                                </td>-->
<!--                            </tr>-->
                            <tr>
                                <th>
                                    <?=Yii::t('policy','Государственный регистрационный номер')?>
                                </th>
                                <td>
                                    <?= $model->vehicle_gov_number; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>
                                    <?=Yii::t('policy','Технический паспорт	')?>
                                </th>
                                <td>
                                    <?= $model->fullTechPassNumber; ?>
                                    <?php if (!empty($model->tech_pass_issue_date)):?>
                                        (<?= date('d.m.Y', strtotime($model->tech_pass_issue_date))?>)
                                    <?php endif;?>
                                </td>
                            </tr>
                            <?php if (0):?>
                                <tr>
                                    <th>
                                        <?=Yii::t('policy','Номер кузова (шасси) ТС')?>
                                    </th>
                                    <td>
                                        <?= $model->vehicle_body_number; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        <?=Yii::t('policy','Номер двигателя ТС')?>
                                    </th>
                                    <td>
                                        <?= $model->vehicle_engine_number; ?>
                                    </td>
                                </tr>
                            <?php endif;?>
                            <?php if (!empty($model->policyOsgoDrivers)) :?>
                                <tr>
                                    <th colspan="2" class="text-center fs-md">
                                        <?= ($model->driver_limit_id == PolicyOsgo::DRIVER_UNLIMITED) ? Yii::t('policy','Родственники') : Yii::t('policy','Водители')?>
                                    </th>
                                </tr>
                                <?php /** @var \backend\modules\policy\models\PolicyOsgoDriver $driver */
                                foreach ($model->policyOsgoDrivers as $key => $driver):?>
                                    <tr>
                                        <th colspan="2" class="text-center fs-md">
                                            <?= ($model->driver_limit_id == PolicyOsgo::DRIVER_LIMITED) ? Yii::t('policy', 'Водитель: <span class="index">{0}</span>', [$key + 1]) : Yii::t('policy', 'Родственник: <span class="index">{0}</span>', [$key + 1]) ?>
                                        </th>
                                    </tr>
<!--                                    <tr>-->
<!--                                        <th>--><?php //= Yii::t('policy', 'Full name')?><!--</th>-->
<!--                                        <td>--><?php //= $driver->fullName ?><!--</td>-->
<!--                                    </tr>-->
                                    <tr>
                                        <th><?= Yii::t('policy', 'Passport number')?></th>
                                        <td><?= $driver->fullPassNumber ?></td>
                                    </tr>
                                    <tr>
                                        <th><?= Yii::t('policy', 'Date_birth')?></th>
                                        <td><?= (!empty($driver->birthday)) ? date('d.m.Y', strtotime($driver->birthday)) : null ?></td>
                                    </tr>
<!--                                    <tr>-->
<!--                                        <th>--><?php //= Yii::t('policy', 'License number')?><!--</th>-->
<!--                                        <td>--><?php //= $driver->fullLicenseNumber ?><!--</td>-->
<!--                                    </tr>-->
                                    <tr>
                                        <th><?= Yii::t('policy', 'Relationship')?></th>
                                        <td><?= $driver->_getRelationshipName() ?></td>
                                    </tr>
                                <?php endforeach;?>
                            <?php endif;?>

                            <tr>
                                <th colspan="2" class="text-center fs-md"><?= Yii::t('policy', 'Информация о страховании') ?></th>
                            </tr>
                            <tr>
                                <th>
                                    <?=Yii::t('policy','Страховая компания')?>
                                </th>
                                <td>
                                    <?php if (!empty($model->company->id)): ?>
                                        <?= $model->company->name ?>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <tr>
                                <th>
                                    <?php echo Yii::t('policy', 'OSAGO'); ?>
                                </th>
                                <td>
                                    <span id="policy_gift_price">
                                        <?= number_format($model->amount_uzs, 0, '.', ' ') ?>
                                    </span>
                                    <span class="currency">
                                        <?php echo Yii::t('policy', 'сўм'); ?>
                                    </span>
                                </td>
                            </tr>

                            <tr>
                                <th>
                                    <?php echo Yii::t('policy', 'Страховая сумма'); ?>
                                </th>
                                <td>
                                    <span id="policy_gift_price">
                                        <?= number_format($model->_ins_amount, 0, '.', ' ') ?>
                                    </span>
                                    <span class="currency">
                                        <?php echo Yii::t('policy', 'сўм'); ?>
                                    </span>
                                </td>
                            </tr>

                            <?php if ($model->documentPolicyRequired && PolicyAccident::ACCIDENT_POLICY_ENABLED):?>

                                <tr>
                                    <th>
                                        <button id="showFull" class="border-0 bg-transparent" title="<?= Yii::t('policy', 'Avtotransport vositasini ro\'yxatdan o\'tkazish to\'g\'risidagi guvohnoma(texnik pasport)ni sug`urta qilish') ?>">
                                        <span class="text-bold">
                                            <span class="text-danger">*</span><?= Yii::t('policy', 'AVRO\'TGSQ') ?>
                                        </span>
                                        </button>
                                    </th>
                                    <td>
                                    <span id="policy_gift_price">
                                        <?= number_format($model->_ins_plus_amount, 0, '.', ' ') ?>
                                    </span>
                                        <span class="currency">
                                        <?php echo Yii::t('policy', 'сўм'); ?>
                                    </span>
                                    </td>
                                </tr>

                                <tr>
                                    <th>
                                        <?php echo Yii::t('policy', 'Суғурта суммаси'); ?>
                                    </th>
                                    <td>
                                    <span id="policy_gift_price">
                                        <?= number_format($model->_ins_docs_amount, 0, '.', ' ') ?>
                                    </span>
                                        <span class="currency">
                                        <?php echo Yii::t('policy', 'сўм'); ?>
                                    </span>

                                        <div class="page-footer-button d-none">
                                            <?php
                                            $model->is_document = 1;
                                            $label = $model->getAttributeLabel('is_document');
                                            $template = '{input}{error}{hint}';
                                            echo Html::activeHiddenInput($model, 'is_document');
                                            ?>

                                        </div>
                                    </td>
                                </tr>

                                <tr>
                                    <th colspan="2" class="text-center fs-md">
                                        <h4 class="fw-normal text-gray fs-8 mt-2 fst-italic fw-bold" id="fullText">
                                            <span class="text-danger" style="zoom: 1.5;font-weight: normal">*</span>
                                            (<?= Yii::t('policy', 'AVRO\'TGSQ') ?>) -
                                            <?= Yii::t('policy', 'Avtotransport vositasini ro\'yxatdan o\'tkazish to\'g\'risidagi guvohnoma(texnik pasport)ni sug`urta qilish') ?>

                                        </h4>
                                    </th>
                                </tr>

                            <?php endif;?>

                        </table>

                    </div>

                    <?php
                    $isAgent = (!Yii::$app->user->isGuest);
                    $this->registerJsVar('isAgent', $isAgent);
                    ?>

                    <?php if (!$isAgent): ?>
                    <div class="row w-100 row-gap-3 align-items-stretch form-floating">
                        <div class="col-12 ps-1">
                            <?php
                            $label = $model->getAttributeLabel('offer');
                            $lang = _lang();
                            $offer_link = $model->company->ruleUrlOsgo;
//                            $offer_link = Url::to(['/rule/osgo']);
                            $offer_label = Yii::t('policy', '«Пользовательского соглашения»');
                            $offer_label = '<a class="text-danger text-decoration-underline" href="' . $offer_link . '" target="_blank"><i>' . $offer_label . '</i></a>';
                            $label_complate = Yii::t('policy', '{label} {link}', ['label' => $label, 'link' => $offer_label]);

                            ?>
                            <div class="form-check ms-3">
                                <input type="checkbox" class="form-check-input checkbox-bg-primary" id="policyosgo-offer">
                                <label class="form-check-label text-gray fs-7 fw-normal"
                                       for="policyosgo-offer"><?= $label_complate ?></label>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="row align-items-center mx-0 modal__container mt-3 w-100"><!--modal__mid-->
                        <div class="col-sm-6 col-12 field  modal__field d-flex justify-content-center me-auto order-2 order-md-1 px-0Mb ps-sm-0"><!--modal__field-col-->
                            <?= Html::a(Yii::t('policy', 'Изменить данные'), ['/policy/osgo/form', 'h' => _model_encrypt($model)], ['class' => 'cursor-pointer btn btn-secondary mt-md-2 w-100 mt-2 run-loader']) ?>
                        </div>

                        <div class="col-sm-6 field col-12 modal__field ms-auto order-1 order-md-2 px-0Mb pe-sm-0"><!--modal__field-col-->
                            <?= Html::submitButton(Yii::t('policy', 'Перейти к оплате'), [
                                'class' => 'cursor-pointer btn btn-success mt-md-2 w-100 mt-2 submitForm pay_link run-loader submitFormOsgo',
                                'disabled' => !$isAgent,
                                'data-pjax' => false,
                            ]) ?>

                        </div>
                    </div>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
</main>


<?php

$JS = <<<JS
$(function() {  
    
 function checkAgree() {
    if (typeof isAgent !== 'undefined' && isAgent === true) {
        $('.submitFormOsgo').removeAttr('disabled');
        return true;
    }

    if ($('#policyosgo-offer').prop('checked')) {
        $('.submitFormOsgo').removeAttr('disabled');
        return true;
    } else {
        $('.submitFormOsgo').attr('disabled', true);
        return false;
    }
}

checkAgree();

jQuery(document).on('change', '#policyosgo-offer', function () {
    checkAgree();
});

        
    if ($("#fullText").length) {
        var fullText = document.getElementById('fullText');
    
        var isMarketed = false;
        
        // Add a click event listener to the button
        jQuery(document).on('click', '#showFull', function () {
            if (isMarketed === false){
            // Scroll to the first element and mark it
            scrollToAndMark(fullText);
            }
        });
        // Function to scroll to an element and mark it
        function scrollToAndMark(element) {
            if (element) {
                // Scroll to the element
                element.scrollIntoView({ behavior: 'smooth' });
                // Mark the element by adding a CSS class
                element.classList.add('marked');
                isMarketed = true;
                console.log(isMarketed)
            }
        }
    
        jQuery(document.body).on('click', '*', function () {
            if (isMarketed === true){
            fullText.classList.remove('marked');
            isMarketed = false;
            console.log(isMarketed)
            }
        });
    }
});
    
JS;

$this->registerJs($JS);
?>