<?php
/**
 * Admin Panel Configuration
 * Part of params.php - see main file for DB override legend
 *
 * This configures the admin panel for managing users, settings, activity logs, etc.
 *
 * INTEGRATION POINTS:
 *   - Helper: AdminHelper (configuration, permission checks)
 *   - Controller: AdminController (dashboard, quick actions)
 *   - Layout: views/layouts/admin.php (sidebar, header)
 *   - Assets: AdminAsset (CSS/JS for admin panel)
 *
 * HOW IT WORKS:
 *   1. User must have 'viewAdminPanel' RBAC permission
 *   2. Sidebar menu items filtered by user permissions
 *   3. Dashboard shows statistics and quick actions
 *   4. Each admin section has its own permission
 *
 * PERMISSIONS REQUIRED:
 *   - viewAdminPanel: Access admin panel at all
 *   - manageUsers: User management section
 *   - manageRoles: RBAC role/permission management
 *   - viewActivityLogs: Activity log viewer
 *   - manageSettings: System settings management
 *   - manageTranslations: Translation management
 *
 * CROSS-REFERENCES:
 *   - RBAC: rbac section, RbacHelper
 *   - Activity Logs: ActivityLog model, ActivityLogHelper
 *   - System Settings: ConfigHelper, SystemSetting model
 */

