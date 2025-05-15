<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $model \backend\models\parts\HtmlParts */

?>
<?php if (!empty($model->body)): ?>
    <!--====================| WEBPOLIS APP |====================-->
    <section class="litro-app py-5 mt-lg-5 mt-md-4 mt-0">
        <div class="container">
            <div class="row row-gap-5">
                <div class="col-12 col-xl-5 col-lg-6">
                    <div class="d-flex flex-column justify-content-center h-100">
                        <h4 class="text-center text-lg-start text-secondary display-5 fw-bold">
                            <?= Yii::t('frontend', 'О проекте') ?>
                        </h4>
                        <div class="text-center text-lg-start fs-7 text-secondary fw-normal mt-4">
                            <?php print ($model->body); ?>
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 d-none d-xl-block"></div>
                <div class="col-12 col-xl-5 col-lg-6">
                    <div class="d-flex">
                        <img class="w-100 h-100 rounded-3 object-fit-contain" style="object-position: center;"
                             src="<?= $model->image; ?>" alt="<?= $model->name; ?>">
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>