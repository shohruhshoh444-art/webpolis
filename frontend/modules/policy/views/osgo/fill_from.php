<?php

use backend\modules\policy\models\Company;
use backend\modules\policy\models\PolicyOsgo;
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

//$this->title = !empty($modelPage->meta_title) ? $modelPage->meta_title : Yii::t('policy','Оформление полиса ОСГОВТС (ОСАГО)');
$this->title = Yii::t('policy', 'Оформление полиса ОСГОВТС (ОСАГО)');
$this->params['breadcrumbs'][] = Yii::t('policy', 'Оформление полиса ОСГОВТС (ОСАГО)');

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

//$this->params['breadcrumbs'][] = ['label' => Yii::t('policy', 'Calculate Policy'), 'url' => ['calculate']];
//$this->params['breadcrumbs'][] = $this->title;
?>

<?php if (!empty($modelPage->image)): ?>
    <?php $this->params['header_bg_image'] = $modelPage->image; ?>
<?php endif; ?>

<section class="calculator-policy">
    <div class="policy-osgo-create">
        <div class="container pb-0">
            <div class="flex-center-block contact-us-page__container my-3">
                <?php if (in_array($model->company_id, Company::getListForShortOsgoForm())): ?>
                    
                    <?php if (($model->owner_fy == PolicyOsgo::LEGAL_TYPE_YUR) && ($model->company_id != Company::COMPANY_NEO)){
                        $model->owner_is_applicant = PolicyOsgo::DEFAULT_OWNER_NO_APPLICANT;
                    }?>
                    <?= $this->render('_form_anketa_short', [
                        'model' => $model,
                        'modelDrivers' => $modelDrivers,
                    ]) ?>
                <?php elseif (in_array($model->company_id, Company::getListForShortOsgoFormBirth())): ?>
                    <?php if (($model->owner_fy == PolicyOsgo::LEGAL_TYPE_YUR)){
                        
                        $model->owner_is_applicant = PolicyOsgo::DEFAULT_OWNER_NO_APPLICANT;
                    }?>
                    <?= $this->render('_form_anketa_short_birth', [
                        'model' => $model,
                        'modelDrivers' => $modelDrivers,
                    ]) ?>
                <?php elseif ($model->checkVehicleOwnerDataManual()):?>
                    <?= $this->render('_form_anketa_manual', [
                        'model' => $model,
                        'modelDrivers' => $modelDrivers,
                        'countries' => $countries,
                    ]) ?>
                <?php else: ?>
                    <?= $this->render('_form_anketa', [
                        'model' => $model,
                        'modelDrivers' => $modelDrivers,
                    ]) ?>
                <?php endif;?>

            </div>
        </div>
</section>
