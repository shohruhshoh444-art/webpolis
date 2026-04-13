<?php
/** @var $insurance_cards \backend\models\post\PostCategories */
?>
<section class="all-insurance">

    <div class="container-fluid container-lg all-insuranse-cards">
        <div class="row g-xl-5 g-4 g-0 justify-content-center">
            <?php
            if ($insurance_cards) {
                $posts = $insurance_cards->activePosts;
                foreach ($posts as $post) {
                    $imagePath = $post->image ?? '/themes/v1/assets/image/safe-all-image.png';
                    ?>
                    <div class="col-xl-6 col-lg-8 col-md-11 col-11">
                        <div class="all-insurance-card p-4 d-md-flex align-items-center justify-content-between">
                            <div class="all-description d-flex flex-column align-items-center align-items-md-start">
                                <h3 class="fw-bold mb-4 text-center text-md-start"><?= $post->title ?></h3>
                                <div class="btns d-flex gap-2">
                                    <a href="<?= \yii\helpers\Url::to(['post/view', 'slug' => $post->slug]) ?>" class="fw-medium text-decoration-none bg-danger text-white p-2 px-4 rounded-pill d-inline-block"><?= Yii::t('frontend', 'Batafsil') ?></a>
                                    <a href="<?= $post->url ?? '#' ?>" class="fw-medium text-decoration-none bg-danger text-white p-2 px-4 rounded-pill d-inline-block"><?= Yii::t('frontend', 'Sotib olish') ?></a>
                                </div>
                            </div>

                            <div class="card-all-image d-flex justify-content-center">
                                <img src="<?= Yii::getAlias('@web') . $imagePath ?>"
                                     class="img-fluid" alt="">
                            </div>
                        </div>
                    </div>
                    <?php
                }
            }
            ?>
        </div>
    </div>
</section>

