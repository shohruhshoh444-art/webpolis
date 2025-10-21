<?php

use frontend\modules\policy\assets\OsgoAsset;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * OSGO Policy Creation View
 *
 * @var $this yii\web\View
 * @var $model backend\modules\policy\models\PolicyOsgo
 * @var $modelPage backend\models\page\Pages|null
 * @var $logo string
 */

// Register assets
OsgoAsset::register($this);

// Constants
const DEFAULT_TITLE = 'Оформление полиса ОСГОВТС (ОСАГО)';
const META_TYPE = 'page';

// Helper function for safe attribute access
$safeGet = function($object, $attribute, $default = null) {
    return ($object && !empty($object->$attribute))
        ? Html::encode($object->$attribute)
        : $default;
};

// Get base URL once
$baseUrl = Yii::$app->request->hostInfo;
$currentUrl = $baseUrl . Url::current();

// Set page title and breadcrumb
$pageTitle = $safeGet($modelPage, 'meta_title', Yii::t('policy', DEFAULT_TITLE));
$this->title = $pageTitle;

// Set breadcrumbs
$breadcrumbTitle = $safeGet($modelPage, 'name', Yii::t('policy', DEFAULT_TITLE));
$this->params['breadcrumbs'][] = $breadcrumbTitle;

// Meta data configuration
$metaConfig = [
    'meta_type' => META_TYPE,
    'meta_url' => $currentUrl,
    'meta_image' => $logo, // Default image
];

// Process page-specific meta data if modelPage exists
if ($modelPage !== null) {
    // Handle image
    if (!empty($modelPage->image)) {
        $imageUrl = $baseUrl . $modelPage->image;
        $metaConfig['meta_image'] = $imageUrl;
        $this->params['header_bg_image'] = $modelPage->image;
    }

    // Handle SEO meta tags
    $seoFields = ['meta_keywords', 'meta_description'];
    foreach ($seoFields as $field) {
        if (!empty($modelPage->$field)) {
            $metaConfig[$field] = Html::encode($modelPage->$field);
        }
    }
}

// Apply all meta configurations
foreach ($metaConfig as $key => $value) {
    $this->params[$key] = $value;
}

// Additional SEO enhancements
$this->registerMetaTag([
    'name' => 'robots',
    'content' => 'index, follow'
]);

$this->registerMetaTag([
    'property' => 'og:title',
    'content' => $pageTitle
]);

$this->registerMetaTag([
    'property' => 'og:type',
    'content' => 'website'
]);

$this->registerMetaTag([
    'property' => 'og:url',
    'content' => $currentUrl
]);

if (isset($metaConfig['meta_image'])) {
    $this->registerMetaTag([
        'property' => 'og:image',
        'content' => $metaConfig['meta_image']
    ]);
}

if (isset($metaConfig['meta_description'])) {
    $this->registerMetaTag([
        'property' => 'og:description',
        'content' => $metaConfig['meta_description']
    ]);
}

// Schema.org structured data for insurance service
$this->registerLdJson([
    '@context' => 'https://schema.org',
    '@type' => 'InsuranceAgency',
    'name' => Yii::$app->name,
    'description' => $metaConfig['meta_description'] ?? $pageTitle,
    'url' => $baseUrl,
    'serviceType' => 'ОСГОВТС (ОСАГО)',
]);

?>

    <main class="middle" role="main">
        <div class="policy-travel-create">
            <div class="container">

                <?php if (Yii::$app->session->hasFlash('success')): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= Html::encode(Yii::$app->session->getFlash('success')) ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>

                <?php if (Yii::$app->session->hasFlash('error')): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= Html::encode(Yii::$app->session->getFlash('error')) ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>

                <div class="flex-center-block contact-us-page__container my-3">
                    <div class="policy-form-wrapper">
                        <?php if ($model): ?>
                            <?= $this->render('_form_calc', [
                                'model' => $model,
                            ]) ?>
                        <?php else: ?>
                            <div class="alert alert-warning" role="alert">
                                <?= Yii::t('policy', 'Форма временно недоступна. Пожалуйста, попробуйте позже.') ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </main>

<?php
// Register additional scripts if needed
$this->registerJs("
    // Analytics tracking for form views
    if (typeof gtag !== 'undefined') {
        gtag('event', 'page_view', {
            'page_title': 'OSGO Policy Form',
            'page_location': window.location.href,
            'page_path': window.location.pathname
        });
    }
", \yii\web\View::POS_READY);
?>