<?php
/**
 * Admin Search Configuration
 *
 * Global search feature for admin panel. Searches across multiple
 * entity types with fuzzy matching and RBAC-based filtering.
 *
 * INTEGRATION POINTS:
 *   - Helper: AdminSearchHelper::isEnabled(), search(), getSearchableEntities()
 *   - Controller: admin/SearchController (AJAX endpoint)
 *   - Layout: views/layouts/admin.php (search UI in header)
 *   - JS: web/js/admin-search.js (debounced input, dropdown)
 *   - CSS: web/css/admin-search.css (expandable search, results dropdown)
 *
 * PERMISSIONS:
 *   Each entity type maps to an RBAC permission. User only sees
 *   results for entities they have permission to access.
 */

return [
    'enabled' => true,

    // UI settings
    'ui' => [
        'placeholder' => 'Search...',           // Input placeholder
        'debounceMs' => 300,                    // Debounce delay in milliseconds
        'minQueryLength' => 2,                  // Minimum characters to trigger search
        'maxResultsPerCategory' => 5,           // Max results per entity type
        'maxTotalResults' => 25,                // Overall max results
        'showCategoryIcons' => true,            // Show icons in results
        'keyboardShortcut' => 'Ctrl+/',         // Global shortcut
    ],

    // Fuzzy search settings
    'fuzzy' => [
        'enabled' => true,                      // Enable fuzzy matching
        'wordOrderFlexible' => true,            // Match regardless of word order
    ],

    /**
     * Searchable entities configuration
     *
     * Format:
     *   'key' => [
     *     'model' => 'app\models\ModelClass',  // Model class for query
     *     'table' => 'table_name',             // Table name (without prefix)
     *     'columns' => ['col1', 'col2'],       // Columns to search
     *     'displayColumn' => 'name',           // Column to show in results
     *     'descriptionColumn' => 'email',      // Secondary text (optional)
     *     'urlRoute' => '/admin/entity/view',  // Route for result link
     *     'urlParam' => 'id',                  // URL parameter name
     *     'icon' => 'fas fa-user',             // FontAwesome icon
     *     'label' => 'Users',                  // Category label
     *     'permission' => 'manageUsers',       // Required RBAC permission (null = viewAdminPanel)
     *     'feature' => null,                   // Feature toggle (null = core/always)
     *     'priority' => 1,                     // Sort priority (lower = shown first)
     *     'enabled' => true,                   // Enable/disable this entity
     *   ]
     */
    'entities' => [
        // =====================================================
        // Core Admin (no feature flag required)
        // =====================================================
        'users' => [
            'model' => 'app\models\User',
            'table' => 'user',
            'columns' => ['username', 'email'],
            'displayColumn' => 'username',
            'descriptionColumn' => 'email',
            'urlRoute' => '/admin/users/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-user',
            'label' => 'Users',
            'permission' => 'manageUsers',
            'feature' => null,
            'priority' => 1,
            'enabled' => true,
        ],

        // =====================================================
        // Content Management (feature: content)
        // =====================================================
        'content' => [
            'model' => 'app\models\Content',
            'table' => 'content',
            'columns' => ['title', 'slug', 'excerpt'],
            'displayColumn' => 'title',
            'descriptionColumn' => 'slug',
            'urlRoute' => '/admin/content/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-file-alt',
            'label' => 'Content',
            'permission' => 'createContent',
            'feature' => 'content',
            'priority' => 2,
            'enabled' => true,
        ],
        'content_categories' => [
            'model' => 'app\models\ContentCategory',
            'table' => 'content_category',
            'columns' => ['name', 'slug'],
            'displayColumn' => 'name',
            'descriptionColumn' => 'slug',
            'urlRoute' => '/admin/content-categories/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-folder',
            'label' => 'Categories',
            'permission' => 'manageContentCategories',
            'feature' => 'content',
            'priority' => 3,
            'enabled' => true,
        ],
        'content_tags' => [
            'model' => 'app\models\ContentTag',
            'table' => 'content_tag',
            'columns' => ['name', 'slug'],
            'displayColumn' => 'name',
            'descriptionColumn' => null,
            'urlRoute' => '/admin/content-tags/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-tag',
            'label' => 'Tags',
            'permission' => 'createContent',
            'feature' => 'content',
            'priority' => 4,
            'enabled' => true,
        ],

        // =====================================================
        // Shop / E-Commerce (feature: shop)
        // =====================================================
        'products' => [
            'model' => 'app\models\Product',
            'table' => 'product',
            'columns' => ['sku', 'name', 'short_description'],
            'displayColumn' => 'name',
            'descriptionColumn' => 'sku',
            'urlRoute' => '/admin/shop/products/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-box',
            'label' => 'Products',
            'permission' => 'manageProducts',
            'feature' => 'shop',
            'priority' => 5,
            'enabled' => true,
        ],
        'product_categories' => [
            'model' => 'app\models\ProductCategory',
            'table' => 'product_category',
            'columns' => ['name', 'slug'],
            'displayColumn' => 'name',
            'descriptionColumn' => 'slug',
            'urlRoute' => '/admin/shop/categories/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-boxes',
            'label' => 'Product Categories',
            'permission' => 'manageProductCategories',
            'feature' => 'shop',
            'priority' => 6,
            'enabled' => true,
        ],
        'orders' => [
            'model' => 'app\models\ShopOrder',
            'table' => 'shop_order',
            'columns' => ['order_number', 'customer_name', 'customer_email'],
            'displayColumn' => 'order_number',
            'descriptionColumn' => 'customer_name',
            'urlRoute' => '/admin/shop/orders/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-shopping-cart',
            'label' => 'Orders',
            'permission' => 'viewOrders',
            'feature' => 'shop',
            'priority' => 7,
            'enabled' => true,
        ],
        'coupons' => [
            'model' => 'app\models\ShopCoupon',
            'table' => 'shop_coupon',
            'columns' => ['code', 'name', 'description'],
            'displayColumn' => 'code',
            'descriptionColumn' => 'name',
            'urlRoute' => '/admin/shop/coupons/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-ticket-alt',
            'label' => 'Coupons',
            'permission' => 'manageCoupons',
            'feature' => 'shop',
            'priority' => 8,
            'enabled' => true,
        ],

        // =====================================================
        // CRM (feature: crm)
        // =====================================================
        'crm_contacts' => [
            'model' => 'app\models\CrmContact',
            'table' => 'crm_contact',
            'columns' => ['first_name', 'last_name', 'company', 'email', 'phone'],
            'displayColumn' => 'first_name',  // Will be combined with last_name in helper
            'displayExpression' => "CONCAT(first_name, ' ', last_name)",
            'descriptionColumn' => 'email',
            'urlRoute' => '/admin/crm/contacts/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-address-book',
            'label' => 'Contacts',
            'permission' => 'viewContacts',
            'feature' => 'crm',
            'priority' => 9,
            'enabled' => true,
        ],
        'crm_deals' => [
            'model' => 'app\models\CrmDeal',
            'table' => 'crm_deal',
            'columns' => ['name', 'description'],
            'displayColumn' => 'name',
            'descriptionColumn' => 'stage',
            'urlRoute' => '/admin/crm/deals/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-handshake',
            'label' => 'Deals',
            'permission' => 'manageDeals',
            'feature' => 'crm',
            'priority' => 10,
            'enabled' => true,
        ],

        // =====================================================
        // Booking / Appointments (feature: booking)
        // =====================================================
        'bookings' => [
            'model' => 'app\models\Booking',
            'table' => 'booking',
            'columns' => ['booking_number', 'customer_name', 'customer_email'],
            'displayColumn' => 'booking_number',
            'descriptionColumn' => 'customer_name',
            'urlRoute' => '/admin/bookings/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-calendar-check',
            'label' => 'Bookings',
            'permission' => 'viewBookings',
            'feature' => 'booking',
            'priority' => 11,
            'enabled' => true,
        ],
        'booking_services' => [
            'model' => 'app\models\BookingService',
            'table' => 'booking_service',
            'columns' => ['name', 'slug', 'short_description'],
            'displayColumn' => 'name',
            'descriptionColumn' => null,
            'urlRoute' => '/admin/booking/services/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-concierge-bell',
            'label' => 'Services',
            'permission' => 'manageBookingServices',
            'feature' => 'booking',
            'priority' => 12,
            'enabled' => true,
        ],

        // =====================================================
        // Invoicing / Billing (feature: invoicing)
        // =====================================================
        'invoices' => [
            'model' => 'app\models\Invoice',
            'table' => 'invoice',
            'columns' => ['invoice_number', 'customer_name', 'customer_email'],
            'displayColumn' => 'invoice_number',
            'descriptionColumn' => 'customer_name',
            'urlRoute' => '/admin/invoices/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-file-invoice-dollar',
            'label' => 'Invoices',
            'permission' => 'manageInvoices',
            'feature' => 'invoicing',
            'priority' => 13,
            'enabled' => true,
        ],
        'subscriptions' => [
            'model' => 'app\models\Subscription',
            'table' => 'subscription',
            'columns' => ['plan_name', 'external_id'],
            'displayColumn' => 'plan_name',
            'descriptionColumn' => 'status',
            'urlRoute' => '/admin/subscriptions/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-sync-alt',
            'label' => 'Subscriptions',
            'permission' => 'manageSubscriptions',
            'feature' => 'invoicing',
            'priority' => 14,
            'enabled' => true,
        ],

        // =====================================================
        // Organizations (feature: organizations)
        // =====================================================
        'organizations' => [
            'model' => 'app\models\Organization',
            'table' => 'organization',
            'columns' => ['name', 'slug', 'email'],
            'displayColumn' => 'name',
            'descriptionColumn' => 'email',
            'urlRoute' => '/admin/organizations/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-building',
            'label' => 'Organizations',
            'permission' => 'manageOrganizations',
            'feature' => 'organizations',
            'priority' => 15,
            'enabled' => true,
        ],

        // =====================================================
        // Community (feature: community)
        // =====================================================
        'communities' => [
            'model' => 'app\models\Community',
            'table' => 'community',
            'columns' => ['name', 'slug', 'description'],
            'displayColumn' => 'name',
            'descriptionColumn' => 'slug',
            'urlRoute' => '/admin/communities/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-users',
            'label' => 'Communities',
            'permission' => 'manageCommunities',
            'feature' => 'community',
            'priority' => 16,
            'enabled' => true,
        ],

        // =====================================================
        // Newsletter / Subscribers
        // =====================================================
        'subscribers' => [
            'model' => 'app\models\Subscriber',
            'table' => 'subscriber',
            'columns' => ['email'],
            'displayColumn' => 'email',
            'descriptionColumn' => null,
            'urlRoute' => '/admin/subscribers/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-envelope',
            'label' => 'Subscribers',
            'permission' => 'viewAdminPanel',
            'feature' => 'newsletter',
            'priority' => 17,
            'enabled' => true,
        ],

        // =====================================================
        // ChatBots (feature: chatbot)
        // =====================================================
        'chatbots' => [
            'model' => 'app\models\ChatBot',
            'table' => 'chatbot',
            'columns' => ['name', 'title', 'description'],
            'displayColumn' => 'name',
            'descriptionColumn' => 'title',
            'urlRoute' => '/admin/chatbots/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-robot',
            'label' => 'ChatBots',
            'permission' => 'manageChatBots',
            'feature' => 'chatbot',
            'priority' => 18,
            'enabled' => true,
        ],

        // =====================================================
        // Testimonials (feature: testimonials)
        // =====================================================
        'testimonials' => [
            'model' => 'app\models\Testimonial',
            'table' => 'testimonial',
            'columns' => ['author_name', 'author_company', 'content'],
            'displayColumn' => 'author_name',
            'descriptionColumn' => 'author_company',
            'urlRoute' => '/admin/testimonials/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-quote-right',
            'label' => 'Testimonials',
            'permission' => 'viewAdminPanel',
            'feature' => 'testimonials',
            'priority' => 19,
            'enabled' => true,
        ],

        // =====================================================
        // Affiliates (feature: affiliates)
        // =====================================================
        'affiliates' => [
            'model' => 'app\models\Affiliate',
            'table' => 'affiliate',
            'columns' => ['code', 'notes'],
            'displayColumn' => 'code',
            'descriptionColumn' => null,
            'urlRoute' => '/admin/affiliates/view',
            'urlParam' => 'id',
            'icon' => 'fas fa-user-friends',
            'label' => 'Affiliates',
            'permission' => 'manageAffiliates',
            'feature' => 'affiliates',
            'priority' => 20,
            'enabled' => true,
        ],
    ],
];
