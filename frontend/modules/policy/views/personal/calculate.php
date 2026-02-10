<?php

use frontend\modules\policy\assets\OsgoAsset;
use yii\helpers\Html;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $model backend\modules\policy\models\PolicyAccident */
/* @var $modelPage \backend\models\page\Pages */
/* @var $logo string */
/* @var $companies backend\modules\policy\models\Company[] */
/* @var $result array */
/* @var $tariffs array */

OsgoAsset::register($this);

$this->title = !empty($modelPage->name) ? $modelPage->name : Yii::t('policy','PERSONAL');
$this->params['breadcrumbs'][] = !empty($modelPage->name) ? $modelPage->name : Yii::t('policy','PERSONAL');

?>

<div class="py-5 bg-light min-vh-100">
    <div class="container">
        <!-- Calculator Section -->
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">
                <?php Pjax::begin([
                    'id' => 'personal-calc-pjax',
                    'enablePushState' => false,
                    'timeout' => 5000,
                ]); ?>
                    <?= $this->render('_form_calc', [
                        'model' => $model,
                        'companies' => $companies,
                        'result' => $result,
                        'tariffs' => $tariffs,
                    ]) ?>
                <?php Pjax::end(); ?>
            </div>
        </div>

        <?php if (!empty($modelPage->body)): ?>
            <div class="row mt-5 pt-5 border-top">
                <div class="col-12">
                    <div class="prose max-w-none text-muted">
                        <?= $modelPage->body ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.letter-spacing-1 { letter-spacing: 1px; }
.apply-suggestion-uztravel:hover {
    background-color: #dc3545 !important;
    color: white !important;
    border-color: #dc3545 !important;
    transform: translateY(-2px);
}
.badge { cursor: pointer; }
</style>
