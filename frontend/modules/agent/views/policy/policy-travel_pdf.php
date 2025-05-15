<?php

use common\library\payment\models\PaymentTransaction;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var $model backend\modules\policy\models\PolicyTravel */
?>

<h1>Policy Details</h1>

<table border="1" cellspacing="0" cellpadding="5" width="100%">
    <?php if (!empty($model->id)): ?>
        <tr>
            <th><?= Yii::t('policy', 'ID') ?></th>
            <td><?= Html::encode($model->id) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->policy_series)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Policy Series') ?></th>
            <td><?= Html::a(Html::encode($model->policy_series), $model->getPolicySeriesLink()) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->policy_number)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Policy Number') ?></th>
            <td><?= Html::a(Html::encode($model->policy_number), $model->getPolicyNumberLink()) ?></td>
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

    <?php if (!empty($model->days)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Days') ?></th>
            <td><?= Html::encode($model->days) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->amount_uzs)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Amount (UZS)') ?></th>
            <td><?= Yii::$app->formatter->asDecimal($model->amount_uzs) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->purpose_id)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Purpose') ?></th>
            <td><?= Html::encode($model->purpose->name_ru ?? $model->purpose_id) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->program_id)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Program') ?></th>
            <td><?= Html::encode($model->program->name_ru ?? $model->program_id) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->app_name)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Applicant Name') ?></th>
            <td><?= Html::encode($model->appFullName) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->app_phone)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Applicant Phone') ?></th>
            <td><?= mask_to_phone_format('+'.$model->app_phone) ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->payment_type)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Payment Type') ?></th>
            <td><?= PaymentTransaction::getPaymentTypeImgArray($model->policyOrder->payment_type) ?? null ?></td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($model->payment_status)): ?>
        <tr>
            <th><?= Yii::t('policy', 'Payment Status') ?></th>
            <td><?= PaymentTransaction::_getPaymentStatusName($model->policyOrder->payment_status) ?? null ?></td>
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
