<?php

/**
 * Main Layout Template
 *
 * @var yii\web\View $this
 * @var string $content
 */

use app\assets\AppAsset;
use app\helpers\LanguageHelper;
use app\helpers\HeaderHelper;
use app\helpers\FooterHelper;
use app\helpers\CanvasAnimationsHelper;
use app\helpers\SeoHelper;
use app\helpers\BreadcrumbsHelper;
use app\widgets\Alert;
use app\widgets\ThemeWidget;
use app\widgets\LanguageWidget;
use app\widgets\HeaderWidget;
use app\widgets\FooterWidget;
use app\widgets\CanvasAnimationsWidget;
use app\widgets\ChatBotWidget;
use app\widgets\CookieConsentWidget;
use app\widgets\PixelWidget;
use app\widgets\ScrollToTopWidget;
use app\widgets\SectionNavigationWidget;
use app\helpers\ChatBotHelper;
use app\helpers\ScrollNavigationHelper;
use app\helpers\CookieConsentHelper;
use app\helpers\PixelHelper;
use app\helpers\ThemeHelper;
use app\helpers\MaintenanceHelper;
use app\widgets\MaintenanceIndicatorWidget;
use yii\bootstrap5\Breadcrumbs;
use yii\bootstrap5\Html;

// =============================================================================
// ASSETS & META TAGS
// =============================================================================

AppAsset::register($this);

$this->registerCsrfMetaTags();
$this->registerMetaTag(['charset' => Yii::$app->charset], 'charset');
$this->registerMetaTag(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1, shrink-to-fit=no']);
// Meta description and keywords (only if SeoHelper is not handling them)
if (!SeoHelper::isEnabled()) {
    $this->registerMetaTag(['name' => 'description', 'content' => $this->params['meta_description'] ?? '']);
    $this->registerMetaTag(['name' => 'keywords', 'content' => $this->params['meta_keywords'] ?? '']);
}
$this->registerLinkTag(['rel' => 'icon', 'type' => 'image/x-icon', 'href' => Yii::getAlias('@web/favicon.ico')]);

$this->registerCssFile('@web/css/fonts.css');
$this->registerCssFile('@web/css/fontawesome.min.css');

// =============================================================================
// THEME INITIALIZATION (runs before CSS to prevent flash of unstyled content)
// =============================================================================

$themeInitScript = <<<JS
(function() {
    var STORAGE_KEY = 'theme-preference';
    var stored = null;
    try { stored = localStorage.getItem(STORAGE_KEY); } catch(e) {}
    var theme = stored;
    if (!theme || theme === 'system') {
        theme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
    }
    document.documentElement.setAttribute('data-theme', theme);
    document.documentElement.setAttribute('data-bs-theme', theme);
})();
JS;

// =============================================================================
// HTML DOCUMENT START
// =============================================================================

$this->beginPage();

// Check if sticky footer is enabled (affects html class)
$hasStickyFooter = FooterHelper::isEnabled() && FooterHelper::getUIConfig('sticky', false);
$htmlClass = $hasStickyFooter ? '' : 'h-100';

echo '<!DOCTYPE html>';
echo Html::beginTag('html', ['lang' => Yii::$app->language, 'class' => $htmlClass]);

// -----------------------------------------------------------------------------
// HEAD
// -----------------------------------------------------------------------------

echo Html::beginTag('head');
    echo Html::script($themeInitScript);
    // Render page title with SEO formatting (falls back to $this->title)
    if (SeoHelper::isEnabled() && SeoHelper::getTitle() !== null) {
        echo Html::tag('title', Html::encode(SeoHelper::getFormattedTitle()));
    } else {
        echo Html::tag('title', Html::encode($this->title));
    }
    $this->head();
    // Render SEO meta tags (description, keywords, Open Graph)
    SeoHelper::render($this);
    // Marketing Pixels (head scripts)
    if (PixelHelper::shouldRender()) {
        echo PixelWidget::widget(['position' => 'head']);
    }
echo Html::endTag('head');

// -----------------------------------------------------------------------------
// BODY
// -----------------------------------------------------------------------------

// Build body classes (h-100 excluded when sticky footer is active to allow proper scrolling)
$bodyClasses = ['d-flex', 'flex-column', 'preload'];
if (!$hasStickyFooter) {
    $bodyClasses[] = 'h-100';
}

// Add sticky header class if header is sticky (for proper content spacing)
if (HeaderHelper::isEnabled() && HeaderHelper::getUIConfig('sticky', false)) {
    $bodyClasses[] = 'has-sticky-header';
}

// Add sticky footer class if footer is sticky (for proper content spacing)
if (FooterHelper::isEnabled() && FooterHelper::getUIConfig('sticky', false)) {
    $bodyClasses[] = 'has-sticky-footer';
}

echo Html::beginTag('body', ['class' => implode(' ', $bodyClasses)]);
$this->beginBody();

// -- Header (configurable via params.php) -------------------------------------

if (HeaderHelper::isEnabled()) {
    echo HeaderWidget::widget();
}

// -- Main Content -------------------------------------------------------------

echo Html::beginTag('main', ['id' => 'main', 'class' => 'flex-shrink-0', 'role' => 'main']);
    echo Html::beginTag('div', ['class' => 'container']);
        // Render breadcrumbs if enabled and links are set
        if (BreadcrumbsHelper::isEnabled() && !empty($this->params['breadcrumbs'])) {
            echo Breadcrumbs::widget(BreadcrumbsHelper::getWidgetOptions($this->params['breadcrumbs']));
        }
        echo Alert::widget();
        echo $content;
    echo Html::endTag('div');
echo Html::endTag('main');

// -- Footer (configurable via params.php) -------------------------------------

if (FooterHelper::isEnabled()) {
    echo FooterWidget::widget();
}

// -- Floating Widgets ---------------------------------------------------------

if (ThemeHelper::showFloating()) {
    echo ThemeWidget::widget(['location' => 'floating']);
}

if (LanguageHelper::isEnabled() && LanguageHelper::getConfig('showFloating', false)) {
    echo LanguageWidget::widget(['location' => 'floating']);
}

if (CanvasAnimationsHelper::isEnabled() && CanvasAnimationsHelper::isEnabledForPage()) {
    echo CanvasAnimationsWidget::widget();
}

if (ChatBotHelper::isEnabled()) {
    echo ChatBotWidget::widget();
}

// Maintenance Indicator (soft maintenance mode)
if (MaintenanceHelper::isActive() && MaintenanceHelper::isIndicatorEnabled()) {
    echo MaintenanceIndicatorWidget::widget();
}

// Scroll Navigation Widgets
if (ScrollNavigationHelper::isScrollToTopEnabled()) {
    echo ScrollToTopWidget::widget();
}

if (ScrollNavigationHelper::isSectionNavEnabled()) {
    echo SectionNavigationWidget::widget();
}

// Cookie Consent Banner (GDPR compliance)
if (CookieConsentHelper::isEnabled()) {
    echo CookieConsentWidget::widget();
}

// Marketing Pixels (body scripts - GTM noscript)
if (PixelHelper::shouldRender()) {
    echo PixelWidget::widget(['position' => 'body']);
}

// =============================================================================
// HTML DOCUMENT END
// =============================================================================

$this->endBody();
echo Html::endTag('body');
echo Html::endTag('html');
$this->endPage();
?>
