<?php
/**
 * SEO Configuration
 * Part of params.php - see main file for DB override legend
 *
 * This configures the SEO helper for page titles, meta descriptions,
 * keywords, and Open Graph tags.
 *
 * INTEGRATION POINTS:
 *   - Helper: SeoHelper (all SEO operations)
 *   - Layout: views/layouts/main.php (title rendering)
 *   - Views: Individual view files set SEO data
 *
 * HOW IT WORKS:
 *   1. Views call SeoHelper::setTitle(), setDescription(), etc.
 *   2. Layout calls SeoHelper::getFormattedTitle() for <title> tag
 *   3. Layout calls SeoHelper::render($this) to output meta tags
 *
 * CONFIGURATION PRIORITY:
 *   Database (system_setting) > params.php > hardcoded defaults
 *
 * TITLE FORMATS:
 *   Regular pages: "Page Title | Site Name" (configurable separator)
 *   Homepage: "Site Name - Tagline" (configurable format)
 *   Fallback: "Site Name" (if no page title set)
 *
 * SEO BEST PRACTICES:
 *   - Title: 50-60 characters (Google truncates at ~60)
 *   - Description: 150-160 characters
 *   - Keywords: Use sparingly, less SEO value now
 *   - Open Graph: Required for social media sharing
 *
 * EXAMPLES:
 *
 *   Example 1: View file setting SEO data
 *     SeoHelper::setTitle('About Us');
 *     SeoHelper::setDescription('Learn about our company...');
 *     SeoHelper::setKeywords(['company', 'services', 'contact']);
 *
 *   Example 2: Layout rendering title
 *     <title>Html::encode(SeoHelper::getFormattedTitle()) </title>
 *
 *   Example 3: Layout rendering meta tags
 *     <?php SeoHelper::render($this);
 *
 * CROSS-REFERENCES:
 *   - Site name: ConfigHelper::getSiteName()
 *   - Tagline: ConfigHelper::getSiteTagline()
 *   - Database: system_setting table (seo_* keys)
 */

return [
    // Title configuration
    'title' => [
        'separator' => '|',                     // ⚙️ DB: seo_title_separator | Common: '|', '-', '·', ':'
        'position' => 'end',                    // ⚙️ DB: seo_title_position | 'end' = "Page | Site" (recommended)
        'maxLength' => 60,                      // ⚙️ DB: seo_title_maxLength | Google truncates ~60 chars
    ],

    // Homepage title configuration
    'homepage' => [
        'format' => '{site_name} - {tagline}',  // ⚙️ DB: seo_homepage_format | Placeholders: {site_name}, {tagline}
    ],

    // Description configuration
    'description' => [
        'maxLength' => 160,                     // ⚙️ DB: seo_description_maxLength | Google truncates ~160 chars
    ],
    'defaultDescription' => '',                 // ⚙️ DB: seo_defaultDescription | Fallback meta description

    // Keywords configuration
    'defaultKeywords' => '',                    // ⚙️ DB: seo_defaultKeywords | Minimal SEO value now

    // Open Graph configuration
    'defaultOgImage' => '',                     // ⚙️ DB: seo_defaultOgImage | Path relative to @web
];
