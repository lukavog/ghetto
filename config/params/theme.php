<?php
/**
 * Theme Configuration
 * Part of params.php - see main file for DB override legend
 */

return [
    // Core theme settings
    'default' => 'system', // 'light', 'dark', or 'system' | ⚙️ DB: default_theme overrides via ConfigHelper::getDefaultTheme()
    'enableTransition' => true, // Smooth theme transitions
    'persistChoice' => true, // Save user preference in localStorage

    // Location visibility flags
    'showInHeader' => true, // Show theme switcher in header/navbar
    'showFloating' => true, // Show floating theme widget

    // Widget configuration per location
    'widget' => [
        // Header/navbar widget settings
        'header' => [
            'type' => 'toggle',       // 'dropdown', 'toggle'
            'showLabels' => false,
            'size' => 'small',          // 'small', 'medium', 'large'
            'customClass' => '',        // Additional CSS classes
        ],

        // Floating widget settings (if showFloating = true)
        'floating' => [
            'type' => 'floating',       // 'floating', 'segmented', 'toggle'
            'position' => 'top-right',  // 'bottom-right', 'bottom-left', 'top-right', 'top-left'
            'expandBreakpoint' => 'lg', // Breakpoint to show widget: 'sm', 'md', 'lg', 'xl', 'xxl', or false for always visible
            'size' => 'medium',         // 'small', 'medium', 'large'
            'shape' => 'square',        // 'circle', 'square', 'rounded'
            'showLabels' => true,
            'shadow' => true,           // Drop shadow
            'animation' => true,        // Hover animations
            'customClass' => '',        // Additional CSS classes
        ],
    ],

    // Shared settings (used by all widget locations)
    'icons' => [
        'light' => '☀️',
        'dark' => '🌙',
        'system' => '💻'
    ],
    'labels' => [
        'light' => 'Light',
        'dark' => 'Dark',
        'system' => 'System'
    ],
];
