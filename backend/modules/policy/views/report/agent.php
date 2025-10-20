<?php

use backend\modules\handbook\models\HandbookFondRegion;
use backend\modules\user\models\UserCard;
use kartik\form\ActiveForm;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\helpers\Url;
use kartik\daterange\DateRangePicker;
use yii\helpers\ArrayHelper;
use backend\modules\policy\models\search\AgentEarningsSearch;
use common\models\User;
use backend\models\ads\Ads;
use kartik\export\ExportMenu;

/** @var yii\web\View $this */
/** @var \backend\modules\policy\models\search\AgentEarningsSearch $searchModel */
/** @var yii\data\ArrayDataProvider $dataProvider */

$this->title = Yii::t('menu_items', 'Agentlar kesimida hisobot');
$this->params['breadcrumbs'][] = $this->title;

$columns = [
    ['class' => 'yii\grid\SerialColumn'],
    [
        'attribute' => 'agent_id',
        'label' => Yii::t('policy', 'Agent'),
        'value' => function ($model) {
            if (empty($model['agent_id'])) {
                return 'Guest';
            }
            $user = User::findOne($model['agent_id']);
            return $user ? $user->getFullName() : $model['agent_id'];
        },
        'filter' => AgentEarningsSearch::getAgentsList(),
    ],
    [
        'label' => Yii::t('policy', 'Agent Hududi'),
        'value' => function ($model) {
            if (empty($model['agent_id'])) {
                return '';
            }
            $user = User::findOne($model['agent_id']);
            return $user ? $user->getRegionName() : $user->district_id;
        },
        'filter' => HandbookFondRegion::_getItemsListByInsParam(),
    ],
    [
        'label' => Yii::t('policy', 'Agent kartasi'),
        'format' => 'text',
        'value' => function ($model) {
            if (empty($model['agent_id'])) {
                return null;
            }
            $id = $model['agent_id'] ?? 0;
            $userCards = UserCard::find()->where(['user_id' => $id])->one();
            if (!empty($userCards->card_number)) {
                return $userCards->card_number . " " ?? null;
            }
            return null;
        },
        'visible' => (Yii::$app->user->can('accessAdmin') || Yii::$app->user->can('accessCurator')),

    ],
    [
        'label' => Yii::t('backend', 'Has Active Ads'),
        'value' => function ($model) {
            $hasActiveAds = Ads::find()
                ->where(['agent_id' => $model['agent_id']])
                ->andWhere(['is_active' => true])
                ->andWhere(['or', ['finish_date' => null], ['>=', 'finish_date', new \yii\db\Expression('NOW()')]])
                ->exists();
            return $hasActiveAds ? Yii::t('backend', 'Ad exists') : '';
        },
    ],
];

$columns = array_merge($columns, [
    [
        'label' => Yii::t('backend', 'Curator'),
        'value' => function ($model) {
            if (empty($model['curator_id'])) {
                return null;
            }
            $user = User::findOne($model['curator_id']);
            return $user ? $user->getFullName() : null;
        },
        'visible' => Yii::$app->user->can('accessAdmin')
    ],
    [
        'attribute' => 'company_id',
        'value' => function ($model) {
            return AgentEarningsSearch::getCompanyList()[$model['company_id']] ?? $model['company_id'];
        },
        'filter' => AgentEarningsSearch::getCompanyList(),
    ],
    [
        'attribute' => 'type',
        'value' => function ($model) {
            return AgentEarningsSearch::getPolicyTypes()[$model['type']] ?? $model['type'];
        },
        'filter' => AgentEarningsSearch::getPolicyTypes(),
    ],
    [
        'attribute' => 'total_sold',
        'label' => Yii::t('model', 'Jami qiymat (so`m)'),
        'format' => ['decimal', 2],
        'footer' => Yii::$app->formatter->asDecimal(array_sum(array_column($dataProvider->models, 'total_sold')), 2),
    ],
    [
        'attribute' => 'policy_count',
        'label' => Yii::t('model', 'Polislar soni'),
        'footer' => Yii::$app->formatter->asDecimal(array_sum(array_column($dataProvider->models, 'policy_count')), 0),
    ],
    [
        'attribute' => 'total_agent_earning',
        'label' => Yii::t('model', 'Agentlik ulishi (so`m)'),
        'format' => ['decimal', 2],
        'footer' => Yii::$app->formatter->asDecimal(array_sum(array_column($dataProvider->models, 'total_agent_earning')), 2),
    ],
    [
        'attribute' => 'total_earning',
        'label' => Yii::t('model', 'Jami agentlik ulishi (so`m)'),
        'format' => ['decimal', 2],
        'footer' => Yii::$app->formatter->asDecimal(array_sum(array_column($dataProvider->models, 'total_earning')), 2),
        'visible' => Yii::$app->user->can('accessAdmin')
    ],
    [
        'label' => Yii::t('model', 'Foyda (so`m)'),
        'value' => function ($model) {
            return ($model['total_earning'] - $model['total_agent_earning']);
        },
        'format' => ['decimal', 2],
        'footer' => Yii::$app->formatter->asDecimal((array_sum(array_column($dataProvider->models, 'total_earning')) - array_sum(array_column($dataProvider->models, 'total_agent_earning'))), 2),
        'footerOptions' => ['style' => 'font-weight:bold'],
        'visible' => Yii::$app->user->can('accessAdmin')
    ],
    [
        'attribute' => 'rents_amount',
        'label' => Yii::t('backend', 'Rents Amount'),
        'format' => ['decimal', 2],
        'footer' => Yii::$app->formatter->asDecimal(array_sum(array_column($dataProvider->models, 'rents_amount')), 2),
    ],
    [
        'label' => Yii::t('backend', 'Leftover Money'),
        'value' => function ($model) {
            return $model['total_agent_earning'] - $model['rents_amount'];
        },
        'format' => ['decimal', 2],
        'footer' => Yii::$app->formatter->asDecimal((array_sum(array_column($dataProvider->models, 'total_agent_earning')) - array_sum(array_column($dataProvider->models, 'rents_amount'))), 2),
        'footerOptions' => ['style' => 'font-weight:bold'],
    ],
]);
?>

