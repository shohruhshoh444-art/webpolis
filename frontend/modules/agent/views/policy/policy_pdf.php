<?php
use yii\helpers\Html;
use yii\base\InvalidConfigException;
use yii\helpers\Url;

/** @var $model backend\modules\policy\models\PolicyOsgo */
?>

<h1>Policy Details</h1>

<table border="1" cellspacing="0" cellpadding="5" width="100%">
    <?php if (!empty($model->policy_series)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Policy Series') ?></th>
            <td><?= Html::encode($model->policy_series) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->policy_number)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Policy Number') ?></th>
            <td><?= Html::encode($model->policy_number) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->start_date)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Start Date') ?></th>
            <td><?= Yii::$app->formatter->asDate($model->start_date) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->end_date)): ?>
        <tr>
            <th><?= Yii::t('policy', 'End Date') ?></th>
            <td><?= Yii::$app->formatter->asDate($model->end_date) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->amount_uzs)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Amount (UZS)') ?></th>
            <td><?= Yii::$app->formatter->asDecimal($model->amount_uzs) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->owner_orgname)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Organization') ?></th>
            <td><?= Html::encode($model->owner_orgname) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->app_first_name)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Applicant Name') ?></th>
            <td><?= Html::encode($model->app_first_name) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->app_phone)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Applicant Phone') ?></th>
            <td><?= Html::encode($model->app_phone) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->vehicle_gov_number)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Vehicle Number') ?></th>
            <td><?= Html::encode($model->vehicle_gov_number) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->payment_type)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Payment Type') ?></th>
            <td><?= Html::encode($model->payment_type) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->payment_status)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Payment Status') ?></th>
            <td><?= Html::encode($model->payment_status) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->company_id)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Company') ?></th>
            <td><?= Html::encode($model->company->name) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->status)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Status') ?></th>
            <td><?= Html::encode($model->getStatusName()) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->created_at)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Created At') ?></th>
            <td><?= Yii::$app->formatter->asDatetime($model->created_at) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->created_date)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Created Date') ?></th>
            <td><?= Yii::$app->formatter->asDate($model->created_date) ?></td>
        </tr>
    <?php endif; ?>
</table>
