<?php
/**
 * Newsletter Configuration
 * Part of params.php - see main file for DB override legend
 *
 * This configures the NewsletterWidget which can be used in multiple ways:
 *   1. In footer columns: Set footer.columns[x].type = 'newsletter' (most common)
 *   2. Inline in any view: NewsletterWidget::widget(['type' => 'inline'])
 *   3. As a floating popup: Enable newsletter.widget.floating.enabled = true
 *
 * INTEGRATION WITH FOOTER:
 *   When you set footer.columns[x].type = 'newsletter', the footer will render
 *   NewsletterWidget::widget(['type' => 'footer']) which uses the 'footer' widget config below.
 *
 *   To avoid duplicate titles:
 *     - Set footer.columns[x].title = '' (no column header)
 *     - Set newsletter.widget.footer.showTitle = true (widget shows its own title)
 *
 *   Alternatively, if you want a column header instead of widget title:
 *     - Set footer.columns[x].title = 'Your Title' (shows column header)
 *     - Set newsletter.widget.footer.showTitle = false (hides widget title)
 */

return [
    'enabled' => true,

    // Core settings
    'requireVerification' => true,          // ⚙️ DB: newsletter_double_optin
    'sendWelcomeEmail' => true,             // ⚙️ DB: newsletter_welcome_email
    'defaultWidget' => 'footer',            // Default widget type: 'footer', 'inline', 'floating'

    // Widget configuration for each type
    'widget' => [
        // Footer widget (compact horizontal layout)
        // Used when: footer.columns[x].type = 'newsletter' OR NewsletterWidget::widget(['type' => 'footer'])
        'footer' => [
            'enabled' => true,             // Enable/disable this specific widget type (also requires features.newsletter = true)
            'title' => 'Join Mission Control',  // Widget's internal title (shown when showTitle = true)
            'placeholder' => 'your@email.com',
            'buttonText' => 'Launch',
            'showTitle' => true,            // Show widget's internal title (see integration notes above)
            'showPrivacyNote' => true,
            'size' => 'md',
            'customClass' => ''
        ],

        // Inline widget (full form with description)
        'inline' => [
            'enabled' => true,
            'title' => 'Stay in Orbit',
            'description' => 'Get template updates, new features, and developer tips delivered at light speed',
            'placeholder' => 'your@email.com',
            'buttonText' => 'Subscribe Now',
            'showTitle' => true,
            'showPrivacyNote' => true,
            'size' => 'md',
            'customClass' => ''
        ],

        // Floating widget (popup with delay)
        'floating' => [
            'enabled' => false,             // Disabled by default
            'title' => 'Join the Crew',
            'description' => 'Get the latest template updates and feature releases',
            'placeholder' => 'your@email.com',
            'buttonText' => 'Subscribe',
            'position' => 'bottom-right',   // 'bottom-right', 'bottom-left', 'top-right', 'top-left'
            'delay' => 5000,                // Delay before showing (milliseconds)
            'showTitle' => true,
            'size' => 'md',
            'customClass' => ''
        ]
    ],

    // Email configuration
    'email' => [
        'verificationSubject' => 'Confirm your Stellar Engine subscription',
        'welcomeSubject' => 'Welcome to Stellar Engine!',
        'fromEmail' => 'newsletter@stellar-engine.dev',
        'fromName' => 'Stellar Engine Team'
    ],

    // Cleanup settings
    'cleanup' => [
        'unverifiedDays' => 7,              // Delete unverified subscribers after X days
        'autoCleanup' => false              // Enable automatic cleanup (requires cron/queue)
    ]
];
