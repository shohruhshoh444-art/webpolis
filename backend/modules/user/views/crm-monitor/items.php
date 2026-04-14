<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;
use common\models\crm\CrmJob;
use common\models\crm\CrmJobItem;
use common\models\crm\CrmStatus;
use backend\modules\handbook\models\HandbookFondRegion;
use common\models\data\DataPolicy;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $searchModel DataPolicySearch */

$this->title = Yii::t('backend', 'Data Policy — All Items');
$this->params['breadcrumbs'][] = ['label' => 'CRM Monitor', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="crm-items-index">

    <p class="text-muted"><?= Yii::t('backend', 'Full list of all ingested Data Policy records — with CRM job status attached where applicable.')?></p>

    <div class="box box-default">
        <div class="box-body">
            <div class="row">
                <div class="col-md-12">
                    <?php
                    $form = \kartik\form\ActiveForm::begin([
                        'type' => \kartik\form\ActiveForm::TYPE_INLINE,
                        'method' => 'get',
                        'options' => ['class' => 'form-inline'],
                        'action' => ['/user/crm-monitor/items'],
                    ]);
                    ?>
                    <div class="row">
                        <div class="col-md-3">
                            <?= $form->field($searchModel, 'dateRange')->widget(\kartik\daterange\DateRangePicker::class, [
                                'pluginOptions' => [
                                    'format' => 'dd.mm.yyyy',
                                    'separator' => ' dan ',
                                ],
                                'options' => ['class' => 'form-control', 'placeholder' => 'Davr'],
                            ]) ?>
                        </div>
                        <div class="col-md-3">
                            <?= $form->field($searchModel, 'policy_series')->textInput(['placeholder' => 'Seria', 'class' => 'form-control']) ?>
                        </div>
                        <div class="col-md-3">
                            <?= $form->field($searchModel, 'policy_number')->textInput(['placeholder' => 'Raqam', 'class' => 'form-control']) ?>
                        </div>
                        <div class="col-md-3">
                            <?= $form->field($searchModel, 'applicant_name')->textInput(['placeholder' => 'Murojat qiluvchi', 'class' => 'form-control']) ?>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <?= $form->field($searchModel, 'app_phone')->textInput(['placeholder' => 'Telefon', 'class' => 'form-control']) ?>
                        </div>
                        <div class="col-md-3">
                            <?= $form->field($searchModel, 'vehicle_gov_number')->textInput(['placeholder' => 'Avtomobil raqami', 'class' => 'form-control']) ?>
                        </div>
                        <div class="col-md-3">
                            <?= $form->field($searchModel, 'region_id')->dropDownList(\backend\modules\handbook\models\HandbookFondRegion::getTerritoryListForRegion(), ['prompt' => 'Viloyat...', 'class' => 'form-control']) ?>
                        </div>
                        <div class="col-md-3">
                            <?= $form->field($searchModel, 'crmStatus')->dropDownList([
                                '' => 'CRM status...',
                                'assigned' => 'Biriktirilgan',
                                'unassigned' => 'Biriktirilmagan',
                            ], ['prompt' => 'CRM holati...', 'class' => 'form-control']) ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <?= Html::submitButton('<i class="fa fa-search"></i> ' . Yii::t('backend', 'Qidirish'), ['class' => 'btn btn-primary btn-sm']) ?>
                        <?= Html::a('<i class="fa fa-times"></i> ' . Yii::t('backend', 'Tozalash'), ['/user/crm-monitor/items'], ['class' => 'btn btn-default btn-sm']) ?>
                    </div>
                    <?php \kartik\form\ActiveForm::end(); ?>
                </div>
            </div>
        </div>
    </div>

    <?php Pjax::begin(); ?>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'tableOptions' => ['class' => 'table table-bordered table-hover table-condensed'],
        'pager' => [
            'class' => '\yii\widgets\LinkPager',
            'maxButtonCount' => 5,
            'options' => [
                'class' => 'pagination pagination-sm',
                'style' => 'margin-top: 10px;',
            ],
        ],
        'columns' => [
        ['class' => 'yii\grid\SerialColumn'],

        // Policy series/number
        [
            'label' => Yii::t('app', 'Policy'),
            'format' => 'raw',
            'value' => function (DataPolicy $dp) {
                return Html::a(
                            Html::encode($dp->getPolicyFullNumber()),
                            ['view', 'id' => $dp->id],
                            ['class' => 'text-primary']
                        );
            },
        ],

        // Applicant name
        [
            'label' => Yii::t('app', 'Applicant'),
            'value' => function (DataPolicy $dp) {
                return $dp->applicant_name ?: '—';
            },
        ],

        // End date with colour
        [
            'label' => Yii::t('app', 'End Date'),
            'attribute' => 'end_date',
            'format' => 'raw',
            'value' => function (DataPolicy $dp) {
                if (!$dp->end_date)
                    return '<span class="text-muted">—</span>';
                $cls = $dp->getExpiryLabelClass();
                $days = $dp->getDaysUntilExpiry();
                $date = Yii::$app->formatter->asDate($dp->end_date, 'dd.MM.yyyy');
                $sub = '';
                if ($days !== null && $days <= 30) {
                    $txt = $days < 0
                                ?Yii::t('backend', 'Expired {n} days ago', ['n' => abs($days)])
                                : Yii::t('backend', '{n} days left', ['n' => $days]);
                    $sub = '<br><small class="text-' . ($cls === 'danger' ? 'danger' : 'warning') . '">' . $txt . '</small>';
                }
                return '<span class="label label-' . $cls . '">' . $date . '</span>' . $sub;
            },
        ],

        // Phone
        [
            'label' => Yii::t('app', 'Phone'),
            'value' => function (DataPolicy $dp) {
                return $dp->app_phone ?: '—';
            },
        ],

        // Vehicle gov number
        [
            'label' => Yii::t('app', 'Vehicle'),
            'value' => function (DataPolicy $dp) {
                return $dp->vehicle_gov_number ?: '—';
            },
        ],

        // Region
        [
            'label' => Yii::t('app', 'Region'),
            'value' => function (DataPolicy $dp) {
                if (!$dp->region_id)
                    return '—';
                $rg = $dp->region;
                return $rg ? $rg->name_uz : $dp->region_id;
            },
        ],

        // CRM Status
        [
            'label' => Yii::t('app', 'Status'),
            'format' => 'raw',
            'value' => function (DataPolicy $dp) {
                if (!$dp->latestCrmJobItem || !$dp->latestCrmJobItem->crmStatus) {
                    return '<span class="label label-default">' . Yii::t('backend', 'Not assigned') . '</span>';
                }
                $color = $dp->latestCrmJobItem->crmStatus->type == CrmStatus::TYPE_ACTIVE ? 'warning' : 'success';
                return '<span class="label label-' . $color . '">' . Html::encode($dp->latestCrmJobItem->crmStatus->name) . '</span>';
            },
        ],

        // Renew
        [
            'label' => '',
            'format' => 'raw',
            'value' => function (DataPolicy $dp) {
                return Html::a(
                            '<i class="fa fa-refresh"></i> ' . Yii::t('app', 'Renew'),
                            $dp->getRenewUrl(),
                            ['class' => 'btn btn-xs btn-primary', 'data-pjax' => '0']
                        );
            },
        ],
    ],
]); ?>
    <?php Pjax::end(); ?>

</div>

