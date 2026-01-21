<?php

/**
 * Email Campaigns Configuration
 *
 * This file contains all campaign-related settings.
 * Enable the feature by setting 'features.campaigns' => true in params.php
 */

return [
    /**
     * General settings
     */
    'enabled' => true,

    /**
     * Sending configuration
     */
    'sending' => [
        // Number of recipients to process per batch
        'batchSize' => 100,

        // Delay between batches in seconds (rate limiting)
        'delayBetweenBatches' => 5,

        // Maximum emails per hour (0 = unlimited)
        'maxPerHour' => 1000,

        // Number of retry attempts for failed sends
        'retryAttempts' => 3,

        // Timeout for individual email sends (seconds)
        'timeout' => 30,
    ],

    /**
     * Tracking configuration
     */
    'tracking' => [
        // Enable email open/click tracking
        'enabled' => true,

        // Use the existing email_log table for tracking
        'useEmailLog' => true,

        // Track email opens via pixel
        'trackOpens' => true,

        // Track link clicks
        'trackClicks' => true,
    ],

    /**
     * Audience configuration
     */
    'audience' => [
        // Available audience sources
        'sources' => [
            'subscribers' => true,    // Newsletter subscribers
            'contacts' => true,       // CRM contacts
            'users' => true,          // Registered users
        ],

        // Only send to recipients with marketing consent
        'requireMarketingConsent' => true,

        // Default behavior for unsubscribed recipients
        'excludeUnsubscribed' => true,
    ],

    /**
     * Content editor configuration
     */
    'editor' => [
        // Use Editor.js block editor
        'useBlockEditor' => true,

        // Allowed block types
        'allowedBlocks' => [
            'header',
            'paragraph',
            'list',
            'image',
            'button',
            'divider',
            'quote',
        ],

        // Maximum image upload size (bytes)
        'maxImageSize' => 5 * 1024 * 1024, // 5MB

        // Allowed image extensions
        'allowedImageExtensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
    ],

    /**
     * Admin interface configuration
     */
    'admin' => [
        'enabled' => true,
        'menuLabel' => 'Campaigns',
        'menuIcon' => 'bi bi-megaphone',
        'perPage' => 20,
    ],

    /**
     * Default merge tags available in all campaigns
     */
    'mergeTags' => [
        '{{email}}' => 'Recipient email address',
        '{{name}}' => 'Recipient name',
        '{{first_name}}' => 'First name (contacts)',
        '{{last_name}}' => 'Last name (contacts)',
        '{{username}}' => 'Username (users)',
        '{{company}}' => 'Company name (contacts)',
        '{{site_name}}' => 'Site/application name',
        '{{current_year}}' => 'Current year',
    ],

    /**
     * Scheduling configuration
     */
    'scheduling' => [
        // Enable scheduled campaigns
        'enabled' => true,

        // Check interval for scheduled campaigns (seconds)
        'checkInterval' => 60,

        // Minimum advance scheduling (minutes)
        'minAdvance' => 5,
    ],
];
