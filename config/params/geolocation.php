<?php

/**
 * Geolocation Configuration
 *
 * IP-based geolocation for automatic language detection.
 * Uses ip-api.com (free, no API key required).
 *
 * INTEGRATION POINTS:
 *   - Helper: GeoLocationHelper (helpers/GeoLocationHelper.php)
 *   - Component: LanguageBootstrap (components/LanguageBootstrap.php)
 *   - Feature Toggle: features.geolocation in params.php
 *
 * HOW IT WORKS:
 *   1. On first visit, user's IP is sent to ip-api.com
 *   2. Country code is returned (e.g., 'SI', 'DE', 'US')
 *   3. Country is mapped to language using countryToLanguage
 *   4. Language is set in session (won't override user's explicit choice)
 *
 * RATE LIMITS (ip-api.com free tier):
 *   - 45 requests per minute
 *   - No API key required
 *   - Caching recommended (enabled by default)
 *
 * PRIVACY CONSIDERATIONS:
 *   - IP addresses are sent to third-party service
 *   - Consider mentioning in privacy policy
 *   - Location data is cached, not permanently stored
 */

return [
    // ============================================================
    // Core Settings
    // ============================================================

    /**
     * Feature-level toggle (also requires features.geolocation = true)
     */
    'enabled' => true,

    /**
     * Geolocation provider
     * Currently supported: 'ip-api'
     * Future: 'maxmind', 'ipstack'
     */
    'provider' => 'ip-api',

    /**
     * Fallback language when geolocation fails or country not mapped
     */
    'fallbackLanguage' => 'en',

    // ============================================================
    // Caching
    // ============================================================

    /**
     * Enable caching of geolocation results
     * Highly recommended to reduce API calls
     */
    'cacheEnabled' => true,

    /**
     * Cache duration in seconds (default: 24 hours)
     * Location doesn't change often, so long cache is fine
     */
    'cacheDuration' => 86400,

    // ============================================================
    // Country to Language Mapping
    // ============================================================

    /**
     * Map ISO 3166-1 alpha-2 country codes to language codes
     * Only add countries where you want to override the default mapping
     * See GeoLocationHelper::DEFAULT_COUNTRY_MAPPINGS for built-in defaults
     *
     * Example: Override Switzerland to use French instead of German
     * 'CH' => 'fr',
     */
    'countryToLanguage' => [
        // Your custom mappings here
        // These override the built-in defaults in GeoLocationHelper

        // Example: If you want Austria to use English
        // 'AT' => 'en',
    ],

    // ============================================================
    // Behavior Settings
    // ============================================================

    /**
     * Cookie name used to check for existing language preference
     * Should match the cookie name used by localeurls
     */
    'languageCookieName' => 'language',

    /**
     * Only detect language on specific routes (empty = all routes)
     * Useful to limit geolocation to homepage only
     *
     * Example: ['site/index', 'site/landing']
     */
    'detectOnRoutes' => [],

    /**
     * Skip geolocation for these user agents (bots, crawlers)
     * Reduces unnecessary API calls
     */
    'skipUserAgents' => [
        'googlebot',
        'bingbot',
        'yandex',
        'baiduspider',
        'facebookexternalhit',
        'twitterbot',
        'linkedinbot',
    ],
];
