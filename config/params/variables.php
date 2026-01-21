<?php

/**
 * Variables Configuration - Entity-Scoped Custom Fields
 *
 * This feature allows defining custom fields/metadata for different entity types
 * (users, organizations, communities). Unlike SystemSetting (global config),
 * variables are per-entity-instance.
 *
 * Example: User #5 can have newsletter_frequency = "weekly"
 *
 * INTEGRATION POINTS:
 *   - Helper: VariableHelper::get(), ::set(), ::getUserVariables()
 *   - Models: Variable (definitions), VariableValue (per-entity values)
 *   - Admin: /admin/variables - CRUD for variable definitions
 *   - User: /user/settings - Custom Fields tab for user variables
 *
 * DATABASE TABLES:
 *   - variable: Variable definitions with types, validation, UI config
 *   - variable_value: Entity-specific values
 *
 * DATA TYPES SUPPORTED:
 *   - string, integer, float, boolean, text
 *   - json, date, datetime, file, color, url, email
 *   - select, multiselect
 */

return [
    // ============================================================
    // Core Settings
    // ============================================================

    // Master enable/disable for the variables feature
    // ⚙️ DB: variables_enabled
    'enabled' => true,

    // ============================================================
    // Entity Types
    // ============================================================

    // Additional entity types beyond built-in (user, organization, community)
    // Built-in types are defined in Variable model constants
    // Add custom entity types here as 'key' => 'Display Label'
    // NOTE: Core entity types (product, contact, content, event, booking, order, deal)
    //       are now built into the Variable model. Only add truly custom types here.
    'entityTypes' => [
        // 'custom_entity' => 'Custom Entity',
    ],

    // ============================================================
    // Groups
    // ============================================================

    // Additional groups for organizing variables
    // Built-in groups: general, profile, preferences, contact, billing, security,
    //                  specifications, metadata, shipping, sales
    // Add custom groups here as 'key' => 'Display Label'
    'groups' => [
        // 'custom' => 'Custom',
    ],

    // ============================================================
    // Cache Settings
    // ============================================================

    // Cache duration in seconds for variable values and definitions
    // ⚙️ DB: variables_cache_duration
    'cacheDuration' => 300, // 5 minutes

    // ============================================================
    // User Settings Integration
    // ============================================================

    // Show "Custom Fields" tab in /user/settings
    // ⚙️ DB: variables_show_in_user_settings
    'showInUserSettings' => true,

    // Tab ID for user settings (used in URL hash)
    'userSettingsTab' => 'custom',

    // Tab label for user settings
    // ⚙️ DB: variables_user_settings_tab_label
    'userSettingsTabLabel' => 'Custom Fields',

    // Tab icon (Font Awesome class)
    'userSettingsTabIcon' => 'fas fa-th-list',

    // ============================================================
    // Admin Settings
    // ============================================================

    // Number of variables per page in admin list
    'adminPageSize' => 20,

    // Allow creating system variables from admin (is_system = 1)
    'allowSystemVariables' => true,

    // Allow encrypted variables from admin (is_encrypted = 1)
    'allowEncryptedVariables' => true,

    // ============================================================
    // Validation
    // ============================================================

    // Maximum length for variable key
    'maxKeyLength' => 100,

    // Maximum length for variable name
    'maxNameLength' => 255,

    // Maximum length for default value
    'maxDefaultValueLength' => 65535,

    // Maximum options for select/multiselect
    'maxSelectOptions' => 50,
];
