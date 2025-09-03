<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $model common\models\Notification */
?>

<div class="notification-item <?= $model->is_read ? Yii::t('frontend', 'read') : Yii::t('frontend', 'unread') ?>">
    <div class="notification-title"><strong><?= Html::encode($model->title) ?></strong></div>
    <div class="notification-message"><?= Html::encode($model->payload) ?></div>
    <div class="notification-date text-muted"><?= Yii::$app->formatter->asRelativeTime($model->created_at) ?></div>
</div>
<hr>
