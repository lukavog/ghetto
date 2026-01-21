<?php

/**
 * Placeholder Configuration
 *
 * Centralized placeholder management for forms across the application.
 * Edit here to customize placeholders without touching form views.
 *
 * Priority: Form override → Model attributePlaceholders() → Config → Helper defaults
 */

return [
    /**
     * Attribute-specific placeholders
     * Key: attribute name (case-insensitive)
     * Value: placeholder text (will be translated with T::t())
     */
    'attributes' => [
        // Override defaults or add new ones here
        // 'email' => 'your@email.com',
        // 'custom_field' => 'Enter custom value',
    ],

    /**
     * Context-specific placeholders
     * Different placeholders for the same field in different contexts
     */
    'contexts' => [
        'login' => [
            'password' => 'Your password',
            'username' => 'Username or email',
        ],
        'registration' => [
            'password' => 'Create a strong password',
            'email' => 'Your email address',
        ],
        'profile' => [
            'password' => 'Leave blank to keep current',
        ],
        'admin' => [
            'search' => 'Search records...',
        ],
    ],

    /**
     * Dropdown/select prompt placeholders
     * Key: attribute name or entity type
     * Value: prompt text
     */
    'dropdowns' => [
        'default' => 'Select...',
        'category' => 'Select category...',
        'category_id' => 'Select category...',
        'user' => 'Select user...',
        'user_id' => 'Select user...',
        'status' => 'Select status...',
        'type' => 'Select type...',
        'content_type_id' => 'Select type...',
        'timezone' => 'Select timezone...',
        'country' => 'Select country...',
        'language' => 'Select language...',
        'role' => 'Select role...',
        'parent_id' => 'No parent (root)',
        'provider' => 'Select provider...',
        'entity_type' => 'Select entity type...',
        'target_id' => 'Select entity...',
        'subscription_plan_id' => 'Select plan...',
        'ticket_id' => 'Select ticket...',
    ],

    /**
     * Type-specific placeholders
     * For input types (editor, search, etc.)
     */
    'types' => [
        'editor' => 'Start writing...',
        'search' => 'Search...',
        'textarea' => 'Enter text...',
    ],
];
