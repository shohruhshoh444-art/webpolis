<?php

use backend\models\ads\Ads;
use yii\helpers\Html;
use yii\grid\GridView;
use kartik\daterange\DateRangePicker;
use kartik\export\ExportMenu;

$this->title = Yii::t('backend', 'Agent Performance Report');
$this->params['breadcrumbs'][] = $this->title;

$gridColumns = [
    [
        'label' => Yii::t('backend', 'Curator'),
        'value' => function ($model) {
            if (!empty($model['user_id'])) {
                $curator = \common\models\User::findOne($model['user_id']);
                return $curator ? $curator->getFullName() : Yii::t('backend', 'Not Set');
            }
            return Yii::t('backend', 'Not Set');
        },
        'visible' => Yii::$app->user->can('accessAdmin')
    ],
    [
        'label' => Yii::t('backend', 'Agent'),
        'value' => function ($model) {
            $parts = array_filter([
                $model['last_name'],
                $model['first_name'],
                $model['middle_name']
            ]);

            return implode(' ', $parts);
        }
    ],
    [
        'label' => Yii::t('backend', 'Has Active Ads'),
        'value' => function ($model) {
            $hasActiveAds = Ads::find()
                ->where(['agent_id' => $model['user_id']])
                ->andWhere(['is_active' => true])
                ->andWhere(['or', ['finish_date' => null], ['>=', 'finish_date', new \yii\db\Expression('NOW()')]])
                ->exists();
            return $hasActiveAds ? Yii::t('backend', 'Ad exists') : '';
        },
    ],
    [
        'label' => Yii::t('policy', 'Phone'),
        'value' => function ($model) {
            return mask_to_phone_format($model['phone']);
        }
    ],
    [
        'attribute' => 'current_policies',
        'label' => Yii::t('backend', 'Current Policies'),
    ],
    [
        'attribute' => 'previous_policies',
        'label' => Yii::t('backend', 'Previous Policies'),
    ],
    [
        'label' => Yii::t('backend', 'Policy Difference'),
        'value' => function ($model) {
            return $model['current_policies'] - $model['previous_policies'];
        },
    ],
    [
        'attribute' => 'current_earnings',
        'label' => Yii::t('backend', 'Current Earnings'),
    ],
    [
        'attribute' => 'previous_earnings',
        'label' => Yii::t('backend', 'Previous Earnings'),
    ],
    [
        'label' => Yii::t('backend', 'Earnings Difference'),
        'value' => function ($model) {
            return $model['current_earnings'] - $model['previous_earnings'];
        },
    ],
    [
        'label' => Yii::t('backend', 'Progress'),
        'value' => function ($model) {
            $prev = (int)($model['previous_policies'] ?? 0);
            $curr = (int)($model['current_policies']  ?? 0);

            if ($prev === 0) {
                return $curr > 0 ? '100.00' : '0.00';
            }

            $progress = (($curr - $prev) / $prev) * 100;
            return sprintf('%.2f', $progress);
        },
    ],
];
?>

<div class="agent-performance-index">

    <div class="row">
        <div class="col-md-8">
            <?php echo $this->render('_search', ['model' => $searchModel]); ?>
        </div>
        <div class="col-md-4">
            <div class="text-right">
                <?= ExportMenu::widget([
                    'dataProvider' => $dataProvider,
                    'columns' => $gridColumns,
                    'bsVersion' => '3.x',
                    'asDropdown' => false,
                    'filename' => 'agents',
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

    <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'columns' => $gridColumns,
        ]); ?>
    </div>

</div>
