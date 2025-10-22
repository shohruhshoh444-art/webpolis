<?php
use yii\helpers\Html;
use yii\helpers\Url;

/** @var $model backend\modules\policy\models\PolicyAccident */
?>

<h1>Policy Accident Details</h1>

<table border="1" cellspacing="0" cellpadding="5" width="100%">
    <tr>
        <th>ID</th>
        <td><?= Html::encode($model->id) ?></td>
    </tr>
    <tr>
        <th>Company</th>
        <td><?= !empty($model->company) ? Html::encode($model->company->name) : '-' ?></td>
    </tr>
    <tr>
        <th>Start Date</th>
        <td><?= Yii::$app->formatter->asDate($model->start_date) ?></td>
    </tr>
    <tr>
        <th>End Date</th>
        <td><?= Yii::$app->formatter->asDate($model->end_date) ?></td>
    </tr>
    <tr>
        <th>Policy Series</th>
        <td><?= Html::encode($model->policy_series) ?></td>
    </tr>
    <tr>
        <th>Policy Number</th>
        <td><?= Html::encode($model->policy_number) ?></td>
    </tr>
    <tr>
        <th>Amount (UZS)</th>
        <td><?= Yii::$app->formatter->asDecimal($model->amount_uzs) ?></td>
    </tr>
    <tr>
        <th>Applicant First Name</th>
        <td><?= Html::encode($model->app_first_name) ?></td>
    </tr>
    <tr>
        <th>Status</th>
        <td><?= Html::encode($model->getStatusName()) ?></td>
    </tr>
    <tr>
        <th>Created At</th>
        <td><?= Yii::$app->formatter->asDatetime($model->created_at) ?></td>
    </tr>

</table>
