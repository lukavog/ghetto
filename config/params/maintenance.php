<?php
/**
 * Maintenance Mode Configuration
 * Part of params.php - see main file for DB override legend
 *
 * Enforces maintenance mode across the application.
 * When enabled, all traffic is blocked except for users with bypass roles.
 *
 * INTEGRATION POINTS:
 *   - Filter: MaintenanceFilter (components/MaintenanceFilter.php)
 *   - Helper: MaintenanceHelper (helpers/MaintenanceHelper.php)
 *   - CLI: MaintenanceController (commands/MaintenanceController.php)
 *   - View: views/site/maintenance.php
 *   - Database: system_setting (maintenance_mode, maintenance_message, maintenance_end_time)
 *
 * HOW IT WORKS:
 *   1. MaintenanceFilter attached as application behavior (config/web.php)
 *   2. On every request, checks ConfigHelper::isMaintenanceMode()
 *   3. If true, redirects to site/maintenance (unless user can bypass)
 *   4. Users with bypass roles see a banner but can still use the site
 *
 * CLI USAGE:
 *   ./yii maintenance/enable                    - Enable with default message
 *   ./yii maintenance/enable "Custom message"   - Enable with custom message
 *   ./yii maintenance/enable "msg" "2025-01-15" - Enable with end time
 *   ./yii maintenance/disable                   - Disable maintenance mode
 *   ./yii maintenance/status                    - Check current status
 *   ./yii maintenance/message "New message"     - Update message only
 *   ./yii maintenance/end-time "2025-01-15"     - Update end time only
 *
 * DATABASE SETTINGS (system_setting table):
 *   maintenance_mode         - Boolean, enables maintenance mode
 *   maintenance_message      - Custom message shown on maintenance page
 *   maintenance_end_time     - Estimated return time (optional)
 *   maintenance_bypass_roles - JSON array of roles that can bypass (optional)
 *
 * CROSS-REFERENCES:
 *   - Feature toggle: features.maintenance
 *   - Admin toggle: Quick actions in admin panel
 *   - Activity log: logMaintenanceMode() logs enable/disable
 */

