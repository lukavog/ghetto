<?php
/**
 * Translation Configuration
 * Part of params.php - see main file for DB override legend
 */

return [
    // Core translation settings
    'enableAutoTranslate' => true,      // Automatically translate missing translations
    'defaultProvider' => 'google',      // 'google', 'openai', 'anthropic', 'deepl'
    'persistInCookie' => true,          // Store language preference in cookie
    'cookieDuration' => 30 * 24 * 3600, // Cookie duration in seconds (30 days)
    // 📋 DB: default_language - Default language code (e.g., 'en', 'sl') via ConfigHelper

    // Language display options
    'showInHeader' => false,             // Show language switcher in header/navbar
    'showInFooter' => true,             // Show language switcher in footer
    'showFloating' => true,            // Show floating language widget (like theme widget)

    // Widget configuration per location
    'widget' => [
        // Header/navbar widget settings
        'header' => [
            'type' => 'dropdown',       // 'dropdown', 'flags', 'text', 'full'
            // Layout options: flag, name, code, flag+name, flag+code, name+code, flag+name+code
            'layout' => 'flag',
            'size' => 'small',          // 'small', 'medium', 'large'
            'customClass' => '',        // Additional CSS classes
        ],

        // Footer widget settings
        'footer' => [
            'type' => 'text',           // 'dropdown', 'flags', 'text', 'full'
            // Layout options: flag, name, code, flag+name, flag+code, name+code, flag+name+code
            'layout' => 'name',
            'size' => 'medium',         // 'small', 'medium', 'large'
            'customClass' => '',        // Additional CSS classes
            'label' => 'Language',      // Label for the language section
        ],

        // Floating widget settings (if showFloating = true)
        'floating' => [
            'type' => 'text',          // 'dropdown', 'flags', 'text', 'full'
            'position' => 'top-left',   // 'bottom-right', 'bottom-left', 'top-right', 'top-left'
            'expandBreakpoint' => 'lg', // Breakpoint to show widget: 'sm', 'md', 'lg', 'xl', 'xxl', or false for always visible
            // Layout options: flag, name, code, flag+name, flag+code, name+code, flag+name+code
            'layout' => 'flag + code',
            'size' => 'medium',         // 'small', 'medium', 'large'
            'shape' => 'rounded',       // 'circle', 'square', 'rounded'
            'shadow' => true,           // Drop shadow
            'animation' => true,        // Hover animations
            'customClass' => '',        // Additional CSS classes
        ],
    ],
];
