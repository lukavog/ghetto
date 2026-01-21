<?php
/**
 * Scroll Navigation Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Provides scroll-to-top button and section navigation features.
 * Both are lightweight UI enhancements for improving page navigation.
 *
 * INTEGRATION POINTS:
 *   - Helper: ScrollNavigationHelper::isScrollToTopEnabled(), isSectionNavEnabled()
 *   - Widgets: ScrollToTopWidget, SectionNavigationWidget
 *   - Usage: Auto-registered in layout when enabled
 *
 * FEATURES:
 *   - Scroll to Top: Floating button that scrolls to page top
 *   - Section Navigation: Up/down buttons to navigate between page sections
 */

return [
    // ============================================================
    // Scroll to Top Button
    // ============================================================
    'scrollToTop' => [
        'enabled' => true,

        // Position on screen
        // Options: 'bottom-right', 'bottom-left', 'top-right', 'top-left'
        'position' => 'bottom-left',

        // Button size
        // Options: 'small' (36px), 'medium' (44px), 'large' (52px)
        'size' => 'large',

        // Button appearance
        'icon' => 'fas fa-chevron-up',  // FontAwesome icon class
        'shape' => 'circle',             // 'circle', 'rounded', 'square'

        // Behavior
        'showAfterPx' => 300,            // Show button after scrolling X pixels
        'scrollDuration' => 400,         // Smooth scroll duration in ms
        'offset' => 0,                   // Offset from top when scrolling (for sticky header)

        // Z-index (below chatbot at 9999)
        'zIndex' => 9998,

        // Accessibility
        'ariaLabel' => 'Scroll to top',

        // Styling options
        'style' => [
            'shadow' => true,            // Apply shadow
            'animation' => true,         // Enable hover/appear animations
            'customClass' => '',         // Additional CSS class
        ],
    ],

    // ============================================================
    // Section Navigation
    // ============================================================
    'sectionNav' => [
        'enabled' => true,              // Disabled by default (opt-in feature)

        // Position on screen
        // Options: 'none', 'left', 'right'
        'position' => 'right',

        // Navigation size
        // Options: 'small', 'medium', 'large'
        'size' => 'medium',

        // Section detection
        'sectionSelector' => '[data-section]', // CSS selector for sections
        'sectionAttribute' => 'data-section',  // Attribute to read section name

        // Alternative: detect by class (set to class name, e.g., 'page-section')
        'sectionClass' => null,

        // Navigation style
        'showDots' => true,              // Show dot indicators for sections
        'showLabels' => false,           // Show section labels on hover
        'showArrows' => true,            // Show up/down navigation arrows

        // Behavior
        'scrollDuration' => 500,         // Smooth scroll duration in ms
        'offset' => 80,                  // Offset from section top (for sticky header)
        'activeThreshold' => 0.5,        // Percentage of section visible to be "active"

        // Z-index
        'zIndex' => 9997,

        // Accessibility
        'ariaLabel' => 'Navigate sections',

        // Styling options
        'style' => [
            'shadow' => true,
            'animation' => true,
            'customClass' => '',
        ],

        // Mobile configuration
        'mobile' => [
            'enabled' => true,               // Show on mobile (< breakpoint)
            'breakpoint' => 768,             // Mobile breakpoint in px
            'position' => 'bottom-center',   // 'bottom-left', 'bottom-center', 'bottom-right'
            'scale' => 0.85,                 // Scale factor (0.5 - 1.0)
            'showDots' => true,              // Show dots on mobile
            'showArrows' => true,            // Show arrows on mobile
            'compact' => true,               // Use compact horizontal layout
        ],
    ],
];
