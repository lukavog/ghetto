<?php

/** @var yii\web\View $this */
/** @var string $widgetId */
/** @var string $classes */
/** @var array $leftItems */
/** @var array $centerItems */
/** @var array $rightItems */
/** @var array $brandConfig */
/** @var string $expandBreakpoint */
/** @var bool $sticky */
/** @var bool $shrinkOnScroll */
/** @var string $glassmorphismStyles */
/** @var string $gradientStyles */
/** @var bool $gradientAnimationEnabled */

use app\helpers\HeaderHelper;
use yii\bootstrap5\Html;
use yii\bootstrap5\NavBar;
use yii\helpers\Json;

// Get mobile menu configuration
$mobileMenuConfig = Yii::$app->params['header']['mobileMenu'] ?? [];
$mobileButtonConfig = $mobileMenuConfig['button'] ?? [];
$mobileButtonPosition = $mobileMenuConfig['buttonPosition'] ?? 'top-right';

// Get mega menu JS config if needed
$megaMenuItems = HeaderHelper::getMegaMenuItems();
$megaMenuJsConfig = HeaderHelper::getMegaMenuJsConfig();
$hasMegaMenus = !empty($megaMenuItems) && HeaderHelper::isMegaMenuEnabled();

// Get dropdown behavior config for unified dropdown manager
$dropdownJsConfig = HeaderHelper::getDropdownJsConfig();

// Build header attributes
$headerClasses = $classes;

// Add gradient animation class if enabled
if ($gradientAnimationEnabled) {
    $headerClasses .= ' header-gradient-animated';
}

$headerAttributes = [
    'id' => $widgetId,
    'class' => $headerClasses,
];

// Combine inline styles (glassmorphism + gradient)
$inlineStyles = [];
if (!empty($glassmorphismStyles)) {
    $inlineStyles[] = $glassmorphismStyles;
}
if (!empty($gradientStyles)) {
    $inlineStyles[] = $gradientStyles;
}
if (!empty($inlineStyles)) {
    $headerAttributes['style'] = implode('; ', $inlineStyles);
}

// Add mega menu JS config as data attribute if mega menus exist
if ($hasMegaMenus) {
    $headerAttributes['data-megamenu-config'] = Json::encode($megaMenuJsConfig);
}

// Add dropdown behavior config as data attribute
$headerAttributes['data-dropdown-config'] = Json::encode($dropdownJsConfig);

// Add data attribute for CSS to disable hover when openOnHover is false
if (!$dropdownJsConfig['openOnHover']) {
    $headerAttributes['data-hover-disabled'] = 'true';
}

echo Html::beginTag('header', $headerAttributes);

    // Build navbar options
    $navbarOptions = [
        'options' => [
            'class' => 'navbar-expand-' . $expandBreakpoint . ' navbar',
            'id' => 'main-navbar'
        ]
    ];

    // Add sticky class if enabled
    if ($sticky) {
        $navbarOptions['options']['class'] .= ' fixed-top';
    }

    // Add data attribute for shrink on scroll
    if ($shrinkOnScroll) {
        $navbarOptions['options']['data-shrink-on-scroll'] = '1';
    }

    // Start NavBar - this creates container, toggler, and collapse div automatically
    NavBar::begin($navbarOptions);

    // Brand label with optional logo
    echo Html::a($brandConfig['label'], $brandConfig['url'], ['class' => 'navbar-brand']);

    // LEFT zone - Main navigation
    echo Html::beginTag('ul', ['class' => 'navbar-nav me-auto']);
        foreach ($leftItems as $item) {
            echo $this->render('_header-item', ['item' => $item]);
        }
    echo Html::endTag('ul');

    // CENTER zone (optional)
    if (!empty($centerItems)) {
        echo Html::beginTag('ul', ['class' => 'navbar-nav mx-auto']);
            foreach ($centerItems as $item) {
                echo $this->render('_header-item', ['item' => $item]);
            }
        echo Html::endTag('ul');
    }

    // RIGHT zone - Widgets and secondary items
    echo Html::beginTag('ul', ['class' => 'navbar-nav ms-auto']);
        foreach ($rightItems as $item) {
            echo $this->render('_header-item', ['item' => $item]);
        }
    echo Html::endTag('ul');

    NavBar::end();

    // Custom mobile menu button - rendered OUTSIDE NavBar for visibility
    echo $this->render('_mobile-menu-button', [
        'config' => $mobileButtonConfig,
        'buttonPosition' => $mobileButtonPosition,
    ]);

    // Mobile Menu (custom off-canvas, rendered outside NavBar)
    echo $this->render('_mobile-menu', [
        'leftItems' => $leftItems,
        'centerItems' => $centerItems,
        'rightItems' => $rightItems,
        'mobileMenuConfig' => $mobileMenuConfig,
    ]);

    echo Html::endTag('header');
    ?>
