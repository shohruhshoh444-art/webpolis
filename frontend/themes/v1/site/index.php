<?php

/* @var $this yii\web\View */
/* @var $title string */
/* @var $logo string */
/* @var $metaKeywords string */
/* @var $metaDescription string */
/* @var $footerText string */
/* @var $result array */
/* @var $videos \backend\models\post\Posts */
/* @var $slider \backend\models\sliders\Sliders */
/* @var $home_about_us_part \backend\models\parts\HtmlParts */
/* @var $why_choose_us \backend\models\post\PostCategories */
/* @var $companies_served \backend\models\post\PostCategories */
/* @var $partners \backend\models\post\PostCategories */
/* @var $comments \backend\models\comment\Comments */
/* @var $latest_news \backend\models\post\PostCategories */
/* @var $how_services \backend\models\post\PostCategories */
/* @var $modelOsgo \backend\modules\policy\models\PolicyOsgo */
/* @var $companies \backend\modules\policy\models\Company */
/* @var $product_list_online \backend\models\insurance\InsuranceProduct */

use backend\models\insurance\InsuranceProduct;
use backend\models\post\PostCategories;

$this->title = $title;

$this->params['meta_type'] = 'page';
$this->params['meta_url'] = Yii::$app->request->hostInfo;
$this->params['meta_image'] = $logo;
if ($metaKeywords !== null)
    $this->params['meta_keywords'] = $metaKeywords;
if ($metaDescription !== null)
    $this->params['meta_description'] = $metaDescription;

if ($footerText !== null)
    $this->params['footer_text'] = $footerText;

// Online va active productlarni tekshirish
$hasOnlineProducts = false;
if (!empty($product_list_online)) {
    foreach ($product_list_online as $item) {
        if ($item->is_online == InsuranceProduct::IS_ONLINE && $item->status == InsuranceProduct::STATUS_ACTIVE) {
            $hasOnlineProducts = true;
            break;
        }
    }
}

$faqHtml = '';
$faqCategory = PostCategories::getItemByKey(PostCategories::KEY_FAQ);
if ($faqCategory) {
    $faqs = $faqCategory->getActivePosts()->all();
    foreach ($faqs as $faq) {
        $faqHtml .= $this->render('@frontend/themes/v1/post/_item_faq', ['model' => $faq]);
    }
}

?>

<?= $this->render('inc/_block_header_intro', [
    'slider' => $slider
]) ?>

<?php if ($hasOnlineProducts): ?>
    <!-- Nav Tabs va OSAGO Form birgalikda -->
    <?= $this->render('inc/_block_product_list', [
        'model' => $modelOsgo,
        'companies' => $companies,
        'result' => $result,
        'product_list_online' => $product_list_online,
    ]) ?>
<?php endif; ?>

<?= $this->render('inc/_block_about_us', [
    'companies' => $companies,
    'faqHtml' => $faqHtml,
    'insurance_cards' => $insurance_cards ?? null,
]) ?>

<?php if (!empty($videos)): ?>
    <!--SECTION VIDEOS-->
    <?= $this->render('inc/_block_video', [
        'models' => $videos,
    ]) ?>
    <!--SECTION VIDEOS END-->
<?php endif; ?>

<?php if (!empty($partners) && 0): ?>
    <!--SECTION LATEST NEWS-->
    <?= $this->render('inc/_block_partners', [
        'model' => $partners,
    ]) ?>
    <!--SECTION LATEST NEWS END-->
<?php endif; ?>