<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\Company */
/* @var $territories array */
/* @var $config array */

$this->title = Yii::t('policy', 'OSGO Konfiguratsiyasi') . ': ' . $model->name;
$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Kompaniyalar'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->name, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = Yii::t('policy', 'OSGO Konfiguratsiyasi');
?>

<div class="company-osgo-config">

    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title">
                <i class="fa fa-cog"></i> <?= Html::encode($model->name) ?> - OSGO Viloyat Sozlamalari
            </h3>
        </div>

        <?php $form = ActiveForm::begin([
            'id' => 'osgo-config-form',
            'options' => ['class' => 'form-horizontal'],
        ]); ?>

        <div class="box-body">
            
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i>
                <strong>Izoh:</strong>
                <ul class="mb-0">
                    <li><strong>Oddiy (Limited)</strong> - Haydovchilar soni cheklangan (5 tagacha) - DRIVER_LIMITED</li>
                    <li><strong>VIP (Unlimited)</strong> - Haydovchilar soni cheklanmagan - DRIVER_UNLIMITED</li>
                    <li><strong>Weight</strong> - Prioritet tartibi (1 = eng birinchi, 2 = ikkinchi, ...)</li>
                    <li><strong>Enabled</strong> - Bu viloyatda ishlaydi yoki yo'q</li>
                </ul>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr class="bg-primary">
                            <th rowspan="2" class="text-center align-middle" style="vertical-align: middle; width: 50px;">#</th>
                            <th rowspan="2" class="text-center align-middle" style="vertical-align: middle; width: 200px;">Viloyat</th>
                            <th colspan="2" class="text-center bg-success">Oddiy (Limited)</th>
                            <th colspan="2" class="text-center bg-warning">VIP (Unlimited)</th>
                        </tr>
                        <tr class="bg-light">
                            <th class="text-center bg-success" style="width: 80px;">Yoqish</th>
                            <th class="text-center bg-success" style="width: 100px;">Weight</th>
                            <th class="text-center bg-warning" style="width: 80px;">Yoqish</th>
                            <th class="text-center bg-warning" style="width: 100px;">Weight</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; foreach ($territories as $territoryId => $territoryName): ?>
                            <?php 
                                $limitedConfig = $config[$territoryId]['limited'] ?? ['enabled' => false, 'weight' => 999];
                                $unlimitedConfig = $config[$territoryId]['unlimited'] ?? ['enabled' => false, 'weight' => 999];
                            ?>
                            <tr>
                                <td class="text-center"><?= $i++ ?></td>
                                <td>
                                    <strong><?= Html::encode($territoryName) ?></strong>
                                    <br><small class="text-muted">ID: <?= $territoryId ?></small>
                                </td>
                                
                                <!-- Oddiy (Limited) -->
                                <td class="text-center">
                                    <div class="checkbox">
                                        <label>
                                            <?= Html::checkbox(
                                                "OsgoConfig[{$territoryId}][limited][enabled]",
                                                $limitedConfig['enabled'],
                                                [
                                                    'class' => 'limited-checkbox',
                                                    'data-territory' => $territoryId,
                                                ]
                                            ) ?>
                                        </label>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?= Html::input(
                                        'number',
                                        "OsgoConfig[{$territoryId}][limited][weight]",
                                        $limitedConfig['enabled'] ? $limitedConfig['weight'] : '',
                                        [
                                            'class' => 'form-control input-sm text-center limited-weight',
                                            'min' => 1,
                                            'max' => 999,
                                            'style' => 'width: 80px; margin: 0 auto;',
                                            'data-territory' => $territoryId,
                                            'placeholder' => '-',
                                        ]
                                    ) ?>
                                </td>
                                
                                <!-- VIP (Unlimited) -->
                                <td class="text-center">
                                    <div class="checkbox">
                                        <label>
                                            <?= Html::checkbox(
                                                "OsgoConfig[{$territoryId}][unlimited][enabled]",
                                                $unlimitedConfig['enabled'],
                                                [
                                                    'class' => 'unlimited-checkbox',
                                                    'data-territory' => $territoryId,
                                                ]
                                            ) ?>
                                        </label>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?= Html::input(
                                        'number',
                                        "OsgoConfig[{$territoryId}][unlimited][weight]",
                                        $unlimitedConfig['enabled'] ? $unlimitedConfig['weight'] : '',
                                        [
                                            'class' => 'form-control input-sm text-center unlimited-weight',
                                            'min' => 1,
                                            'max' => 999,
                                            'style' => 'width: 80px; margin: 0 auto;',
                                            'data-territory' => $territoryId,
                                            'placeholder' => '-',
                                        ]
                                    ) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Tezkor amallar -->
            <div class="row mt-3">
                <div class="col-md-12">
                    <div class="btn-group">
                        <button type="button" class="btn btn-success btn-sm" id="enable-all-limited">
                            <i class="fa fa-check-square-o"></i> Barcha Oddiy yoqish
                        </button>
                        <button type="button" class="btn btn-default btn-sm" id="disable-all-limited">
                            <i class="fa fa-square-o"></i> Barcha Oddiy o'chirish
                        </button>
                    </div>
                    <div class="btn-group">
                        <button type="button" class="btn btn-warning btn-sm" id="enable-all-unlimited">
                            <i class="fa fa-check-square-o"></i> Barcha VIP yoqish
                        </button>
                        <button type="button" class="btn btn-default btn-sm" id="disable-all-unlimited">
                            <i class="fa fa-square-o"></i> Barcha VIP o'chirish
                        </button>
                    </div>
                    <div class="btn-group">
                        <button type="button" class="btn btn-info btn-sm" id="set-weight-1">
                            Weight = 1
                        </button>
                        <button type="button" class="btn btn-info btn-sm" id="set-weight-2">
                            Weight = 2
                        </button>
                        <button type="button" class="btn btn-info btn-sm" id="set-weight-10">
                            Weight = 10
                        </button>
                    </div>
                </div>
            </div>

        </div>

        <div class="box-footer">
            <?= Html::submitButton(
                '<i class="fa fa-save"></i> ' . Yii::t('policy', 'Saqlash'),
                ['class' => 'btn btn-primary btn-lg']
            ) ?>
            <?= Html::a(
                '<i class="fa fa-arrow-left"></i> ' . Yii::t('policy', 'Orqaga'),
                ['view', 'id' => $model->id],
                ['class' => 'btn btn-default btn-lg']
            ) ?>
        </div>

        <?php ActiveForm::end(); ?>

    </div>

