<?php

use common\models\MessageTemplate;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model common\models\MessageTemplate */
/* @var $form yii\widgets\ActiveForm */

$payloadInstance = MessageTemplate::createPayloadInstance();
$possibleKeys = $payloadInstance->attributes();
?>

<div class="message-template-form">

	<?php $form = ActiveForm::begin(); ?>

	<p><?= Yii::t('backend', 'Possible keys are') ?>:
		<?php foreach ($possibleKeys as $key): ?>
			<span class="badge bg-primary me-1"><?= htmlspecialchars($key) ?></span>
		<?php endforeach; ?>
	</p>

	<?= $form->field($model, 'title')->textInput(['maxlength' => true, 'placeholder' => 'Tabriklaymiz {first_name}!']) ?>

	<?= $form->field($model, 'body')->textarea(['rows' => 6, 'placeholder' => 'Siz {rank}chi  o\'rinni egalladingiz. {prize} egasiga aylandingiz']) ?>

	<?= $form->field($model, 'key')->textInput(['maxlength' => true]) ?>

	<div class="form-group">
		<?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
	</div>

	<?php ActiveForm::end(); ?>

</div>
