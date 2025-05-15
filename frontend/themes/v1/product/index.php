<?php

use backend\modules\handbook\models\HandbookLegalType;
use yii\helpers\Url;

/* @var $legal_type_list \backend\modules\handbook\models\HandbookLegalType */
/* @var $legal_type \backend\modules\handbook\models\HandbookLegalType */
/* @var $items \backend\models\insurance\InsuranceProduct */
/* @var $item \backend\models\insurance\InsuranceProduct */

$tab_index = Yii::$app->request->get('entity') ? intval(Yii::$app->request->get('entity')) : 0;

$this->title = Yii::t('title', 'Все виды страхования WEBPOLIS');

?>
<?php if (!empty($legal_type_list)):?>
    <section class="section-plan mt-3" id="choosePlan">
        <div class="container mt-3">
            <div class=" mt-2" data-aos="fade-up" data-aos-delay="1000">
                <h2 class="sections-primary-title text-center"><?=Yii::t('app','Выберите тип полиса')?></h2>
                <form action="" class="d-flex align-items-center justify-content-center">
                    <ul class="nav nav-pills d-inline-flex  align-items-center justify-content-center bg-white my-3 mx-auto rounded-5 p-2 border-custom-secondary" id="pills-tab"
                        role="tablist">
                        <?php foreach ($legal_type_list as $key => $legal_type):?>
                            <li class="nav-item <?=($key==0) ? 'me-2 active' : 'ms-2'?>" role="presentation">
                                <label for="t<?=($key+1)?>" class="nav-link rounded-5 <?=($key==$tab_index) ? 'active' : ''?>" id="pills-<?=($key)?>-tab" data-bs-toggle="pill"
                                       data-bs-target="#pills-<?=($key)?>" type="button" role="tab" aria-controls="pills-<?=($key)?>"
                                       aria-selected="<?=($key==$tab_index) ? 'true' : 'false'?>">
                                    <?= $legal_type->nameLocale; ?>
                                </label>
                            </li>
                            <?php if ($key == 0):?>
                                    <span class="button2"></span>
                            <?php endif;?>
                        <?php endforeach;?>
                        <div class="blob"></div>
                    </ul>
                </form>

                <div class="tab-content" id="pills-tabContent">
                    <?php foreach ($legal_type_list as $key => $legal_type):?>
                        <div class="tab-pane fade show <?=($key==$tab_index) ? 'active' : ''?>" id="pills-<?=($key)?>" role="tabpanel" aria-labelledby="pills-<?=($key)?>-tab">
                            <div class="row gy-4">
                                <?php $items = $legal_type->getProducts()->orderBy(['weight' => SORT_ASC, 'title' => SORT_ASC])->all(); ?>
                                <?php if (!empty($items)):?>
                                    <?php foreach ($items as $key_i => $item):?>
                                        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                                            <a href="<?= Url::to(['product/view', 'slug' => $item->slug])?>" class="tab-pane__box card-custom d-block rounded-3 overflow-hidden shadow-sm shadow-hover-scale h-100 my-3 my-3">
                                                <img class="card-custom--icon" src="<?= $item->icon; ?>" alt="">
                                                <h3 class="card-custom--text"><?= $item->title; ?></h3>
                                            </a>
                                        </div>
                                    <?php endforeach;?>
                                <?php endif;?>
                            </div>
                        </div>
                    <?php endforeach;?>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>