</div>

<?php
$js = <<<JS

// Checkbox o'zgarganda weight ni tozalash
$('.limited-checkbox, .unlimited-checkbox').on('change', function() {
    var territory = $(this).data('territory');
    var type = $(this).hasClass('limited-checkbox') ? 'limited' : 'unlimited';
    var weightInput = $('.' + type + '-weight[data-territory="' + territory + '"]');
    
    if (!$(this).is(':checked')) {
        weightInput.val('');
    } else if (weightInput.val() === '') {
        weightInput.val(1);
    }
});

// Barcha Limited yoqish
$('#enable-all-limited').on('click', function() {
    $('.limited-checkbox').prop('checked', true).trigger('change');
});

// Barcha Limited o'chirish
$('#disable-all-limited').on('click', function() {
    $('.limited-checkbox').prop('checked', false).trigger('change');
});

// Barcha Unlimited yoqish
$('#enable-all-unlimited').on('click', function() {
    $('.unlimited-checkbox').prop('checked', true).trigger('change');
});

// Barcha Unlimited o'chirish
$('#disable-all-unlimited').on('click', function() {
    $('.unlimited-checkbox').prop('checked', false).trigger('change');
});

// Weight qiymatlarini o'rnatish
$('#set-weight-1').on('click', function() {
    setWeightForChecked(1);
});

$('#set-weight-2').on('click', function() {
    setWeightForChecked(2);
});

$('#set-weight-10').on('click', function() {
    setWeightForChecked(10);
});

function setWeightForChecked(weight) {
    $('.limited-checkbox:checked').each(function() {
        var territory = $(this).data('territory');
        $('.limited-weight[data-territory="' + territory + '"]').val(weight);
    });
    
    $('.unlimited-checkbox:checked').each(function() {
        var territory = $(this).data('territory');
        $('.unlimited-weight[data-territory="' + territory + '"]').val(weight);
    });
}

// Form yuborishdan oldin bo'sh weight larni 999 ga o'rnatish
$('#osgo-config-form').on('beforeSubmit', function() {
    $('.limited-weight, .unlimited-weight').each(function() {
        if ($(this).val() === '' || $(this).val() === null) {
            $(this).val(999);
        }
    });
    return true;
});

JS;

$this->registerJs($js);

$css = <<<CSS

.table th, .table td {
    vertical-align: middle !important;
}

.checkbox {
    margin: 0;
}

.checkbox label {
    padding-left: 0;
}

.checkbox input[type="checkbox"] {
    width: 20px;
    height: 20px;
    cursor: pointer;
}

.bg-success {
    background-color: #dff0d8 !important;
}

.bg-warning {
    background-color: #fcf8e3 !important;
}

.btn-group {
    margin-right: 10px;
    margin-bottom: 10px;
}

CSS;

$this->registerCss($css);
?>
