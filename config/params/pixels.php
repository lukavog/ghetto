<?php
/**
 * Marketing Pixels Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Marketing pixel tracking for analytics and advertising platforms.
 * Integrates with cookie consent for GDPR compliance.
 * Manage pixels via admin panel at /admin/pixels
 *
 * INTEGRATION POINTS:
 *   - Helper: PixelHelper (query pixels, check consent)
 *   - Widget: PixelWidget (render in layout)
 *   - Model: Pixel (database model)
 *   - Admin: /admin/pixels (CRUD management)
 *
 * COOKIE CONSENT INTEGRATION:
 *   - Each pixel has a consent_category field
 *   - Categories: 'analytics', 'marketing', 'none'
 *   - Uses CookieConsentHelper::hasConsent() to check
 *   - Pixels with 'none' category always load
 *
 * WIDGET USAGE:
 *   In layouts/main.php head section:
 *     if (PixelHelper::shouldRender()) {
 *         echo PixelWidget::widget(['position' => 'head']);
 *     }
 *
 *   Before </body>:
 *     if (PixelHelper::shouldRender()) {
 *         echo PixelWidget::widget(['position' => 'body']);
 *     }
 *
 * SUPPORTED PROVIDERS:
 *   Core: Facebook Pixel, Google Analytics 4, Google Tag Manager
 *   Social: TikTok, LinkedIn, Pinterest, Twitter/X, Snapchat
 *   E-commerce: Klaviyo, Criteo, Bing Ads, Reddit
 *   Custom: Any custom script with name + code
 */

return [
    // Feature toggle (also requires features.pixels = true)
    'enabled' => true,

    // Only load pixels in production environment
    // Set to false to allow pixels in dev/staging for testing
    'productionOnly' => true,

    // Respect cookie consent settings
    // If true, pixels with analytics/marketing category only load after consent
    // If false, all pixels load regardless of consent status
    'respectCookieConsent' => true,

    // Default consent category for new pixels
    'defaultConsentCategory' => 'marketing',

    // Default environment for new pixels
    'defaultEnvironment' => 'production',
];
