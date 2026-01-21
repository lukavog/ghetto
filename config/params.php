<?php

// ============================================================
// DATABASE OVERRIDE LEGEND (system_setting table)
// ============================================================
// Look for these icons on inline comments to understand DB relationships:
//
//   ⚙️ DB: key_name   = Database value OVERRIDES this param
//                       ConfigHelper reads DB first, falls back to params.php
//                       Example: ⚙️ DB: site_name means ConfigHelper::getSiteName()
//                       returns system_setting.site_name if exists, else this value
//
//   🔗 DB: key_name   = Database value is RELATED/CONNECTED
//                       This param and DB setting work together but don't override
//                       Example: 🔗 DB: max_login_attempts used by LoginSecurityHelper
//
//   📋 DB: key_name   = Database stores additional config for this feature
//                       Not a direct override, but related DB storage
//                       Example: 📋 DB: maintenance_message stored separately
//
// Priority: Database (system_setting) > params.php > hardcoded defaults
//
// See: models/SystemSetting.php, helpers/ConfigHelper.php, db/schema.sql
// ============================================================

return array_merge(
    [
        'adminEmail' => 'admin@example.com',     // ⚙️ DB: email_admin_address
        'senderEmail' => 'noreply@example.com', // ⚙️ DB: email_from_address
        'senderName' => 'My Application',       // ⚙️ DB: email_from_name

        // Encryption key for sensitive data (API keys, tokens in database)
        // REQUIRED for payment providers - generate with: php -r "echo bin2hex(random_bytes(32));"
        'encryptionKey' => $_ENV['ENCRYPTION_KEY'] ?? null,

        // ============================================================
        // AI Translation Provider Configuration
        // ============================================================
        // This configures AI services used for automatic translation (OpenAI, Anthropic, Google, DeepL).
        // Only used when translations.enableAutoTranslate = true.
        //
        // INTEGRATION POINTS:
        //   - Helper: T::translate() (performs translation using configured provider)
        //   - Model: Translation (stores method: 'openai', 'anthropic', 'google', 'deepl', 'manual')
        //   - Database: translation table (db/schema.sql lines 212-238)
        //   - Config: translations.defaultProvider selects which service to use
        //
        // SECURITY:
        //   ⚠️ NEVER hardcode API keys (use .env file with getenv())
        //   ⚠️ Keep .env in .gitignore
        //   ⚠️ Rotate API keys regularly (every 90 days recommended)
        //
        // OpenAI Configuration
        'openai' => [
            'apiKey' => $_ENV['OPENAI_API_KEY'] ?? null,   // From .env file - NEVER hardcode!
            'model' => 'gpt-4o-mini',                      // Recommended: cost-effective and fast
        ],

        // Anthropic Configuration
        'anthropic' => [
            'apiKey' => $_ENV['ANTHROPIC_API_KEY'] ?? null, // From .env file - NEVER hardcode!
            'defaultModel' => 'claude-haiku-3-5-20250219',  // Fast and cheap
        ],

        // ============================================================
        // Feature Toggles - Master On/Off Switches for All Features
        // ============================================================
        // This section provides master toggles for all major features in the application.
        // Each feature also has its own detailed configuration in config/params/*.php files.
        //
        // HOW FEATURE TOGGLES WORK:
        //   Two-level check system ensures features are truly enabled:
        //     1. features.X = true (master toggle)
        //     2. X.enabled = true (feature-specific toggle in split file)
        //
        //   All helper classes check BOTH levels via isEnabled() methods.
        //
        'features' => [
            // ═══════════════════════════════════════════════════════════════
            // PACKAGE 1: UI BASE - Core display, no authentication required
            // Works as a static site with admin panel
            // ═══════════════════════════════════════════════════════════════
            'themeSwitching' => true,           // Light/Dark/System theme toggle
            'header' => true,                   // Site header with navigation
            'footer' => true,                   // Site footer with links
            'seo' => true,                      // Meta tags, Open Graph, JSON-LD
            'breadcrumbs' => true,              // Navigation breadcrumbs
            'flashMessages' => true,            // User feedback messages
            'scrollToTop' => true,              // Scroll to top button
            'sectionNav' => true,               // Section navigation widget
            'backgroundAnimations' => true,     // Canvas background effects
            'cookieConsent' => true,            // GDPR cookie banner
            'maintenance' => true,              // Maintenance mode ⚙️ DB: maintenance_mode
            'geolocation' => true,              // Auto-detect user location/language
            'admin' => true,                    // Admin panel (always included)
            'fileUpload' => true,               // Basic file handling

            // ═══════════════════════════════════════════════════════════════
            // PACKAGE 2: AUTH - User management + content system
            // Requires: Package 1
            // ═══════════════════════════════════════════════════════════════
            'userLogin' => true,                // User login functionality
            'userRegistration' => true,         // User registration
            'emailVerification' => true,        // Email verification flow
            'passwordReset' => true,            // Password reset flow
            'rbac' => true,                     // Role-based access control
            'loginSecurity' => true,            // Brute-force protection
            'notifications' => true,            // User notifications system
            'translations' => true,             // Multi-language support
            'content' => true,                  // CMS/Blog system
            'events' => true,                   // Events as content type

            // ═══════════════════════════════════════════════════════════════
            // PACKAGE 3: BUSINESS ADD-ONS - Individual purchasable modules
            // Requires: Package 2 (Auth)
            // ═══════════════════════════════════════════════════════════════
            // E-commerce
            'shop' => true,                    // Product catalog, cart, orders
            'payments' => true,                // Stripe/PayPal integration

            // SaaS
            'organizations' => true,           // Multi-tenant architecture

            // Services
            'invoicing' => true,               // Invoice generation, subscriptions
            'booking' => true,                 // Appointment scheduling
            'crm' => true,                     // Customer relationship management

            // Community
            'community' => true,               // Discussion forums
            'affiliates' => true,              // Referral/affiliate program

            // ═══════════════════════════════════════════════════════════════
            // STANDALONE ADD-ONS - Can be added to any package
            // ═══════════════════════════════════════════════════════════════
            // Auth Upgrade
            'oauth' => true,                   // Social login (Google, etc.) - requires Auth

            // Marketing Bundle
            'newsletter' => true,              // Email subscription capture
            'testimonials' => true,            // Customer testimonials widget
            'pricing' => true,                 // Pricing tables widget
            'gallery' => true,                 // Image/video gallery widget
            'pixels' => true,                  // Marketing tracking pixels
            'emailTracking' => true,           // Email open/click tracking
            'campaigns' => true,               // Email marketing campaigns

            // Premium Features
            'chatbot' => true,                 // AI chatbot (OpenAI/Anthropic)
            'variables' => true,               // Custom fields system
        ],
    ],

    // ============================================================
    // Split Configuration Files
    // ============================================================
    // Each feature has its own configuration file in config/params/
    // See individual files for detailed documentation.

    // UI/UX Features
    ['theme' => include __DIR__ . '/params/theme.php'],
    ['translations' => include __DIR__ . '/params/translations.php'],
    ['geolocation' => include __DIR__ . '/params/geolocation.php'],
    ['header' => include __DIR__ . '/params/header.php'],
    ['footer' => include __DIR__ . '/params/footer.php'],
    ['newsletter' => include __DIR__ . '/params/newsletter.php'],
    ['canvasAnimations' => include __DIR__ . '/params/canvasAnimations.php'],

    // Authentication & Security
    ['auth' => include __DIR__ . '/params/auth.php'],
    ['rbac' => include __DIR__ . '/params/rbac.php'],
    ['oauth' => include __DIR__ . '/params/oauth.php'],
    ['loginSecurity' => include __DIR__ . '/params/loginSecurity.php'],

    // SEO & Navigation
    ['seo' => include __DIR__ . '/params/seo.php'],
    ['breadcrumbs' => include __DIR__ . '/params/breadcrumbs.php'],

    // Admin & System
    ['admin' => include __DIR__ . '/params/admin.php'],
    ['adminSearch' => include __DIR__ . '/params/adminSearch.php'],
    ['maintenance' => include __DIR__ . '/params/maintenance.php'],
    ['flashMessages' => include __DIR__ . '/params/flashMessages.php'],
    ['fileUpload' => include __DIR__ . '/params/fileUpload.php'],
    ['notifications' => include __DIR__ . '/params/notifications.php'],
    ['email' => include __DIR__ . '/params/email.php'],
    ['placeholders' => include __DIR__ . '/params/placeholders.php'],

    // Block Editor (used by Content, Events, Organizations, Products, Communities)
    ['blockEditor' => include __DIR__ . '/params/blockEditor.php'],

    // Content & Events
    ['content' => include __DIR__ . '/params/content.php'],
    ['events' => include __DIR__ . '/params/events.php'],
    ['chatbot' => include __DIR__ . '/params/chatbot.php'],

    // Widgets
    ['cookieConsent' => include __DIR__ . '/params/cookieConsent.php'],
    ['testimonials' => include __DIR__ . '/params/testimonials.php'],
    ['pricing' => include __DIR__ . '/params/pricing.php'],
    ['gallery' => include __DIR__ . '/params/gallery.php'],
    ['scrollNavigation' => include __DIR__ . '/params/scrollNavigation.php'],

    // Business & SaaS
    ['organizations' => include __DIR__ . '/params/organizations.php'],
    ['payments' => include __DIR__ . '/params/payments.php'],
    ['shop' => include __DIR__ . '/params/shop.php'],
    ['invoicing' => include __DIR__ . '/params/invoicing.php'],
    ['booking' => include __DIR__ . '/params/booking.php'],

    // CRM & Community
    ['crm' => include __DIR__ . '/params/crm.php'],
    ['community' => include __DIR__ . '/params/community.php'],
    ['affiliates' => include __DIR__ . '/params/affiliates.php'],

    // Custom Fields
    ['variables' => include __DIR__ . '/params/variables.php'],

    // Marketing
    ['pixels' => include __DIR__ . '/params/pixels.php'],
    ['campaigns' => include __DIR__ . '/params/campaigns.php'],

    // File Attachments
    ['attachments' => include __DIR__ . '/params/attachments.php']
);
