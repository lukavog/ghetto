<?php

/**
 * Admin Layout Template
 *
 * Separate layout for admin panel with sidebar navigation.
 * Does NOT extend main.php - completely independent layout.
 *
 * @var yii\web\View $this
 * @var string $content
 */

use app\assets\AdminAsset;
use app\helpers\T;
use app\helpers\AdminHelper;
use app\helpers\AdminSearchHelper;
use app\helpers\ConfigHelper;
use app\widgets\Alert;
use app\widgets\admin\ConfirmModal;
use yii\bootstrap5\Html;
use yii\bootstrap5\Nav;

// =============================================================================
// SUPERADMIN CONFIGURATION
// =============================================================================
// Set to true to show role access badges next to menu items (superadmin only)
// Badges show which roles can access each menu item: S=Superadmin, A=Admin, M=Moderator, U=User
$showRoleBadges = true;

// =============================================================================
// ASSETS & META TAGS
// =============================================================================

AdminAsset::register($this);

$this->registerCsrfMetaTags();
$this->registerMetaTag(['charset' => Yii::$app->charset], 'charset');
$this->registerMetaTag(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1, shrink-to-fit=no']);
$this->registerMetaTag(['name' => 'robots', 'content' => 'noindex, nofollow'], 'robots');
$this->registerLinkTag(['rel' => 'icon', 'type' => 'image/x-icon', 'href' => Yii::getAlias('@web/favicon.ico')]);

$this->registerCssFile('@web/css/fonts.css');
$this->registerCssFile('@web/css/fontawesome.min.css');
$this->registerJsFile('@web/js/admin-form-guard.js', ['depends' => [\yii\web\JqueryAsset::class]]);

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

echo '<!DOCTYPE html>';
echo Html::beginTag('html', ['lang' => Yii::$app->language, 'class' => 'h-100']);

// -----------------------------------------------------------------------------
// HEAD
// -----------------------------------------------------------------------------

echo Html::beginTag('head');
    echo Html::script($themeInitScript);
    echo Html::tag('title', Html::encode($this->title) . ' - ' . T::t('Admin Panel'));
    $this->head();
echo Html::endTag('head');

// -----------------------------------------------------------------------------
// BODY
// -----------------------------------------------------------------------------

echo Html::beginTag('body', ['class' => 'd-flex flex-column h-100 admin-body preload']);
$this->beginBody();

// -- Admin Header (Fixed, 70px) -----------------------------------------------

echo Html::beginTag('header', ['id' => 'admin-header', 'class' => 'admin-header']);
    echo Html::beginTag('nav', ['class' => 'navbar navbar-expand-md h-100']);

        // Mobile sidebar toggle button
        echo Html::button(Html::tag('i', '', ['class' => 'fas fa-bars']), [
            'class' => 'btn btn-link text-reset d-md-none me-2',
            'id' => 'sidebar-toggle-mobile',
            'aria-label' => T::t('Toggle sidebar'),
        ]);

        // Brand
        echo Html::a(
            Html::tag('i', '', ['class' => 'fas fa-cog me-2']) . ConfigHelper::getSiteName() . ' ' . Html::tag('span', T::t('Admin'), ['class' => 'text-muted']),
            ['/admin/index'],
            ['class' => 'navbar-brand']
        );

        // Right side: Search + Quick Action Icons
        echo Html::beginTag('div', ['class' => 'ms-auto d-flex align-items-center gap-2']);

            // Global Search (expandable)
            if (AdminSearchHelper::isEnabled()) {
                $searchConfig = AdminSearchHelper::getJsConfig();
                echo Html::beginTag('div', [
                    'id' => 'admin-global-search',
                    'class' => 'admin-global-search',
                    'data-url' => $searchConfig['url'],
                    'data-debounce' => $searchConfig['debounceMs'],
                    'data-min-length' => $searchConfig['minQueryLength'],
                ]);
                    // Search toggle button
                    echo Html::button(Html::tag('i', '', ['class' => 'fas fa-search']), [
                        'class' => 'admin-search-toggle',
                        'id' => 'admin-search-toggle',
                        'type' => 'button',
                        'aria-label' => T::t('Search'),
                        'title' => T::t('Search') . ' (' . $searchConfig['keyboardShortcut'] . ')',
                    ]);
                    // Expandable search input
                    echo Html::beginTag('div', ['class' => 'admin-search-input-wrapper']);
                        echo Html::input('text', 'admin-search', '', [
                            'id' => 'admin-search-input',
                            'class' => 'admin-search-input',
                            'placeholder' => $searchConfig['placeholder'],
                            'autocomplete' => 'off',
                        ]);
                        echo Html::button(Html::tag('i', '', ['class' => 'fas fa-times']), [
                            'id' => 'admin-search-close',
                            'class' => 'admin-search-close',
                            'type' => 'button',
                            'aria-label' => T::t('Close search'),
                        ]);
                    echo Html::endTag('div');
                    // Search results dropdown
                    echo Html::beginTag('div', ['id' => 'admin-search-results', 'class' => 'admin-search-results']);
                        echo Html::tag('div', '', ['class' => 'admin-search-results-content']);
                    echo Html::endTag('div');
                echo Html::endTag('div');
            }

            // Separator
            echo Html::tag('div', '', ['class' => 'admin-header-separator']);

            // Theme toggle
            echo Html::button(
                Html::tag('i', '', ['class' => 'fas fa-sun', 'id' => 'theme-icon-light']) .
                Html::tag('i', '', ['class' => 'fas fa-moon', 'id' => 'theme-icon-dark']),
                [
                    'id' => 'admin-theme-toggle',
                    'class' => 'admin-header-icon',
                    'type' => 'button',
                    'title' => T::t('Toggle theme'),
                    'aria-label' => T::t('Toggle theme'),
                ]
            );

            // Back to Site icon
            echo Html::a(
                Html::tag('i', '', ['class' => 'fas fa-external-link-alt']),
                Yii::$app->homeUrl,
                [
                    'class' => 'admin-header-icon',
                    'title' => T::t('Back to Site'),
                    'aria-label' => T::t('Back to Site'),
                ]
            );

            // Logout icon (form for POST)
            echo Html::beginForm(['/site/logout'], 'post', ['class' => 'd-inline']);
                echo Html::submitButton(
                    Html::tag('i', '', ['class' => 'fas fa-sign-out-alt']),
                    [
                        'class' => 'admin-header-icon',
                        'title' => T::t('Logout'),
                        'aria-label' => T::t('Logout'),
                    ]
                );
            echo Html::endForm();

        echo Html::endTag('div');

    echo Html::endTag('nav');
echo Html::endTag('header');

// -- Admin Layout Container ---------------------------------------------------

echo Html::beginTag('div', ['class' => 'admin-layout']);

    // -- Sidebar (Fixed, 280px) -----------------------------------------------

    echo Html::beginTag('aside', ['id' => 'admin-sidebar', 'class' => 'admin-sidebar']);

        // Sidebar search
        echo Html::beginTag('div', ['class' => 'sidebar-search']);
            echo Html::beginTag('div', ['class' => 'sidebar-search-wrapper']);
                echo Html::tag('i', '', ['class' => 'fas fa-search sidebar-search-icon']);
                echo Html::input('text', 'sidebar-search', '', [
                    'id' => 'sidebar-search-input',
                    'class' => 'sidebar-search-input',
                    'placeholder' => T::t('Search menu...'),
                    'autocomplete' => 'off',
                ]);
                echo Html::tag('kbd', 'Ctrl+K', ['class' => 'sidebar-search-shortcut']);
                echo Html::button(Html::tag('i', '', ['class' => 'fas fa-times']), [
                    'id' => 'sidebar-search-clear',
                    'class' => 'sidebar-search-clear',
                    'type' => 'button',
                    'aria-label' => T::t('Clear search'),
                ]);
            echo Html::endTag('div');
        echo Html::endTag('div');

        // Get grouped menu items - with role badges for superadmin if enabled
        $withBadges = $showRoleBadges && AdminHelper::isSuperadmin();
        $groupedItems = AdminHelper::getGroupedMenuItems($withBadges);

        // Render grouped navigation with section headers
        echo Html::beginTag('nav', ['class' => 'admin-nav']);
            $isFirst = true;
            foreach ($groupedItems as $group) {
                // Group header (skip for first/overview group)
                if (!$isFirst) {
                    echo Html::tag('div', Html::encode($group['label']), [
                        'class' => 'sidebar-group-header',
                        'data-group' => $group['key'],
                    ]);
                }
                $isFirst = false;

                // Group items
                echo Html::beginTag('ul', ['class' => 'nav flex-column', 'data-group' => $group['key']]);
                foreach ($group['items'] as $item) {
                    $isActive = Yii::$app->request->url === Yii::$app->urlManager->createUrl($item['url']);
                    $liClass = 'nav-item';
                    $aClass = 'nav-link d-flex align-items-center';
                    if ($isActive) {
                        $liClass .= ' active';
                        $aClass .= ' active';
                    }

                    echo Html::beginTag('li', ['class' => $liClass]);
                        $linkOptions = array_merge(['class' => $aClass], $item['linkOptions'] ?? []);
                        echo Html::a($item['label'], $item['url'], $linkOptions);
                    echo Html::endTag('li');
                }
                echo Html::endTag('ul');
            }
        echo Html::endTag('nav');

        // No results message
        echo Html::beginTag('div', ['id' => 'sidebar-no-results', 'class' => 'sidebar-no-results']);
            echo Html::tag('i', '', ['class' => 'fas fa-search']);
            echo Html::tag('span', T::t('No matching menu items'));
        echo Html::endTag('div');

    echo Html::endTag('aside');

    // -- Main Content ---------------------------------------------------------

    echo Html::beginTag('main', ['id' => 'admin-main', 'class' => 'admin-main']);
        echo Html::beginTag('div', ['class' => 'container-fluid py-4']);

            // Page title
            if (!empty($this->title)) {
                echo Html::tag('h1', Html::encode($this->title));
            }

            // Flash messages
            echo Alert::widget();

            // Page content
            echo $content;

        echo Html::endTag('div');
    echo Html::endTag('main');

echo Html::endTag('div');

// -- Mobile Overlay -----------------------------------------------------------

echo Html::tag('div', '', ['id' => 'sidebar-overlay', 'class' => 'sidebar-overlay']);

// -- Confirm Modal (for delete confirmations) ---------------------------------

echo ConfirmModal::widget();

// =============================================================================
// HTML DOCUMENT END
// =============================================================================

$this->endBody();
echo Html::endTag('body');
echo Html::endTag('html');
$this->endPage();