return [
    'enabled' => true,

    // Sidebar configuration
    'sidebar' => [
        'width' => '280px',                     // Sidebar width (CSS value)
        'collapseBreakpoint' => 'md',           // Collapse on mobile at this breakpoint (768px)
    ],

    // Dashboard configuration
    'dashboard' => [
        'showUserStats' => true,                // Show user statistics card
        'showActivityStats' => true,            // Show activity log statistics card
        'showQuickActions' => true,             // Show quick actions card
        'recentActivityDays' => 7,              // Recent activity: last N days
        'recentActivityLimit' => 10,            // Recent activity: max rows to show
        'topActionsLimit' => 5,                 // Top actions: max items to show
        // 📋 DB: items_per_page - Default pagination (appearance group)
        // 📋 DB: date_format, datetime_format - Display formats (appearance group)
    ],

    // =========================================================================
    // Sidebar Groups
    // =========================================================================
    // Defines logical groupings for sidebar menu items.
    // Each group has a label (displayed as header) and order for sorting.
    // Items with matching 'group' key will be grouped together.
    // Empty groups (no visible items after permission filtering) are hidden.
    //
    'sidebarGroups' => [
        'overview' => ['label' => 'Overview', 'order' => 1],
        'content' => ['label' => 'Content & Media', 'order' => 2],
        'marketing' => ['label' => 'Marketing', 'order' => 3],
        'commerce' => ['label' => 'Commerce', 'order' => 4],
        'crm' => ['label' => 'CRM & Community', 'order' => 5],
        'users' => ['label' => 'Users & Access', 'order' => 6],
        'system' => ['label' => 'System', 'order' => 7],
    ],

    // =========================================================================
    // Sidebar Menu Items
    // =========================================================================
    // Each item has: label, url, icon, permission, feature, visible, keywords, group
    // - permission: RBAC permission checked via RbacHelper::checkAccess()
    // - feature: Feature toggle from params['features'][key] - hides item if feature disabled
    // - visible: Manual visibility toggle
    // - keywords: Search keywords/synonyms for sidebar search (space-separated)
    // - group: Group key from sidebarGroups (determines section placement)
    // Items without permission are visible to anyone with viewAdminPanel
    // Items without feature are always visible (core admin functionality)
    //
    'sidebarItems' => [
        // =====================================================================
        // GROUP: Overview
        // =====================================================================
        [
            'label' => 'Dashboard',
            'url' => ['/admin/index'],
            'icon' => 'fas fa-tachometer-alt',
            'permission' => 'viewActivityLogs',
            'feature' => null,
            'visible' => true,
            'keywords' => 'home overview stats statistics summary panel main',
            'group' => 'overview',
        ],

        // =====================================================================
        // GROUP: Content & Media
        // =====================================================================
        [
            'label' => 'Content',
            'url' => ['/admin/content/index'],
            'icon' => 'fas fa-file-alt',
            'permission' => 'createContent',
            'feature' => 'content',
            'visible' => true,
            'keywords' => 'posts articles pages blog news cms write publish',
            'group' => 'content',
        ],
        [
            'label' => 'Categories',
            'url' => ['/admin/content-categories/index'],
            'icon' => 'fas fa-folder',
            'permission' => 'manageContentCategories',
            'feature' => 'content',
            'visible' => true,
            'keywords' => 'folders groups taxonomy organize classification',
            'group' => 'content',
        ],
        [
            'label' => 'Comments',
            'url' => ['/admin/content-comments/index'],
            'icon' => 'fas fa-comments',
            'permission' => 'manageContentComments',
            'feature' => 'content',
            'visible' => true,
            'keywords' => 'replies feedback moderation reviews discussion',
            'group' => 'content',
        ],
        [
            'label' => 'Content Types',
            'url' => ['/admin/content-types/index'],
            'icon' => 'fas fa-layer-group',
            'permission' => 'manageContentTypes',
            'feature' => 'content',
            'visible' => true,
            'keywords' => 'post types templates schemas custom types',
            'group' => 'content',
        ],
        [
            'label' => 'Events',
            'url' => ['/admin/events/index'],
            'icon' => 'fas fa-calendar-alt',
            'permission' => 'manageEvents',
            'feature' => 'events',
            'visible' => true,
            'keywords' => 'calendar workshops seminars meetings conferences schedule',
            'group' => 'content',
        ],
        [
            'label' => 'Event Registrations',
            'url' => ['/admin/event-registrations/index'],
            'icon' => 'fas fa-ticket-alt',
            'permission' => 'manageEventRegistrations',
            'feature' => 'events',
            'visible' => true,
            'keywords' => 'attendees tickets signups participants rsvp bookings',
            'group' => 'content',
        ],
        [
            'label' => 'Seat Layouts',
            'url' => ['/admin/seat-layouts/index'],
            'icon' => 'fas fa-th',
            'permission' => 'manageEvents',
            'feature' => 'events',
            'visible' => true,
            'keywords' => 'seats seating venue theater tables grid map floor plan',
            'group' => 'content',
        ],
        [
            'label' => 'Testimonials',
            'url' => ['/admin/testimonials/index'],
            'icon' => 'fas fa-quote-left',
            'permission' => 'manageContent',
            'feature' => 'testimonials',
            'visible' => true,
            'keywords' => 'reviews feedback quotes customers ratings praise',
            'group' => 'content',
        ],
        [
            'label' => 'Files',
            'url' => ['/admin/files/index'],
            'icon' => 'fas fa-folder-open',
            'permission' => 'viewActivityLogs',
            'feature' => 'fileUpload',
            'visible' => true,
            'keywords' => 'uploads media documents images attachments storage',
            'group' => 'content',
        ],
        [
            'label' => 'Galleries',
            'url' => ['/admin/gallery/index'],
            'icon' => 'fas fa-images',
            'permission' => 'manageContent',
            'feature' => 'gallery',
            'visible' => true,
            'keywords' => 'images photos albums collections lightbox media portfolio',
            'group' => 'content',
        ],

        // =====================================================================
        // GROUP: Marketing
        // =====================================================================
        [
            'label' => 'Campaigns',
            'url' => ['/admin/campaigns/index'],
            'icon' => 'fas fa-bullhorn',
            'permission' => 'manageCampaigns',
            'feature' => 'campaigns',
            'visible' => true,
            'keywords' => 'email marketing newsletter broadcast bulk send mass',
            'group' => 'marketing',
        ],
        [
            'label' => 'Campaign Lists',
            'url' => ['/admin/campaign-lists/index'],
            'icon' => 'fas fa-list-ul',
            'permission' => 'manageCampaignLists',
            'feature' => 'campaigns',
            'visible' => true,
            'keywords' => 'audience segments recipients subscribers contacts',
            'group' => 'marketing',
        ],
        [
            'label' => 'Subscribers',
            'url' => ['/admin/subscribers/index'],
            'icon' => 'fas fa-envelope',
            'permission' => 'manageSubscribers',
            'feature' => 'newsletter',
            'visible' => true,
            'keywords' => 'newsletter mailing list email subscribers marketing',
            'group' => 'marketing',
        ],
        [
            'label' => 'Marketing Pixels',
            'url' => ['/admin/pixels/index'],
            'icon' => 'fas fa-chart-line',
            'permission' => 'manageSettings',
            'feature' => 'pixels',
            'visible' => true,
            'keywords' => 'tracking analytics facebook google gtm conversion',
            'group' => 'marketing',
        ],
        [
            'label' => 'ChatBots',
            'url' => ['/admin/chatbots/index'],
            'icon' => 'fas fa-robot',
            'permission' => 'manageChatBots',
            'feature' => 'chatbot',
            'visible' => true,
            'keywords' => 'ai assistant bot conversation support help automation',
            'group' => 'marketing',
        ],

        // =====================================================================
        // GROUP: Commerce
        // =====================================================================
        [
            'label' => 'Products',
            'url' => ['/admin/shop/products/index'],
            'icon' => 'fas fa-box',
            'permission' => 'manageProducts',
            'feature' => 'shop',
            'visible' => true,
            'keywords' => 'items goods inventory store ecommerce catalog',
            'group' => 'commerce',
        ],
        [
            'label' => 'Product Categories',
            'url' => ['/admin/shop/categories/index'],
            'icon' => 'fas fa-boxes',
            'permission' => 'manageProductCategories',
            'feature' => 'shop',
            'visible' => true,
            'keywords' => 'shop categories collections groups taxonomy',
            'group' => 'commerce',
        ],
        [
            'label' => 'Orders',
            'url' => ['/admin/shop/orders/index'],
            'icon' => 'fas fa-shopping-cart',
            'permission' => 'viewOrders',
            'feature' => 'shop',
            'visible' => true,
            'keywords' => 'purchases sales transactions checkout cart',
            'group' => 'commerce',
        ],
        [
            'label' => 'Coupons',
            'url' => ['/admin/shop/coupons/index'],
            'icon' => 'fas fa-percent',
            'permission' => 'manageCoupons',
            'feature' => 'shop',
            'visible' => true,
            'keywords' => 'discounts promo codes vouchers deals offers',
            'group' => 'commerce',
        ],
        [
            'label' => 'Invoices',
            'url' => ['/admin/invoices/index'],
            'icon' => 'fas fa-file-invoice-dollar',
            'permission' => 'manageInvoices',
            'feature' => 'invoicing',
            'visible' => true,
            'keywords' => 'bills receipts accounting billing pdf documents',
            'group' => 'commerce',
        ],
        [
            'label' => 'Subscriptions',
            'url' => ['/admin/subscriptions/index'],
            'icon' => 'fas fa-sync-alt',
            'permission' => 'manageSubscriptions',
            'feature' => 'invoicing',
            'visible' => true,
            'keywords' => 'recurring billing plans membership renewals',
            'group' => 'commerce',
        ],
        [
            'label' => 'Booking Services',
            'url' => ['/admin/booking/services/index'],
            'icon' => 'fas fa-calendar-check',
            'permission' => 'manageBookingServices',
            'feature' => 'booking',
            'visible' => true,
            'keywords' => 'appointments services offerings availability schedule',
            'group' => 'commerce',
        ],
        [
            'label' => 'Bookings',
            'url' => ['/admin/bookings/index'],
            'icon' => 'fas fa-calendar-alt',
            'permission' => 'viewBookings',
            'feature' => 'booking',
            'visible' => true,
            'keywords' => 'appointments reservations schedule calendar slots',
            'group' => 'commerce',
        ],
        [
            'label' => 'Pricing',
            'url' => ['/admin/pricing/index'],
            'icon' => 'fas fa-tags',
            'permission' => 'manageContent',
            'feature' => 'pricing',
            'visible' => true,
            'keywords' => 'plans prices costs fees tiers packages subscription',
            'group' => 'commerce',
        ],
        [
            'label' => 'Payments',
            'url' => ['/admin/payments/index'],
            'icon' => 'fas fa-credit-card',
            'permission' => 'viewPayments',
            'feature' => 'payments',
            'visible' => true,
            'keywords' => 'transactions billing charges stripe paypal money',
            'group' => 'commerce',
        ],

        // =====================================================================
        // GROUP: CRM & Community
        // =====================================================================
        [
            'label' => 'CRM Contacts',
            'url' => ['/admin/crm/contacts/index'],
            'icon' => 'fas fa-address-book',
            'permission' => 'viewContacts',
            'feature' => 'crm',
            'visible' => true,
            'keywords' => 'leads customers clients people directory addresses',
            'group' => 'crm',
        ],
        [
            'label' => 'CRM Deals',
            'url' => ['/admin/crm/deals/index'],
            'icon' => 'fas fa-handshake',
            'permission' => 'manageDeals',
            'feature' => 'crm',
            'visible' => true,
            'keywords' => 'opportunities sales pipeline prospects business',
            'group' => 'crm',
        ],
        [
            'label' => 'CRM Tags',
            'url' => ['/admin/crm/tags/index'],
            'icon' => 'fas fa-tag',
            'permission' => 'manageCrmTags',
            'feature' => 'crm',
            'visible' => true,
            'keywords' => 'labels segments groups classification organize',
            'group' => 'crm',
        ],
        [
            'label' => 'Organizations',
            'url' => ['/admin/organizations/index'],
            'icon' => 'fas fa-building',
            'permission' => 'manageOrganizations',
            'feature' => 'organizations',
            'visible' => true,
            'keywords' => 'companies teams tenants workspaces groups saas',
            'group' => 'crm',
        ],
        [
            'label' => 'Communities',
            'url' => ['/admin/communities/index'],
            'icon' => 'fas fa-users-cog',
            'permission' => 'manageCommunities',
            'feature' => 'community',
            'visible' => true,
            'keywords' => 'forums groups discussions social members chat',
            'group' => 'crm',
        ],
        [
            'label' => 'Affiliates',
            'url' => ['/admin/affiliates/index'],
            'icon' => 'fas fa-link',
            'permission' => 'manageAffiliates',
            'feature' => 'affiliates',
            'visible' => true,
            'keywords' => 'referrals partners commissions marketing tracking',
            'group' => 'crm',
        ],
        [
            'label' => 'Affiliate Payouts',
            'url' => ['/admin/affiliate-payouts/index'],
            'icon' => 'fas fa-money-check-alt',
            'permission' => 'processPayouts',
            'feature' => 'affiliates',
            'visible' => true,
            'keywords' => 'commissions payments earnings withdrawals',
            'group' => 'crm',
        ],

        // =====================================================================
        // GROUP: Users & Access
        // =====================================================================
        [
            'label' => 'Users',
            'url' => ['/admin/users/index'],
            'icon' => 'fas fa-users',
            'permission' => 'manageUsers',
            'feature' => null,
            'visible' => true,
            'keywords' => 'members accounts people profiles customers clients',
            'group' => 'users',
        ],
        [
            'label' => 'Roles & Permissions',
            'url' => ['/admin/roles/index'],
            'icon' => 'fas fa-shield-alt',
            'permission' => 'manageRoles',
            'feature' => 'rbac',
            'visible' => true,
            'keywords' => 'access control security rights privileges authorization',
            'group' => 'users',
        ],
        [
            'label' => 'Activity Logs',
            'url' => ['/admin/activity-log/index'],
            'icon' => 'fas fa-history',
            'permission' => 'viewActivityLogs',
            'feature' => null,
            'visible' => true,
            'keywords' => 'audit trail history actions events tracking changes',
            'group' => 'users',
        ],

        // =====================================================================
        // GROUP: System
        // =====================================================================
        [
            'label' => 'Languages',
            'url' => ['/admin/languages/index'],
            'icon' => 'fas fa-globe',
            'permission' => 'manageLanguages',
            'feature' => 'translations',
            'visible' => true,
            'keywords' => 'localization locale i18n multilingual international',
            'group' => 'system',
        ],
        [
            'label' => 'Translations',
            'url' => ['/admin/translations/index'],
            'icon' => 'fas fa-language',
            'permission' => 'manageTranslations',
            'feature' => 'translations',
            'visible' => true,
            'keywords' => 'strings messages localize text i18n translate',
            'group' => 'system',
        ],
        [
            'label' => 'Notifications',
            'url' => ['/admin/notifications/index'],
            'icon' => 'fas fa-bell',
            'permission' => 'viewActivityLogs',
            'feature' => 'notifications',
            'visible' => true,
            'keywords' => 'alerts messages announcements push broadcast',
            'group' => 'system',
        ],
        [
            'label' => 'Variables',
            'url' => ['/admin/variables/index'],
            'icon' => 'fas fa-th-list',
            'permission' => 'manageVariables',
            'feature' => 'variables',
            'visible' => true,
            'keywords' => 'custom fields metadata attributes properties',
            'group' => 'system',
        ],
        [
            'label' => 'Email Logs',
            'url' => ['/admin/email-logs/index'],
            'icon' => 'fas fa-envelope-open-text',
            'permission' => 'viewAdminPanel',
            'feature' => 'emailTracking',
            'visible' => true,
            'keywords' => 'email tracking opens delivery sent messages mail statistics',
            'group' => 'system',
        ],
        [
            'label' => 'Settings',
            'url' => ['/admin/settings/index'],
            'icon' => 'fas fa-cog',
            'permission' => 'manageSettings',
            'feature' => null,
            'visible' => true,
            'keywords' => 'configuration options preferences system setup',
            'group' => 'system',
        ],
    ],

    // Quick actions configuration
    'quickActions' => [
        'clearCache' => true,                   // Show clear cache button
        'toggleMaintenance' => true,            // Show toggle maintenance button
    ],

    // =========================================================================
    // Feature Route Mapping
    // =========================================================================
    // Maps admin route prefixes to feature toggles.
    // If a feature is disabled, access to its routes is blocked (403 Forbidden).
    //
    // Format: 'route-prefix' => 'feature-key'
    //   - route-prefix: The URL path prefix (e.g., 'admin/crm' matches /admin/crm/*)
    //   - feature-key: The key in params['features'] to check
    //
    // Used by: FeatureAccessBehavior attached to admin controllers
    //
    'featureRoutes' => [
        // Content Management
        'admin/content' => 'content',
        'admin/content-categories' => 'content',
        'admin/content-comments' => 'content',
        'admin/content-types' => 'content',
        'admin/content-tags' => 'content',

        // Events
        'admin/events' => 'events',
        'admin/event-registrations' => 'events',
        'admin/seat-layouts' => 'events',

        // RBAC (Roles & Permissions)
        'admin/roles' => 'rbac',

        // Translations
        'admin/languages' => 'translations',
        'admin/translations' => 'translations',

        // Newsletter
        'admin/subscribers' => 'newsletter',

        // Files
        'admin/files' => 'fileUpload',

        // Notifications
        'admin/notifications' => 'notifications',

        // ChatBot
        'admin/chatbots' => 'chatbot',

        // Testimonials
        'admin/testimonials' => 'testimonials',

        // Pricing
        'admin/pricing' => 'pricing',

        // Gallery
        'admin/gallery' => 'gallery',

        // Organizations
        'admin/organizations' => 'organizations',

        // Payments
        'admin/payments' => 'payments',

        // Shop
        'admin/shop' => 'shop',

        // Invoicing
        'admin/invoices' => 'invoicing',
        'admin/subscriptions' => 'invoicing',

        // Booking
        'admin/booking' => 'booking',
        'admin/bookings' => 'booking',

        // CRM
        'admin/crm' => 'crm',

        // Community
        'admin/communities' => 'community',

        // Affiliates
        'admin/affiliates' => 'affiliates',
        'admin/affiliate-payouts' => 'affiliates',

        // Variables
        'admin/variables' => 'variables',

        // Marketing Pixels
        'admin/pixels' => 'pixels',

        // Email Campaigns
        'admin/campaigns' => 'campaigns',
        'admin/campaign-lists' => 'campaigns',
    ],
];