return [
    'enabled' => true,                          // ⚙️ DB: maintenance_mode overrides via ConfigHelper::isMaintenanceMode()

    // Roles that can bypass maintenance mode
    // These users can still access the site during maintenance
    // Can be overridden in database: maintenance_bypass_roles setting
    // 'bypassRoles' => ['superadmin', 'admin'],

    // Additional routes allowed during maintenance
    // System routes (site/maintenance, site/error, debug/*, gii/*) are always allowed
    'allowedRoutes' => [
        'site/login',                           // Allow login so admins can access
        'auth/*',                               // OAuth callbacks
    ],

    // View configuration for maintenance page
    'view' => [
        'showEndTime' => true,                  // 🔗 DB: maintenance_end_time | Show if set
        'showContactEmail' => true,             // Show contact email
        'contactEmail' => '',                   // 🔗 DB: email_admin_address via ConfigHelper::getAdminEmail()
    ],
    // 📋 DB: maintenance_message - Custom message shown on maintenance page
    // 📋 DB: maintenance_end_time - Estimated return time (optional)

    // ============================================================
    // Maintenance Indicator Widget Configuration
    // ============================================================
    // Floating indicator shown during soft maintenance mode.
    // Visible to all users while they can still browse the site.
    // Displays in a configurable corner with pulsing animation.
    //
    // WIDGET: MaintenanceIndicatorWidget (widgets/MaintenanceIndicatorWidget.php)
    // LAYOUT: Rendered in views/layouts/main.php (floating widgets section)
    //
    'indicator' => [
        'enabled' => false,                      // Show indicator during maintenance

        // Position: 'top-left', 'top-right', 'bottom-left', 'bottom-right'
        'position' => 'top-right',

        // Icon class (FontAwesome)
        'icon' => 'fas fa-tools',               // Alternatives: 'fas fa-wrench', 'fas fa-cog'

        // Show estimated end time in indicator
        'showEndTime' => true,

        // Allow users to dismiss the indicator (session-based, reappears next day)
        'dismissible' => false,
    ],

    // ============================================================
    // Background Configuration (Enhanced Maintenance Page)
    // ============================================================
    // Background system supporting Three.js animations, static images,
    // video backgrounds, and color/gradients.
    //
    // INTEGRATION: CanvasAnimationsWidget for animations, inline CSS/HTML for others
    // DATABASE: maintenance_background_type, maintenance_background_config
    //
    'background' => [
        'enabled' => true,
        'type' => 'video',                  // 🔗 DB: maintenance_background_type | Options: animation, image, video, color

        // Animation settings (Three.js via CanvasAnimationsWidget)
        // Used when type = 'animation'
        'animation' => [
            'type' => 'cubes',                  // cubes, particles, waves, stars, geometric, network
            'cubeCount' => 3,                   // Number of cubes (1-10)
            'opacity' => 0.3,                   // Transparency (0.1-1.0)
            'speed' => 0.003,                   // Rotation speed (0.001-0.01)
            'particleCount' => 800,             // For particles animation (100-2000)
            'particleSize' => 0.015,            // Particle size (0.005-0.05)
            'spread' => 15,                     // Spread area (5-30)
            'segments' => 50,                   // For waves animation (20-100)
            'waveHeight' => 0.3,                // Wave amplitude (0.1-1.0)
            'waveSpeed' => 0.02,                // Wave speed (0.01-0.05)
            'starCount' => 1000,                // For stars animation (100-3000)
            'depth' => 50,                      // Field depth (20-100)
            'shapeCount' => 5,                  // For geometric animation (3-8)
            'nodeCount' => 30,                  // For network animation (10-50)
            'connectionDistance' => 3,          // Max connection distance (2-5)
        ],

        // Image background settings
        // Used when type = 'image'
        'image' => [
            'src' => '@web/images/backgrounds/maintenance.jpg',
            'position' => 'center center',      // CSS background-position
            'size' => 'cover',                  // cover, contain, auto
            'repeat' => 'no-repeat',            // repeat, no-repeat, repeat-x, repeat-y
            'fixed' => true,                    // Fixed on scroll (parallax effect)
            'overlay' => 'rgba(0,0,0,0.4)',     // Optional overlay color
        ],

        // Video background settings
        // Used when type = 'video'
        'video' => [
            'src' => '@web/videos/maintenance.mp4',
            'poster' => '@web/images/backgrounds/maintenance.jpg',  // Fallback/poster image
            'loop' => true,                     // Loop video playback
            'muted' => true,                    // Mute audio (required for autoplay)
            'autoplay' => true,                 // Start playing automatically
            'playsinline' => true,              // Play inline on mobile
            'overlay' => 'rgba(0,0,0,0.4)',     // Optional overlay color
            'mobileDisabled' => false,          // Show poster on mobile instead of video
        ],

        // Solid color/gradient
        // Used when type = 'color'
        'color' => [
            'value' => 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
            // Can be: solid color (#ffffff), linear-gradient(), radial-gradient()
        ],
    ],
    // 📋 DB: maintenance_background_config - JSON override for type-specific settings

    // ============================================================
    // Countdown Timer Configuration
    // ============================================================
    // Display countdown to estimated return time with auto-disable capability.
    //
    // FEATURES:
    //   - Live countdown updates (client-side JavaScript)
    //   - Auto-disable maintenance mode when countdown reaches zero
    //   - Server-side auto-disable check (run via cron: ./yii maintenance/check-auto-disable)
    //
    // DATABASE: maintenance_countdown_enabled, maintenance_countdown_end_time
    //
    'countdown' => [
        'enabled' => false,                     // 🔗 DB: maintenance_countdown_enabled
        'endTime' => null,                      // 🔗 DB: maintenance_countdown_end_time | ISO 8601 datetime
        'autoDisable' => true,                  // Auto-disable maintenance mode when countdown reaches zero
        'showDays' => true,                     // Show days in countdown
        'showHours' => true,                    // Show hours in countdown
        'showMinutes' => true,                  // Show minutes in countdown
        'showSeconds' => true,                  // Show seconds in countdown
    ],

    // ============================================================
    // Progress Bar Configuration
    // ============================================================
    // Visual progress indicator for maintenance work.
    //
    // FEATURES:
    //   - Manual percentage updates via CLI (./yii maintenance/set-progress 45)
    //   - Bootstrap 5 progress bar with striped animation
    //   - Configurable color and label
    //
    // DATABASE: maintenance_progress_enabled, maintenance_progress_percentage
    //
    'progressBar' => [
        'enabled' => false,                     // 🔗 DB: maintenance_progress_enabled
        'percentage' => 0,                      // 🔗 DB: maintenance_progress_percentage | 0-100
        'showLabel' => true,                    // Show label above progress bar
        'label' => 'Maintenance Progress',      // Label text
        'color' => 'primary',                   // primary, success, info, warning, danger
    ],

    // ============================================================
    // Social Links Configuration
    // ============================================================
    // Display social media links on maintenance page.
    //
    // FEATURES:
    //   - Configurable social platforms with icons
    //   - Alignment options (left, center, right)
    //   - Hover effects with design tokens
    //
    // DATABASE: maintenance_social_enabled, maintenance_social_links
    //
    'socialLinks' => [
        'enabled' => false,                     // 🔗 DB: maintenance_social_enabled
        'title' => 'Stay Connected',            // Section title
        'alignment' => 'center',                // left, center, right
        'links' => [                            // 🔗 DB: maintenance_social_links | JSON array
            ['platform' => 'twitter', 'url' => 'https://twitter.com/yoursite', 'icon' => 'fab fa-twitter'],
            ['platform' => 'facebook', 'url' => 'https://facebook.com/yoursite', 'icon' => 'fab fa-facebook'],
            ['platform' => 'github', 'url' => 'https://github.com/yoursite', 'icon' => 'fab fa-github'],
        ],
    ],

    // ============================================================
    // Subscribe Form Configuration
    // ============================================================
    // Newsletter subscription form for "notify me when back" functionality.
    //
    // INTEGRATION: Reuses existing SubscribeForm model and site/subscribe action
    // FEATURES:
    //   - AJAX form submission
    //   - Email validation and duplicate checking
    //   - Token-based verification
    //   - Stores in subscriber table
    //
    // DATABASE: maintenance_subscribe_enabled
    //
    'subscribeForm' => [
        'enabled' => false,                     // 🔗 DB: maintenance_subscribe_enabled
        'title' => 'Get Notified When We\'re Back',
        'subtitle' => 'Enter your email to receive an update when maintenance is complete.',
        'buttonText' => 'Notify Me',
    ],
];
