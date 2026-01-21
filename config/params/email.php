<?php
/**
 * Email Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Email system configuration including branding, tracking, and templates.
 *
 * DESIGN TOKENS INTEGRATION:
 *   Colors are automatically synced from web/css/variables.css via CssVariablesHelper.
 *   Change colors in variables.css and they automatically apply to emails.
 *   Override values below only if you want email-specific colors different from the website.
 *
 * INTEGRATION POINTS:
 *   - Helper: EmailHelper (app\helpers\EmailHelper) - sends emails
 *   - Helper: EmailStyleHelper (app\helpers\EmailStyleHelper) - inline styles
 *   - Helper: CssVariablesHelper (app\helpers\CssVariablesHelper) - color sync
 *   - Helper: EmailTrackingHelper (app\helpers\EmailTrackingHelper) - tracking
 *   - Model: EmailLog (app\models\EmailLog) - email tracking logs
 *   - Model: EmailTemplate (app\models\EmailTemplate) - DB templates
 *   - Controller: EmailController - tracking pixel endpoint
 *   - Database: email_log, email_template tables
 *   - Layouts: mail/layouts/branded.php, mail/layouts/branded-text.php
 *
 * HOW IT WORKS:
 *   1. EmailHelper sends email via compose()
 *   2. If tracking enabled, EmailLog entry created with unique tracking_id
 *   3. Tracking pixel injected into HTML before </body>
 *   4. When recipient opens email, pixel loads from /email/track/{id}
 *   5. EmailController logs open event (IP, user agent, timestamp)
 *   6. Admin can view stats at /admin/email-logs
 *
 * CSS VARIABLES USED (from web/css/variables.css):
 *   - --color-primary-500: Primary buttons, accents, links
 *   - --color-secondary-500: Secondary highlights
 *   - --color-neutral-*: Text, backgrounds, borders
 *   - --color-success/error/warning/info-*: Alert boxes
 *   - --font-family-body: Email font (fallback to Arial for email clients)
 */

return [
    'enabled' => true,                      // Enable email system

    // =========================================================================
    // Branding Configuration
    // =========================================================================
    // Customize email appearance to match your brand.
    // Set to null to use colors from web/css/variables.css automatically.
    // Only override if you need email-specific colors different from the website.

    'branding' => [
        'logoUrl' => null,                  // URL to logo image (null = use site name text)
        'logoWidth' => 150,                 // Max logo width in pixels
        'logoHeight' => 50,                 // Max logo height in pixels

        // COLOR OVERRIDES (null = use colors from variables.css)
        // Only set these if you want email colors different from your website.
        'primaryColor' => null,             // Primary color (null = use --color-primary-500)
        'secondaryColor' => null,           // Secondary color (null = use --color-secondary-500)
        'textColor' => null,                // Text color (null = use --color-neutral-900)
        'backgroundColor' => null,          // Email background (null = use --color-neutral-50)
        'contentBackground' => null,        // Content area (null = use --color-neutral-0)

        'footerText' => null,               // Custom footer text (null = default)
    ],

    // =========================================================================
    // Tracking Configuration
    // =========================================================================
    // Email open/click tracking via invisible 1x1 pixel.

    'tracking' => [
        'enabled' => true,                  // Enable email tracking
        'trackOpens' => true,               // Track email opens
        'trackClicks' => false,             // Track link clicks (future)
        'pixelEndpoint' => '/email/track',  // Tracking pixel URL path
        'retentionDays' => 90,              // DB: email_log_retention_days
    ],

    // =========================================================================
    // Template Configuration
    // =========================================================================
    // Database-driven email templates (optional, overrides file templates).

    'templates' => [
        'useDatabase' => false,             // Use database templates instead of files
        'cacheDuration' => 300,             // DB: email_template_cache_duration
        'fallbackToFiles' => true,          // Fall back to file templates if DB empty
    ],

    // =========================================================================
    // Sender Configuration
    // =========================================================================
    // Default sender information (can be overridden per-email).
    // These are also available via ConfigHelper::getEmailFromAddress(), etc.

    'sender' => [
        'fromEmail' => null,                // DB: email_from_address (null = use params senderEmail)
        'fromName' => null,                 // DB: email_from_name (null = use params senderName)
        'replyTo' => null,                  // DB: email_reply_to
    ],

    // =========================================================================
    // Rate Limiting
    // =========================================================================
    // Prevent email flooding and abuse.

    'rateLimit' => [
        'enabled' => true,                  // Enable rate limiting
        'resendDelay' => 60,                // DB: email_resend_delay - Seconds between resends
        'maxPerHour' => 10,                 // Max emails per hour per recipient
        'maxPerDay' => 50,                  // Max emails per day per recipient
    ],

    // =========================================================================
    // Admin Interface
    // =========================================================================
    // Email logs admin panel configuration.

    'admin' => [
        'enabled' => true,                  // Show email logs in admin panel
        'menuLabel' => 'Email Logs',        // Admin menu label
        'menuIcon' => 'bi bi-envelope',     // Admin menu icon (Bootstrap Icons)
        'perPage' => 50,                    // Rows per page in admin list
    ],
];
