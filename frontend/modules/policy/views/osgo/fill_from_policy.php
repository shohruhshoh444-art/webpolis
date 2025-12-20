<?php

use common\models\Settings;
use frontend\modules\policy\assets\OsgoAsset;
use yii\helpers\Html;
use yii\widgets\Breadcrumbs;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyOsgo */
/* @var $modelDrivers backend\modules\policy\models\PolicyOsgoDriver */
/* @var $countries \backend\modules\policy\models\PolicyTravel */
/* @var $modelPage \backend\models\page\Pages */
/* @var $logo string */


OsgoAsset::register($this);

$this->title = Yii::t('policy',"Mavjud Polis orqali ma'lumotlarni yuklash");
$this->params['breadcrumbs'][] = $this->title;

$this->params['meta_type'] = 'page';
$this->params['meta_url'] = Yii::$app->request->hostInfo . \yii\helpers\Url::current();
if (!empty($modelPage->image)) {
    $this->params['meta_image'] = Yii::$app->request->hostInfo . $modelPage->image;
} else {
    $this->params['meta_image'] = $logo;
}
if ($modelPage->meta_keywords)
    $this->params['meta_keywords'] = $modelPage->meta_keywords;
if ($modelPage->meta_description)
    $this->params['meta_description'] = $modelPage->meta_description;

?>

<?php if (!empty($modelPage->image)): ?>
    <?php $this->params['header_bg_image'] = $modelPage->image; ?>
<?php endif; ?>

<section class="calculator-policy">
    <div class="policy-osgo-create">
        <div class="container pb-0">
            <div class="panel panel-default" style="padding: 20px; background: #f9f9f9; margin-bottom: 20px;">

                <?= Html::beginForm(['check-osgo'], 'post', ['class' => 'form-inline']) ?>

                <div class="row bg-white py-3 px-1 rounded-top-4">
                    <div class="col-xl-3 col-lg-3 col-md-3 col-sm-3 col-6">
                        <div class="form-group">
                            <?= Html::label('Polis Seriya', 'search_series') ?>
                            <?= Html::textInput('search_series', $model->policy_series, ['class' => 'form-control', 'placeholder' => 'AAA', 'required' => true]) ?>
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-3 col-md-3 col-sm-3 col-6">
                        <div class="form-group">
                            <?= Html::label('Polis Raqam', 'search_number') ?>
                            <?= Html::textInput('search_number', $model->policy_number, ['class' => 'form-control', 'placeholder' => '1234567', 'required' => true]) ?>
                        </div>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 col-12">
                        <div class="form-group">
                            <?= $label = $model->getAttributeLabel('vehicle_gov_number') ?>
                            <?= Html::textInput('search_vehicle_gov', $model->vehicle_gov_number, ['class' => 'form-control', 'placeholder' => '01A777AA']) ?>
                        </div>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-2 col-sm-2 col-12">
                        <div class="form-group d-flex flex-column">
                            <label class="control-label invisible">btn</label>
                            <?php $svg_search = '                                                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                                             xmlns="http://www.w3.org/2000/svg" class="check-icon">
                                                            <path fill-rule="evenodd" clip-rule="evenodd"
                                                                  d="M3.33366 9.16675C3.33366 5.94509 5.94533 3.33341 9.16699 3.33341C12.3887 3.33341 15.0003 5.94509 15.0003 9.16675C15.0003 10.7384 14.3788 12.1648 13.3682 13.2137C13.3396 13.2357 13.3122 13.2597 13.2861 13.2858C13.2599 13.312 13.2359 13.3394 13.214 13.3679C12.1651 14.3786 10.7386 15.0001 9.16699 15.0001C5.94533 15.0001 3.33366 12.3884 3.33366 9.16675ZM13.8484 15.0267C12.5653 16.053 10.9378 16.6667 9.16699 16.6667C5.02486 16.6667 1.66699 13.3089 1.66699 9.16675C1.66699 5.02461 5.02486 1.66675 9.16699 1.66675C13.3091 1.66675 16.667 5.02461 16.667 9.16675C16.667 10.9376 16.0533 12.5651 15.0269 13.8482L18.0896 16.9108C18.415 17.2363 18.415 17.7639 18.0896 18.0893C17.7641 18.4148 17.2365 18.4148 16.9111 18.0893L13.8484 15.0267Z"
                                                                  fill="white"/>
                                                        </svg>
                                                        <svg width="20" height="20" version="1.1" class="clear-icon"
                                                             xmlns="http://www.w3.org/2000/svg"
                                                             xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px"
                                                             viewBox="0 0 460.775 460.775"
                                                             style="enable-background:new 0 0 460.775 460.775;"
                                                             xml:space="preserve">
    <path d="M285.08,230.397L456.218,59.27c6.076-6.077,6.076-15.911,0-21.986L423.511,4.565c-2.913-2.911-6.866-4.55-10.992-4.55
        c-4.127,0-8.08,1.639-10.993,4.55l-171.138,171.14L59.25,4.565c-2.913-2.911-6.866-4.55-10.993-4.55
        c-4.126,0-8.08,1.639-10.992,4.55L4.558,37.284c-6.077,6.075-6.077,15.909,0,21.986l171.138,171.128L4.575,401.505
        c-6.074,6.077-6.074,15.911,0,21.986l32.709,32.719c2.911,2.911,6.865,4.55,10.992,4.55c4.127,0,8.08-1.639,10.994-4.55
        l171.117-171.12l171.118,171.12c2.913,2.911,6.866,4.55,10.993,4.55c4.128,0,8.081-1.639,10.992-4.55l32.709-32.719
        c6.074-6.075,6.074-15.909,0-21.986L285.08,230.397z"/>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
                                                            <g>
                                                            </g>
    </svg>'?>
                            <?= Html::submitButton($svg_search, ['class' => 'btn btn-primary ']) ?>
                        </div>
                    </div>
                </div>

                <?= Html::endForm() ?>
            </div>
            <hr>
            <div class="flex-center-block contact-us-page__container my-3">
                <?php if (!empty($model->tech_pass_series) && !empty($model->tech_pass_number)):?>
                    <?= $this->render('_form_anketa_manual', [
                        'model' => $model,
                        'modelDrivers' => $modelDrivers,
                        'countries' => $countries,
                    ]) ?>
                <?php endif;?>

            </div>
        </div>
</section>