<div class="agent-earnings-index">

    <div class="row">
        <div class="col-lg-12 col-md-12 col-sm-12 d-flex flex-row">
            <div class="col-lg-8 col-md-8 col-sm-8">
                <?php
                $form = ActiveForm::begin([
                    'id' => 'date-range-form',
                    'action' => Url::to(['agent']),
                    'method' => 'GET',
                    'options' => [
                        'data-pjax' => 1 // Enable PJAX for this form
                    ],
                ]); ?>
                <div class="row d-flex flex-row">
                    <div class="col-md-4">
                        <?php
                        // DateRangePicker with ActiveForm and model. Check the `required` model validation for
                        // the attribute. This also features configuration of Bootstrap input group addon.
                        echo $form->field($searchModel, 'date_range', [
                            'addon' => ['prepend' => ['content' => '<i class="fas fa-calendar-alt"></i>']],
                            'options' => ['class' => 'drp-container mb-2']
                        ])->widget(DateRangePicker::class, [
                            'convertFormat' => true,
                            'pluginOptions' => [
                                'locale' => [
                                    'format' => 'd.m.Y',
                                    'separator' => ' dan ',
                                ],
                                'opens' => 'left',
                            ],
                            'pluginEvents' => [
                                "apply.daterangepicker" => "function(ev, picker) {
                                $('#date-range-form').submit();
                            }",
                                "cancel.daterangepicker" => "function() {
                                        $('#policyordersearch-daterange').val('');
                                        $('#date-range-form').trigger('submit');
                                    }",
                            ],
                        ])->label(Yii::t('app', 'Davr'));
                        ?>
                    </div>
                </div>
                <?php ActiveForm::end(); ?>
            </div>
            <div class="col-lg-4 col-md-4 col-sm-4">
                <?php $controller_name = Yii::$app->controller->id; ?>
                <?php $action_name = Yii::$app->controller->action->id; ?>
                <?php $report_name = "{$controller_name}-$action_name" . '_' . $searchModel->date_range; ?>
                <div class="text-right">
                    <label class="form-label has-star">
                    </label>
                    <?php echo ExportMenu::widget([
                        'dataProvider' => $dataProvider,
                        'bsVersion' => '3.x',
                        'asDropdown' => false,
                        'columns' => $columns,
                        'filename' => $report_name,
                        'exportConfig' => [
                            ExportMenu::FORMAT_EXCEL => false,
                            ExportMenu::FORMAT_HTML => false,
                            ExportMenu::FORMAT_TEXT => false,
                            ExportMenu::FORMAT_PDF => false,
                            ExportMenu::FORMAT_CSV => false,
                            ExportMenu::FORMAT_EXCEL_X => [
                                'label' => '<i class="fa fa-download"></i>&nbsp&nbsp&nbsp' . Yii::t('policy', 'Yuklab olish'),
                                'icon' => 'file-code-o',
                                'iconOptions' => ['class' => 'text-primary'],
                                'linkOptions' => [
                                    'class' => 'btn btn-success',
                                    'target' => '_blank'
                                ],
                                'alertMsg' => 'The CSV export file will be generated for download.',
                                'showConfirmAlert' => false,
                            ]
                        ]
                    ]); ?>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => $searchModel,
            'showFooter' => false, // Footer faollashtiriladi
            'columns' => $columns,
        ]); ?>
    </div>
</div>
