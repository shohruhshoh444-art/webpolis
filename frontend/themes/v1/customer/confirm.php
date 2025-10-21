<?php

use frontend\models\SignupForm;
use yii\helpers\Html;
use yii\bootstrap\ActiveForm;
use yii\helpers\Url;
use yii\web\View;

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model SignupForm */


$this->title = Yii::t('frontend', 'Telefon raqamni tasdiqlash');
$this->params['breadcrumbs'][] = $this->title;
$this->params['customer'] = true;
$this->params['container_class'] = 'page-si';
?>
<?php
$css = <<<CSS
    .myInput.has-error + .confirm-password-timer{
        top: 13%!important;
    }
CSS;
$this->registerCss($css);

?>
<div class="customer-login deals text-center">
    <div class="card border-0 mx-auto shadow-lg rounded-4" style="width: 500px;max-width: 100%;">
        <div class="card-body p-4">
            <h3 class="title mb-2"><?= Html::encode($this->title) ?></h3>
            <p class="mt-2 small text-muted">
                <?php echo Yii::t('frontend', '{phone} - raqamga tasdiqlash kodini yubordik', [
                    'phone' => mask_to_phone_format($model->phone)
                ])?>
            </p>
            <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>
            <div class="row align-items-center justify-content-center">
                <div class="col-lg-10 col-sm-12">
                    <div class="my-3 position-relative">
                        <?php $label = $model->getAttributeLabel('code'); ?>
                        <?= $form->field($model, 'code', [
                            'options' => ['class' => 'form-group myInput'],
                        ])->textInput([
                            'autofocus' => true,
                            'placeholder' => $label,
                            'class' => 'form-control form-control-lg rounded-3 text-center fw-bold',
                            'maxlength' => 6
                        ])->label(false) ?>
                        <div class="confirm-password-timer small fw-semibold text-danger"
                             style="position: absolute; top: 50%; right: 12px; transform: translateY(-50%);">
                        </div>
                        <input type="hidden" value="<?= SignupForm::COUNT_DOWN_TIME ?>" id="count-down">
                        <input type="hidden" value="<?= _data_encrypt($model->phone) ?>" id="user-phone">
                        <input type="hidden" value="<?= '/customer/resend' ?>" id="send-url">
                    </div>
                    <div class="form-group mt-4">
                        <?= Html::submitButton(Yii::t('frontend', 'Потвердить'), [
                            'class' => 'btn btn-lg w-100 text-white fw-semibold rounded-3',
                            'style' => 'background-color: rgba(182,55,52,1); border-color: rgba(182,55,52,1)',
                            'id' => 'confirm-btn'
                        ]) ?>

                        <?= Html::button(Yii::t('frontend', 'Resend'), [
                            'class' => 'btn btn-outline-primary btn-lg w-100 fw-semibold rounded-3 mt-3 d-none',
                            'id' => 'resend-btn'
                        ]) ?>
                    </div>

                </div>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>


<?php
$js = <<<JS
   $(document).ready(function() {
       let phone = $('#user-phone').val()
       let url = $('#send-url').val()
       let deadLine = getDeadLineTime();  
       startTimer(deadLine);
         function startTimer(deadLine){
               let interval = setInterval(function() {
               let timer = deadLine.split(':')
               let minutes = parseInt(timer[0],10)
               let seconds = parseInt(timer[1],10)
               if (minutes === 0 && seconds === 0) {
                    clearInterval(interval);
                    showResendCodeButton()
                    disableConfirmButton()
                    // Timer reached zero, you can add your logic here
                    console.log("Timer reached zero!");
                    return;
               }
               if (seconds === 0) {
                    minutes--;
                    seconds = 59;
               } else {
                 seconds--;
               }
                seconds = (seconds < 10) ? '0' + seconds : seconds;
        
               $('.confirm-password-timer').html(minutes + ':' + seconds);
               deadLine = minutes + ':' + seconds; // Update deadLine only if necessary
         },1000)
       }
       
       function showResendCodeButton()
       {
           $('#resend-btn').removeClass('d-none')
       }       
       function hideResendCodeButton()
       {
           $('#resend-btn').addClass('d-none')
       }
       
       function disableConfirmButton()
       {
           $('#confirm-btn').attr('disabled',true)
       }
       function enableConfirmButton()
       {
           $('#confirm-btn').attr('disabled',false)
       }
       $(document).delegate('#resend-btn','click',function() {
            $.ajax({
                url: url,
                method: 'POST',
                data: {phone: phone},
                success: function(response) {
                    if(response.status === true)
                    {
                        hideResendCodeButton();
                        enableConfirmButton()
                        startTimer(getDeadLineTime());
                    }
                }
            })
       })
       function secondsToTime(seconds) {
            let minutes = Math.floor(seconds / 60);
            let remainingSeconds = seconds % 60;
            return minutes + ":" + (remainingSeconds < 10 ? "0" : "") + remainingSeconds;
       }
       
       function getDeadLineTime()
       {
           let countDown = $('#count-down').val();
           return secondsToTime(countDown)
       }
})
JS;

$this->registerJs($js, View::POS_END);

?>
