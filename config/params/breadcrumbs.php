<?php
/**
 * Breadcrumbs Configuration
 * Part of params.php - see main file for DB override legend
 *
 * This configures the breadcrumb navigation displayed below the header.
 *
 * INTEGRATION POINTS:
 *   - Layout: views/layouts/main.php (renders breadcrumbs widget)
 *   - Views: Individual view files set $this->params['breadcrumbs']
 *   - Widget: yii\bootstrap5\Breadcrumbs
 *
 * HOW IT WORKS:
 *   1. Views set breadcrumb items via $this->params['breadcrumbs']
 *   2. Layout checks if breadcrumbs feature is enabled
 *   3. If enabled and breadcrumbs array is not empty, renders widget
 *
 * USAGE IN VIEWS:
 *   $this->params['breadcrumbs'][] = ['label' => 'Category', 'url' => ['/category/index']];
 *   $this->params['breadcrumbs'][] = 'Current Page';
 */

return [
    'enabled' => true,                          // Enable/disable breadcrumbs globally

    // Home link configuration
    // true = show default "Home" link
    // false = no home link
    // array = custom home link ['label' => '...', 'url' => [...]]
    'homeLink' => true,

    // Custom home link label (only used if homeLink = true)
    'homeLabel' => 'Home',                      // Text for home link
                                                // Can use HTML if encodeLabels = false

    // Encoding options
    'encodeLabels' => true,                     // HTML encode breadcrumb labels
                                                // Set to false to allow HTML/icons

    // Styling options
    'navOptions' => [
        'class' => 'breadcrumb-nav',            // CSS class for nav wrapper
        'aria-label' => 'breadcrumb',           // Accessibility label
    ],
    'options' => [
        'class' => 'breadcrumb',                // CSS class for breadcrumb list (Bootstrap default)
    ],
    'itemTemplate' => null,                     // Custom item template (null = use default)
                                                // Example: "<li class=\"breadcrumb-item\">{link}</li>\n"
    'activeItemTemplate' => null,               // Custom active item template (null = use default)
                                                // Example: "<li class=\"breadcrumb-item active\">{link}</li>\n"
];
