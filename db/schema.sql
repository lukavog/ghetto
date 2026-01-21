-- ============================================================
-- Complete Database Schema for Yii2 Enhanced Project
-- ============================================================
-- This file combines all table schemas for quick database setup
--
-- Usage:
--   mysql -u root -p database_name < db/schema.sql
--
-- Or import via phpMyAdmin/Adminer
--
-- Tables included:
--   1. user           - User authentication and profiles
--   2. user_oauth     - OAuth provider connections (Google, GitHub, etc.)
--   3. subscriber     - Newsletter subscribers with email verification
--   4. auth_rule      - RBAC business rules
--   5. auth_item      - RBAC roles and permissions
--   6. auth_item_child - RBAC role hierarchy
--   7. auth_assignment - RBAC user role assignments
--   8. language       - Supported languages
--   9. translation    - Multi-language translations
--  10. system_setting - Key-value configuration store
--  11. activity_log   - Audit trail for user actions and system events
--  12. email_template - Database-driven email templates
--  13. email_log      - Email send log with open/click tracking
--  14. notification   - In-app user notifications
--  15. file           - File uploads and media management
--  16. content_type   - Content templates (blog, page, news, article, event)
--  17. content_category - Content categories with hierarchy
--  18. content_tag    - Content tags for flexible categorization
--  19. content        - Main content items with block-based structure
--  20. content_tag_relation - Many-to-many content-tag relationships
--  21. content_comment - Content comments with nested replies
--  22. content_event  - Event metadata (extends content with event-specific fields)
--  23. content_event_ticket - Event ticket types with flexible pricing
--  24. content_event_registration - Event registrations for users and guests
--  25. chatbot           - ChatBot configurations (per page/section)
--  26. chatbot_analytics - Daily chatbot usage statistics
--  27. testimonial       - Customer testimonials with ratings
--  28. pricing_plan      - Pricing plans/tiers for display
--  29. gallery           - Image/video album collections (optional)
--  30. gallery_item      - Individual images/videos within galleries
--  31. organization      - Multi-tenant organizations (SaaS foundation)
--  32. organization_member - User-organization relationships with roles
--  33. organization_invitation - Pending invitations to join organizations
--  34. payment_provider  - Payment gateway configurations (Stripe, PayPal)
--  35. payment_transaction - Payment transaction logs and audit trail
--  36. payment_webhook_log - Incoming webhook logs for debugging
--  37. product_category   - Shop product categories with hierarchy
--  38. product            - Shop products (physical, digital, service)
--  39. product_variant    - Product variants (size, color, etc.)
--  40. cart               - Shopping cart items
--  41. shop_order         - Shop orders
--  42. shop_order_item    - Shop order line items
--  43. shop_coupon        - Discount coupons and promo codes
--  44. invoice            - Invoices for billing
--  45. invoice_item       - Invoice line items
--  46. invoice_payment    - Invoice payment records
--  47. subscription       - Recurring subscription plans
--  48. booking_service    - Bookable services with duration/price
--  49. booking_availability - Weekly availability schedules
--  50. booking_exception  - Holiday/exception handling
--  51. booking            - Customer bookings/appointments
--  52. crm_contact        - CRM contacts (leads, customers, partners)
--  53. crm_contact_tag    - Contact tags for segmentation
--  54. crm_contact_tag_relation - Contact-tag many-to-many
--  55. crm_contact_activity - Contact activities and notes
--  56. crm_deal           - Sales deals/opportunities pipeline
--  57. community          - Communities within organizations
--  58. community_member   - Community membership with roles
--  59. community_post     - Discussion posts/threads
--  60. community_post_like - Post likes/reactions
--  61. community_message  - Private messages between members
--  62. affiliate          - Affiliate/referral accounts
--  63. affiliate_click    - Referral link click tracking
--  64. affiliate_commission - Earned commissions
--  65. affiliate_payout   - Affiliate payouts
--  66. variable           - Custom field definitions per entity type
--  67. variable_value     - Entity-specific custom field values
--  68. pixel              - Marketing pixel tracking (Facebook, GA4, GTM, etc.)
--  69. event_seat_layout  - Seat layout templates (theater, tables, custom)
--  70. event_seat_category - Seat categories per layout (visual grouping only)
--  71. event_seat         - Individual seats within a layout
--  72. email_campaign     - Email marketing campaigns
--  73. email_campaign_list - Saved audience lists for campaigns
--  74. email_campaign_recipient - Individual campaign recipients with tracking
--  75. email_campaign_list_campaign - Campaign-to-list junction table
--
-- Test Credentials (for development/demo):
--   superadmin / superadmin  (Full system access)
--   admin / admin            (User and content management)
--   moderator / moderator    (Content management only)
--   user / user              (Basic access)
--
-- IMPORTANT: For production, delete test users and create secure accounts!
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- User Table Schema
-- ============================================================

DROP TABLE IF EXISTS `user`;

CREATE TABLE `user` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `auth_key` VARCHAR(32) NOT NULL COMMENT 'For cookie-based authentication (remember me)',
  `password_hash` VARCHAR(255) NOT NULL,
  `password_reset_token` VARCHAR(255) DEFAULT NULL,
  `email_verification_token` VARCHAR(255) DEFAULT NULL,
  `avatar_file_id` INT(11) DEFAULT NULL COMMENT 'Reference to file table for user avatar',
  `status` SMALLINT(6) NOT NULL DEFAULT 10 COMMENT '0=deleted, 9=inactive, 10=active',
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `last_login_at` INT(11) DEFAULT NULL,
  `last_login_ip` VARCHAR(45) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `password_reset_token` (`password_reset_token`),
  UNIQUE KEY `email_verification_token` (`email_verification_token`),
  KEY `status` (`status`),
  KEY `avatar_file_id` (`avatar_file_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- User OAuth Table (OAuth Provider Connections)
-- ============================================================

DROP TABLE IF EXISTS `user_oauth`;

CREATE TABLE `user_oauth` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL COMMENT 'Link to user table',
  `provider` VARCHAR(50) NOT NULL COMMENT 'OAuth provider (google, github, linkedin, discord, twitter)',
  `provider_user_id` VARCHAR(255) NOT NULL COMMENT 'User ID from OAuth provider',
  `email` VARCHAR(255) DEFAULT NULL COMMENT 'Email from OAuth provider',
  `username` VARCHAR(255) DEFAULT NULL COMMENT 'Username from OAuth provider',
  `access_token` TEXT DEFAULT NULL COMMENT 'OAuth access token (encrypted)',
  `refresh_token` TEXT DEFAULT NULL COMMENT 'OAuth refresh token (encrypted)',
  `token_expires_at` INT(11) DEFAULT NULL COMMENT 'Token expiry timestamp',
  `profile_data` TEXT DEFAULT NULL COMMENT 'JSON of additional profile data',
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `provider_user` (`provider`, `provider_user_id`),
  KEY `user_id` (`user_id`),
  KEY `provider` (`provider`),
  CONSTRAINT `user_oauth_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='OAuth provider connections for users';

-- ============================================================
-- Subscriber Table (Newsletter)
-- ============================================================

DROP TABLE IF EXISTS `subscriber`;

CREATE TABLE `subscriber` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(255) NOT NULL COMMENT 'Subscriber email address',
  `user_id` INT(11) DEFAULT NULL COMMENT 'Optional link to user table for future auto-login',
  `status` TINYINT(1) NOT NULL DEFAULT 2 COMMENT '0=unsubscribed, 1=active, 2=pending verification',
  `verification_token` VARCHAR(255) DEFAULT NULL COMMENT 'Email verification token',
  `verified_at` INT(11) DEFAULT NULL COMMENT 'Unix timestamp when email was verified',
  `unsubscribed_at` INT(11) DEFAULT NULL COMMENT 'Unix timestamp when user unsubscribed',
  `ip_address` VARCHAR(45) DEFAULT NULL COMMENT 'IP address used during subscription',
  `user_agent` VARCHAR(500) DEFAULT NULL COMMENT 'Browser user agent during subscription',
  `created_at` INT(11) NOT NULL COMMENT 'Unix timestamp of subscription',
  `created_ip` VARCHAR(45) DEFAULT NULL COMMENT 'IP address during creation',
  `updated_at` INT(11) NOT NULL COMMENT 'Unix timestamp of last update',
  `modified_ip` VARCHAR(45) DEFAULT NULL COMMENT 'IP address during last modification',
  `deleted_at` INT(11) DEFAULT NULL COMMENT 'Unix timestamp for soft delete',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  KEY `deleted_at` (`deleted_at`),
  KEY `verified_at` (`verified_at`),
  CONSTRAINT `fk_subscriber_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Newsletter subscribers with email verification and optional user linking';

-- ============================================================
-- Auth Rule Table (RBAC)
-- ============================================================

DROP TABLE IF EXISTS `auth_rule`;

CREATE TABLE `auth_rule` (
  `name` VARCHAR(64) NOT NULL,
  `data` BLOB,
  `created_at` INT(11) DEFAULT NULL,
  `updated_at` INT(11) DEFAULT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Auth Item Table (RBAC - Roles and Permissions)
-- ============================================================

DROP TABLE IF EXISTS `auth_item`;

CREATE TABLE `auth_item` (
  `name` VARCHAR(64) NOT NULL,
  `type` SMALLINT(6) NOT NULL COMMENT '1=role, 2=permission',
  `description` TEXT,
  `rule_name` VARCHAR(64) DEFAULT NULL,
  `data` BLOB,
  `created_at` INT(11) DEFAULT NULL,
  `updated_at` INT(11) DEFAULT NULL,
  PRIMARY KEY (`name`),
  KEY `rule_name` (`rule_name`),
  KEY `type` (`type`),
  CONSTRAINT `auth_item_ibfk_1` FOREIGN KEY (`rule_name`) REFERENCES `auth_rule` (`name`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Auth Item Child Table (RBAC - Role Hierarchy)
-- ============================================================

DROP TABLE IF EXISTS `auth_item_child`;

CREATE TABLE `auth_item_child` (
  `parent` VARCHAR(64) NOT NULL,
  `child` VARCHAR(64) NOT NULL,
  PRIMARY KEY (`parent`,`child`),
  KEY `child` (`child`),
  CONSTRAINT `auth_item_child_ibfk_1` FOREIGN KEY (`parent`) REFERENCES `auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `auth_item_child_ibfk_2` FOREIGN KEY (`child`) REFERENCES `auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Auth Assignment Table (RBAC - User Role Assignments)
-- ============================================================

DROP TABLE IF EXISTS `auth_assignment`;

CREATE TABLE `auth_assignment` (
  `item_name` VARCHAR(64) NOT NULL,
  `user_id` VARCHAR(64) NOT NULL,
  `created_at` INT(11) DEFAULT NULL,
  PRIMARY KEY (`item_name`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `auth_assignment_ibfk_1` FOREIGN KEY (`item_name`) REFERENCES `auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Language Table
-- ============================================================

DROP TABLE IF EXISTS `language`;

CREATE TABLE `language` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL COMMENT 'Language name (English, Slovenian)',
  `lang_code` VARCHAR(10) NOT NULL COMMENT 'ISO code (en, sl, de)',
  `enabled` TINYINT(1) DEFAULT 1 COMMENT 'Is language active',
  `is_default` TINYINT(1) DEFAULT 0 COMMENT 'Is this the default language',
  `sort_order` INT DEFAULT 0 COMMENT 'Display order',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT DEFAULT NULL,
  `modified_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `modified_by` INT DEFAULT NULL,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lang_code` (`lang_code`),
  KEY `idx_lang_code` (`lang_code`),
  KEY `idx_enabled` (`enabled`),
  KEY `idx_deleted` (`deleted_at`),
  KEY `idx_is_default` (`is_default`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Supported languages for platform';

-- ============================================================
-- Translation Table
-- ============================================================

DROP TABLE IF EXISTS `translation`;

CREATE TABLE `translation` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `original_lang_code` VARCHAR(10) NOT NULL COMMENT 'Source language code (e.g., en, de, sl)',
  `target_lang_code` VARCHAR(10) NOT NULL COMMENT 'Target language code',
  `original_value` TEXT NOT NULL COMMENT 'Original text to translate',
  `translated_value` TEXT NOT NULL COMMENT 'Translated text',
  `method` ENUM('manual','google','ai','openai','anthropic','deepl') DEFAULT 'manual' COMMENT 'Translation method used',
  `target` VARCHAR(100) NOT NULL COMMENT 'Target type (ui, content, item, organization, event, etc.)',
  `target_id` INT(11) DEFAULT NULL COMMENT 'Entity ID for entity-specific translations',
  `column` VARCHAR(100) DEFAULT NULL COMMENT 'Column name for field translations',
  `created_at` DATETIME DEFAULT NULL,
  `created_by` INT(11) DEFAULT NULL COMMENT 'User ID who created the translation',
  `created_ip` VARCHAR(45) DEFAULT NULL COMMENT 'IP address of creator',
  `modified_at` DATETIME DEFAULT NULL,
  `updated_by` INT(11) DEFAULT NULL COMMENT 'User ID who last updated',
  `modified_ip` VARCHAR(45) DEFAULT NULL COMMENT 'IP address of updater',
  `deleted_at` DATETIME DEFAULT NULL COMMENT 'Soft delete timestamp',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_translation` (`target`,`target_id`,`column`,`original_lang_code`,`target_lang_code`),
  KEY `original_lang_code` (`original_lang_code`),
  KEY `target_lang_code` (`target_lang_code`),
  KEY `target` (`target`),
  KEY `target_id` (`target_id`),
  KEY `method` (`method`),
  KEY `created_by` (`created_by`),
  KEY `updated_by` (`updated_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Initial Data - Test Users (4 users for role testing)
-- ============================================================
--
-- Test Credentials:
--   superadmin / superadmin  (Role: superadmin - Full system access)
--   admin / admin            (Role: admin - User and content management)
--   moderator / moderator    (Role: moderator - Content management only)
--   user / user              (Role: user - Basic access)
--
-- NOTE: These are TEST credentials for development/demo purposes.
--       For production, delete these users and create secure accounts!
-- ============================================================

INSERT INTO `user` (`id`, `username`, `email`, `auth_key`, `password_hash`, `status`, `created_at`, `updated_at`) VALUES
(1, 'superadmin', 'superadmin@example.com', 'superadmin_auth_key_001', '$2y$13$7oMwWjLGCoJ.1kRxxXU70.u0IRGl5shZ6bvtjA.e4QrCPRTsUhbdy', 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(2, 'admin', 'admin@example.com', 'admin_auth_key_002', '$2y$13$ACJus6RbCgC6HmlbpIJZaOb0VWU2wSe3j45lBI8Eh6SlhB.BYrMUK', 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(3, 'moderator', 'moderator@example.com', 'moderator_auth_key_003', '$2y$13$N9ifidGY.ZJ1mkxsM7raS.YmyyFNJdU4mz8nuX6ygsJEOd.AKl3xC', 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(4, 'user', 'user@example.com', 'user_auth_key_004', '$2y$13$5SbBNdgun2DUXvDupSbDGOUs3oICszNyT5AJYcreCLd9btlMmiZnu', 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- ============================================================
-- Initial RBAC Data - Permissions
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
-- Permissions (type=2)
('manageUsers', 2, 'Create, update, delete users', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageRoles', 2, 'Manage RBAC roles and permissions', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('viewAdminPanel', 2, 'Access admin panel', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageContent', 2, 'Manage site content', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('updateOwnProfile', 2, 'Update own user profile', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('deleteOwnAccount', 2, 'Delete own account', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('uploadFiles', 2, 'Upload files', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageTranslations', 2, 'Manage translations', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('viewActivityLogs', 2, 'View activity logs', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageSettings', 2, 'Manage system settings', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageLanguages', 2, 'Manage languages', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageSubscribers', 2, 'Manage newsletter subscribers', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- ============================================================
-- Initial RBAC Data - Roles
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
-- Roles (type=1)
('superadmin', 1, 'Super Administrator - Full system access', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('admin', 1, 'Administrator - Manage users and content', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('moderator', 1, 'Moderator - Content management', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('user', 1, 'Regular User - Basic access', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- ============================================================
-- Role Hierarchy - Assign Permissions to Roles
-- ============================================================

INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
-- Superadmin has all permissions
('superadmin', 'manageUsers'),
('superadmin', 'manageRoles'),
('superadmin', 'viewAdminPanel'),
('superadmin', 'manageContent'),
('superadmin', 'uploadFiles'),
('superadmin', 'manageTranslations'),
('superadmin', 'viewActivityLogs'),
('superadmin', 'manageSettings'),
('superadmin', 'manageLanguages'),
('superadmin', 'manageSubscribers'),

-- Admin has user and content management
('admin', 'manageUsers'),
('admin', 'viewAdminPanel'),
('admin', 'manageContent'),
('admin', 'uploadFiles'),
('admin', 'viewActivityLogs'),
('admin', 'manageSettings'),
('admin', 'manageLanguages'),
('admin', 'manageSubscribers'),

-- Moderator has content management + admin panel access
('moderator', 'viewAdminPanel'),
('moderator', 'manageContent'),

-- User has basic permissions
('user', 'updateOwnProfile'),
('user', 'deleteOwnAccount'),
('user', 'uploadFiles');

-- ============================================================
-- Default Role Assignments - Assign roles to test users
-- ============================================================

INSERT INTO `auth_assignment` (`item_name`, `user_id`, `created_at`) VALUES
('superadmin', '1', UNIX_TIMESTAMP()),
('admin', '2', UNIX_TIMESTAMP()),
('moderator', '3', UNIX_TIMESTAMP()),
('user', '4', UNIX_TIMESTAMP());

-- ============================================================
-- Initial Language Data - Default Languages (EN, SL)
-- ============================================================

INSERT INTO `language` (`id`, `name`, `lang_code`, `enabled`, `is_default`, `sort_order`) VALUES
(1, 'English', 'en', 1, 1, 1),
(2, 'Slovenian', 'sl', 1, 0, 2);

-- ============================================================
-- System Setting Table (Key-Value Configuration Store)
-- ============================================================

DROP TABLE IF EXISTS `system_setting`;

CREATE TABLE `system_setting` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL COMMENT 'Unique setting identifier',
  `setting_value` TEXT COMMENT 'Setting value (stored as string, typed on retrieval)',
  `setting_type` ENUM('string','number','boolean','json','encrypted') NOT NULL DEFAULT 'string' COMMENT 'Value type for casting',
  `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general' COMMENT 'Group for organization (general, email, api, features, limits)',
  `description` TEXT COMMENT 'Human-readable description',
  `options` JSON COMMENT 'For select/dropdown: [{"value": "x", "label": "X"}]',
  `is_public` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Expose to frontend/API',
  `is_system` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Prevent accidental deletion',
  `sort_order` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order within group',
  `created_at` INT(11) DEFAULT NULL,
  `created_by` INT(11) DEFAULT NULL,
  `updated_at` INT(11) DEFAULT NULL,
  `updated_by` INT(11) DEFAULT NULL,
  `deleted_at` INT(11) DEFAULT NULL COMMENT 'Soft delete timestamp',
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `idx_group` (`setting_group`),
  KEY `idx_public` (`is_public`),
  KEY `idx_deleted` (`deleted_at`),
  KEY `idx_system` (`is_system`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='System configuration key-value store';

-- ============================================================
-- Initial System Settings
-- ============================================================

INSERT INTO `system_setting` (`setting_key`, `setting_value`, `setting_type`, `setting_group`, `description`, `is_public`, `is_system`, `sort_order`, `created_at`) VALUES
-- General Settings
('site_name', 'Eventure.si', 'string', 'general', 'Site name displayed in header and emails', 1, 1, 1, UNIX_TIMESTAMP()),
('site_tagline', 'Light on steroids', 'string', 'general', 'Site tagline/slogan', 1, 0, 2, UNIX_TIMESTAMP()),
('maintenance_mode', '0', 'boolean', 'general', 'Enable maintenance mode (blocks access except admins)', 0, 1, 3, UNIX_TIMESTAMP()),
('default_language', 'en', 'string', 'general', 'Default language code', 1, 1, 4, UNIX_TIMESTAMP()),
('default_timezone', 'Europe/Ljubljana', 'string', 'general', 'Default timezone', 0, 0, 5, UNIX_TIMESTAMP()),

-- Email Settings
('email_from_address', 'noreply@eventure.si', 'string', 'email', 'Default sender email address', 0, 1, 1, UNIX_TIMESTAMP()),
('email_from_name', 'My Application', 'string', 'email', 'Default sender name', 0, 1, 2, UNIX_TIMESTAMP()),
('email_admin_address', 'admin@eventure.si', 'string', 'email', 'Admin notification email', 0, 0, 3, UNIX_TIMESTAMP()),
('smtp_host', '', 'encrypted', 'email', 'SMTP server host', 0, 0, 4, UNIX_TIMESTAMP()),
('smtp_port', '587', 'number', 'email', 'SMTP server port', 0, 0, 5, UNIX_TIMESTAMP()),
('smtp_username', '', 'encrypted', 'email', 'SMTP username', 0, 0, 6, UNIX_TIMESTAMP()),
('smtp_password', '', 'encrypted', 'email', 'SMTP password', 0, 0, 7, UNIX_TIMESTAMP()),
('smtp_encryption', 'tls', 'string', 'email', 'SMTP encryption (tls/ssl)', 0, 0, 8, UNIX_TIMESTAMP()),

-- API Settings
('api_rate_limit', '100', 'number', 'api', 'API requests per minute limit', 0, 0, 1, UNIX_TIMESTAMP()),
('api_key_expiry_days', '365', 'number', 'api', 'API key expiry in days', 0, 0, 2, UNIX_TIMESTAMP()),

-- Limits Settings
('max_upload_size_mb', '10', 'number', 'limits', 'Maximum file upload size in MB', 0, 0, 1, UNIX_TIMESTAMP()),
('allowed_file_extensions', 'jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx', 'string', 'limits', 'Allowed file extensions (comma-separated)', 0, 0, 2, UNIX_TIMESTAMP()),
('max_login_attempts', '5', 'number', 'limits', 'Max failed login attempts before lockout', 0, 1, 3, UNIX_TIMESTAMP()),
('login_lockout_minutes', '15', 'number', 'limits', 'Lockout duration in minutes', 0, 1, 4, UNIX_TIMESTAMP()),
('session_timeout_minutes', '120', 'number', 'limits', 'Session timeout in minutes', 0, 0, 5, UNIX_TIMESTAMP()),

-- Appearance Settings
('default_theme', 'system', 'string', 'appearance', 'Default theme (light/dark/system)', 1, 0, 1, UNIX_TIMESTAMP()),
('items_per_page', '20', 'number', 'appearance', 'Default pagination items per page', 1, 0, 2, UNIX_TIMESTAMP()),
('date_format', 'Y-m-d', 'string', 'appearance', 'Date display format', 1, 0, 3, UNIX_TIMESTAMP()),
('datetime_format', 'Y-m-d H:i', 'string', 'appearance', 'DateTime display format', 1, 0, 4, UNIX_TIMESTAMP()),
('site_logo', '', 'string', 'appearance', 'Site logo path (relative to @web)', 1, 0, 5, UNIX_TIMESTAMP()),
('site_logo_alt', '', 'string', 'appearance', 'Site logo alt text', 1, 0, 6, UNIX_TIMESTAMP()),
('footer_copyright_text', '© {year} {site_name}. Engineered for the stars.', 'string', 'appearance', 'Footer copyright text with {year} and {site_name} placeholders', 1, 0, 7, UNIX_TIMESTAMP()),

-- Auth Settings
('auth_password_min_length', '8', 'number', 'auth', 'Minimum password length', 0, 0, 1, UNIX_TIMESTAMP()),
('auth_password_hash_cost', '13', 'number', 'auth', 'Bcrypt hash cost (10-14 recommended)', 0, 1, 2, UNIX_TIMESTAMP()),
('auth_remember_me_duration', '2592000', 'number', 'auth', 'Remember me duration in seconds (default: 30 days)', 0, 0, 3, UNIX_TIMESTAMP()),
('auth_session_timeout', '7200', 'number', 'auth', 'Session timeout in seconds (default: 2 hours)', 0, 0, 4, UNIX_TIMESTAMP()),
('auth_email_verification_required', '0', 'boolean', 'auth', 'Require email verification on signup', 0, 0, 5, UNIX_TIMESTAMP()),
('auth_send_welcome_email', '1', 'boolean', 'auth', 'Send welcome email after registration', 0, 0, 6, UNIX_TIMESTAMP()),
('auth_email_resend_delay', '60', 'number', 'auth', 'Seconds between verification email resends', 0, 0, 7, UNIX_TIMESTAMP()),
('auth_password_reset_expiry', '3600', 'number', 'auth', 'Password reset token expiry in seconds (default: 1 hour)', 0, 0, 8, UNIX_TIMESTAMP()),
('auth_email_verification_expiry', '86400', 'number', 'auth', 'Email verification token expiry in seconds (default: 24 hours)', 0, 0, 9, UNIX_TIMESTAMP()),
('auth_max_password_reset_requests', '3', 'number', 'auth', 'Max password reset requests per day', 0, 0, 10, UNIX_TIMESTAMP()),
('auth_enable_ip_tracking', '0', 'boolean', 'auth', 'Track user login IP addresses', 0, 0, 11, UNIX_TIMESTAMP()),

-- Activity Log Settings
('activity_log_retention_days', '90', 'number', 'general', 'Days to retain activity logs before cleanup', 0, 0, 6, UNIX_TIMESTAMP()),
('activity_log_anonymous_visits', '0', 'boolean', 'general', 'Log anonymous visitor page views', 0, 0, 7, UNIX_TIMESTAMP()),

-- Email Template Settings
('email_template_cache_duration', '300', 'number', 'email', 'Email template cache duration in seconds', 0, 0, 9, UNIX_TIMESTAMP()),

-- Maintenance Mode Settings
('maintenance_message', 'We are currently undergoing scheduled maintenance. We will be back shortly.', 'string', 'general', 'Message displayed during maintenance mode', 0, 0, 8, UNIX_TIMESTAMP()),
('maintenance_end_time', '', 'string', 'general', 'Estimated maintenance end time (optional)', 0, 0, 9, UNIX_TIMESTAMP()),

-- SEO Settings
('seo_title_separator', '|', 'string', 'seo', 'Separator between page title and site name (default: |)', 1, 0, 1, UNIX_TIMESTAMP()),
('seo_title_position', 'end', 'string', 'seo', 'Site name position in title: start or end (default: end)', 1, 0, 2, UNIX_TIMESTAMP()),
('seo_title_maxLength', '60', 'number', 'seo', 'Maximum title length for SEO (default: 60 characters)', 1, 0, 3, UNIX_TIMESTAMP()),
('seo_homepage_format', '{site_name} | {tagline}', 'string', 'seo', 'Homepage title format with {site_name} and {tagline} placeholders', 1, 0, 4, UNIX_TIMESTAMP()),
('seo_description_maxLength', '160', 'number', 'seo', 'Maximum meta description length (default: 160 characters)', 1, 0, 5, UNIX_TIMESTAMP()),
('seo_defaultDescription', '', 'string', 'seo', 'Default meta description if none set on page', 1, 0, 6, UNIX_TIMESTAMP()),
('seo_defaultKeywords', '', 'string', 'seo', 'Default meta keywords (comma-separated)', 1, 0, 7, UNIX_TIMESTAMP()),
('seo_defaultOgImage', '', 'string', 'seo', 'Default Open Graph image path (relative to @web)', 1, 0, 8, UNIX_TIMESTAMP()),

-- Content Settings
('content_site_label', 'Content', 'string', 'content', 'Display label for content section', 1, 0, 1, UNIX_TIMESTAMP()),
('content_require_approval', '0', 'boolean', 'content', 'Require approval before publishing', 0, 0, 2, UNIX_TIMESTAMP()),
('content_comments_moderation', 'all', 'string', 'content', 'Comment moderation: all, guests, none', 0, 0, 3, UNIX_TIMESTAMP()),
('content_page_size', '12', 'number', 'content', 'Items per page in listings', 0, 0, 4, UNIX_TIMESTAMP()),

-- Events Settings
('events_site_label', 'Events', 'string', 'events', 'Display label for events section', 1, 0, 1, UNIX_TIMESTAMP()),
('events_guest_registration', '1', 'boolean', 'events', 'Allow guest registrations', 0, 0, 2, UNIX_TIMESTAMP()),
('events_require_confirmation', '1', 'boolean', 'events', 'Require email confirmation', 0, 0, 3, UNIX_TIMESTAMP()),
('events_default_currency', 'EUR', 'string', 'events', 'Default currency for tickets', 0, 0, 4, UNIX_TIMESTAMP()),
('events_reminder_hours', '24', 'number', 'events', 'Reminder hours before event', 0, 0, 5, UNIX_TIMESTAMP()),

-- Shop Settings
('shop_currency', 'EUR', 'string', 'shop', 'Default currency', 1, 0, 1, UNIX_TIMESTAMP()),
('shop_currency_symbol', '€', 'string', 'shop', 'Currency symbol', 1, 0, 2, UNIX_TIMESTAMP()),
('shop_currency_position', 'before', 'string', 'shop', 'Symbol position: before or after', 0, 0, 3, UNIX_TIMESTAMP()),
('shop_tax_rate', '20', 'number', 'shop', 'Default tax rate %', 0, 0, 4, UNIX_TIMESTAMP()),
('shop_tax_included', '1', 'boolean', 'shop', 'Prices include tax', 0, 0, 5, UNIX_TIMESTAMP()),
('shop_tax_label', 'VAT', 'string', 'shop', 'Tax label (VAT, GST)', 0, 0, 6, UNIX_TIMESTAMP()),
('shop_order_prefix', 'ORD', 'string', 'shop', 'Order number prefix', 0, 0, 7, UNIX_TIMESTAMP()),
('shop_low_stock_threshold', '5', 'number', 'shop', 'Low stock warning', 0, 0, 8, UNIX_TIMESTAMP()),
('shop_guest_checkout', '1', 'boolean', 'shop', 'Allow guest checkout', 0, 0, 9, UNIX_TIMESTAMP()),
('shop_free_shipping_threshold', '0', 'number', 'shop', 'Free shipping minimum (0=disabled)', 0, 0, 10, UNIX_TIMESTAMP()),

-- Booking Settings
('booking_currency', 'EUR', 'string', 'booking', 'Default currency', 0, 0, 1, UNIX_TIMESTAMP()),
('booking_timezone', 'Europe/Ljubljana', 'string', 'booking', 'Default timezone', 0, 0, 2, UNIX_TIMESTAMP()),
('booking_slot_interval', '30', 'number', 'booking', 'Slot interval in minutes', 0, 0, 3, UNIX_TIMESTAMP()),
('booking_default_duration', '60', 'number', 'booking', 'Default service duration minutes', 0, 0, 4, UNIX_TIMESTAMP()),
('booking_min_advance_hours', '24', 'number', 'booking', 'Min hours in advance to book', 0, 0, 5, UNIX_TIMESTAMP()),
('booking_max_advance_days', '90', 'number', 'booking', 'Max days in advance to book', 0, 0, 6, UNIX_TIMESTAMP()),
('booking_cancellation_policy', 'flexible', 'string', 'booking', 'Default: flexible, moderate, strict', 0, 0, 7, UNIX_TIMESTAMP()),
('booking_number_prefix', 'BK', 'string', 'booking', 'Booking number prefix', 0, 0, 8, UNIX_TIMESTAMP()),

-- CRM Settings
('crm_currency', 'EUR', 'string', 'crm', 'Default currency for deals', 0, 0, 1, UNIX_TIMESTAMP()),
('crm_default_contact_type', 'lead', 'string', 'crm', 'Default: lead, customer, partner, vendor', 0, 0, 2, UNIX_TIMESTAMP()),
('crm_auto_create_from_orders', '1', 'boolean', 'crm', 'Create contacts from shop orders', 0, 0, 3, UNIX_TIMESTAMP()),
('crm_scoring_enabled', '1', 'boolean', 'crm', 'Enable lead scoring', 0, 0, 4, UNIX_TIMESTAMP()),
('crm_default_deal_stage', 'lead', 'string', 'crm', 'Default deal stage', 0, 0, 5, UNIX_TIMESTAMP()),
('crm_activity_retention_days', '365', 'number', 'crm', 'Days to keep activity records', 0, 0, 6, UNIX_TIMESTAMP()),

-- ChatBot Settings
('chatbot_default_provider', 'openai', 'string', 'chatbot', 'Default: openai or anthropic', 0, 0, 1, UNIX_TIMESTAMP()),
('chatbot_default_temperature', '0.7', 'number', 'chatbot', 'Default temperature (0-2)', 0, 0, 2, UNIX_TIMESTAMP()),
('chatbot_max_tokens', '2000', 'number', 'chatbot', 'Default max tokens', 0, 0, 3, UNIX_TIMESTAMP()),
('chatbot_rate_limit_hour', '50', 'number', 'chatbot', 'Messages per hour per user', 0, 0, 4, UNIX_TIMESTAMP()),
('chatbot_rate_limit_day', '200', 'number', 'chatbot', 'Messages per day per user', 0, 0, 5, UNIX_TIMESTAMP()),
('chatbot_streaming_enabled', '1', 'boolean', 'chatbot', 'Enable streaming responses', 0, 0, 6, UNIX_TIMESTAMP()),

-- Payments Settings
('payments_default_currency', 'EUR', 'string', 'payments', 'Default currency', 0, 0, 1, UNIX_TIMESTAMP()),
('payments_default_provider', 'stripe', 'string', 'payments', 'Default: stripe or paypal', 0, 0, 2, UNIX_TIMESTAMP()),
('payments_test_mode', '1', 'boolean', 'payments', 'Enable test/sandbox mode', 0, 0, 3, UNIX_TIMESTAMP()),
('payments_refund_max_days', '30', 'number', 'payments', 'Max days to allow refund', 0, 0, 4, UNIX_TIMESTAMP()),
('payments_partial_refund', '1', 'boolean', 'payments', 'Allow partial refunds', 0, 0, 5, UNIX_TIMESTAMP()),
('payments_webhook_tolerance', '300', 'number', 'payments', 'Webhook signature tolerance (seconds)', 0, 0, 6, UNIX_TIMESTAMP()),

-- Invoicing Settings
('invoicing_number_prefix', 'INV', 'string', 'invoicing', 'Invoice number prefix', 0, 0, 1, UNIX_TIMESTAMP()),
('invoicing_due_days', '30', 'number', 'invoicing', 'Default payment due days', 0, 0, 2, UNIX_TIMESTAMP()),
('invoicing_currency', 'EUR', 'string', 'invoicing', 'Default currency', 0, 0, 3, UNIX_TIMESTAMP()),
('invoicing_tax_rate', '20', 'number', 'invoicing', 'Default tax rate %', 0, 0, 4, UNIX_TIMESTAMP()),
('invoicing_trial_days', '14', 'number', 'invoicing', 'Default subscription trial days', 0, 0, 5, UNIX_TIMESTAMP()),
('invoicing_auto_send', '0', 'boolean', 'invoicing', 'Auto-send invoices on creation', 0, 0, 6, UNIX_TIMESTAMP()),
('invoicing_reminder_days', '7,14,30', 'string', 'invoicing', 'Overdue reminder schedule (days)', 0, 0, 7, UNIX_TIMESTAMP()),

-- Organizations Settings
('organizations_tenancy_mode', 'session', 'string', 'organizations', 'Mode: session, subdomain, path', 0, 0, 1, UNIX_TIMESTAMP()),
('organizations_trial_enabled', '1', 'boolean', 'organizations', 'Enable trial period', 0, 0, 2, UNIX_TIMESTAMP()),
('organizations_trial_days', '14', 'number', 'organizations', 'Trial period days', 0, 0, 3, UNIX_TIMESTAMP()),
('organizations_invitation_expiry_days', '7', 'number', 'organizations', 'Invitation link expiry', 0, 0, 4, UNIX_TIMESTAMP()),
('organizations_max_members', '0', 'number', 'organizations', 'Max members per org (0=unlimited)', 0, 0, 5, UNIX_TIMESTAMP()),

-- Community Settings
('community_default_type', 'public', 'string', 'community', 'Default: public, private, secret', 0, 0, 1, UNIX_TIMESTAMP()),
('community_default_join_policy', 'open', 'string', 'community', 'Default: open, approval, invite', 0, 0, 2, UNIX_TIMESTAMP()),
('community_messaging_enabled', '1', 'boolean', 'community', 'Enable direct messaging', 0, 0, 3, UNIX_TIMESTAMP()),
('community_max_posts_day', '50', 'number', 'community', 'Max posts per user per day', 0, 0, 4, UNIX_TIMESTAMP()),
('community_file_sharing', '1', 'boolean', 'community', 'Allow file sharing in posts', 0, 0, 5, UNIX_TIMESTAMP()),

-- Affiliates Settings
('affiliates_currency', 'EUR', 'string', 'affiliates', 'Commission currency', 0, 0, 1, UNIX_TIMESTAMP()),
('affiliates_auto_approve', '0', 'boolean', 'affiliates', 'Auto-approve new affiliates', 0, 0, 2, UNIX_TIMESTAMP()),
('affiliates_default_rate', '10', 'number', 'affiliates', 'Default commission rate %', 0, 0, 3, UNIX_TIMESTAMP()),
('affiliates_commission_type', 'percentage', 'string', 'affiliates', 'Default: percentage or fixed', 0, 0, 4, UNIX_TIMESTAMP()),
('affiliates_cookie_days', '30', 'number', 'affiliates', 'Attribution cookie duration', 0, 0, 5, UNIX_TIMESTAMP()),
('affiliates_min_payout', '50', 'number', 'affiliates', 'Minimum payout amount', 0, 0, 6, UNIX_TIMESTAMP()),
('affiliates_payout_methods', 'paypal,bank', 'string', 'affiliates', 'Available payout methods', 0, 0, 7, UNIX_TIMESTAMP()),

-- Notifications Settings
('notifications_retention_days', '90', 'number', 'notifications', 'Days to keep notifications', 0, 0, 1, UNIX_TIMESTAMP()),
('notifications_max_dropdown', '10', 'number', 'notifications', 'Max items in dropdown', 0, 0, 2, UNIX_TIMESTAMP()),
('notifications_email_digest', '0', 'boolean', 'notifications', 'Enable email digest', 0, 0, 3, UNIX_TIMESTAMP()),
('notifications_digest_frequency', 'daily', 'string', 'notifications', 'Digest: daily, weekly', 0, 0, 4, UNIX_TIMESTAMP()),
('notifications_auto_mark_read', '0', 'boolean', 'notifications', 'Auto-mark as read when viewed', 0, 0, 5, UNIX_TIMESTAMP()),
('notifications_play_sound', '0', 'boolean', 'notifications', 'Play sound for new notifications', 0, 0, 6, UNIX_TIMESTAMP()),

-- Additional Content Settings
('content_allow_comments', '1', 'boolean', 'content', 'Allow comments on content items', 0, 0, 5, UNIX_TIMESTAMP()),
('content_excerpt_length', '200', 'number', 'content', 'Auto-excerpt character length', 0, 0, 6, UNIX_TIMESTAMP()),
('content_reading_time_wpm', '200', 'number', 'content', 'Words per minute for reading time', 0, 0, 7, UNIX_TIMESTAMP()),

-- Additional Events Settings
('events_waitlist_enabled', '1', 'boolean', 'events', 'Enable waitlist when sold out', 0, 0, 6, UNIX_TIMESTAMP()),
('events_check_in_enabled', '1', 'boolean', 'events', 'Enable QR check-in system', 0, 0, 7, UNIX_TIMESTAMP()),

-- File Upload Settings
('files_max_size_mb', '10', 'number', 'files', 'Maximum upload size in MB', 0, 0, 1, UNIX_TIMESTAMP()),
('files_allowed_extensions', 'jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx', 'string', 'files', 'Allowed file extensions (CSV)', 0, 0, 2, UNIX_TIMESTAMP()),
('files_image_max_width', '2048', 'number', 'files', 'Max image width for auto-resize', 0, 0, 3, UNIX_TIMESTAMP()),
('files_image_max_height', '2048', 'number', 'files', 'Max image height for auto-resize', 0, 0, 4, UNIX_TIMESTAMP()),

-- Newsletter Settings
('newsletter_double_optin', '1', 'boolean', 'newsletter', 'Require double opt-in confirmation', 0, 0, 1, UNIX_TIMESTAMP()),
('newsletter_welcome_email', '1', 'boolean', 'newsletter', 'Send welcome email on subscribe', 0, 0, 2, UNIX_TIMESTAMP());

-- ============================================================
-- Activity Log Table (Audit Trail)
-- ============================================================

DROP TABLE IF EXISTS `activity_log`;

CREATE TABLE `activity_log` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) DEFAULT NULL COMMENT 'User who performed action (NULL for anonymous)',
  `action` VARCHAR(100) NOT NULL COMMENT 'Action type (login, logout, user.create, setting.update, etc.)',
  `entity_type` VARCHAR(50) DEFAULT NULL COMMENT 'Entity affected (User, SystemSetting, EmailTemplate, etc.)',
  `entity_id` INT(11) DEFAULT NULL COMMENT 'ID of affected entity',
  `old_value` TEXT DEFAULT NULL COMMENT 'Previous value (JSON encoded)',
  `new_value` TEXT DEFAULT NULL COMMENT 'New value (JSON encoded)',
  `ip_address` VARCHAR(45) DEFAULT NULL COMMENT 'IPv4 or IPv6 address',
  `user_agent` VARCHAR(255) DEFAULT NULL COMMENT 'Browser/client user agent',
  `referrer` VARCHAR(255) DEFAULT NULL COMMENT 'HTTP referrer URL',
  `metadata` TEXT DEFAULT NULL COMMENT 'Additional data (JSON encoded)',
  `created_at` INT(11) NOT NULL COMMENT 'Unix timestamp',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_entity` (`entity_type`, `entity_id`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `activity_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Audit trail for user actions and system events';

-- ============================================================
-- Email Template Table (Database-Driven Email Templates)
-- ============================================================

DROP TABLE IF EXISTS `email_template`;

CREATE TABLE `email_template` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `template_key` VARCHAR(100) NOT NULL COMMENT 'Unique key (welcome, password_reset, etc.)',
  `name` VARCHAR(255) NOT NULL COMMENT 'Human-readable name',
  `subject` VARCHAR(255) NOT NULL COMMENT 'Email subject line',
  `body_html` TEXT NOT NULL COMMENT 'HTML email body',
  `body_text` TEXT DEFAULT NULL COMMENT 'Plain text email body (optional)',
  `placeholders` TEXT DEFAULT NULL COMMENT 'JSON array of available placeholders',
  `lang_code` VARCHAR(10) DEFAULT 'en' COMMENT 'Language code (en, sl, de, etc.)',
  `description` TEXT DEFAULT NULL COMMENT 'Admin description',
  `is_active` TINYINT(1) DEFAULT 1 COMMENT 'Is template active',
  `is_system` TINYINT(1) DEFAULT 0 COMMENT 'Prevent accidental deletion',
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `created_by` INT(11) DEFAULT NULL,
  `updated_by` INT(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_template_lang` (`template_key`, `lang_code`),
  KEY `idx_template_key` (`template_key`),
  KEY `idx_lang_code` (`lang_code`),
  KEY `idx_is_active` (`is_active`),
  CONSTRAINT `email_template_ibfk_1` FOREIGN KEY (`lang_code`) REFERENCES `language` (`lang_code`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `email_template_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `email_template_ibfk_3` FOREIGN KEY (`updated_by`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Database-driven email templates with multi-language support';

-- ============================================================
-- Email Log Table (Email Tracking)
-- ============================================================
-- Tracks all sent emails with open/click tracking via invisible pixels.
-- Used for email analytics: delivery rates, open rates, click rates.

DROP TABLE IF EXISTS `email_log`;

CREATE TABLE `email_log` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `tracking_id` VARCHAR(36) NOT NULL COMMENT 'UUID for tracking pixel URL',
  `template_key` VARCHAR(100) DEFAULT NULL COMMENT 'Template used (welcome, password_reset, etc.)',
  `recipient_email` VARCHAR(255) NOT NULL,
  `recipient_name` VARCHAR(255) DEFAULT NULL,
  `user_id` INT(11) DEFAULT NULL COMMENT 'User ID if email sent to registered user',
  `subject` VARCHAR(255) NOT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=queued, 1=sent, 2=failed, 3=bounced',
  `opened_at` INT(11) DEFAULT NULL COMMENT 'First open timestamp',
  `open_count` INT(11) NOT NULL DEFAULT 0,
  `last_opened_at` INT(11) DEFAULT NULL,
  `opened_ip` VARCHAR(45) DEFAULT NULL COMMENT 'IP of first open',
  `opened_user_agent` VARCHAR(255) DEFAULT NULL,
  `clicked_at` INT(11) DEFAULT NULL COMMENT 'First link click timestamp',
  `click_count` INT(11) NOT NULL DEFAULT 0,
  `error_message` TEXT DEFAULT NULL COMMENT 'Error message if failed',
  `metadata` JSON DEFAULT NULL COMMENT 'Additional context (entity_type, entity_id, campaign_id, etc.)',
  `ip_address` VARCHAR(45) DEFAULT NULL COMMENT 'Sender IP address',
  `created_at` INT(11) NOT NULL COMMENT 'Unix timestamp of creation',
  `updated_at` INT(11) NOT NULL COMMENT 'Unix timestamp of last update',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_email_log_tracking_id` (`tracking_id`),
  KEY `idx_email_log_recipient_email` (`recipient_email`),
  KEY `idx_email_log_user_id` (`user_id`),
  KEY `idx_email_log_template_key` (`template_key`),
  KEY `idx_email_log_status` (`status`),
  KEY `idx_email_log_created_at` (`created_at`),
  CONSTRAINT `email_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Email send log with open/click tracking';

-- ============================================================
-- Notification Table (In-App Notifications)
-- ============================================================

DROP TABLE IF EXISTS `notification`;

CREATE TABLE `notification` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL COMMENT 'User to notify',
  `type` VARCHAR(20) NOT NULL DEFAULT 'info' COMMENT 'Type: info, success, warning, error',
  `title` VARCHAR(255) NOT NULL COMMENT 'Notification title',
  `message` TEXT COMMENT 'Notification message body',
  `icon` VARCHAR(100) DEFAULT NULL COMMENT 'Font Awesome icon class',
  `action_url` VARCHAR(500) DEFAULT NULL COMMENT 'Optional link for action',
  `source` VARCHAR(100) DEFAULT 'system' COMMENT 'Notification source (system, admin, user)',
  `read_at` INT(11) DEFAULT NULL COMMENT 'Unix timestamp when read (NULL = unread)',
  `dismissed_at` INT(11) DEFAULT NULL COMMENT 'Unix timestamp when dismissed',
  `created_at` INT(11) NOT NULL COMMENT 'Unix timestamp of creation',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_read_at` (`read_at`),
  KEY `idx_dismissed_at` (`dismissed_at`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_type` (`type`),
  CONSTRAINT `notification_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='In-app user notifications';

-- ============================================================
-- File Table (File Manager / Uploads)
-- ============================================================

DROP TABLE IF EXISTS `file`;

CREATE TABLE `file` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) DEFAULT NULL COMMENT 'User who uploaded the file',
  `filename` VARCHAR(255) NOT NULL COMMENT 'Generated unique filename',
  `original_name` VARCHAR(255) NOT NULL COMMENT 'Original filename from upload',
  `mime_type` VARCHAR(100) NOT NULL COMMENT 'File MIME type',
  `size` INT(11) NOT NULL COMMENT 'File size in bytes',
  `path` VARCHAR(500) NOT NULL COMMENT 'Relative path from uploads directory',
  `type` VARCHAR(50) NOT NULL DEFAULT 'document' COMMENT 'File type category (avatar, image, document)',
  `entity_type` VARCHAR(50) DEFAULT NULL COMMENT 'Associated entity type (User, Post, etc.)',
  `entity_id` INT(11) DEFAULT NULL COMMENT 'Associated entity ID',
  `is_public` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Is file publicly accessible',
  `metadata` TEXT DEFAULT NULL COMMENT 'Additional data (JSON encoded, e.g., image dimensions)',
  `created_at` INT(11) NOT NULL COMMENT 'Unix timestamp of upload',
  `updated_at` INT(11) NOT NULL COMMENT 'Unix timestamp of last update',
  `deleted_at` INT(11) DEFAULT NULL COMMENT 'Soft delete timestamp',
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_type` (`type`),
  KEY `idx_entity` (`entity_type`, `entity_id`),
  KEY `idx_deleted` (`deleted_at`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `file_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='File uploads and media management';

-- ============================================================
-- Entity Attachment Table (Multi-file attachments)
-- ============================================================
-- Junction table linking files to any entity (Content, Events, etc.)
-- Supports captions, ordering, visibility control, and download tracking

DROP TABLE IF EXISTS `entity_attachment`;

CREATE TABLE `entity_attachment` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `file_id` INT(11) NOT NULL COMMENT 'Reference to file table',
  `entity_type` VARCHAR(50) NOT NULL COMMENT 'Entity class name (Content, ContentEvent, etc.)',
  `entity_id` INT(11) NOT NULL COMMENT 'Entity record ID',
  `caption` VARCHAR(255) DEFAULT NULL COMMENT 'Display caption for the attachment',
  `description` TEXT DEFAULT NULL COMMENT 'Extended description',
  `is_public` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Is attachment publicly downloadable',
  `download_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Number of times downloaded',
  `sort_order` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order within entity',
  `created_at` INT(11) NOT NULL COMMENT 'Unix timestamp of creation',
  `created_by` INT(11) DEFAULT NULL COMMENT 'User who attached the file',
  `updated_at` INT(11) NOT NULL COMMENT 'Unix timestamp of last update',
  PRIMARY KEY (`id`),
  KEY `idx_entity` (`entity_type`, `entity_id`),
  KEY `idx_file` (`file_id`),
  KEY `idx_sort` (`entity_type`, `entity_id`, `sort_order`),
  CONSTRAINT `fk_entity_attachment_file` FOREIGN KEY (`file_id`) REFERENCES `file` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_entity_attachment_user` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Multi-file attachments for any entity';

-- ============================================================
-- Content Type Table (Content Templates)
-- ============================================================

DROP TABLE IF EXISTS `content_type`;

CREATE TABLE `content_type` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL COMMENT 'Internal name (blog, news, article)',
  `label` VARCHAR(100) NOT NULL COMMENT 'Display name (Blog Post, News Article)',
  `slug` VARCHAR(100) NOT NULL COMMENT 'URL slug (blog, news)',
  `icon` VARCHAR(50) DEFAULT 'fas fa-file-alt' COMMENT 'Font Awesome icon class',
  `description` TEXT COMMENT 'Type description for admin',
  `default_blocks` JSON COMMENT 'Default block structure for new content',
  `allowed_blocks` JSON COMMENT 'Which block types are allowed',
  `settings` JSON COMMENT 'Type-specific settings (comments, featured, etc.)',
  `sort_order` INT(11) DEFAULT 0 COMMENT 'Display order in admin',
  `status` SMALLINT(6) NOT NULL DEFAULT 10 COMMENT '0=deleted, 9=inactive, 10=active',
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_name` (`name`),
  UNIQUE KEY `idx_slug` (`slug`),
  KEY `idx_status` (`status`),
  KEY `idx_sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Content templates (blog, page, news, article, etc.)';

-- ============================================================
-- Content Category Table
-- ============================================================

DROP TABLE IF EXISTS `content_category`;

CREATE TABLE `content_category` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `content_type_id` INT(11) DEFAULT NULL COMMENT 'NULL = shared across all types',
  `parent_id` INT(11) DEFAULT NULL COMMENT 'Parent category for hierarchy',
  `name` VARCHAR(100) NOT NULL COMMENT 'Category name',
  `slug` VARCHAR(100) NOT NULL COMMENT 'URL slug',
  `description` TEXT COMMENT 'Category description',
  `image` VARCHAR(255) DEFAULT NULL COMMENT 'Category image path',
  `meta_title` VARCHAR(255) DEFAULT NULL COMMENT 'SEO meta title',
  `meta_description` VARCHAR(500) DEFAULT NULL COMMENT 'SEO meta description',
  `meta_keywords` VARCHAR(255) DEFAULT NULL COMMENT 'SEO meta keywords',
  `sort_order` INT(11) DEFAULT 0 COMMENT 'Display order',
  `status` SMALLINT(6) NOT NULL DEFAULT 10 COMMENT '0=deleted, 9=inactive, 10=active',
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `deleted_at` INT(11) DEFAULT NULL COMMENT 'Soft delete timestamp',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_slug_type` (`slug`, `content_type_id`, `deleted_at`),
  KEY `idx_parent` (`parent_id`),
  KEY `idx_content_type` (`content_type_id`),
  KEY `idx_status` (`status`),
  KEY `idx_deleted` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Content categories with optional type filtering';

-- ============================================================
-- Content Tag Table
-- ============================================================

DROP TABLE IF EXISTS `content_tag`;

CREATE TABLE `content_tag` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL COMMENT 'Tag name',
  `slug` VARCHAR(100) NOT NULL COMMENT 'URL slug',
  `description` TEXT DEFAULT NULL COMMENT 'Tag description',
  `meta_title` VARCHAR(255) DEFAULT NULL COMMENT 'SEO meta title',
  `meta_description` VARCHAR(500) DEFAULT NULL COMMENT 'SEO meta description',
  `usage_count` INT(11) DEFAULT 0 COMMENT 'Cached tag usage count',
  `created_at` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_slug` (`slug`),
  KEY `idx_usage` (`usage_count`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Content tags for flexible categorization';

-- ============================================================
-- Content Table (Main Content Items)
-- ============================================================

DROP TABLE IF EXISTS `content`;

CREATE TABLE `content` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `content_type_id` INT(11) NOT NULL COMMENT 'Content template type',
  `category_id` INT(11) DEFAULT NULL COMMENT 'Primary category',
  `author_id` INT(11) NOT NULL COMMENT 'Content author user ID',
  `title` VARCHAR(255) NOT NULL COMMENT 'Content title',
  `slug` VARCHAR(255) NOT NULL COMMENT 'URL slug',
  `excerpt` TEXT COMMENT 'Short summary/preview text',
  `featured_image` VARCHAR(255) DEFAULT NULL COMMENT 'Featured image path',
  `blocks` JSON NOT NULL COMMENT 'Content blocks (JSON array)',
  `meta_title` VARCHAR(255) DEFAULT NULL COMMENT 'SEO meta title',
  `meta_description` VARCHAR(255) DEFAULT NULL COMMENT 'SEO meta description',
  `meta_keywords` VARCHAR(255) DEFAULT NULL COMMENT 'SEO meta keywords',
  `status` VARCHAR(20) NOT NULL DEFAULT 'draft' COMMENT 'draft, pending, published, archived',
  `is_featured` TINYINT(1) DEFAULT 0 COMMENT 'Featured/highlighted content',
  `allow_comments` TINYINT(1) DEFAULT 1 COMMENT 'Allow comments on this content',
  `view_count` INT(11) DEFAULT 0 COMMENT 'Page view counter',
  `reading_time` SMALLINT(6) DEFAULT NULL COMMENT 'Estimated reading time in minutes',
  `published_at` INT(11) DEFAULT NULL COMMENT 'Publish date (for scheduling)',
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `created_by` INT(11) DEFAULT NULL COMMENT 'User who created',
  `updated_by` INT(11) DEFAULT NULL COMMENT 'User who last updated',
  `deleted_at` INT(11) DEFAULT NULL COMMENT 'Soft delete timestamp',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_slug_type` (`slug`, `content_type_id`, `deleted_at`),
  KEY `idx_content_type` (`content_type_id`),
  KEY `idx_category` (`category_id`),
  KEY `idx_author` (`author_id`),
  KEY `idx_status` (`status`),
  KEY `idx_featured` (`is_featured`),
  KEY `idx_published` (`published_at`),
  KEY `idx_deleted` (`deleted_at`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `fk_content_type` FOREIGN KEY (`content_type_id`)
    REFERENCES `content_type` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_content_category` FOREIGN KEY (`category_id`)
    REFERENCES `content_category` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_content_author` FOREIGN KEY (`author_id`)
    REFERENCES `user` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Main content items with block-based structure';

-- ============================================================
-- Content Tag Relation Table (Many-to-Many)
-- ============================================================

DROP TABLE IF EXISTS `content_tag_relation`;

CREATE TABLE `content_tag_relation` (
  `content_id` INT(11) NOT NULL,
  `tag_id` INT(11) NOT NULL,
  PRIMARY KEY (`content_id`, `tag_id`),
  KEY `idx_tag` (`tag_id`),
  CONSTRAINT `fk_tag_content` FOREIGN KEY (`content_id`)
    REFERENCES `content` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tag_tag` FOREIGN KEY (`tag_id`)
    REFERENCES `content_tag` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Many-to-many content-tag relationships';

-- ============================================================
-- Content Comment Table
-- ============================================================

DROP TABLE IF EXISTS `content_comment`;

CREATE TABLE `content_comment` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `content_id` INT(11) NOT NULL COMMENT 'Parent content item',
  `parent_id` INT(11) DEFAULT NULL COMMENT 'Parent comment for nested replies',
  `user_id` INT(11) DEFAULT NULL COMMENT 'User who commented (NULL = guest)',
  `author_name` VARCHAR(100) DEFAULT NULL COMMENT 'Guest author name',
  `author_email` VARCHAR(255) DEFAULT NULL COMMENT 'Guest author email',
  `body` TEXT NOT NULL COMMENT 'Comment text',
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending' COMMENT 'pending, approved, spam, trash',
  `ip_address` VARCHAR(45) DEFAULT NULL COMMENT 'Commenter IP address',
  `user_agent` VARCHAR(255) DEFAULT NULL COMMENT 'Browser user agent',
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `deleted_at` INT(11) DEFAULT NULL COMMENT 'Soft delete timestamp',
  PRIMARY KEY (`id`),
  KEY `idx_content` (`content_id`),
  KEY `idx_parent` (`parent_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_created` (`created_at`),
  KEY `idx_deleted` (`deleted_at`),
  CONSTRAINT `fk_comment_content` FOREIGN KEY (`content_id`)
    REFERENCES `content` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comment_parent` FOREIGN KEY (`parent_id`)
    REFERENCES `content_comment` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comment_user` FOREIGN KEY (`user_id`)
    REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Content comments with nested replies and moderation';

-- ============================================================
-- Initial Content Types (Default Templates)
-- ============================================================

INSERT INTO `content_type` (`name`, `label`, `slug`, `icon`, `description`, `default_blocks`, `allowed_blocks`, `settings`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
('blog', 'Blog Post', 'blog', 'fas fa-blog', 'Standard blog posts with full formatting options',
  '[{"type":"heading","data":{"text":"","level":2}},{"type":"paragraph","data":{"text":""}}]',
  '{"heading":{"enabled":true,"max":10},"paragraph":{"enabled":true,"max":-1},"quote":{"enabled":true,"max":5},"list":{"enabled":true,"max":10},"callout":{"enabled":true,"max":3},"image":{"enabled":true,"max":20},"gallery":{"enabled":true,"max":5},"slider":{"enabled":false},"divider":{"enabled":true},"spacer":{"enabled":true}}',
  '{"comments":true,"featured":true}',
  1, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),

('page', 'Page', 'page', 'fas fa-file-alt', 'Static pages like About, Contact, Terms, etc.',
  '[{"type":"heading","data":{"text":"","level":2}},{"type":"paragraph","data":{"text":""}}]',
  '{"heading":{"enabled":true,"max":10},"paragraph":{"enabled":true,"max":-1},"quote":{"enabled":true,"max":5},"list":{"enabled":true,"max":10},"callout":{"enabled":true,"max":5},"image":{"enabled":true,"max":20},"gallery":{"enabled":true,"max":10},"slider":{"enabled":true,"max":3},"divider":{"enabled":true},"spacer":{"enabled":true}}',
  '{"comments":false,"featured":false}',
  2, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),

('news', 'News Article', 'news', 'fas fa-newspaper', 'News and announcements',
  '[{"type":"paragraph","data":{"text":""}}]',
  '{"heading":{"enabled":true,"max":5},"paragraph":{"enabled":true,"max":-1},"quote":{"enabled":true,"max":3},"list":{"enabled":true,"max":5},"callout":{"enabled":false},"image":{"enabled":true,"max":10},"gallery":{"enabled":false},"slider":{"enabled":false},"divider":{"enabled":true},"spacer":{"enabled":true}}',
  '{"comments":true,"featured":true}',
  3, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),

('article', 'Article', 'article', 'fas fa-pen-fancy', 'Long-form articles and tutorials',
  '[{"type":"heading","data":{"text":"","level":2}},{"type":"paragraph","data":{"text":""}}]',
  '{"heading":{"enabled":true,"max":15},"paragraph":{"enabled":true,"max":-1},"quote":{"enabled":true,"max":10},"list":{"enabled":true,"max":20},"callout":{"enabled":true,"max":10},"image":{"enabled":true,"max":30},"gallery":{"enabled":true,"max":5},"slider":{"enabled":false},"divider":{"enabled":true},"spacer":{"enabled":true}}',
  '{"comments":true,"featured":true}',
  4, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),

('faq', 'FAQ', 'faq', 'fas fa-question-circle', 'Frequently Asked Questions - displayed as accordion',
  '[{"type":"paragraph","data":{"text":""}}]',
  '{"heading":{"enabled":false},"paragraph":{"enabled":true,"max":1},"quote":{"enabled":false},"list":{"enabled":true,"max":1},"callout":{"enabled":false},"image":{"enabled":false},"gallery":{"enabled":false},"slider":{"enabled":false},"divider":{"enabled":false},"spacer":{"enabled":false}}',
  '{"comments":false,"featured":false,"layout":"accordion"}',
  5, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- ============================================================
-- Initial Content Categories (Sample)
-- ============================================================

INSERT INTO `content_category` (`content_type_id`, `name`, `slug`, `description`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 'General', 'general', 'General blog posts', 1, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(1, 'Tutorials', 'tutorials', 'How-to guides and tutorials', 2, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(1, 'News', 'news', 'Company news and updates', 3, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(3, 'Announcements', 'announcements', 'Official announcements', 1, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(3, 'Press Releases', 'press-releases', 'Press releases and media', 2, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(5, 'General', 'general', 'General questions', 1, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(5, 'Account', 'account', 'Account related questions', 2, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(5, 'Billing', 'billing', 'Billing and payment questions', 3, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- ============================================================
-- Initial Content Tags (Sample)
-- ============================================================

INSERT INTO `content_tag` (`name`, `slug`, `usage_count`, `created_at`) VALUES
('PHP', 'php', 2, UNIX_TIMESTAMP()),
('Yii2', 'yii2', 2, UNIX_TIMESTAMP()),
('Tutorial', 'tutorial', 1, UNIX_TIMESTAMP()),
('Web Development', 'web-development', 2, UNIX_TIMESTAMP()),
('Tips & Tricks', 'tips-tricks', 1, UNIX_TIMESTAMP()),
('Announcement', 'announcement', 2, UNIX_TIMESTAMP()),
('Release', 'release', 1, UNIX_TIMESTAMP());

-- ============================================================
-- Sample Blog Posts
-- ============================================================

INSERT INTO `content` (`content_type_id`, `category_id`, `author_id`, `title`, `slug`, `excerpt`, `blocks`, `meta_title`, `meta_description`, `status`, `is_featured`, `allow_comments`, `view_count`, `reading_time`, `published_at`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
-- Blog Post 1: Featured getting started guide
(1, 2, 1, 'Getting Started with Yii2 Framework', 'getting-started-yii2-framework',
 'A comprehensive guide to help you start your journey with Yii2, one of the most powerful PHP frameworks available.',
 '{"blocks":[{"id":"block_1","type":"heading","data":{"text":"Welcome to Yii2","level":2},"order":0},{"id":"block_2","type":"paragraph","data":{"text":"Yii2 is a high-performance, component-based PHP framework for developing modern web applications. It provides a solid foundation for your projects with features like MVC architecture, database abstraction, authentication, and much more."},"order":1},{"id":"block_3","type":"heading","data":{"text":"Why Choose Yii2?","level":3},"order":2},{"id":"block_4","type":"list","data":{"items":["Extremely fast and efficient performance","Highly extensible architecture","Built-in security features","Excellent documentation and community support","Powerful code generation tools (Gii)"],"ordered":false},"order":3},{"id":"block_5","type":"callout","data":{"title":"Pro Tip","text":"Use Gii to generate your CRUD operations automatically. It will save you hours of development time!","type":"info"},"order":4},{"id":"block_6","type":"paragraph","data":{"text":"In the following tutorials, we will explore each feature in detail and show you how to build production-ready applications."},"order":5}]}',
 'Getting Started with Yii2 Framework - Complete Guide',
 'Learn how to get started with Yii2 framework. A comprehensive beginner guide covering installation, configuration, and best practices.',
 'published', 1, 1, 156, 3, UNIX_TIMESTAMP() - 86400*7, UNIX_TIMESTAMP() - 86400*7, UNIX_TIMESTAMP() - 86400*7, 1, 1),

-- Blog Post 2: Tutorial on forms
(1, 2, 1, 'Building Forms in Yii2: A Complete Guide', 'building-forms-yii2-complete-guide',
 'Learn how to create, validate, and process forms in Yii2 with ActiveForm, model validation, and AJAX submission.',
 '{"blocks":[{"id":"block_1","type":"heading","data":{"text":"Form Handling in Yii2","level":2},"order":0},{"id":"block_2","type":"paragraph","data":{"text":"Forms are essential in any web application. Yii2 provides powerful form handling capabilities through ActiveForm widget and model-based validation."},"order":1},{"id":"block_3","type":"heading","data":{"text":"Creating a Basic Form","level":3},"order":2},{"id":"block_4","type":"paragraph","data":{"text":"To create a form in Yii2, you need two things: a model class with validation rules, and a view file with the ActiveForm widget."},"order":3},{"id":"block_5","type":"quote","data":{"text":"Always validate user input on the server side, even if you have client-side validation.","citation":"Security Best Practice"},"order":4},{"id":"block_6","type":"heading","data":{"text":"Validation Rules","level":3},"order":5},{"id":"block_7","type":"list","data":{"items":["required - Field must not be empty","email - Must be valid email format","string - Text with optional length limits","integer - Must be a whole number","unique - Value must be unique in database"],"ordered":false},"order":6}]}',
 'Building Forms in Yii2 - Complete Guide',
 'Master form handling in Yii2. Learn ActiveForm, validation rules, AJAX submission, and security best practices.',
 'published', 0, 1, 89, 4, UNIX_TIMESTAMP() - 86400*5, UNIX_TIMESTAMP() - 86400*5, UNIX_TIMESTAMP() - 86400*5, 1, 1),

-- Blog Post 3: Tips and tricks
(1, 1, 2, '10 Productivity Tips for Yii2 Developers', '10-productivity-tips-yii2-developers',
 'Boost your Yii2 development speed with these proven tips and tricks from experienced developers.',
 '{"blocks":[{"id":"block_1","type":"heading","data":{"text":"Work Smarter, Not Harder","level":2},"order":0},{"id":"block_2","type":"paragraph","data":{"text":"After years of working with Yii2, we have collected the best productivity tips that will help you deliver projects faster."},"order":1},{"id":"block_3","type":"heading","data":{"text":"1. Use Gii for Code Generation","level":3},"order":2},{"id":"block_4","type":"paragraph","data":{"text":"Gii is your best friend. Use it to generate models, controllers, and CRUD interfaces. Customize the templates to match your coding standards."},"order":3},{"id":"block_5","type":"heading","data":{"text":"2. Master the Debug Toolbar","level":3},"order":4},{"id":"block_6","type":"paragraph","data":{"text":"The debug toolbar shows you database queries, logs, and performance metrics. Use it to identify bottlenecks and optimize your code."},"order":5},{"id":"block_7","type":"callout","data":{"title":"Remember","text":"Always disable debug mode in production! Set YII_DEBUG to false and YII_ENV to prod.","type":"warning"},"order":6}]}',
 '10 Productivity Tips for Yii2 Developers',
 'Discover 10 proven productivity tips for Yii2 developers. Work smarter and deliver projects faster.',
 'published', 1, 1, 234, 5, UNIX_TIMESTAMP() - 86400*3, UNIX_TIMESTAMP() - 86400*3, UNIX_TIMESTAMP() - 86400*3, 2, 2),

-- Blog Post 4: Draft post (not published)
(1, 1, 1, 'Advanced RBAC Techniques', 'advanced-rbac-techniques',
 'Deep dive into Yii2 Role-Based Access Control with custom rules, hierarchies, and dynamic permissions.',
 '{"blocks":[{"id":"block_1","type":"heading","data":{"text":"Understanding RBAC","level":2},"order":0},{"id":"block_2","type":"paragraph","data":{"text":"This is a draft article about advanced RBAC techniques..."},"order":1}]}',
 NULL, NULL,
 'draft', 0, 1, 0, 1, NULL, UNIX_TIMESTAMP() - 86400*1, UNIX_TIMESTAMP() - 86400*1, 1, 1);

-- ============================================================
-- Sample News Articles
-- ============================================================

INSERT INTO `content` (`content_type_id`, `category_id`, `author_id`, `title`, `slug`, `excerpt`, `blocks`, `meta_title`, `meta_description`, `status`, `is_featured`, `allow_comments`, `view_count`, `reading_time`, `published_at`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
-- News 1: Platform launch
(3, 4, 1, 'Introducing Our New Content Management System', 'introducing-new-cms',
 'We are excited to announce the launch of our new CMS built on Yii2 framework with modern features and intuitive design.',
 '{"blocks":[{"id":"block_1","type":"paragraph","data":{"text":"Today marks an important milestone for our team. After months of development, we are thrilled to introduce our new Content Management System."},"order":0},{"id":"block_2","type":"heading","data":{"text":"Key Features","level":3},"order":1},{"id":"block_3","type":"list","data":{"items":["Block-based content editor","Multi-language support","Role-based access control","SEO optimization tools","Modern responsive design"],"ordered":false},"order":2},{"id":"block_4","type":"paragraph","data":{"text":"We built this CMS to make content management simple and enjoyable. Whether you are a blogger, business owner, or developer, our platform has everything you need."},"order":3}]}',
 'Introducing Our New CMS - Launch Announcement',
 'Announcing the launch of our new Content Management System built on Yii2 with block editor, multi-language support, and more.',
 'published', 1, 1, 312, 2, UNIX_TIMESTAMP() - 86400*2, UNIX_TIMESTAMP() - 86400*2, UNIX_TIMESTAMP() - 86400*2, 1, 1),

-- News 2: Update announcement
(3, 4, 1, 'Version 2.0 Released: What is New', 'version-2-released',
 'Version 2.0 brings exciting new features including improved performance, new block types, and enhanced security.',
 '{"blocks":[{"id":"block_1","type":"paragraph","data":{"text":"We are happy to announce the release of version 2.0 of our platform. This update brings significant improvements across the board."},"order":0},{"id":"block_2","type":"heading","data":{"text":"Performance Improvements","level":3},"order":1},{"id":"block_3","type":"paragraph","data":{"text":"Page load times have been reduced by 40% thanks to optimized database queries and improved caching strategies."},"order":2},{"id":"block_4","type":"heading","data":{"text":"New Block Types","level":3},"order":3},{"id":"block_5","type":"list","data":{"items":["Callout blocks for important messages","Image galleries with lightbox","Code blocks with syntax highlighting"],"ordered":false},"order":4}]}',
 'Version 2.0 Released - New Features',
 'Version 2.0 is here with 40% faster performance, new block types, and enhanced security features.',
 'published', 0, 1, 178, 2, UNIX_TIMESTAMP() - 86400*1, UNIX_TIMESTAMP() - 86400*1, UNIX_TIMESTAMP() - 86400*1, 1, 1);

-- ============================================================
-- Sample FAQ Items
-- ============================================================

INSERT INTO `content` (`content_type_id`, `category_id`, `author_id`, `title`, `slug`, `excerpt`, `blocks`, `meta_title`, `meta_description`, `status`, `is_featured`, `allow_comments`, `view_count`, `reading_time`, `published_at`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
-- FAQ 1: General - What is this platform?
(5, 6, 1, 'What is this platform and who is it for?', 'what-is-this-platform',
 'Our platform is a modern content management system built on Yii2 framework, designed for businesses, bloggers, and developers who need a flexible and powerful solution for managing their online presence.',
 '{"blocks":[{"id":"block_1","type":"paragraph","data":{"text":"Our platform is a modern content management system built on Yii2 framework, designed for businesses, bloggers, and developers who need a flexible and powerful solution for managing their online presence."},"order":0}]}',
 NULL, NULL,
 'published', 0, 0, 45, 1, UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*10, 1, 1),

-- FAQ 2: General - How do I get started?
(5, 6, 1, 'How do I get started with the platform?', 'how-to-get-started',
 'Getting started is easy! Simply create an account, verify your email, and you can immediately start creating content. Our intuitive block editor makes it simple to create beautiful pages without any coding knowledge.',
 '{"blocks":[{"id":"block_1","type":"paragraph","data":{"text":"Getting started is easy! Simply create an account, verify your email, and you can immediately start creating content. Our intuitive block editor makes it simple to create beautiful pages without any coding knowledge."},"order":0}]}',
 NULL, NULL,
 'published', 0, 0, 78, 1, UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*10, 1, 1),

-- FAQ 3: General - Is there a free trial?
(5, 6, 1, 'Is there a free trial available?', 'free-trial-available',
 'Yes! We offer a 14-day free trial with full access to all features. No credit card required. You can upgrade to a paid plan anytime during or after the trial period.',
 '{"blocks":[{"id":"block_1","type":"paragraph","data":{"text":"Yes! We offer a 14-day free trial with full access to all features. No credit card required. You can upgrade to a paid plan anytime during or after the trial period."},"order":0}]}',
 NULL, NULL,
 'published', 0, 0, 123, 1, UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*10, UNIX_TIMESTAMP() - 86400*10, 1, 1),

-- FAQ 4: Account - How do I reset my password?
(5, 7, 1, 'How do I reset my password?', 'reset-password',
 'Click on the Forgot Password link on the login page and enter your email address. You will receive a password reset link within a few minutes. If you do not see the email, please check your spam folder.',
 '{"blocks":[{"id":"block_1","type":"paragraph","data":{"text":"Click on the Forgot Password link on the login page and enter your email address. You will receive a password reset link within a few minutes. If you do not see the email, please check your spam folder."},"order":0}]}',
 NULL, NULL,
 'published', 0, 0, 89, 1, UNIX_TIMESTAMP() - 86400*9, UNIX_TIMESTAMP() - 86400*9, UNIX_TIMESTAMP() - 86400*9, 1, 1),

-- FAQ 5: Account - Can I change my username?
(5, 7, 1, 'Can I change my username after registration?', 'change-username',
 'Yes, you can change your username in your account settings. Go to Profile Settings and update your username. Note that usernames must be unique and can only be changed once every 30 days.',
 '{"blocks":[{"id":"block_1","type":"paragraph","data":{"text":"Yes, you can change your username in your account settings. Go to Profile Settings and update your username. Note that usernames must be unique and can only be changed once every 30 days."},"order":0}]}',
 NULL, NULL,
 'published', 0, 0, 34, 1, UNIX_TIMESTAMP() - 86400*9, UNIX_TIMESTAMP() - 86400*9, UNIX_TIMESTAMP() - 86400*9, 1, 1),

-- FAQ 6: Billing - What payment methods do you accept?
(5, 8, 1, 'What payment methods do you accept?', 'payment-methods',
 'We accept all major credit cards (Visa, MasterCard, American Express), PayPal, and bank transfers for annual plans. All payments are processed securely through our payment providers.',
 '{"blocks":[{"id":"block_1","type":"paragraph","data":{"text":"We accept all major credit cards (Visa, MasterCard, American Express), PayPal, and bank transfers for annual plans. All payments are processed securely through our payment providers."},"order":0}]}',
 NULL, NULL,
 'published', 0, 0, 67, 1, UNIX_TIMESTAMP() - 86400*8, UNIX_TIMESTAMP() - 86400*8, UNIX_TIMESTAMP() - 86400*8, 1, 1),

-- FAQ 7: Billing - Can I cancel anytime?
(5, 8, 1, 'Can I cancel my subscription anytime?', 'cancel-subscription',
 'Yes, you can cancel your subscription at any time from your account settings. Your access will continue until the end of your current billing period. We do not offer refunds for partial months.',
 '{"blocks":[{"id":"block_1","type":"paragraph","data":{"text":"Yes, you can cancel your subscription at any time from your account settings. Your access will continue until the end of your current billing period. We do not offer refunds for partial months."},"order":0}]}',
 NULL, NULL,
 'published', 0, 0, 56, 1, UNIX_TIMESTAMP() - 86400*8, UNIX_TIMESTAMP() - 86400*8, UNIX_TIMESTAMP() - 86400*8, 1, 1);

-- ============================================================
-- Content-Tag Relations
-- ============================================================

INSERT INTO `content_tag_relation` (`content_id`, `tag_id`) VALUES
-- Blog 1 (Getting Started): PHP, Yii2, Tutorial, Web Development
(1, 1), (1, 2), (1, 3), (1, 4),
-- Blog 2 (Building Forms): PHP, Yii2, Web Development
(2, 1), (2, 2), (2, 4),
-- Blog 3 (Productivity Tips): Yii2, Tips & Tricks
(3, 2), (3, 5),
-- News 1 (Introducing CMS): Announcement
(5, 6),
-- News 2 (Version 2.0): Announcement, Release
(6, 6), (6, 7);

-- ============================================================
-- Content RBAC Permissions
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
-- Content Permissions (type=2)
('createContent', 2, 'Create new content items', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('updateContent', 2, 'Edit any content items', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('updateOwnContent', 2, 'Edit own content items only', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('publishContent', 2, 'Publish/unpublish content', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('deleteContent', 2, 'Delete content items', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageContentTypes', 2, 'Create/edit content types (templates)', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageContentCategories', 2, 'Manage content categories', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageContentComments', 2, 'Moderate comments', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- Assign content permissions to roles
INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
-- Superadmin gets all content permissions
('superadmin', 'createContent'),
('superadmin', 'updateContent'),
('superadmin', 'publishContent'),
('superadmin', 'deleteContent'),
('superadmin', 'manageContentTypes'),
('superadmin', 'manageContentCategories'),
('superadmin', 'manageContentComments'),

-- Admin gets most content permissions (not manageContentTypes)
('admin', 'createContent'),
('admin', 'updateContent'),
('admin', 'publishContent'),
('admin', 'deleteContent'),
('admin', 'manageContentCategories'),
('admin', 'manageContentComments'),

-- Moderator can create, edit own, and moderate comments
('moderator', 'createContent'),
('moderator', 'updateOwnContent'),
('moderator', 'manageContentComments');

-- ============================================================
-- Content Event Table (Event Metadata - extends Content)
-- ============================================================

DROP TABLE IF EXISTS `content_event`;

CREATE TABLE `content_event` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `content_id` INT(11) NOT NULL COMMENT 'Link to content table',
  `start_datetime` DATETIME NOT NULL COMMENT 'Event start date and time',
  `end_datetime` DATETIME DEFAULT NULL COMMENT 'Event end date and time (optional)',
  `timezone` VARCHAR(50) DEFAULT 'Europe/Ljubljana' COMMENT 'Event timezone',
  `location_name` VARCHAR(255) DEFAULT NULL COMMENT 'Venue name',
  `location_address` VARCHAR(500) DEFAULT NULL COMMENT 'Full address',
  `location_city` VARCHAR(100) DEFAULT NULL COMMENT 'City',
  `location_country` VARCHAR(100) DEFAULT NULL COMMENT 'Country',
  `location_lat` DECIMAL(10,8) DEFAULT NULL COMMENT 'Latitude for map',
  `location_lng` DECIMAL(11,8) DEFAULT NULL COMMENT 'Longitude for map',
  `is_online` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Is virtual/online event',
  `online_url` VARCHAR(500) DEFAULT NULL COMMENT 'Virtual event URL (Zoom, Meet, etc.)',
  `online_platform` VARCHAR(50) DEFAULT NULL COMMENT 'Platform name (zoom, meet, teams, custom)',
  `visibility` ENUM('public','unlisted','private') NOT NULL DEFAULT 'public' COMMENT 'Event visibility',
  `password` VARCHAR(255) DEFAULT NULL COMMENT 'Password for private events',
  `registration_type` ENUM('open','approval','invite_only','disabled') NOT NULL DEFAULT 'open' COMMENT 'Registration mode',
  `registration_deadline` DATETIME DEFAULT NULL COMMENT 'Registration cutoff date',
  `capacity` INT(11) DEFAULT NULL COMMENT 'Maximum total attendees (NULL = unlimited)',
  `waitlist_enabled` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Enable waitlist when sold out',
  `post_register_message` TEXT COMMENT 'Message shown after registration',
  `attendee_instructions` TEXT COMMENT 'Instructions revealed after confirmation',
  `instructions_reveal` ENUM('immediately','24h_before','1h_before','on_checkin') NOT NULL DEFAULT 'immediately' COMMENT 'When to reveal attendee instructions',
  `registration_questions` JSON COMMENT 'Custom registration form fields',
  `seat_layout_id` INT(11) DEFAULT NULL COMMENT 'Link to event_seat_layout for seat selection',
  `organizer_name` VARCHAR(255) DEFAULT NULL COMMENT 'Event organizer name',
  `organizer_email` VARCHAR(255) DEFAULT NULL COMMENT 'Organizer contact email',
  `organizer_phone` VARCHAR(50) DEFAULT NULL COMMENT 'Organizer contact phone',
  `event_status` ENUM('scheduled','postponed','cancelled','completed') NOT NULL DEFAULT 'scheduled' COMMENT 'Event status',
  `cancellation_reason` TEXT COMMENT 'Reason if cancelled/postponed',
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_content_id` (`content_id`),
  KEY `idx_start_datetime` (`start_datetime`),
  KEY `idx_end_datetime` (`end_datetime`),
  KEY `idx_visibility` (`visibility`),
  KEY `idx_event_status` (`event_status`),
  KEY `idx_is_online` (`is_online`),
  KEY `idx_location_city` (`location_city`),
  CONSTRAINT `fk_event_content` FOREIGN KEY (`content_id`)
    REFERENCES `content` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Event metadata extending content items';

-- ============================================================
-- Content Event Ticket Table (Ticket Types with Pricing)
-- ============================================================

DROP TABLE IF EXISTS `content_event_ticket`;

CREATE TABLE `content_event_ticket` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `event_id` INT(11) NOT NULL COMMENT 'Link to content_event',
  `name` VARCHAR(100) NOT NULL COMMENT 'Ticket name (Early Bird, Regular, VIP)',
  `description` TEXT COMMENT 'Ticket description and what is included',
  `type` ENUM('free','fixed','donation','exchange') NOT NULL DEFAULT 'free' COMMENT 'Pricing type',
  `price` DECIMAL(10,2) DEFAULT NULL COMMENT 'Fixed price amount',
  `currency` VARCHAR(3) DEFAULT 'EUR' COMMENT 'Currency code',
  `min_donation` DECIMAL(10,2) DEFAULT NULL COMMENT 'Minimum donation amount',
  `exchange_description` TEXT COMMENT 'Description for energy exchange/barter',
  `quantity_total` INT(11) DEFAULT NULL COMMENT 'Total available (NULL = unlimited)',
  `quantity_sold` INT(11) NOT NULL DEFAULT 0 COMMENT 'Number sold/registered',
  `per_order_min` INT(11) NOT NULL DEFAULT 1 COMMENT 'Minimum per registration',
  `per_order_max` INT(11) DEFAULT NULL COMMENT 'Maximum per registration (NULL = no limit)',
  `available_from` DATETIME DEFAULT NULL COMMENT 'When ticket becomes available',
  `available_until` DATETIME DEFAULT NULL COMMENT 'When ticket sales end',
  `requires_approval` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Requires organizer approval',
  `visibility` ENUM('visible','hidden','invite_only') NOT NULL DEFAULT 'visible' COMMENT 'Ticket visibility',
  `invite_code` VARCHAR(50) DEFAULT NULL COMMENT 'Code for hidden/invite tickets',
  `seat_category_id` INT(11) DEFAULT NULL COMMENT 'Optional link to seat category for seat-restricted tickets',
  `sort_order` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order',
  `status` SMALLINT(6) NOT NULL DEFAULT 10 COMMENT '0=deleted, 9=inactive, 10=active',
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_event_id` (`event_id`),
  KEY `idx_type` (`type`),
  KEY `idx_status` (`status`),
  KEY `idx_visibility` (`visibility`),
  KEY `idx_available_from` (`available_from`),
  KEY `idx_available_until` (`available_until`),
  KEY `idx_seat_category_id` (`seat_category_id`),
  CONSTRAINT `fk_ticket_event` FOREIGN KEY (`event_id`)
    REFERENCES `content_event` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ticket_seat_category` FOREIGN KEY (`seat_category_id`)
    REFERENCES `event_seat_category` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Event ticket types with flexible pricing';

-- ============================================================
-- Content Event Registration Table
-- ============================================================

DROP TABLE IF EXISTS `content_event_registration`;

CREATE TABLE `content_event_registration` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `event_id` INT(11) NOT NULL COMMENT 'Link to content_event',
  `ticket_id` INT(11) NOT NULL COMMENT 'Link to content_event_ticket',
  `user_id` INT(11) DEFAULT NULL COMMENT 'Registered user (NULL for guests)',
  `guest_name` VARCHAR(100) DEFAULT NULL COMMENT 'Guest full name',
  `guest_email` VARCHAR(255) DEFAULT NULL COMMENT 'Guest email address',
  `guest_phone` VARCHAR(50) DEFAULT NULL COMMENT 'Guest phone (optional)',
  `quantity` INT(11) NOT NULL DEFAULT 1 COMMENT 'Number of tickets',
  `status` ENUM('pending','confirmed','waitlist','cancelled','attended','no_show') NOT NULL DEFAULT 'pending' COMMENT 'Registration status',
  `payment_status` ENUM('na','pending','paid','refunded','failed') NOT NULL DEFAULT 'na' COMMENT 'Payment status',
  `payment_method` VARCHAR(50) DEFAULT NULL COMMENT 'Payment method used',
  `payment_reference` VARCHAR(255) DEFAULT NULL COMMENT 'Payment transaction ID',
  `amount_paid` DECIMAL(10,2) DEFAULT NULL COMMENT 'Amount paid',
  `currency` VARCHAR(3) DEFAULT 'EUR' COMMENT 'Payment currency',
  `custom_answers` JSON COMMENT 'Answers to custom registration questions',
  `seat_id` INT(11) DEFAULT NULL COMMENT 'Link to event_seat for assigned seat',
  `confirmation_token` VARCHAR(64) DEFAULT NULL COMMENT 'Email verification token',
  `confirmation_sent_at` INT(11) DEFAULT NULL COMMENT 'When confirmation email was sent',
  `confirmed_at` INT(11) DEFAULT NULL COMMENT 'When registration was confirmed',
  `check_in_token` VARCHAR(32) DEFAULT NULL COMMENT 'QR code token for check-in',
  `checked_in_at` INT(11) DEFAULT NULL COMMENT 'When attendee checked in',
  `checked_in_by` INT(11) DEFAULT NULL COMMENT 'Staff who checked in attendee',
  `notes` TEXT COMMENT 'Admin notes',
  `ip_address` VARCHAR(45) DEFAULT NULL COMMENT 'Registration IP address',
  `user_agent` VARCHAR(255) DEFAULT NULL COMMENT 'Browser user agent',
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `cancelled_at` INT(11) DEFAULT NULL COMMENT 'When registration was cancelled',
  `cancellation_reason` TEXT COMMENT 'Reason for cancellation',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_confirmation_token` (`confirmation_token`),
  UNIQUE KEY `idx_check_in_token` (`check_in_token`),
  KEY `idx_event_id` (`event_id`),
  KEY `idx_ticket_id` (`ticket_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_guest_email` (`guest_email`),
  KEY `idx_status` (`status`),
  KEY `idx_payment_status` (`payment_status`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_registration_event` FOREIGN KEY (`event_id`)
    REFERENCES `content_event` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_registration_ticket` FOREIGN KEY (`ticket_id`)
    REFERENCES `content_event_ticket` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_registration_user` FOREIGN KEY (`user_id`)
    REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Event registrations for users and guests';

-- ============================================================
-- Event Seat Layout Table (Seat Layout Templates)
-- ============================================================

DROP TABLE IF EXISTS `event_seat_layout`;

CREATE TABLE `event_seat_layout` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL COMMENT 'Layout name (Main Hall, Theater A)',
  `description` TEXT COMMENT 'Layout description',
  `layout_type` ENUM('grid','tables') NOT NULL DEFAULT 'grid' COMMENT 'Layout type: grid (configurable rows/columns) or tables (round tables)',
  `layout_data` JSON COMMENT 'Row/column config and seat positions',
  `default_categories` JSON COMMENT 'Default category definitions',
  `total_seats` INT(11) NOT NULL DEFAULT 0 COMMENT 'Total available seats',
  `rows` INT(11) DEFAULT NULL COMMENT 'Number of rows (for theater)',
  `columns` INT(11) DEFAULT NULL COMMENT 'Seats per row (for theater)',
  `is_template` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Reusable template vs one-off',
  `status` SMALLINT(6) NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=inactive, 10=active',
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `created_by` INT(11) DEFAULT NULL COMMENT 'User who created layout',
  PRIMARY KEY (`id`),
  KEY `idx_layout_type` (`layout_type`),
  KEY `idx_is_template` (`is_template`),
  KEY `idx_status` (`status`),
  KEY `idx_created_by` (`created_by`),
  CONSTRAINT `fk_seat_layout_created_by` FOREIGN KEY (`created_by`)
    REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Event seat layout templates';

-- ============================================================
-- Event Seat Category Table (Visual Categories per Layout)
-- ============================================================

DROP TABLE IF EXISTS `event_seat_category`;

CREATE TABLE `event_seat_category` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `layout_id` INT(11) NOT NULL COMMENT 'Link to event_seat_layout',
  `name` VARCHAR(50) NOT NULL COMMENT 'Category name (VIP, Regular, Economy)',
  `color` VARCHAR(7) NOT NULL DEFAULT '#3498db' COMMENT 'Hex color for display',
  `sort_order` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order',
  `status` SMALLINT(6) NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=inactive, 10=active',
  PRIMARY KEY (`id`),
  KEY `idx_layout_id` (`layout_id`),
  KEY `idx_sort_order` (`sort_order`),
  CONSTRAINT `fk_seat_category_layout` FOREIGN KEY (`layout_id`)
    REFERENCES `event_seat_layout` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Seat categories per layout (visual grouping, pricing via tickets)';

-- ============================================================
-- Event Seat Table (Individual Seats)
-- ============================================================

DROP TABLE IF EXISTS `event_seat`;

CREATE TABLE `event_seat` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `layout_id` INT(11) NOT NULL COMMENT 'Link to event_seat_layout',
  `category_id` INT(11) DEFAULT NULL COMMENT 'Link to event_seat_category',
  `label` VARCHAR(20) NOT NULL COMMENT 'Seat label (A1, T3-S4)',
  `row_name` VARCHAR(10) DEFAULT NULL COMMENT 'Row identifier (A, B, Table1)',
  `seat_number` INT(11) DEFAULT NULL COMMENT 'Seat number within row',
  `x_position` INT(11) NOT NULL DEFAULT 0 COMMENT 'Grid X position',
  `y_position` INT(11) NOT NULL DEFAULT 0 COMMENT 'Grid Y position',
  `is_blocked` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Blocked seat (aisle, pillar)',
  `is_accessible` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Wheelchair accessible',
  `status` SMALLINT(6) NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=inactive, 10=active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_layout_label` (`layout_id`, `label`),
  KEY `idx_layout_id` (`layout_id`),
  KEY `idx_category_id` (`category_id`),
  KEY `idx_row_name` (`row_name`),
  KEY `idx_is_blocked` (`is_blocked`),
  KEY `idx_is_accessible` (`is_accessible`),
  CONSTRAINT `fk_seat_layout` FOREIGN KEY (`layout_id`)
    REFERENCES `event_seat_layout` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_seat_category` FOREIGN KEY (`category_id`)
    REFERENCES `event_seat_category` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Individual seats within a layout';

-- ============================================================
-- Event Content Type (Add to content_type table)
-- ============================================================

INSERT INTO `content_type` (`name`, `label`, `slug`, `icon`, `description`, `default_blocks`, `allowed_blocks`, `settings`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
('event', 'Event', 'event', 'fas fa-calendar-alt', 'Events with registration, tickets, and attendee management',
  '[{"type":"heading","data":{"text":"","level":2}},{"type":"paragraph","data":{"text":""}}]',
  '{"heading":{"enabled":true,"max":10},"paragraph":{"enabled":true,"max":-1},"quote":{"enabled":true,"max":3},"list":{"enabled":true,"max":10},"callout":{"enabled":true,"max":5},"image":{"enabled":true,"max":15},"gallery":{"enabled":true,"max":3},"slider":{"enabled":false},"divider":{"enabled":true},"spacer":{"enabled":true}}',
  '{"comments":true,"featured":true,"registration":true}',
  5, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- ============================================================
-- Event RBAC Permissions
-- ============================================================

-- Event Permissions (type=2)
INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
('manageEvents', 2, 'Full event management access', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('createEvent', 2, 'Create new events', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('updateEvent', 2, 'Edit any event', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('updateOwnEvent', 2, 'Edit own events only', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('deleteEvent', 2, 'Delete events', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('publishEvent', 2, 'Publish/unpublish events', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageEventRegistrations', 2, 'View and manage event registrations', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('checkInAttendees', 2, 'Check in attendees at events', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('exportRegistrations', 2, 'Export registration data', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- Assign event permissions to roles

-- Superadmin gets all event permissions
INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('superadmin', 'manageEvents'),
('superadmin', 'createEvent'),
('superadmin', 'updateEvent'),
('superadmin', 'deleteEvent'),
('superadmin', 'publishEvent'),
('superadmin', 'manageEventRegistrations'),
('superadmin', 'checkInAttendees'),
('superadmin', 'exportRegistrations');

-- Admin gets most event permissions
INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('admin', 'createEvent'),
('admin', 'updateEvent'),
('admin', 'deleteEvent'),
('admin', 'publishEvent'),
('admin', 'manageEventRegistrations'),
('admin', 'checkInAttendees'),
('admin', 'exportRegistrations');

-- Moderator can create and manage own events
INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('moderator', 'createEvent'),
('moderator', 'updateOwnEvent'),
('moderator', 'manageEventRegistrations'),
('moderator', 'checkInAttendees');

-- ============================================================
-- Sample Event Data
-- ============================================================

-- First, insert a sample event content item
INSERT INTO `content` (`content_type_id`, `category_id`, `author_id`, `title`, `slug`, `excerpt`, `blocks`, `meta_title`, `meta_description`, `status`, `is_featured`, `allow_comments`, `view_count`, `reading_time`, `published_at`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
((SELECT id FROM content_type WHERE name = 'event'), NULL, 1,
 'Yii2 Framework Workshop', 'yii2-framework-workshop',
 'Join us for an intensive hands-on workshop covering Yii2 framework fundamentals and best practices.',
 '{"blocks":[{"id":"block_1","type":"heading","data":{"text":"Learn Yii2 from Experts","level":2},"order":0},{"id":"block_2","type":"paragraph","data":{"text":"This full-day workshop will take you from beginner to intermediate level in Yii2 framework. We will cover MVC architecture, ActiveRecord, forms, authentication, and deployment."},"order":1},{"id":"block_3","type":"heading","data":{"text":"What You Will Learn","level":3},"order":2},{"id":"block_4","type":"list","data":{"items":["Setting up a Yii2 project from scratch","Database modeling with ActiveRecord","Building forms with validation","User authentication and RBAC","RESTful API development","Deployment best practices"],"ordered":false},"order":3},{"id":"block_5","type":"callout","data":{"title":"What to Bring","text":"Please bring your laptop with PHP 7.4+ and Composer installed. We will provide coffee and lunch!","type":"info"},"order":4}]}',
 'Yii2 Framework Workshop - Hands-on Training',
 'Join our intensive Yii2 workshop. Learn MVC, ActiveRecord, authentication, and more from experienced developers.',
 'published', 1, 1, 45, 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1, 1);

-- Insert event metadata
INSERT INTO `content_event` (`content_id`, `start_datetime`, `end_datetime`, `timezone`, `location_name`, `location_address`, `location_city`, `location_country`, `is_online`, `visibility`, `registration_type`, `capacity`, `waitlist_enabled`, `post_register_message`, `attendee_instructions`, `instructions_reveal`, `organizer_name`, `organizer_email`, `event_status`, `created_at`, `updated_at`) VALUES
((SELECT id FROM content WHERE slug = 'yii2-framework-workshop'),
 DATE_ADD(NOW(), INTERVAL 30 DAY),
 DATE_ADD(DATE_ADD(NOW(), INTERVAL 30 DAY), INTERVAL 8 HOUR),
 'Europe/Ljubljana',
 'Tech Hub Ljubljana',
 'Slovenska cesta 54',
 'Ljubljana',
 'Slovenia',
 0,
 'public',
 'open',
 30,
 1,
 'Thank you for registering! You will receive a confirmation email shortly with all the details.',
 'The workshop starts at 9:00 AM sharp. Please arrive 15 minutes early for registration. Parking is available in the underground garage. Wi-Fi password: TechHub2025',
 '24h_before',
 'Yii2 Training Team',
 'training@eventure.si',
 'scheduled',
 UNIX_TIMESTAMP(),
 UNIX_TIMESTAMP());

-- Insert ticket types for the sample event
INSERT INTO `content_event_ticket` (`event_id`, `name`, `description`, `type`, `price`, `currency`, `quantity_total`, `per_order_max`, `available_until`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
((SELECT id FROM content_event WHERE content_id = (SELECT id FROM content WHERE slug = 'yii2-framework-workshop')),
 'Early Bird',
 'Limited early bird tickets at a special price. Includes lunch and workshop materials.',
 'fixed',
 49.00,
 'EUR',
 10,
 2,
 DATE_ADD(NOW(), INTERVAL 14 DAY),
 1,
 10,
 UNIX_TIMESTAMP(),
 UNIX_TIMESTAMP()),

((SELECT id FROM content_event WHERE content_id = (SELECT id FROM content WHERE slug = 'yii2-framework-workshop')),
 'Regular',
 'Standard admission. Includes lunch and workshop materials.',
 'fixed',
 79.00,
 'EUR',
 20,
 4,
 DATE_ADD(NOW(), INTERVAL 29 DAY),
 2,
 10,
 UNIX_TIMESTAMP(),
 UNIX_TIMESTAMP()),

((SELECT id FROM content_event WHERE content_id = (SELECT id FROM content WHERE slug = 'yii2-framework-workshop')),
 'Student',
 'Discounted ticket for students with valid ID. Includes lunch and workshop materials.',
 'fixed',
 29.00,
 'EUR',
 5,
 1,
 DATE_ADD(NOW(), INTERVAL 29 DAY),
 3,
 10,
 UNIX_TIMESTAMP(),
 UNIX_TIMESTAMP());

-- Second sample event: Online webinar (free)
INSERT INTO `content` (`content_type_id`, `category_id`, `author_id`, `title`, `slug`, `excerpt`, `blocks`, `meta_title`, `meta_description`, `status`, `is_featured`, `allow_comments`, `view_count`, `reading_time`, `published_at`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
((SELECT id FROM content_type WHERE name = 'event'), NULL, 1,
 'Introduction to PHP 8 Features', 'introduction-php8-features',
 'Free online webinar covering the exciting new features in PHP 8 including JIT compilation, union types, and more.',
 '{"blocks":[{"id":"block_1","type":"heading","data":{"text":"Discover PHP 8","level":2},"order":0},{"id":"block_2","type":"paragraph","data":{"text":"PHP 8 brings major improvements to the language. In this free webinar, we will explore the new features that will make your code cleaner, faster, and more maintainable."},"order":1},{"id":"block_3","type":"list","data":{"items":["JIT (Just-In-Time) compilation","Union types and named arguments","Attributes (annotations)","Match expressions","Nullsafe operator","Constructor property promotion"],"ordered":false},"order":2}]}',
 'Introduction to PHP 8 Features - Free Webinar',
 'Join our free webinar on PHP 8 features. Learn about JIT, union types, attributes, and more.',
 'published', 0, 1, 23, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1, 1);

INSERT INTO `content_event` (`content_id`, `start_datetime`, `end_datetime`, `timezone`, `is_online`, `online_url`, `online_platform`, `visibility`, `registration_type`, `capacity`, `post_register_message`, `attendee_instructions`, `instructions_reveal`, `organizer_name`, `organizer_email`, `event_status`, `created_at`, `updated_at`) VALUES
((SELECT id FROM content WHERE slug = 'introduction-php8-features'),
 DATE_ADD(NOW(), INTERVAL 14 DAY),
 DATE_ADD(DATE_ADD(NOW(), INTERVAL 14 DAY), INTERVAL 2 HOUR),
 'Europe/Ljubljana',
 1,
 NULL,
 'zoom',
 'public',
 'open',
 100,
 'You are registered! Check your email for the Zoom link.',
 'Zoom Meeting Link: https://zoom.us/j/123456789\nPassword: php8rocks\n\nPlease join 5 minutes before the start.',
 'immediately',
 'PHP Community',
 'events@eventure.si',
 'scheduled',
 UNIX_TIMESTAMP(),
 UNIX_TIMESTAMP());

INSERT INTO `content_event_ticket` (`event_id`, `name`, `description`, `type`, `quantity_total`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
((SELECT id FROM content_event WHERE content_id = (SELECT id FROM content WHERE slug = 'introduction-php8-features')),
 'Free Admission',
 'Free access to the live webinar. Recording will be available to registered participants.',
 'free',
 100,
 1,
 10,
 UNIX_TIMESTAMP(),
 UNIX_TIMESTAMP());

-- ============================================================
-- ChatBot Table (AI Chatbot Configurations)
-- ============================================================

DROP TABLE IF EXISTS `chatbot_analytics`;
DROP TABLE IF EXISTS `chatbot`;

CREATE TABLE `chatbot` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL COMMENT 'Internal bot name for admin',
  `title` VARCHAR(255) NOT NULL COMMENT 'Display title shown to users',
  `description` TEXT COMMENT 'Bot description for admin reference',
  `system_prompt` TEXT NOT NULL COMMENT 'System instructions for AI provider',
  `welcome_message` TEXT COMMENT 'Initial greeting message shown to users',
  `display_type` ENUM('floating','embedded','fullpage') NOT NULL DEFAULT 'floating' COMMENT 'UI display mode',
  `provider` ENUM('openai','anthropic') NOT NULL DEFAULT 'openai' COMMENT 'AI provider to use',
  `model` VARCHAR(100) DEFAULT NULL COMMENT 'Specific model (NULL = use default from params)',
  `temperature` DECIMAL(2,1) NOT NULL DEFAULT 0.7 COMMENT 'Response creativity (0.0-2.0)',
  `max_tokens_response` INT(11) NOT NULL DEFAULT 500 COMMENT 'Max tokens per response',
  `max_tokens_conversation` INT(11) NOT NULL DEFAULT 4000 COMMENT 'Max tokens per conversation context',
  `rate_limit_hour` INT(11) NOT NULL DEFAULT 30 COMMENT 'Max messages per hour per user/session',
  `rate_limit_day` INT(11) NOT NULL DEFAULT 100 COMMENT 'Max messages per day per user/session',
  `content_awareness` JSON COMMENT 'Content types to include in context ({"blog":true,"events":true})',
  `url_patterns` JSON COMMENT 'URL patterns for auto-assignment (["/events/*","/blog/*"])',
  `allowed_roles` JSON COMMENT 'RBAC roles allowed (NULL = public access)',
  `position` JSON COMMENT 'Position config for floating widget ({"position":"bottom-right"})',
  `appearance` JSON COMMENT 'Custom appearance settings (colors, sizes)',
  `sort_order` INT(11) NOT NULL DEFAULT 0 COMMENT 'Priority order for URL matching',
  `status` SMALLINT(6) NOT NULL DEFAULT 10 COMMENT '0=deleted, 9=inactive, 10=active',
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `created_by` INT(11) DEFAULT NULL,
  `updated_by` INT(11) DEFAULT NULL,
  `deleted_at` INT(11) DEFAULT NULL COMMENT 'Soft delete timestamp',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_display_type` (`display_type`),
  KEY `idx_provider` (`provider`),
  KEY `idx_sort_order` (`sort_order`),
  KEY `idx_deleted` (`deleted_at`),
  KEY `idx_created_by` (`created_by`),
  CONSTRAINT `fk_chatbot_created_by` FOREIGN KEY (`created_by`)
    REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_chatbot_updated_by` FOREIGN KEY (`updated_by`)
    REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='AI chatbot configurations per page/section';

-- ============================================================
-- ChatBot Analytics Table (Daily Usage Statistics)
-- ============================================================

CREATE TABLE `chatbot_analytics` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `chatbot_id` INT(11) NOT NULL COMMENT 'Link to chatbot',
  `date` DATE NOT NULL COMMENT 'Statistics date',
  `session_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Number of unique sessions',
  `message_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Total messages (user + bot)',
  `user_message_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'User messages sent',
  `bot_message_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Bot responses sent',
  `token_input_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Input tokens used',
  `token_output_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Output tokens used',
  `estimated_cost` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT 'Estimated cost in USD',
  `avg_response_time_ms` INT(11) DEFAULT NULL COMMENT 'Average response time in milliseconds',
  `error_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Number of API errors',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_chatbot_date` (`chatbot_id`, `date`),
  KEY `idx_date` (`date`),
  KEY `idx_chatbot_id` (`chatbot_id`),
  CONSTRAINT `fk_analytics_chatbot` FOREIGN KEY (`chatbot_id`)
    REFERENCES `chatbot` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Daily chatbot usage statistics';

-- ============================================================
-- ChatBot RBAC Permissions
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
('manageChatBots', 2, 'Create, edit, and delete chatbots', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('viewChatBotAnalytics', 2, 'View chatbot usage statistics', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- Assign chatbot permissions to superadmin
INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('superadmin', 'manageChatBots'),
('superadmin', 'viewChatBotAnalytics');

-- Assign chatbot permissions to admin
INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('admin', 'manageChatBots'),
('admin', 'viewChatBotAnalytics');

-- ============================================================
-- RBAC Permissions - Organizations
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
('manageOrganizations', 2, 'Full organization management', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('createOrganization', 2, 'Create new organizations', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('updateOrganization', 2, 'Edit any organization', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('deleteOrganization', 2, 'Delete organizations', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageOrganizationMembers', 2, 'Manage organization members', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('viewOrganizationBilling', 2, 'View organization billing', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageOrganizationBilling', 2, 'Manage organization billing', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('superadmin', 'manageOrganizations'),
('superadmin', 'createOrganization'),
('superadmin', 'updateOrganization'),
('superadmin', 'deleteOrganization'),
('superadmin', 'manageOrganizationMembers'),
('superadmin', 'viewOrganizationBilling'),
('superadmin', 'manageOrganizationBilling'),
('admin', 'createOrganization'),
('admin', 'updateOrganization'),
('admin', 'manageOrganizationMembers'),
('admin', 'viewOrganizationBilling');

-- ============================================================
-- RBAC Permissions - Payments
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
('managePayments', 2, 'Full payment management', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('viewPayments', 2, 'View payment transactions', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('processRefunds', 2, 'Process refunds', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('managePaymentProviders', 2, 'Configure payment providers', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('superadmin', 'managePayments'),
('superadmin', 'viewPayments'),
('superadmin', 'processRefunds'),
('superadmin', 'managePaymentProviders'),
('admin', 'viewPayments'),
('admin', 'processRefunds');

-- ============================================================
-- RBAC Permissions - Shop
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
('manageShop', 2, 'Full shop management', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageProducts', 2, 'Manage all products', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('createProduct', 2, 'Create new products', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('updateProduct', 2, 'Edit any product', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('deleteProduct', 2, 'Delete products', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageProductCategories', 2, 'Manage product categories', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageOrders', 2, 'Full order management', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('viewOrders', 2, 'View orders', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('updateOrderStatus', 2, 'Update order status', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageInventory', 2, 'Manage product inventory', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageCoupons', 2, 'Manage discount coupons', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('superadmin', 'manageShop'),
('superadmin', 'manageProducts'),
('superadmin', 'createProduct'),
('superadmin', 'updateProduct'),
('superadmin', 'deleteProduct'),
('superadmin', 'manageProductCategories'),
('superadmin', 'manageOrders'),
('superadmin', 'viewOrders'),
('superadmin', 'updateOrderStatus'),
('superadmin', 'manageInventory'),
('superadmin', 'manageCoupons'),
('admin', 'createProduct'),
('admin', 'updateProduct'),
('admin', 'deleteProduct'),
('admin', 'manageProductCategories'),
('admin', 'viewOrders'),
('admin', 'updateOrderStatus'),
('admin', 'manageInventory'),
('admin', 'manageCoupons');

-- ============================================================
-- RBAC Permissions - Invoicing
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
('manageInvoices', 2, 'Full invoice management', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('createInvoice', 2, 'Create invoices', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('sendInvoice', 2, 'Send invoices to customers', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('voidInvoice', 2, 'Void/cancel invoices', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageSubscriptions', 2, 'Manage subscriptions', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('superadmin', 'manageInvoices'),
('superadmin', 'createInvoice'),
('superadmin', 'sendInvoice'),
('superadmin', 'voidInvoice'),
('superadmin', 'manageSubscriptions'),
('admin', 'createInvoice'),
('admin', 'sendInvoice'),
('admin', 'manageSubscriptions');

-- ============================================================
-- RBAC Permissions - Booking
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
('manageBookings', 2, 'Full booking management', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageBookingServices', 2, 'Manage bookable services', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('createBookingService', 2, 'Create booking services', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('updateBookingService', 2, 'Edit booking services', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('deleteBookingService', 2, 'Delete booking services', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('viewBookings', 2, 'View bookings', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('confirmBooking', 2, 'Confirm pending bookings', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('cancelBooking', 2, 'Cancel bookings', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('checkInBooking', 2, 'Check-in attendees', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageAvailability', 2, 'Manage availability schedules', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageBookingExceptions', 2, 'Manage booking exceptions/holidays', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('superadmin', 'manageBookings'),
('superadmin', 'manageBookingServices'),
('superadmin', 'createBookingService'),
('superadmin', 'updateBookingService'),
('superadmin', 'deleteBookingService'),
('superadmin', 'viewBookings'),
('superadmin', 'confirmBooking'),
('superadmin', 'cancelBooking'),
('superadmin', 'checkInBooking'),
('superadmin', 'manageAvailability'),
('superadmin', 'manageBookingExceptions'),
('admin', 'createBookingService'),
('admin', 'updateBookingService'),
('admin', 'viewBookings'),
('admin', 'confirmBooking'),
('admin', 'cancelBooking'),
('admin', 'checkInBooking'),
('admin', 'manageAvailability'),
('admin', 'manageBookingExceptions');

-- ============================================================
-- RBAC Permissions - CRM
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
('manageCrm', 2, 'Full CRM management', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageContacts', 2, 'Create, edit, delete contacts', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('viewContacts', 2, 'View contact list and details', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('exportContacts', 2, 'Export contacts to CSV', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageDeals', 2, 'Manage sales deals', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageCrmTags', 2, 'Manage contact tags', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('superadmin', 'manageCrm'),
('superadmin', 'manageContacts'),
('superadmin', 'viewContacts'),
('superadmin', 'exportContacts'),
('superadmin', 'manageDeals'),
('superadmin', 'manageCrmTags'),
('admin', 'manageContacts'),
('admin', 'viewContacts'),
('admin', 'exportContacts'),
('admin', 'manageDeals'),
('admin', 'manageCrmTags');

-- ============================================================
-- RBAC Permissions - Community
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
('manageCommunities', 2, 'Full community management', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('createCommunity', 2, 'Create new communities', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('moderateCommunity', 2, 'Moderate posts and members', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageCommunityPosts', 2, 'Delete/hide any post', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('superadmin', 'manageCommunities'),
('superadmin', 'createCommunity'),
('superadmin', 'moderateCommunity'),
('superadmin', 'manageCommunityPosts'),
('admin', 'createCommunity'),
('admin', 'moderateCommunity'),
('admin', 'manageCommunityPosts'),
('moderator', 'moderateCommunity');

-- ============================================================
-- RBAC Permissions - Affiliates
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
('manageAffiliates', 2, 'Full affiliate management', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('approveAffiliates', 2, 'Approve affiliate applications', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageCommissions', 2, 'Approve/reject commissions', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('processPayouts', 2, 'Process affiliate payouts', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('superadmin', 'manageAffiliates'),
('superadmin', 'approveAffiliates'),
('superadmin', 'manageCommissions'),
('superadmin', 'processPayouts'),
('admin', 'approveAffiliates'),
('admin', 'manageCommissions');

-- ============================================================
-- Sample ChatBot Data
-- ============================================================

INSERT INTO `chatbot` (`name`, `title`, `description`, `system_prompt`, `welcome_message`, `display_type`, `provider`, `temperature`, `max_tokens_response`, `max_tokens_conversation`, `rate_limit_hour`, `rate_limit_day`, `content_awareness`, `url_patterns`, `allowed_roles`, `position`, `sort_order`, `status`, `created_at`, `updated_at`, `created_by`) VALUES
('general-assistant', 'Help Assistant', 'General website assistant for all pages',
 'You are a helpful website assistant. Be friendly, concise, and helpful. Answer questions about the website, its features, and guide users to relevant pages. If you do not know something, say so honestly.',
 'Hello! I am your website assistant. How can I help you today?',
 'floating', 'openai', 0.7, 500, 4000, 30, 100,
 '{"blog":true,"events":true}',
 NULL,
 NULL,
 '{"position":"bottom-right"}',
 100, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1),

('events-assistant', 'Events Assistant', 'Specialized assistant for event pages',
 'You are an events assistant. Help users find and register for events, answer questions about event details, tickets, and logistics. Be enthusiastic about upcoming events. You have access to event information from the website.',
 'Hi there! Looking for an event? I can help you find the perfect one or answer questions about our upcoming events.',
 'floating', 'openai', 0.7, 500, 4000, 30, 100,
 '{"events":true}',
 '["/event/*","/events/*"]',
 NULL,
 '{"position":"bottom-right"}',
 10, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1);

-- ============================================================
-- Testimonials Table
-- ============================================================
-- Stores customer testimonials/reviews for display on the website.
-- Can be managed via admin panel at /admin/testimonials

CREATE TABLE IF NOT EXISTS `testimonial` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `author_name` VARCHAR(100) NOT NULL COMMENT 'Name of the person giving testimonial',
    `author_title` VARCHAR(100) DEFAULT NULL COMMENT 'Job title or role (e.g., CEO, Customer)',
    `author_company` VARCHAR(100) DEFAULT NULL COMMENT 'Company or organization name',
    `author_image` VARCHAR(255) DEFAULT NULL COMMENT 'Path to author photo',
    `content` TEXT NOT NULL COMMENT 'Testimonial text content',
    `rating` TINYINT DEFAULT NULL COMMENT 'Star rating 1-5 (optional)',
    `source` VARCHAR(50) DEFAULT NULL COMMENT 'Source: google, facebook, direct, etc.',
    `source_url` VARCHAR(500) DEFAULT NULL COMMENT 'Link to original review if external',
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Show in featured sections',
    `sort_order` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order (lower = first)',
    `status` TINYINT NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=draft, 10=active',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_testimonial_status` (`status`),
    KEY `idx_testimonial_featured` (`is_featured`, `status`),
    KEY `idx_testimonial_sort` (`sort_order`),
    CONSTRAINT `fk_testimonial_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Sample Testimonials
-- ============================================================

INSERT INTO `testimonial` (`author_name`, `author_title`, `author_company`, `author_image`, `content`, `rating`, `source`, `is_featured`, `sort_order`, `status`, `created_at`, `updated_at`, `created_by`) VALUES
('Sarah Johnson', 'Marketing Director', 'TechCorp Inc.', NULL,
 'This platform has transformed how we manage our content. The intuitive interface and powerful features have saved us countless hours. Highly recommended!',
 5, 'direct', 1, 1, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1),

('Michael Chen', 'Founder', 'StartupHub', NULL,
 'We evaluated many solutions before choosing this one. The combination of flexibility, performance, and ease of use is unmatched. Our team was up and running in days.',
 5, 'direct', 1, 2, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1),

('Emily Rodriguez', 'Project Manager', 'Digital Agency', NULL,
 'The support team is incredible. Any time we had questions, they responded quickly with helpful solutions. The documentation is also excellent.',
 5, 'google', 0, 3, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1),

('David Kim', 'CTO', 'Innovation Labs', NULL,
 'From a technical perspective, this is solid software. Clean code, well-documented APIs, and thoughtful architecture. A pleasure to work with.',
 4, 'direct', 1, 4, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1),

('Lisa Thompson', 'Small Business Owner', 'Bakery Delights', NULL,
 'I am not very technical, but I was able to set up my website easily. The events feature helped me organize baking classes and manage registrations effortlessly.',
 5, 'facebook', 0, 5, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1);

-- ============================================================
-- Pricing Plans Table
-- ============================================================
-- Stores pricing plans/tiers for display on pricing pages.
-- Can be managed via admin panel at /admin/pricing

CREATE TABLE IF NOT EXISTS `pricing_plan` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL COMMENT 'Plan name (e.g., Basic, Pro, Enterprise)',
    `slug` VARCHAR(100) NOT NULL COMMENT 'URL-friendly identifier',
    `description` TEXT DEFAULT NULL COMMENT 'Short description of the plan',
    `price` DECIMAL(10,2) DEFAULT NULL COMMENT 'Price amount (NULL for custom/contact)',
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR' COMMENT 'Currency code (EUR, USD, etc.)',
    `billing_period` VARCHAR(20) NOT NULL DEFAULT 'month' COMMENT 'month, year, one-time, custom',
    `features` TEXT DEFAULT NULL COMMENT 'JSON array of feature strings',
    `cta_text` VARCHAR(100) DEFAULT NULL COMMENT 'Call-to-action button text',
    `cta_url` VARCHAR(500) DEFAULT NULL COMMENT 'Call-to-action button URL',
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Highlight as recommended',
    `is_popular` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Show "Most Popular" badge',
    `sort_order` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order (lower = first)',
    `status` TINYINT NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=draft, 10=active',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_pricing_slug` (`slug`),
    KEY `idx_pricing_status` (`status`),
    KEY `idx_pricing_sort` (`sort_order`),
    CONSTRAINT `fk_pricing_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Sample Pricing Plans
-- ============================================================

INSERT INTO `pricing_plan` (`name`, `slug`, `description`, `price`, `currency`, `billing_period`, `features`, `cta_text`, `cta_url`, `is_featured`, `is_popular`, `sort_order`, `status`, `created_at`, `updated_at`, `created_by`) VALUES
('Starter', 'starter', 'Perfect for individuals and small projects',
 9.99, 'EUR', 'month',
 '["Up to 5 pages","Basic analytics","Email support","1 GB storage","SSL certificate"]',
 'Get Started', '/contact', 0, 0, 1, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1),

('Professional', 'professional', 'Best for growing businesses and teams',
 29.99, 'EUR', 'month',
 '["Unlimited pages","Advanced analytics","Priority support","10 GB storage","SSL certificate","Custom domain","SEO tools","API access"]',
 'Start Free Trial', '/contact', 1, 1, 2, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1),

('Enterprise', 'enterprise', 'For large organizations with custom needs',
 NULL, 'EUR', 'custom',
 '["Everything in Professional","Unlimited storage","24/7 phone support","Dedicated account manager","Custom integrations","SLA guarantee","On-premise option","Training sessions"]',
 'Contact Sales', '/contact', 0, 0, 3, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1);

-- ============================================================
-- Gallery Table (Image/Video Collections)
-- ============================================================
-- Optional albums/collections for organizing images and videos.
-- When albums.enabled is false in config, images can still be displayed
-- via GalleryWidget using file IDs, entity attachments, or URL arrays.
-- Managed via admin panel at /admin/gallery (when albums enabled)

CREATE TABLE IF NOT EXISTS `gallery` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL COMMENT 'Album/collection name',
    `slug` VARCHAR(255) NOT NULL COMMENT 'URL-friendly identifier',
    `description` TEXT DEFAULT NULL COMMENT 'Album description',
    `cover_image` VARCHAR(500) DEFAULT NULL COMMENT 'Cover image path or URL',
    `is_public` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Publicly visible',
    `sort_order` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order (lower = first)',
    `status` TINYINT NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=draft, 10=active',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_gallery_slug` (`slug`),
    KEY `idx_gallery_status` (`status`),
    KEY `idx_gallery_sort` (`sort_order`),
    CONSTRAINT `fk_gallery_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Gallery Item Table (Images/Videos within Galleries)
-- ============================================================
-- Individual media items. Can belong to a gallery (album) or be standalone.
-- Supports images (via File model or external URL) and videos (YouTube, Vimeo, uploads).

CREATE TABLE IF NOT EXISTS `gallery_item` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `gallery_id` INT(11) DEFAULT NULL COMMENT 'Parent gallery (NULL for standalone items)',
    `file_id` INT(11) DEFAULT NULL COMMENT 'Reference to file table for uploaded images/videos',
    `type` ENUM('image', 'video') NOT NULL DEFAULT 'image' COMMENT 'Media type',
    `url` VARCHAR(500) DEFAULT NULL COMMENT 'External URL for images or video page URL',
    `video_provider` VARCHAR(50) DEFAULT NULL COMMENT 'youtube, vimeo, upload',
    `video_id` VARCHAR(100) DEFAULT NULL COMMENT 'YouTube/Vimeo video ID',
    `thumbnail_url` VARCHAR(500) DEFAULT NULL COMMENT 'Video thumbnail or custom image thumbnail',
    `caption` VARCHAR(500) DEFAULT NULL COMMENT 'Display caption',
    `alt_text` VARCHAR(255) DEFAULT NULL COMMENT 'Alt text for accessibility',
    `is_public` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Publicly visible',
    `sort_order` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order (lower = first)',
    `status` TINYINT NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=draft, 10=active',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_gallery_item_gallery` (`gallery_id`),
    KEY `idx_gallery_item_file` (`file_id`),
    KEY `idx_gallery_item_type` (`type`),
    KEY `idx_gallery_item_status` (`status`),
    KEY `idx_gallery_item_sort` (`sort_order`),
    CONSTRAINT `fk_gallery_item_gallery` FOREIGN KEY (`gallery_id`) REFERENCES `gallery` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_gallery_item_file` FOREIGN KEY (`file_id`) REFERENCES `file` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_gallery_item_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Organization Table (Multi-tenant Foundation)
-- ============================================================
-- Core entity for SaaS multi-tenancy. Organizations can have subscriptions,
-- members with different roles, and own resources like products, content, etc.
-- Managed via admin panel at /admin/organizations

CREATE TABLE IF NOT EXISTS `organization` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL COMMENT 'Organization name',
    `slug` VARCHAR(100) NOT NULL COMMENT 'URL-safe identifier',
    `logo_file_id` INT(11) DEFAULT NULL COMMENT 'Reference to file table',
    `email` VARCHAR(255) DEFAULT NULL COMMENT 'Primary contact email',
    `phone` VARCHAR(50) DEFAULT NULL COMMENT 'Contact phone',
    `website` VARCHAR(255) DEFAULT NULL COMMENT 'Organization website',
    `description` TEXT COMMENT 'About the organization',
    `address` JSON COMMENT 'Physical address {street, city, state, postal, country}',
    `meta_title` VARCHAR(255) DEFAULT NULL COMMENT 'SEO meta title',
    `meta_description` VARCHAR(500) DEFAULT NULL COMMENT 'SEO meta description',
    `meta_keywords` VARCHAR(255) DEFAULT NULL COMMENT 'SEO meta keywords',
    `timezone` VARCHAR(50) DEFAULT 'UTC' COMMENT 'Default timezone',
    `currency` VARCHAR(3) DEFAULT 'EUR' COMMENT 'Default currency',
    `locale` VARCHAR(10) DEFAULT 'en' COMMENT 'Default language',
    `settings` JSON COMMENT 'Organization-specific settings',
    `features` JSON COMMENT 'Enabled features from subscription plan',
    `subscription_plan_id` INT(11) DEFAULT NULL COMMENT 'Current pricing plan',
    `subscription_status` ENUM('trialing','active','past_due','canceled','unpaid') DEFAULT 'trialing',
    `subscription_ends_at` INT(11) DEFAULT NULL COMMENT 'Subscription end timestamp',
    `stripe_customer_id` VARCHAR(255) DEFAULT NULL COMMENT 'Stripe customer ID',
    `stripe_subscription_id` VARCHAR(255) DEFAULT NULL COMMENT 'Stripe subscription ID',
    `trial_ends_at` INT(11) DEFAULT NULL COMMENT 'Trial period end timestamp',
    `status` SMALLINT(6) NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=suspended, 10=active',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    `deleted_at` INT(11) DEFAULT NULL COMMENT 'Soft delete timestamp',
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_organization_slug` (`slug`),
    KEY `idx_organization_status` (`status`),
    KEY `idx_organization_subscription` (`subscription_status`),
    KEY `idx_organization_deleted` (`deleted_at`),
    KEY `idx_organization_plan` (`subscription_plan_id`),
    CONSTRAINT `fk_organization_logo` FOREIGN KEY (`logo_file_id`) REFERENCES `file` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_organization_plan` FOREIGN KEY (`subscription_plan_id`) REFERENCES `pricing_plan` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_organization_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Organization Member Table (User-Organization Relationship)
-- ============================================================
-- Links users to organizations with role-based access.
-- Supports: owner (full control), admin, member, billing (payment only)

CREATE TABLE IF NOT EXISTS `organization_member` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `role` ENUM('owner','admin','member','billing') NOT NULL DEFAULT 'member',
    `title` VARCHAR(100) DEFAULT NULL COMMENT 'Job title within organization',
    `permissions` JSON COMMENT 'Custom permission overrides',
    `invited_by` INT(11) DEFAULT NULL COMMENT 'User who sent invitation',
    `invited_at` INT(11) DEFAULT NULL,
    `joined_at` INT(11) DEFAULT NULL COMMENT 'When user accepted invitation',
    `status` ENUM('pending','active','suspended','removed') NOT NULL DEFAULT 'pending',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_member_org_user` (`organization_id`, `user_id`),
    KEY `idx_member_user` (`user_id`),
    KEY `idx_member_role` (`role`),
    KEY `idx_member_status` (`status`),
    CONSTRAINT `fk_member_organization` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_member_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_member_invited_by` FOREIGN KEY (`invited_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Organization Invitation Table
-- ============================================================
-- Manages pending invitations to join organizations.
-- Token-based acceptance/decline with expiration.

CREATE TABLE IF NOT EXISTS `organization_invitation` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) NOT NULL,
    `email` VARCHAR(255) NOT NULL COMMENT 'Invited email address',
    `role` ENUM('owner','admin','member','billing') NOT NULL DEFAULT 'member',
    `token` VARCHAR(64) NOT NULL COMMENT 'Unique invitation token',
    `message` TEXT COMMENT 'Personal invitation message',
    `invited_by` INT(11) NOT NULL,
    `expires_at` INT(11) NOT NULL COMMENT 'Token expiration timestamp',
    `accepted_at` INT(11) DEFAULT NULL,
    `declined_at` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_invitation_token` (`token`),
    KEY `idx_invitation_org` (`organization_id`),
    KEY `idx_invitation_email` (`email`),
    KEY `idx_invitation_expires` (`expires_at`),
    CONSTRAINT `fk_invitation_organization` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_invitation_invited_by` FOREIGN KEY (`invited_by`) REFERENCES `user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Payment Provider Table
-- ============================================================
-- Stores payment provider configurations (Stripe, PayPal, etc.)
-- Supports both platform-level and organization-level providers.

CREATE TABLE IF NOT EXISTS `payment_provider` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL COMMENT 'NULL = platform level',
    `provider` ENUM('stripe','paypal','manual') NOT NULL,
    `name` VARCHAR(100) NOT NULL COMMENT 'Display name',
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `is_test_mode` TINYINT(1) NOT NULL DEFAULT 1,
    `config` JSON COMMENT 'Encrypted API keys and settings',
    `supported_currencies` JSON COMMENT '["EUR","USD","GBP"]',
    `supported_methods` JSON COMMENT '["card","paypal","sepa"]',
    `webhook_secret` VARCHAR(255) DEFAULT NULL COMMENT 'Webhook signing secret',
    `status` SMALLINT(6) NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=disabled, 10=active',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_provider_org` (`organization_id`),
    KEY `idx_provider_type` (`provider`),
    KEY `idx_provider_status` (`status`),
    KEY `idx_provider_default` (`is_default`),
    CONSTRAINT `fk_provider_organization` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Payment Transaction Table
-- ============================================================
-- Logs all payment transactions for audit and tracking.
-- Links to orders, subscriptions, bookings via entity_type/entity_id.

CREATE TABLE IF NOT EXISTS `payment_transaction` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `provider_id` INT(11) NOT NULL,
    `external_id` VARCHAR(255) DEFAULT NULL COMMENT 'Stripe payment_intent, PayPal order ID',
    `type` ENUM('payment','refund','subscription','payout') NOT NULL DEFAULT 'payment',
    `status` ENUM('pending','processing','succeeded','failed','canceled','refunded','partially_refunded') NOT NULL DEFAULT 'pending',
    `amount` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `fee` DECIMAL(10,2) DEFAULT NULL COMMENT 'Provider fee',
    `net_amount` DECIMAL(10,2) DEFAULT NULL COMMENT 'Amount after fees',
    `payment_method` VARCHAR(50) DEFAULT NULL COMMENT 'card, paypal, sepa, etc.',
    `payment_method_details` JSON COMMENT 'Card brand, last4, expiry, etc.',
    `description` VARCHAR(500) DEFAULT NULL,
    `metadata` JSON COMMENT 'Custom metadata',
    `entity_type` VARCHAR(50) DEFAULT NULL COMMENT 'Order, Subscription, Booking, etc.',
    `entity_id` INT(11) DEFAULT NULL,
    `customer_email` VARCHAR(255) DEFAULT NULL,
    `customer_name` VARCHAR(255) DEFAULT NULL,
    `billing_address` JSON,
    `refund_reason` VARCHAR(500) DEFAULT NULL,
    `refunded_amount` DECIMAL(10,2) DEFAULT 0,
    `failure_code` VARCHAR(100) DEFAULT NULL,
    `failure_message` TEXT,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` VARCHAR(255) DEFAULT NULL,
    `completed_at` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_transaction_external` (`provider_id`, `external_id`),
    KEY `idx_transaction_org` (`organization_id`),
    KEY `idx_transaction_entity` (`entity_type`, `entity_id`),
    KEY `idx_transaction_status` (`status`),
    KEY `idx_transaction_type` (`type`),
    KEY `idx_transaction_created` (`created_at`),
    CONSTRAINT `fk_transaction_organization` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_transaction_provider` FOREIGN KEY (`provider_id`) REFERENCES `payment_provider` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Payment Webhook Log Table
-- ============================================================
-- Logs all incoming webhooks from payment providers for debugging.

CREATE TABLE IF NOT EXISTS `payment_webhook_log` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `provider` VARCHAR(50) NOT NULL COMMENT 'stripe, paypal, etc.',
    `event_type` VARCHAR(100) NOT NULL COMMENT 'payment_intent.succeeded, etc.',
    `event_id` VARCHAR(255) DEFAULT NULL COMMENT 'Provider event ID',
    `payload` MEDIUMTEXT NOT NULL COMMENT 'Full webhook payload (JSON)',
    `processed` TINYINT(1) NOT NULL DEFAULT 0,
    `process_result` TEXT COMMENT 'Processing result or error',
    `created_at` INT(11) NOT NULL,
    `processed_at` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_webhook_provider_event` (`provider`, `event_type`),
    KEY `idx_webhook_event_id` (`event_id`),
    KEY `idx_webhook_processed` (`processed`),
    KEY `idx_webhook_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Product Category Table
-- ============================================================
-- Hierarchical categories for shop products.
-- Supports nested categories with parent_id.

CREATE TABLE IF NOT EXISTS `product_category` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL COMMENT 'NULL = platform level',
    `parent_id` INT(11) DEFAULT NULL COMMENT 'Parent category for hierarchy',
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `image` VARCHAR(500) DEFAULT NULL COMMENT 'Category image path',
    `meta_title` VARCHAR(255) DEFAULT NULL,
    `meta_description` VARCHAR(500) DEFAULT NULL,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
    `product_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Cached count',
    `status` SMALLINT(6) NOT NULL DEFAULT 10,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_category_slug_org` (`slug`, `organization_id`),
    KEY `idx_category_parent` (`parent_id`),
    KEY `idx_category_org` (`organization_id`),
    KEY `idx_category_status` (`status`),
    KEY `idx_category_sort` (`sort_order`),
    CONSTRAINT `fk_product_category_parent` FOREIGN KEY (`parent_id`) REFERENCES `product_category` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_product_category_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Product Table
-- ============================================================
-- Main products table supporting physical, digital, and service types.
-- Features: variants, inventory tracking, SEO, digital downloads.

CREATE TABLE IF NOT EXISTS `product` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `category_id` INT(11) DEFAULT NULL,
    `sku` VARCHAR(100) DEFAULT NULL COMMENT 'Stock keeping unit',
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `short_description` VARCHAR(500) DEFAULT NULL,
    `description` TEXT,
    `type` ENUM('physical','digital','service') NOT NULL DEFAULT 'physical',
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `compare_price` DECIMAL(10,2) DEFAULT NULL COMMENT 'Original price for sale display',
    `cost_price` DECIMAL(10,2) DEFAULT NULL COMMENT 'Cost for profit calculation',
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `tax_rate` DECIMAL(5,2) DEFAULT NULL COMMENT 'Tax percentage, NULL = use default',
    `tax_included` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Price includes tax',
    `track_inventory` TINYINT(1) NOT NULL DEFAULT 0,
    `quantity` INT(11) NOT NULL DEFAULT 0 COMMENT 'Stock quantity',
    `low_stock_threshold` INT(11) DEFAULT 5,
    `allow_backorder` TINYINT(1) NOT NULL DEFAULT 0,
    `weight` DECIMAL(10,3) DEFAULT NULL COMMENT 'Weight in grams for shipping',
    `length` DECIMAL(10,2) DEFAULT NULL COMMENT 'Length in mm',
    `width` DECIMAL(10,2) DEFAULT NULL COMMENT 'Width in mm',
    `height` DECIMAL(10,2) DEFAULT NULL COMMENT 'Height in mm',
    `images` JSON COMMENT '["/uploads/products/img1.jpg", ...]',
    `featured_image` VARCHAR(500) DEFAULT NULL,
    `digital_file` VARCHAR(500) DEFAULT NULL COMMENT 'Path for digital products',
    `download_limit` INT(11) DEFAULT NULL COMMENT 'Max downloads allowed',
    `download_expiry` INT(11) DEFAULT NULL COMMENT 'Days until download expires',
    `service_duration` INT(11) DEFAULT NULL COMMENT 'Service duration in minutes',
    `has_variants` TINYINT(1) NOT NULL DEFAULT 0,
    `variant_options` JSON COMMENT '{"size": ["S","M","L"], "color": ["Red","Blue"]}',
    `attributes` JSON COMMENT 'Custom product attributes',
    `meta_title` VARCHAR(255) DEFAULT NULL,
    `meta_description` VARCHAR(500) DEFAULT NULL,
    `meta_keywords` VARCHAR(255) DEFAULT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
    `sales_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Total units sold',
    `view_count` INT(11) NOT NULL DEFAULT 0,
    `average_rating` DECIMAL(3,2) DEFAULT NULL,
    `review_count` INT(11) NOT NULL DEFAULT 0,
    `status` SMALLINT(6) NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=draft, 10=active',
    `published_at` INT(11) DEFAULT NULL,
    `created_by` INT(11) DEFAULT NULL,
    `updated_by` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_product_slug_org` (`slug`, `organization_id`),
    UNIQUE KEY `idx_product_sku_org` (`sku`, `organization_id`),
    KEY `idx_product_org` (`organization_id`),
    KEY `idx_product_category` (`category_id`),
    KEY `idx_product_type` (`type`),
    KEY `idx_product_status` (`status`),
    KEY `idx_product_featured` (`is_featured`),
    KEY `idx_product_price` (`price`),
    KEY `idx_product_created` (`created_at`),
    CONSTRAINT `fk_product_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `product_category` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_product_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_product_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Product Variant Table
-- ============================================================
-- Product variants for different sizes, colors, etc.
-- Each variant can have its own price, SKU, and inventory.

CREATE TABLE IF NOT EXISTS `product_variant` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `product_id` INT(11) NOT NULL,
    `sku` VARCHAR(100) DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL COMMENT 'Variant name like "Large / Red"',
    `options` JSON NOT NULL COMMENT '{"size": "L", "color": "Red"}',
    `price` DECIMAL(10,2) DEFAULT NULL COMMENT 'NULL = use product price',
    `compare_price` DECIMAL(10,2) DEFAULT NULL,
    `cost_price` DECIMAL(10,2) DEFAULT NULL,
    `quantity` INT(11) NOT NULL DEFAULT 0,
    `weight` DECIMAL(10,3) DEFAULT NULL,
    `image` VARCHAR(500) DEFAULT NULL,
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `status` SMALLINT(6) NOT NULL DEFAULT 10,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_variant_sku` (`sku`),
    KEY `idx_variant_product` (`product_id`),
    KEY `idx_variant_status` (`status`),
    KEY `idx_variant_sort` (`sort_order`),
    CONSTRAINT `fk_variant_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Cart Table
-- ============================================================
-- Shopping cart items. Links to user_id for logged-in users
-- or session_id for guests. Cart persists across sessions.

CREATE TABLE IF NOT EXISTS `cart` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `user_id` INT(11) DEFAULT NULL,
    `session_id` VARCHAR(64) DEFAULT NULL COMMENT 'For guest carts',
    `product_id` INT(11) NOT NULL,
    `variant_id` INT(11) DEFAULT NULL,
    `quantity` INT(11) NOT NULL DEFAULT 1,
    `price` DECIMAL(10,2) NOT NULL COMMENT 'Price at time of adding',
    `options` JSON COMMENT 'Custom options selected',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_cart_user` (`user_id`),
    KEY `idx_cart_session` (`session_id`),
    KEY `idx_cart_org` (`organization_id`),
    KEY `idx_cart_product` (`product_id`),
    KEY `idx_cart_created` (`created_at`),
    CONSTRAINT `fk_cart_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cart_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variant` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Shop Order Table
-- ============================================================
-- Customer orders with shipping, billing, and payment info.
-- Status workflow: pending → processing → shipped → delivered/completed.

CREATE TABLE IF NOT EXISTS `shop_order` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `order_number` VARCHAR(50) NOT NULL COMMENT 'Human-readable order number',
    `user_id` INT(11) DEFAULT NULL COMMENT 'NULL for guest checkout',
    `customer_email` VARCHAR(255) NOT NULL,
    `customer_name` VARCHAR(255) DEFAULT NULL,
    `customer_phone` VARCHAR(50) DEFAULT NULL,
    `billing_address` JSON NOT NULL,
    `shipping_address` JSON COMMENT 'NULL if same as billing',
    `shipping_method` VARCHAR(100) DEFAULT NULL,
    `shipping_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `subtotal` DECIMAL(10,2) NOT NULL COMMENT 'Sum of items before discounts',
    `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `coupon_code` VARCHAR(50) DEFAULT NULL,
    `coupon_id` INT(11) DEFAULT NULL,
    `payment_status` ENUM('pending','paid','partially_paid','refunded','failed') NOT NULL DEFAULT 'pending',
    `payment_method` VARCHAR(50) DEFAULT NULL,
    `transaction_id` INT(11) DEFAULT NULL COMMENT 'Link to payment_transaction',
    `status` ENUM('pending','confirmed','processing','shipped','delivered','completed','canceled','refunded') NOT NULL DEFAULT 'pending',
    `notes` TEXT COMMENT 'Customer notes',
    `admin_notes` TEXT COMMENT 'Internal notes',
    `tracking_number` VARCHAR(255) DEFAULT NULL,
    `tracking_url` VARCHAR(500) DEFAULT NULL,
    `shipped_at` INT(11) DEFAULT NULL,
    `delivered_at` INT(11) DEFAULT NULL,
    `completed_at` INT(11) DEFAULT NULL,
    `canceled_at` INT(11) DEFAULT NULL,
    `cancel_reason` VARCHAR(500) DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` VARCHAR(255) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_order_number` (`order_number`),
    KEY `idx_order_org` (`organization_id`),
    KEY `idx_order_user` (`user_id`),
    KEY `idx_order_email` (`customer_email`),
    KEY `idx_order_status` (`status`),
    KEY `idx_order_payment_status` (`payment_status`),
    KEY `idx_order_created` (`created_at`),
    CONSTRAINT `fk_order_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_order_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `shop_coupon` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_order_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `payment_transaction` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Shop Order Item Table
-- ============================================================
-- Line items for each order. Stores snapshot of product data
-- at time of purchase (price, name) for historical accuracy.

CREATE TABLE IF NOT EXISTS `shop_order_item` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `order_id` INT(11) NOT NULL,
    `product_id` INT(11) DEFAULT NULL COMMENT 'NULL if product deleted',
    `variant_id` INT(11) DEFAULT NULL,
    `sku` VARCHAR(100) DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL COMMENT 'Product name snapshot',
    `variant_name` VARCHAR(255) DEFAULT NULL COMMENT 'Variant name snapshot',
    `quantity` INT(11) NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10,2) NOT NULL COMMENT 'Price per unit at purchase',
    `discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `tax_rate` DECIMAL(5,2) DEFAULT NULL,
    `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `subtotal` DECIMAL(10,2) NOT NULL COMMENT 'quantity * unit_price - discount',
    `total` DECIMAL(10,2) NOT NULL COMMENT 'subtotal + tax',
    `options` JSON COMMENT 'Custom options selected',
    `type` ENUM('physical','digital','service') NOT NULL DEFAULT 'physical',
    `digital_file` VARCHAR(500) DEFAULT NULL COMMENT 'Path for digital products',
    `download_count` INT(11) NOT NULL DEFAULT 0,
    `download_expires_at` INT(11) DEFAULT NULL,
    `fulfillment_status` ENUM('pending','processing','shipped','delivered','canceled') DEFAULT 'pending',
    `created_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_order_item_order` (`order_id`),
    KEY `idx_order_item_product` (`product_id`),
    KEY `idx_order_item_variant` (`variant_id`),
    CONSTRAINT `fk_order_item_order` FOREIGN KEY (`order_id`) REFERENCES `shop_order` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_order_item_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_order_item_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variant` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Shop Coupon Table
-- ============================================================
-- Discount coupons and promotional codes.
-- Supports percentage, fixed amount, and free shipping discounts.

CREATE TABLE IF NOT EXISTS `shop_coupon` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `code` VARCHAR(50) NOT NULL,
    `name` VARCHAR(255) DEFAULT NULL COMMENT 'Internal name',
    `description` TEXT,
    `type` ENUM('percentage','fixed','free_shipping') NOT NULL DEFAULT 'percentage',
    `value` DECIMAL(10,2) NOT NULL COMMENT 'Percentage or fixed amount',
    `currency` VARCHAR(3) DEFAULT 'EUR' COMMENT 'For fixed amount',
    `minimum_order` DECIMAL(10,2) DEFAULT NULL COMMENT 'Minimum order value',
    `maximum_discount` DECIMAL(10,2) DEFAULT NULL COMMENT 'Cap for percentage discounts',
    `usage_limit` INT(11) DEFAULT NULL COMMENT 'Max total uses',
    `usage_limit_per_user` INT(11) DEFAULT 1 COMMENT 'Max uses per customer',
    `used_count` INT(11) NOT NULL DEFAULT 0,
    `applies_to` ENUM('all','categories','products') NOT NULL DEFAULT 'all',
    `applicable_ids` JSON COMMENT 'Category or product IDs',
    `exclude_sale_items` TINYINT(1) NOT NULL DEFAULT 0,
    `first_order_only` TINYINT(1) NOT NULL DEFAULT 0,
    `starts_at` INT(11) DEFAULT NULL,
    `expires_at` INT(11) DEFAULT NULL,
    `status` SMALLINT(6) NOT NULL DEFAULT 10,
    `created_by` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_coupon_code_org` (`code`, `organization_id`),
    KEY `idx_coupon_org` (`organization_id`),
    KEY `idx_coupon_status` (`status`),
    KEY `idx_coupon_expires` (`expires_at`),
    CONSTRAINT `fk_coupon_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_coupon_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Invoice Table
-- ============================================================
-- Invoices for billing. Can be standalone or linked to orders.
-- Supports recurring invoices from subscriptions.

CREATE TABLE IF NOT EXISTS `invoice` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `invoice_number` VARCHAR(50) NOT NULL,
    `reference` VARCHAR(100) DEFAULT NULL COMMENT 'PO number or reference',
    `user_id` INT(11) DEFAULT NULL,
    `order_id` INT(11) DEFAULT NULL COMMENT 'Link to shop order if applicable',
    `subscription_id` INT(11) DEFAULT NULL COMMENT 'Link to subscription if recurring',
    `customer_email` VARCHAR(255) NOT NULL,
    `customer_name` VARCHAR(255) DEFAULT NULL,
    `customer_company` VARCHAR(255) DEFAULT NULL,
    `customer_tax_id` VARCHAR(50) DEFAULT NULL COMMENT 'VAT number',
    `billing_address` JSON NOT NULL,
    `subtotal` DECIMAL(10,2) NOT NULL,
    `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `paid_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `due_amount` DECIMAL(10,2) NOT NULL,
    `status` ENUM('draft','sent','viewed','paid','partially_paid','overdue','canceled','void') NOT NULL DEFAULT 'draft',
    `notes` TEXT COMMENT 'Notes to customer',
    `terms` TEXT COMMENT 'Payment terms',
    `footer` TEXT COMMENT 'Footer text',
    `issue_date` INT(11) NOT NULL,
    `due_date` INT(11) DEFAULT NULL,
    `sent_at` INT(11) DEFAULT NULL,
    `viewed_at` INT(11) DEFAULT NULL,
    `paid_at` INT(11) DEFAULT NULL,
    `canceled_at` INT(11) DEFAULT NULL,
    `pdf_path` VARCHAR(500) DEFAULT NULL COMMENT 'Generated PDF path',
    `created_by` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_invoice_number_org` (`invoice_number`, `organization_id`),
    KEY `idx_invoice_org` (`organization_id`),
    KEY `idx_invoice_user` (`user_id`),
    KEY `idx_invoice_order` (`order_id`),
    KEY `idx_invoice_subscription` (`subscription_id`),
    KEY `idx_invoice_status` (`status`),
    KEY `idx_invoice_due_date` (`due_date`),
    KEY `idx_invoice_issue_date` (`issue_date`),
    CONSTRAINT `fk_invoice_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_invoice_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_invoice_order` FOREIGN KEY (`order_id`) REFERENCES `shop_order` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_invoice_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Invoice Item Table
-- ============================================================
-- Line items for invoices.

CREATE TABLE IF NOT EXISTS `invoice_item` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `invoice_id` INT(11) NOT NULL,
    `product_id` INT(11) DEFAULT NULL,
    `description` VARCHAR(500) NOT NULL,
    `quantity` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
    `unit` VARCHAR(20) DEFAULT NULL COMMENT 'pcs, hours, etc.',
    `unit_price` DECIMAL(10,2) NOT NULL,
    `discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `tax_rate` DECIMAL(5,2) DEFAULT NULL,
    `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `subtotal` DECIMAL(10,2) NOT NULL,
    `total` DECIMAL(10,2) NOT NULL,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `created_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_invoice_item_invoice` (`invoice_id`),
    KEY `idx_invoice_item_product` (`product_id`),
    CONSTRAINT `fk_invoice_item_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_invoice_item_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Invoice Payment Table
-- ============================================================
-- Payment records for invoices. Supports partial payments.

CREATE TABLE IF NOT EXISTS `invoice_payment` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `invoice_id` INT(11) NOT NULL,
    `transaction_id` INT(11) DEFAULT NULL COMMENT 'Link to payment_transaction',
    `amount` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `method` VARCHAR(50) NOT NULL COMMENT 'card, bank_transfer, cash, etc.',
    `reference` VARCHAR(255) DEFAULT NULL COMMENT 'Check number, transfer ref, etc.',
    `notes` TEXT,
    `paid_at` INT(11) NOT NULL,
    `recorded_by` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_invoice_payment_invoice` (`invoice_id`),
    KEY `idx_invoice_payment_transaction` (`transaction_id`),
    KEY `idx_invoice_payment_date` (`paid_at`),
    CONSTRAINT `fk_invoice_payment_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_invoice_payment_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `payment_transaction` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_invoice_payment_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Subscription Table
-- ============================================================
-- Recurring subscriptions for products or services.
-- Integrated with Stripe subscriptions for automatic billing.

CREATE TABLE IF NOT EXISTS `subscription` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `user_id` INT(11) NOT NULL,
    `product_id` INT(11) DEFAULT NULL COMMENT 'Subscribed product if applicable',
    `plan_name` VARCHAR(255) NOT NULL,
    `external_id` VARCHAR(255) DEFAULT NULL COMMENT 'Stripe subscription ID',
    `external_customer_id` VARCHAR(255) DEFAULT NULL COMMENT 'Stripe customer ID',
    `amount` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `interval` ENUM('day','week','month','year') NOT NULL DEFAULT 'month',
    `interval_count` INT(11) NOT NULL DEFAULT 1 COMMENT 'E.g., 2 for bimonthly',
    `trial_ends_at` INT(11) DEFAULT NULL,
    `status` ENUM('trialing','active','past_due','canceled','unpaid','paused') NOT NULL DEFAULT 'trialing',
    `cancel_at_period_end` TINYINT(1) NOT NULL DEFAULT 0,
    `canceled_at` INT(11) DEFAULT NULL,
    `cancel_reason` VARCHAR(500) DEFAULT NULL,
    `current_period_start` INT(11) DEFAULT NULL,
    `current_period_end` INT(11) DEFAULT NULL,
    `billing_cycle_anchor` INT(11) DEFAULT NULL,
    `metadata` JSON,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_subscription_external` (`external_id`),
    KEY `idx_subscription_org` (`organization_id`),
    KEY `idx_subscription_user` (`user_id`),
    KEY `idx_subscription_product` (`product_id`),
    KEY `idx_subscription_status` (`status`),
    KEY `idx_subscription_period_end` (`current_period_end`),
    CONSTRAINT `fk_subscription_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_subscription_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_subscription_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Booking Service Table
-- ============================================================
-- Bookable services with duration, pricing, and capacity settings.
-- Links to products for integrated shop experience.

CREATE TABLE IF NOT EXISTS `booking_service` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `product_id` INT(11) DEFAULT NULL COMMENT 'Link to product if service is sold in shop',
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `short_description` VARCHAR(500) DEFAULT NULL,
    `description` TEXT,
    `meta_title` VARCHAR(255) DEFAULT NULL COMMENT 'SEO meta title',
    `meta_description` VARCHAR(500) DEFAULT NULL COMMENT 'SEO meta description',
    `meta_keywords` VARCHAR(255) DEFAULT NULL COMMENT 'SEO meta keywords',
    `duration` INT(11) NOT NULL COMMENT 'Duration in minutes',
    `buffer_before` INT(11) NOT NULL DEFAULT 0 COMMENT 'Buffer time before in minutes',
    `buffer_after` INT(11) NOT NULL DEFAULT 0 COMMENT 'Buffer time after in minutes',
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `price_type` ENUM('fixed','hourly','free','donation') NOT NULL DEFAULT 'fixed',
    `min_price` DECIMAL(10,2) DEFAULT NULL COMMENT 'For donation type',
    `max_participants` INT(11) NOT NULL DEFAULT 1 COMMENT 'Capacity per slot',
    `min_advance` INT(11) NOT NULL DEFAULT 0 COMMENT 'Min hours in advance to book',
    `max_advance` INT(11) NOT NULL DEFAULT 720 COMMENT 'Max hours in advance (30 days)',
    `cancellation_policy` ENUM('flexible','moderate','strict','none') NOT NULL DEFAULT 'flexible',
    `cancellation_hours` INT(11) NOT NULL DEFAULT 24 COMMENT 'Hours before for free cancel',
    `requires_confirmation` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Admin must confirm',
    `requires_payment` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Require payment upfront',
    `deposit_amount` DECIMAL(10,2) DEFAULT NULL COMMENT 'Deposit if required',
    `color` VARCHAR(7) DEFAULT NULL COMMENT 'Calendar color #RRGGBB',
    `image` VARCHAR(500) DEFAULT NULL,
    `location` VARCHAR(500) DEFAULT NULL COMMENT 'Physical location or "online"',
    `location_type` ENUM('physical','online','hybrid') NOT NULL DEFAULT 'physical',
    `online_meeting_url` VARCHAR(500) DEFAULT NULL,
    `notification_email` VARCHAR(255) DEFAULT NULL COMMENT 'Override notification email',
    `confirmation_message` TEXT COMMENT 'Custom confirmation message',
    `reminder_hours` JSON COMMENT '[24, 1] for reminders at 24h and 1h before',
    `custom_questions` JSON COMMENT 'Additional booking questions',
    `metadata` JSON,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
    `status` SMALLINT(6) NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=inactive, 10=active',
    `created_by` INT(11) DEFAULT NULL,
    `updated_by` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_booking_service_slug_org` (`slug`, `organization_id`),
    KEY `idx_booking_service_org` (`organization_id`),
    KEY `idx_booking_service_product` (`product_id`),
    KEY `idx_booking_service_status` (`status`),
    KEY `idx_booking_service_featured` (`is_featured`),
    KEY `idx_booking_service_sort` (`sort_order`),
    CONSTRAINT `fk_booking_service_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_booking_service_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_booking_service_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_booking_service_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Booking Availability Table
-- ============================================================
-- Weekly recurring availability schedules for services.
-- Each row represents one time slot on a specific weekday.

CREATE TABLE IF NOT EXISTS `booking_availability` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `service_id` INT(11) NOT NULL,
    `day_of_week` TINYINT(1) NOT NULL COMMENT '0=Sunday, 1=Monday, ..., 6=Saturday',
    `start_time` TIME NOT NULL COMMENT 'Start time HH:MM:SS',
    `end_time` TIME NOT NULL COMMENT 'End time HH:MM:SS',
    `max_participants` INT(11) DEFAULT NULL COMMENT 'Override service default',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `valid_from` DATE DEFAULT NULL COMMENT 'Schedule valid from date',
    `valid_until` DATE DEFAULT NULL COMMENT 'Schedule valid until date',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_availability_service` (`service_id`),
    KEY `idx_availability_day` (`day_of_week`),
    KEY `idx_availability_active` (`is_active`),
    KEY `idx_availability_valid` (`valid_from`, `valid_until`),
    CONSTRAINT `fk_availability_service` FOREIGN KEY (`service_id`) REFERENCES `booking_service` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Booking Exception Table
-- ============================================================
-- Exceptions to regular availability: holidays, special hours, blocked dates.
-- Can represent closures or modified hours on specific dates.

CREATE TABLE IF NOT EXISTS `booking_exception` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `service_id` INT(11) DEFAULT NULL COMMENT 'NULL applies to all services in org',
    `organization_id` INT(11) DEFAULT NULL,
    `date` DATE NOT NULL,
    `type` ENUM('closed','modified','special') NOT NULL DEFAULT 'closed',
    `reason` VARCHAR(255) DEFAULT NULL COMMENT 'Holiday name, reason for closure',
    `start_time` TIME DEFAULT NULL COMMENT 'For modified hours',
    `end_time` TIME DEFAULT NULL COMMENT 'For modified hours',
    `max_participants` INT(11) DEFAULT NULL COMMENT 'Override for special days',
    `all_day` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'True = closed all day',
    `is_recurring` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Repeat yearly',
    `created_by` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_exception_service` (`service_id`),
    KEY `idx_exception_org` (`organization_id`),
    KEY `idx_exception_date` (`date`),
    KEY `idx_exception_type` (`type`),
    CONSTRAINT `fk_exception_service` FOREIGN KEY (`service_id`) REFERENCES `booking_service` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_exception_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_exception_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Booking Table
-- ============================================================
-- Customer bookings/appointments for services.
-- Supports user and guest bookings with payment integration.

CREATE TABLE IF NOT EXISTS `booking` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `service_id` INT(11) NOT NULL,
    `booking_number` VARCHAR(50) NOT NULL COMMENT 'Human-readable booking reference',
    `user_id` INT(11) DEFAULT NULL COMMENT 'NULL for guest bookings',
    `customer_email` VARCHAR(255) NOT NULL,
    `customer_name` VARCHAR(255) NOT NULL,
    `customer_phone` VARCHAR(50) DEFAULT NULL,
    `customer_notes` TEXT COMMENT 'Notes from customer',
    `custom_answers` JSON COMMENT 'Answers to custom questions',
    `date` DATE NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `duration` INT(11) NOT NULL COMMENT 'Duration in minutes',
    `participants` INT(11) NOT NULL DEFAULT 1,
    `price` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `payment_status` ENUM('pending','paid','partially_paid','refunded','free') NOT NULL DEFAULT 'pending',
    `payment_method` VARCHAR(50) DEFAULT NULL,
    `transaction_id` INT(11) DEFAULT NULL,
    `deposit_paid` DECIMAL(10,2) DEFAULT NULL,
    `status` ENUM('pending','confirmed','canceled','completed','no_show','rescheduled') NOT NULL DEFAULT 'pending',
    `confirmation_token` VARCHAR(64) DEFAULT NULL COMMENT 'For guest confirmation',
    `confirmed_at` INT(11) DEFAULT NULL,
    `canceled_at` INT(11) DEFAULT NULL,
    `cancel_reason` VARCHAR(500) DEFAULT NULL,
    `canceled_by` ENUM('customer','admin','system') DEFAULT NULL,
    `refund_amount` DECIMAL(10,2) DEFAULT NULL,
    `completed_at` INT(11) DEFAULT NULL,
    `check_in_at` INT(11) DEFAULT NULL,
    `check_in_token` VARCHAR(64) DEFAULT NULL COMMENT 'QR code token for check-in',
    `admin_notes` TEXT,
    `location` VARCHAR(500) DEFAULT NULL COMMENT 'Override service location',
    `online_meeting_url` VARCHAR(500) DEFAULT NULL COMMENT 'Meeting URL for online bookings',
    `reminder_sent_at` INT(11) DEFAULT NULL,
    `feedback_sent_at` INT(11) DEFAULT NULL,
    `rating` TINYINT(1) DEFAULT NULL COMMENT '1-5 star rating',
    `feedback` TEXT COMMENT 'Customer feedback',
    `original_booking_id` INT(11) DEFAULT NULL COMMENT 'If rescheduled, link to original',
    `rescheduled_to_id` INT(11) DEFAULT NULL COMMENT 'Link to new booking if rescheduled',
    `ics_generated` TINYINT(1) NOT NULL DEFAULT 0,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` VARCHAR(255) DEFAULT NULL,
    `metadata` JSON,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_booking_number` (`booking_number`),
    UNIQUE KEY `idx_booking_confirmation_token` (`confirmation_token`),
    UNIQUE KEY `idx_booking_check_in_token` (`check_in_token`),
    KEY `idx_booking_org` (`organization_id`),
    KEY `idx_booking_service` (`service_id`),
    KEY `idx_booking_user` (`user_id`),
    KEY `idx_booking_email` (`customer_email`),
    KEY `idx_booking_date` (`date`),
    KEY `idx_booking_status` (`status`),
    KEY `idx_booking_payment` (`payment_status`),
    KEY `idx_booking_created` (`created_at`),
    KEY `idx_booking_original` (`original_booking_id`),
    CONSTRAINT `fk_booking_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_booking_service` FOREIGN KEY (`service_id`) REFERENCES `booking_service` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_booking_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_booking_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `payment_transaction` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_booking_original` FOREIGN KEY (`original_booking_id`) REFERENCES `booking` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_booking_rescheduled` FOREIGN KEY (`rescheduled_to_id`) REFERENCES `booking` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- CRM Contact Tag Table
-- ============================================================
-- Tags for categorizing and segmenting contacts.
-- Examples: VIP, Newsletter, Lead Source, etc.

CREATE TABLE IF NOT EXISTS `crm_contact_tag` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `color` VARCHAR(7) DEFAULT '#6c757d' COMMENT 'Hex color for badge',
    `description` VARCHAR(255) DEFAULT NULL,
    `usage_count` INT(11) NOT NULL DEFAULT 0,
    `status` TINYINT(1) NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=inactive, 10=active',
    `created_by` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_crm_tag_org_slug` (`organization_id`, `slug`),
    KEY `idx_crm_tag_status` (`status`),
    KEY `idx_crm_tag_created_by` (`created_by`),
    CONSTRAINT `fk_crm_tag_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_crm_tag_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- CRM Contact Table
-- ============================================================
-- Main contact records for leads, customers, and partners.
-- Can link to user accounts and shop orders.

CREATE TABLE IF NOT EXISTS `crm_contact` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `user_id` INT(11) DEFAULT NULL COMMENT 'Link to registered user if applicable',
    `type` ENUM('lead','customer','partner','vendor','other') NOT NULL DEFAULT 'lead',
    `status` ENUM('active','inactive','unsubscribed','bounced','deleted') NOT NULL DEFAULT 'active',
    `source` VARCHAR(100) DEFAULT NULL COMMENT 'How they found us: website, referral, ad, etc.',
    `first_name` VARCHAR(100) DEFAULT NULL,
    `last_name` VARCHAR(100) DEFAULT NULL,
    `company` VARCHAR(255) DEFAULT NULL,
    `job_title` VARCHAR(100) DEFAULT NULL,
    `email` VARCHAR(255) DEFAULT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `mobile` VARCHAR(50) DEFAULT NULL,
    `website` VARCHAR(255) DEFAULT NULL,
    `address_line1` VARCHAR(255) DEFAULT NULL,
    `address_line2` VARCHAR(255) DEFAULT NULL,
    `city` VARCHAR(100) DEFAULT NULL,
    `state` VARCHAR(100) DEFAULT NULL,
    `postal_code` VARCHAR(20) DEFAULT NULL,
    `country` VARCHAR(2) DEFAULT NULL COMMENT 'ISO country code',
    `timezone` VARCHAR(50) DEFAULT NULL,
    `language` VARCHAR(5) DEFAULT NULL COMMENT 'Preferred language code',
    `avatar_url` VARCHAR(500) DEFAULT NULL,
    `score` INT(11) NOT NULL DEFAULT 0 COMMENT 'Lead score for prioritization',
    `lifetime_value` DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Total revenue from this contact',
    `order_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Number of orders placed',
    `last_order_at` INT(11) DEFAULT NULL,
    `last_contacted_at` INT(11) DEFAULT NULL,
    `last_activity_at` INT(11) DEFAULT NULL,
    `newsletter_subscribed` TINYINT(1) NOT NULL DEFAULT 0,
    `marketing_consent` TINYINT(1) NOT NULL DEFAULT 0,
    `gdpr_consent_at` INT(11) DEFAULT NULL,
    `notes` TEXT,
    `custom_fields` JSON COMMENT 'Flexible custom data',
    `social_profiles` JSON COMMENT 'Social media links',
    `assigned_to` INT(11) DEFAULT NULL COMMENT 'Assigned sales rep/account manager',
    `created_by` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_crm_contact_org` (`organization_id`),
    KEY `idx_crm_contact_user` (`user_id`),
    KEY `idx_crm_contact_type` (`type`),
    KEY `idx_crm_contact_status` (`status`),
    KEY `idx_crm_contact_email` (`email`),
    KEY `idx_crm_contact_company` (`company`),
    KEY `idx_crm_contact_score` (`score`),
    KEY `idx_crm_contact_assigned` (`assigned_to`),
    KEY `idx_crm_contact_created` (`created_at`),
    KEY `idx_crm_contact_last_activity` (`last_activity_at`),
    CONSTRAINT `fk_crm_contact_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_crm_contact_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_crm_contact_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_crm_contact_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- CRM Contact Tag Relation Table
-- ============================================================
-- Many-to-many relationship between contacts and tags.

CREATE TABLE IF NOT EXISTS `crm_contact_tag_relation` (
    `contact_id` INT(11) NOT NULL,
    `tag_id` INT(11) NOT NULL,
    `created_at` INT(11) NOT NULL,
    PRIMARY KEY (`contact_id`, `tag_id`),
    KEY `idx_crm_tag_rel_tag` (`tag_id`),
    CONSTRAINT `fk_crm_tag_rel_contact` FOREIGN KEY (`contact_id`) REFERENCES `crm_contact` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_crm_tag_rel_tag` FOREIGN KEY (`tag_id`) REFERENCES `crm_contact_tag` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- CRM Contact Activity Table
-- ============================================================
-- Activity log for contacts: calls, emails, meetings, notes, etc.

CREATE TABLE IF NOT EXISTS `crm_contact_activity` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `contact_id` INT(11) NOT NULL,
    `deal_id` INT(11) DEFAULT NULL COMMENT 'Link to deal if activity is deal-related',
    `type` ENUM('note','call','email','meeting','task','order','payment','other') NOT NULL DEFAULT 'note',
    `direction` ENUM('inbound','outbound','internal') DEFAULT 'internal' COMMENT 'For calls/emails',
    `subject` VARCHAR(255) DEFAULT NULL,
    `description` TEXT,
    `outcome` VARCHAR(100) DEFAULT NULL COMMENT 'Call outcome, meeting result, etc.',
    `scheduled_at` INT(11) DEFAULT NULL COMMENT 'For scheduled activities',
    `completed_at` INT(11) DEFAULT NULL,
    `duration_minutes` INT(11) DEFAULT NULL COMMENT 'For calls/meetings',
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Pin important activities',
    `entity_type` VARCHAR(50) DEFAULT NULL COMMENT 'Related entity type: Order, Invoice, etc.',
    `entity_id` INT(11) DEFAULT NULL COMMENT 'Related entity ID',
    `metadata` JSON COMMENT 'Additional activity data',
    `created_by` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_crm_activity_contact` (`contact_id`),
    KEY `idx_crm_activity_deal` (`deal_id`),
    KEY `idx_crm_activity_type` (`type`),
    KEY `idx_crm_activity_scheduled` (`scheduled_at`),
    KEY `idx_crm_activity_created` (`created_at`),
    KEY `idx_crm_activity_entity` (`entity_type`, `entity_id`),
    CONSTRAINT `fk_crm_activity_contact` FOREIGN KEY (`contact_id`) REFERENCES `crm_contact` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_crm_activity_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- CRM Deal Table
-- ============================================================
-- Sales deals/opportunities with pipeline stages.
-- Tracks potential revenue and sales progress.

CREATE TABLE IF NOT EXISTS `crm_deal` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `contact_id` INT(11) NOT NULL,
    `name` VARCHAR(255) NOT NULL COMMENT 'Deal/opportunity name',
    `value` DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Expected deal value',
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `stage` ENUM('lead','qualified','proposal','negotiation','won','lost') NOT NULL DEFAULT 'lead',
    `probability` TINYINT(3) NOT NULL DEFAULT 50 COMMENT 'Win probability 0-100%',
    `expected_close_date` DATE DEFAULT NULL,
    `actual_close_date` DATE DEFAULT NULL,
    `source` VARCHAR(100) DEFAULT NULL COMMENT 'Deal source/channel',
    `description` TEXT,
    `lost_reason` VARCHAR(255) DEFAULT NULL COMMENT 'Reason if lost',
    `product_ids` JSON COMMENT 'Related product IDs',
    `assigned_to` INT(11) DEFAULT NULL COMMENT 'Sales rep assigned',
    `last_activity_at` INT(11) DEFAULT NULL,
    `won_value` DECIMAL(12,2) DEFAULT NULL COMMENT 'Actual value if won',
    `metadata` JSON,
    `created_by` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_crm_deal_org` (`organization_id`),
    KEY `idx_crm_deal_contact` (`contact_id`),
    KEY `idx_crm_deal_stage` (`stage`),
    KEY `idx_crm_deal_assigned` (`assigned_to`),
    KEY `idx_crm_deal_expected_close` (`expected_close_date`),
    KEY `idx_crm_deal_created` (`created_at`),
    CONSTRAINT `fk_crm_deal_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_crm_deal_contact` FOREIGN KEY (`contact_id`) REFERENCES `crm_contact` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_crm_deal_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_crm_deal_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add deal_id foreign key to activity table
ALTER TABLE `crm_contact_activity`
    ADD CONSTRAINT `fk_crm_activity_deal` FOREIGN KEY (`deal_id`) REFERENCES `crm_deal` (`id`) ON DELETE SET NULL;

-- ============================================================
-- Community Table
-- ============================================================
-- Communities within organizations for discussions, files, and messaging.
-- Supports configurable features per community.

CREATE TABLE IF NOT EXISTS `community` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `meta_title` VARCHAR(255) DEFAULT NULL COMMENT 'SEO meta title',
    `meta_description` VARCHAR(500) DEFAULT NULL COMMENT 'SEO meta description',
    `meta_keywords` VARCHAR(255) DEFAULT NULL COMMENT 'SEO meta keywords',
    `cover_image` VARCHAR(500) DEFAULT NULL,
    `icon` VARCHAR(50) DEFAULT NULL COMMENT 'Emoji or icon class',
    `color` VARCHAR(7) DEFAULT '#0d6efd' COMMENT 'Theme color',
    `type` ENUM('public','private','secret') NOT NULL DEFAULT 'public',
    `join_policy` ENUM('open','approval','invite') NOT NULL DEFAULT 'open',
    `features` JSON COMMENT 'Enabled features: discussions, files, events, messaging',
    `settings` JSON COMMENT 'Community-specific settings',
    `member_count` INT(11) NOT NULL DEFAULT 0,
    `post_count` INT(11) NOT NULL DEFAULT 0,
    `organization_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Member organizations count',
    `channel_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Channels count',
    `status` TINYINT(1) NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=inactive, 10=active',
    `created_by` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_community_org_slug` (`organization_id`, `slug`),
    KEY `idx_community_status` (`status`),
    KEY `idx_community_type` (`type`),
    KEY `idx_community_created` (`created_at`),
    CONSTRAINT `fk_community_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Community Member Table
-- ============================================================
-- Membership records with roles and permissions.

CREATE TABLE IF NOT EXISTS `community_member` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `community_id` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `role` ENUM('owner','admin','moderator','member') NOT NULL DEFAULT 'member',
    `status` ENUM('active','pending','muted','banned') NOT NULL DEFAULT 'active',
    `notifications` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Receive notifications',
    `joined_at` INT(11) NOT NULL,
    `approved_by` INT(11) DEFAULT NULL,
    `approved_at` INT(11) DEFAULT NULL,
    `last_visited_at` INT(11) DEFAULT NULL,
    `post_count` INT(11) NOT NULL DEFAULT 0,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_community_member_unique` (`community_id`, `user_id`),
    KEY `idx_community_member_user` (`user_id`),
    KEY `idx_community_member_role` (`role`),
    KEY `idx_community_member_status` (`status`),
    CONSTRAINT `fk_community_member_community` FOREIGN KEY (`community_id`) REFERENCES `community` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_member_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_member_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Community Post Table
-- ============================================================
-- Discussion posts and threads within communities.

CREATE TABLE IF NOT EXISTS `community_post` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `community_id` INT(11) NOT NULL,
    `channel_id` INT(11) DEFAULT NULL COMMENT 'Channel for this post',
    `user_id` INT(11) NOT NULL,
    `parent_id` INT(11) DEFAULT NULL COMMENT 'For threaded replies',
    `type` ENUM('discussion','question','announcement','poll','file') NOT NULL DEFAULT 'discussion',
    `title` VARCHAR(255) DEFAULT NULL COMMENT 'For top-level posts',
    `content` TEXT NOT NULL,
    `content_html` TEXT COMMENT 'Rendered HTML',
    `attachments` JSON COMMENT 'File attachments',
    `poll_data` JSON COMMENT 'Poll options and votes if type=poll',
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `is_locked` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'No more replies',
    `like_count` INT(11) NOT NULL DEFAULT 0,
    `reply_count` INT(11) NOT NULL DEFAULT 0,
    `view_count` INT(11) NOT NULL DEFAULT 0,
    `last_reply_at` INT(11) DEFAULT NULL,
    `last_reply_by` INT(11) DEFAULT NULL,
    `status` ENUM('published','pending','hidden','deleted') NOT NULL DEFAULT 'published',
    `moderated_by` INT(11) DEFAULT NULL,
    `moderated_at` INT(11) DEFAULT NULL,
    `moderation_reason` VARCHAR(255) DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_community_post_community` (`community_id`),
    KEY `idx_community_post_channel` (`channel_id`),
    KEY `idx_community_post_user` (`user_id`),
    KEY `idx_community_post_parent` (`parent_id`),
    KEY `idx_community_post_type` (`type`),
    KEY `idx_community_post_status` (`status`),
    KEY `idx_community_post_pinned` (`is_pinned`),
    KEY `idx_community_post_created` (`created_at`),
    KEY `idx_community_post_last_reply` (`last_reply_at`),
    CONSTRAINT `fk_community_post_community` FOREIGN KEY (`community_id`) REFERENCES `community` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_post_channel` FOREIGN KEY (`channel_id`) REFERENCES `community_channel` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_community_post_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_post_parent` FOREIGN KEY (`parent_id`) REFERENCES `community_post` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_post_last_reply_by` FOREIGN KEY (`last_reply_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Community Post Like Table
-- ============================================================
-- Likes/reactions on posts.

CREATE TABLE IF NOT EXISTS `community_post_like` (
    `post_id` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `reaction` VARCHAR(20) NOT NULL DEFAULT 'like' COMMENT 'like, love, helpful, etc.',
    `created_at` INT(11) NOT NULL,
    PRIMARY KEY (`post_id`, `user_id`),
    KEY `idx_community_like_user` (`user_id`),
    CONSTRAINT `fk_community_like_post` FOREIGN KEY (`post_id`) REFERENCES `community_post` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_like_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Community Message Table
-- ============================================================
-- Private messages between community members.

CREATE TABLE IF NOT EXISTS `community_message` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `community_id` INT(11) DEFAULT NULL COMMENT 'NULL for org-wide messaging',
    `sender_id` INT(11) NOT NULL,
    `recipient_id` INT(11) NOT NULL,
    `thread_id` INT(11) DEFAULT NULL COMMENT 'Group messages by conversation',
    `subject` VARCHAR(255) DEFAULT NULL,
    `content` TEXT NOT NULL,
    `attachments` JSON,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` INT(11) DEFAULT NULL,
    `sender_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    `recipient_deleted` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_community_msg_community` (`community_id`),
    KEY `idx_community_msg_sender` (`sender_id`),
    KEY `idx_community_msg_recipient` (`recipient_id`),
    KEY `idx_community_msg_thread` (`thread_id`),
    KEY `idx_community_msg_read` (`is_read`),
    KEY `idx_community_msg_created` (`created_at`),
    CONSTRAINT `fk_community_msg_community` FOREIGN KEY (`community_id`) REFERENCES `community` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_community_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_msg_recipient` FOREIGN KEY (`recipient_id`) REFERENCES `user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Community Organization Table
-- ============================================================
-- Organizations as members of communities (B2B community model).
-- Allows multiple companies to join a community managed by owner organization.

CREATE TABLE IF NOT EXISTS `community_organization` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `community_id` INT(11) NOT NULL,
    `organization_id` INT(11) NOT NULL,
    `role` ENUM('sponsor','partner','member') NOT NULL DEFAULT 'member',
    `tier` TINYINT(3) NOT NULL DEFAULT 1 COMMENT '1=basic, 2=plus, 3=premium',
    `permissions` JSON COMMENT 'Custom permissions for this org',
    `settings` JSON COMMENT 'Org-specific settings in this community',
    `member_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Denormalized: users from this org',
    `invited_by` INT(11) DEFAULT NULL,
    `invited_at` INT(11) DEFAULT NULL,
    `approved_by` INT(11) DEFAULT NULL,
    `approved_at` INT(11) DEFAULT NULL,
    `joined_at` INT(11) DEFAULT NULL,
    `expires_at` INT(11) DEFAULT NULL COMMENT 'For time-limited memberships',
    `status` TINYINT(3) NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=pending, 10=active',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_community_org_unique` (`community_id`, `organization_id`),
    KEY `idx_community_org_org` (`organization_id`),
    KEY `idx_community_org_status` (`status`),
    KEY `idx_community_org_role` (`role`),
    CONSTRAINT `fk_community_org_community_id` FOREIGN KEY (`community_id`) REFERENCES `community` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_org_org_id` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_org_invited_by` FOREIGN KEY (`invited_by`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_community_org_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Community Channel Table
-- ============================================================
-- Dedicated spaces/channels within a community.
-- Can be community-wide or organization-specific.

CREATE TABLE IF NOT EXISTS `community_channel` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `community_id` INT(11) NOT NULL,
    `organization_id` INT(11) DEFAULT NULL COMMENT 'NULL = community-wide channel',
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `description` TEXT,
    `icon` VARCHAR(50) DEFAULT NULL,
    `color` VARCHAR(7) DEFAULT NULL,
    `type` ENUM('discussion','announcements','files','events') NOT NULL DEFAULT 'discussion',
    `visibility` ENUM('public','members','org_only','private') NOT NULL DEFAULT 'members',
    `settings` JSON,
    `post_count` INT(11) NOT NULL DEFAULT 0,
    `last_post_at` INT(11) DEFAULT NULL,
    `last_post_by` INT(11) DEFAULT NULL,
    `is_default` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Default channel for org',
    `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `status` TINYINT(3) NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=inactive, 10=active',
    `created_by` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_channel_slug` (`community_id`, `slug`),
    KEY `idx_channel_org` (`organization_id`),
    KEY `idx_channel_visibility` (`visibility`),
    KEY `idx_channel_status` (`status`),
    KEY `idx_channel_sort` (`sort_order`),
    CONSTRAINT `fk_channel_community` FOREIGN KEY (`community_id`) REFERENCES `community` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_channel_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_channel_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_channel_last_post_by` FOREIGN KEY (`last_post_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Community Organization Invitation Table
-- ============================================================
-- Invitations for organizations to join communities.

CREATE TABLE IF NOT EXISTS `community_organization_invitation` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `community_id` INT(11) NOT NULL,
    `organization_id` INT(11) NOT NULL,
    `role` ENUM('sponsor','partner','member') NOT NULL DEFAULT 'member',
    `token` VARCHAR(64) NOT NULL,
    `message` TEXT,
    `invited_by` INT(11) NOT NULL,
    `expires_at` INT(11) NOT NULL,
    `accepted_at` INT(11) DEFAULT NULL,
    `declined_at` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_org_invite_token` (`token`),
    KEY `idx_org_invite_community` (`community_id`),
    KEY `idx_org_invite_org` (`organization_id`),
    CONSTRAINT `fk_org_invite_community` FOREIGN KEY (`community_id`) REFERENCES `community` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_org_invite_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_org_invite_invited_by` FOREIGN KEY (`invited_by`) REFERENCES `user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Affiliate Table
-- ============================================================
-- Affiliate/referral accounts for tracking referrals and commissions.

CREATE TABLE IF NOT EXISTS `affiliate` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `user_id` INT(11) NOT NULL,
    `code` VARCHAR(50) NOT NULL COMMENT 'Unique referral code',
    `status` ENUM('pending','active','suspended','terminated') NOT NULL DEFAULT 'pending',
    `commission_rate` DECIMAL(5,2) NOT NULL DEFAULT 10.00 COMMENT 'Percentage',
    `commission_type` ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
    `fixed_amount` DECIMAL(10,2) DEFAULT NULL COMMENT 'If commission_type=fixed',
    `cookie_days` INT(11) NOT NULL DEFAULT 30 COMMENT 'Attribution window',
    `payment_method` VARCHAR(50) DEFAULT NULL COMMENT 'paypal, bank_transfer, etc.',
    `payment_details` JSON COMMENT 'PayPal email, bank details, etc.',
    `minimum_payout` DECIMAL(10,2) NOT NULL DEFAULT 50.00,
    `total_clicks` INT(11) NOT NULL DEFAULT 0,
    `total_conversions` INT(11) NOT NULL DEFAULT 0,
    `total_earned` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `total_paid` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `pending_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `approved_at` INT(11) DEFAULT NULL,
    `approved_by` INT(11) DEFAULT NULL,
    `notes` TEXT COMMENT 'Admin notes',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_affiliate_code` (`code`),
    KEY `idx_affiliate_org` (`organization_id`),
    KEY `idx_affiliate_user` (`user_id`),
    KEY `idx_affiliate_status` (`status`),
    KEY `idx_affiliate_created` (`created_at`),
    CONSTRAINT `fk_affiliate_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_affiliate_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_affiliate_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Affiliate Click Table
-- ============================================================
-- Tracks referral link clicks for attribution.

CREATE TABLE IF NOT EXISTS `affiliate_click` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `affiliate_id` INT(11) NOT NULL,
    `landing_page` VARCHAR(500) DEFAULT NULL,
    `referrer` VARCHAR(500) DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` VARCHAR(255) DEFAULT NULL,
    `country` VARCHAR(2) DEFAULT NULL,
    `converted` TINYINT(1) NOT NULL DEFAULT 0,
    `conversion_id` INT(11) DEFAULT NULL COMMENT 'Order or subscription ID',
    `conversion_type` VARCHAR(50) DEFAULT NULL COMMENT 'order, subscription, signup',
    `converted_at` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_affiliate_click_affiliate` (`affiliate_id`),
    KEY `idx_affiliate_click_ip` (`ip_address`),
    KEY `idx_affiliate_click_converted` (`converted`),
    KEY `idx_affiliate_click_created` (`created_at`),
    CONSTRAINT `fk_affiliate_click_affiliate` FOREIGN KEY (`affiliate_id`) REFERENCES `affiliate` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Affiliate Commission Table
-- ============================================================
-- Earned commissions from referral conversions.

CREATE TABLE IF NOT EXISTS `affiliate_commission` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `affiliate_id` INT(11) NOT NULL,
    `click_id` INT(11) DEFAULT NULL,
    `order_id` INT(11) DEFAULT NULL,
    `subscription_id` INT(11) DEFAULT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `order_amount` DECIMAL(12,2) NOT NULL COMMENT 'Original order/subscription amount',
    `commission_rate` DECIMAL(5,2) NOT NULL,
    `commission_amount` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `status` ENUM('pending','approved','rejected','paid') NOT NULL DEFAULT 'pending',
    `approved_at` INT(11) DEFAULT NULL,
    `approved_by` INT(11) DEFAULT NULL,
    `rejection_reason` VARCHAR(255) DEFAULT NULL,
    `payout_id` INT(11) DEFAULT NULL COMMENT 'Link to payout when paid',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_affiliate_comm_affiliate` (`affiliate_id`),
    KEY `idx_affiliate_comm_click` (`click_id`),
    KEY `idx_affiliate_comm_order` (`order_id`),
    KEY `idx_affiliate_comm_subscription` (`subscription_id`),
    KEY `idx_affiliate_comm_status` (`status`),
    KEY `idx_affiliate_comm_payout` (`payout_id`),
    KEY `idx_affiliate_comm_created` (`created_at`),
    CONSTRAINT `fk_affiliate_comm_affiliate` FOREIGN KEY (`affiliate_id`) REFERENCES `affiliate` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_affiliate_comm_click` FOREIGN KEY (`click_id`) REFERENCES `affiliate_click` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_affiliate_comm_order` FOREIGN KEY (`order_id`) REFERENCES `shop_order` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_affiliate_comm_subscription` FOREIGN KEY (`subscription_id`) REFERENCES `subscription` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_affiliate_comm_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Affiliate Payout Table
-- ============================================================
-- Affiliate payout records.

CREATE TABLE IF NOT EXISTS `affiliate_payout` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `affiliate_id` INT(11) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `payment_method` VARCHAR(50) NOT NULL,
    `payment_details` JSON COMMENT 'Transaction details',
    `transaction_id` VARCHAR(255) DEFAULT NULL COMMENT 'External transaction reference',
    `status` ENUM('pending','processing','completed','failed') NOT NULL DEFAULT 'pending',
    `processed_at` INT(11) DEFAULT NULL,
    `processed_by` INT(11) DEFAULT NULL,
    `notes` TEXT,
    `failure_reason` VARCHAR(255) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_affiliate_payout_affiliate` (`affiliate_id`),
    KEY `idx_affiliate_payout_status` (`status`),
    KEY `idx_affiliate_payout_created` (`created_at`),
    CONSTRAINT `fk_affiliate_payout_affiliate` FOREIGN KEY (`affiliate_id`) REFERENCES `affiliate` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_affiliate_payout_processed_by` FOREIGN KEY (`processed_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add payout_id foreign key to commission table
ALTER TABLE `affiliate_commission`
    ADD CONSTRAINT `fk_affiliate_comm_payout` FOREIGN KEY (`payout_id`) REFERENCES `affiliate_payout` (`id`) ON DELETE SET NULL;

-- ============================================================
-- Variables - Entity-Scoped Custom Fields
-- ============================================================
-- This system allows defining custom fields/metadata for different
-- entity types (users, organizations, communities).
--
-- Unlike system_setting (global config), variables are per-entity-instance.
-- Example: User #5 can have newsletter_frequency = "weekly"
-- ============================================================

CREATE TABLE IF NOT EXISTS `variable` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `variable_key` VARCHAR(100) NOT NULL COMMENT 'Unique key within entity_type (snake_case)',
    `entity_type` VARCHAR(50) NOT NULL COMMENT 'Entity type: user, organization, community, etc.',
    `data_type` VARCHAR(20) NOT NULL DEFAULT 'string' COMMENT 'Data type for validation and UI',
    `name` VARCHAR(255) NOT NULL COMMENT 'Display name',
    `description` TEXT COMMENT 'Help text shown to users',
    `placeholder` VARCHAR(255) DEFAULT NULL COMMENT 'Placeholder text for input fields',
    `default_value` TEXT COMMENT 'Default value (JSON encoded if complex)',
    `options` JSON COMMENT 'For select/radio: [{"value": "x", "label": "X"}]',
    `validation_rules` JSON COMMENT 'Yii2 validation rules: [["string", {"max": 255}], ["email"]]',
    `ui_config` JSON COMMENT 'UI hints: {"widget": "textarea", "rows": 5, "cssClass": "custom"}',
    `variable_group` VARCHAR(50) NOT NULL DEFAULT 'general' COMMENT 'Group for organization',
    `view_roles` JSON COMMENT 'Roles that can view: ["user", "admin"] or null for all',
    `edit_roles` JSON COMMENT 'Roles that can edit: ["admin"] or null for self/owner',
    `show_in_settings` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Show in entity settings page',
    `show_in_admin` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Show in admin panel',
    `is_required` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Required field flag',
    `is_system` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Prevent deletion',
    `is_encrypted` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Encrypt value in storage',
    `sort_order` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order within group',
    `status` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0=disabled, 1=active',
    `created_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    `updated_at` INT(11) NOT NULL,
    `updated_by` INT(11) DEFAULT NULL,
    `deleted_at` INT(11) DEFAULT NULL COMMENT 'Soft delete timestamp',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_variable_key_entity` (`variable_key`, `entity_type`, `deleted_at`),
    KEY `idx_variable_entity_type` (`entity_type`),
    KEY `idx_variable_group` (`variable_group`),
    KEY `idx_variable_status` (`status`),
    KEY `idx_variable_deleted` (`deleted_at`),
    KEY `idx_variable_sort` (`entity_type`, `variable_group`, `sort_order`),
    KEY `idx_variable_settings` (`entity_type`, `show_in_settings`, `status`),
    KEY `fk_variable_created_by` (`created_by`),
    KEY `fk_variable_updated_by` (`updated_by`),
    CONSTRAINT `fk_variable_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_variable_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Variable definitions for entity-scoped custom fields';

CREATE TABLE IF NOT EXISTS `variable_value` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `variable_id` INT(11) NOT NULL COMMENT 'Reference to variable definition',
    `entity_type` VARCHAR(50) NOT NULL COMMENT 'Denormalized for faster queries',
    `entity_id` INT(11) NOT NULL COMMENT 'ID of the entity (user_id, org_id, etc.)',
    `value` TEXT COMMENT 'Stored value (JSON encoded if complex, encrypted if variable.is_encrypted)',
    `created_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    `updated_at` INT(11) NOT NULL,
    `updated_by` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_variable_value_entity` (`variable_id`, `entity_type`, `entity_id`),
    KEY `idx_variable_value_entity` (`entity_type`, `entity_id`),
    KEY `idx_variable_value_variable` (`variable_id`),
    KEY `fk_variable_value_created_by` (`created_by`),
    CONSTRAINT `fk_variable_value_variable` FOREIGN KEY (`variable_id`) REFERENCES `variable` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_variable_value_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Entity-specific variable values';

-- ============================================================
-- Marketing Pixel Tracking
-- ============================================================
-- Stores marketing pixel configurations for tracking (Facebook, GA4, GTM, etc.)
-- Each pixel can be mapped to a cookie consent category for GDPR compliance
-- Managed via admin panel at /admin/pixels

CREATE TABLE IF NOT EXISTS `pixel` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL COMMENT 'Display name for admin reference',
    `provider` VARCHAR(50) NOT NULL COMMENT 'Provider type: facebook, ga4, gtm, tiktok, linkedin, pinterest, twitter, snapchat, klaviyo, criteo, bing, reddit, custom',
    `pixel_id` VARCHAR(255) DEFAULT NULL COMMENT 'Provider-specific pixel/measurement ID',
    `consent_category` VARCHAR(50) NOT NULL DEFAULT 'marketing' COMMENT 'Cookie consent category: analytics, marketing, none',
    `script_head` TEXT DEFAULT NULL COMMENT 'Custom script to inject in <head> (for custom provider)',
    `script_body` TEXT DEFAULT NULL COMMENT 'Custom script to inject before </body> (for custom provider)',
    `config` JSON DEFAULT NULL COMMENT 'Additional provider-specific configuration',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Enable/disable this pixel',
    `environment` VARCHAR(20) NOT NULL DEFAULT 'production' COMMENT 'Environment: production, staging, development, all',
    `sort_order` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order in admin (lower = first)',
    `status` TINYINT NOT NULL DEFAULT 10 COMMENT '0=deleted, 5=draft, 10=active',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_pixel_status` (`status`),
    KEY `idx_pixel_active` (`is_active`, `status`),
    KEY `idx_pixel_provider` (`provider`),
    KEY `idx_pixel_sort` (`sort_order`),
    CONSTRAINT `fk_pixel_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Marketing pixel tracking configurations';

-- ============================================================
-- Email Campaign Tables
-- ============================================================
-- Email marketing campaigns for organizations and site-wide communications
-- Supports manual and scheduled sending, block-based content editor,
-- multi-source audience targeting (subscribers, CRM contacts, users)
-- Managed via admin panel at /admin/campaigns

-- Email Campaign - Main campaign entity
DROP TABLE IF EXISTS `email_campaign`;

CREATE TABLE `email_campaign` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL COMMENT 'NULL for site-wide campaigns, set for org campaigns',
    `name` VARCHAR(255) NOT NULL COMMENT 'Internal campaign name',
    `subject` VARCHAR(255) NOT NULL COMMENT 'Email subject line',
    `preview_text` VARCHAR(255) DEFAULT NULL COMMENT 'Email preview/preheader text',
    `from_name` VARCHAR(255) DEFAULT NULL COMMENT 'Sender name (overrides org/site default)',
    `from_email` VARCHAR(255) DEFAULT NULL COMMENT 'Sender email (overrides org/site default)',
    `reply_to` VARCHAR(255) DEFAULT NULL COMMENT 'Reply-to email address',
    `content_blocks` JSON DEFAULT NULL COMMENT 'Editor.js block-based content structure',
    `content_html` MEDIUMTEXT DEFAULT NULL COMMENT 'Compiled HTML content (cached)',
    `content_text` MEDIUMTEXT DEFAULT NULL COMMENT 'Plain text version for email clients',
    `linked_entity_type` VARCHAR(50) DEFAULT NULL COMMENT 'Auto-populate from: event, product, content',
    `linked_entity_id` INT(11) DEFAULT NULL COMMENT 'ID of linked entity for auto-population',
    `type` ENUM('manual', 'scheduled', 'automated') NOT NULL DEFAULT 'manual' COMMENT 'Campaign type',
    `status` ENUM('draft', 'scheduled', 'sending', 'sent', 'paused', 'cancelled') NOT NULL DEFAULT 'draft' COMMENT 'Campaign status',
    `scheduled_at` INT(11) DEFAULT NULL COMMENT 'Unix timestamp for scheduled send',
    `started_at` INT(11) DEFAULT NULL COMMENT 'Unix timestamp when sending began',
    `completed_at` INT(11) DEFAULT NULL COMMENT 'Unix timestamp when sending completed',
    `total_recipients` INT(11) NOT NULL DEFAULT 0 COMMENT 'Total recipients in campaign',
    `sent_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Successfully sent count',
    `failed_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Failed send count',
    `opened_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Unique opens count',
    `clicked_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Unique clicks count',
    `unsubscribed_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Unsubscribed from campaign',
    `bounced_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Bounced emails count',
    `settings` JSON DEFAULT NULL COMMENT 'Campaign settings: tracking options, etc.',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    `updated_by` INT(11) DEFAULT NULL,
    `deleted_at` INT(11) DEFAULT NULL COMMENT 'Soft delete timestamp',
    PRIMARY KEY (`id`),
    KEY `idx_campaign_organization` (`organization_id`),
    KEY `idx_campaign_status` (`status`),
    KEY `idx_campaign_type` (`type`),
    KEY `idx_campaign_scheduled` (`scheduled_at`),
    KEY `idx_campaign_created_by` (`created_by`),
    KEY `idx_campaign_deleted` (`deleted_at`),
    CONSTRAINT `fk_campaign_organization` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_campaign_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_campaign_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Email marketing campaigns';

-- Email Campaign List - Saved audience segments
DROP TABLE IF EXISTS `email_campaign_list`;

CREATE TABLE `email_campaign_list` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL COMMENT 'NULL for site-wide lists, set for org lists',
    `name` VARCHAR(255) NOT NULL COMMENT 'List name',
    `description` TEXT DEFAULT NULL COMMENT 'List description',
    `criteria` JSON DEFAULT NULL COMMENT 'Audience criteria: {"sources": ["subscribers"], "filters": {...}}',
    `recipient_count` INT(11) NOT NULL DEFAULT 0 COMMENT 'Cached recipient count',
    `last_synced_at` INT(11) DEFAULT NULL COMMENT 'Last time recipient count was synced',
    `status` TINYINT(1) NOT NULL DEFAULT 10 COMMENT '0=deleted, 10=active',
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_campaign_list_organization` (`organization_id`),
    KEY `idx_campaign_list_status` (`status`),
    KEY `idx_campaign_list_created_by` (`created_by`),
    CONSTRAINT `fk_campaign_list_organization` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_campaign_list_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Saved audience lists for email campaigns';

-- Email Campaign Recipient - Individual recipients with tracking
DROP TABLE IF EXISTS `email_campaign_recipient`;

CREATE TABLE `email_campaign_recipient` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `campaign_id` INT(11) NOT NULL COMMENT 'Parent campaign',
    `subscriber_id` INT(11) DEFAULT NULL COMMENT 'Link to subscriber (if from subscribers)',
    `contact_id` INT(11) DEFAULT NULL COMMENT 'Link to CRM contact (if from contacts)',
    `user_id` INT(11) DEFAULT NULL COMMENT 'Link to user (if from users)',
    `email` VARCHAR(255) NOT NULL COMMENT 'Recipient email at time of send',
    `name` VARCHAR(255) DEFAULT NULL COMMENT 'Recipient name at time of send',
    `merge_data` JSON DEFAULT NULL COMMENT 'Personalization data: {"first_name": "John", ...}',
    `status` ENUM('pending', 'queued', 'sent', 'failed', 'bounced', 'unsubscribed') NOT NULL DEFAULT 'pending' COMMENT 'Delivery status',
    `email_log_id` INT(11) DEFAULT NULL COMMENT 'Link to email_log for detailed tracking',
    `queued_at` INT(11) DEFAULT NULL COMMENT 'When added to send queue',
    `sent_at` INT(11) DEFAULT NULL COMMENT 'When email was sent',
    `opened_at` INT(11) DEFAULT NULL COMMENT 'First open timestamp',
    `clicked_at` INT(11) DEFAULT NULL COMMENT 'First click timestamp',
    `error_message` VARCHAR(500) DEFAULT NULL COMMENT 'Error message if failed',
    PRIMARY KEY (`id`),
    KEY `idx_recipient_campaign` (`campaign_id`),
    KEY `idx_recipient_status` (`status`),
    KEY `idx_recipient_email` (`email`),
    KEY `idx_recipient_subscriber` (`subscriber_id`),
    KEY `idx_recipient_contact` (`contact_id`),
    KEY `idx_recipient_user` (`user_id`),
    KEY `idx_recipient_email_log` (`email_log_id`),
    UNIQUE KEY `uk_campaign_email` (`campaign_id`, `email`),
    CONSTRAINT `fk_recipient_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `email_campaign` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_recipient_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscriber` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_recipient_contact` FOREIGN KEY (`contact_id`) REFERENCES `crm_contact` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_recipient_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_recipient_email_log` FOREIGN KEY (`email_log_id`) REFERENCES `email_log` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Campaign recipients with delivery tracking';

-- Email Campaign List Campaign - Many-to-many junction
DROP TABLE IF EXISTS `email_campaign_list_campaign`;

CREATE TABLE `email_campaign_list_campaign` (
    `campaign_id` INT(11) NOT NULL,
    `list_id` INT(11) NOT NULL,
    PRIMARY KEY (`campaign_id`, `list_id`),
    CONSTRAINT `fk_clc_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `email_campaign` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_clc_list` FOREIGN KEY (`list_id`) REFERENCES `email_campaign_list` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Campaign to list junction table';

-- ============================================================
-- RBAC Permissions - Email Campaigns
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
('manageCampaigns', 2, 'Full campaign management access', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('viewCampaigns', 2, 'View campaigns and statistics', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('createCampaign', 2, 'Create new campaigns', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('updateCampaign', 2, 'Edit existing campaigns', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('deleteCampaign', 2, 'Delete campaigns', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('sendCampaign', 2, 'Send or schedule campaigns', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('viewCampaignStats', 2, 'View campaign analytics', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('manageCampaignLists', 2, 'Manage audience lists', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- manageCampaigns includes all sub-permissions
INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('manageCampaigns', 'viewCampaigns'),
('manageCampaigns', 'createCampaign'),
('manageCampaigns', 'updateCampaign'),
('manageCampaigns', 'deleteCampaign'),
('manageCampaigns', 'sendCampaign'),
('manageCampaigns', 'viewCampaignStats'),
('manageCampaigns', 'manageCampaignLists');

-- Role assignments
INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('superadmin', 'manageCampaigns'),
('admin', 'manageCampaigns');

-- Moderators can view but not send
INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('moderator', 'viewCampaigns'),
('moderator', 'viewCampaignStats');

-- ============================================================
-- RBAC Permissions - Variables
-- ============================================================

INSERT INTO `auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
('manageVariables', 2, 'Manage variable definitions', NULL, NULL, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
('superadmin', 'manageVariables'),
('admin', 'manageVariables');

-- ============================================================
-- Initial Variable Data - Sample User Variables
-- ============================================================

INSERT INTO `variable` (`variable_key`, `entity_type`, `data_type`, `name`, `description`, `placeholder`, `default_value`, `options`, `validation_rules`, `variable_group`, `view_roles`, `edit_roles`, `show_in_settings`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
-- User preferences
('newsletter_frequency', 'user', 'select', 'Newsletter Frequency', 'How often would you like to receive our newsletter?', NULL, 'weekly', '[{"value": "daily", "label": "Daily"}, {"value": "weekly", "label": "Weekly"}, {"value": "monthly", "label": "Monthly"}, {"value": "never", "label": "Never"}]', NULL, 'preferences', NULL, NULL, 1, 1, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('phone_number', 'user', 'string', 'Phone Number', 'Your contact phone number', '+1 (555) 123-4567', NULL, NULL, '[["string", {"max": 20}]]', 'contact', NULL, NULL, 1, 2, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('bio', 'user', 'text', 'Bio', 'Tell us about yourself', 'A short bio about yourself...', NULL, NULL, '[["string", {"max": 500}]]', 'profile', NULL, NULL, 1, 3, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('birthday', 'user', 'date', 'Birthday', 'Your date of birth (optional)', NULL, NULL, NULL, NULL, 'profile', '["admin"]', NULL, 1, 4, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('receive_marketing', 'user', 'boolean', 'Marketing Emails', 'Receive promotional emails and offers', NULL, '0', NULL, NULL, 'preferences', NULL, NULL, 1, 5, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),

-- Organization variables
('tax_id', 'organization', 'string', 'Tax ID', 'Company tax identification number', 'XX-XXXXXXX', NULL, NULL, '[["string", {"max": 50}]]', 'billing', '["admin", "owner"]', '["owner"]', 1, 1, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('industry', 'organization', 'select', 'Industry', 'Primary industry sector', NULL, NULL, '[{"value": "technology", "label": "Technology"}, {"value": "healthcare", "label": "Healthcare"}, {"value": "finance", "label": "Finance"}, {"value": "retail", "label": "Retail"}, {"value": "manufacturing", "label": "Manufacturing"}, {"value": "other", "label": "Other"}]', NULL, 'profile', NULL, NULL, 1, 2, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
('company_size', 'organization', 'select', 'Company Size', 'Number of employees', NULL, NULL, '[{"value": "1-10", "label": "1-10"}, {"value": "11-50", "label": "11-50"}, {"value": "51-200", "label": "51-200"}, {"value": "201-500", "label": "201-500"}, {"value": "500+", "label": "500+"}]', NULL, 'profile', NULL, NULL, 1, 3, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- ============================================================
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- Setup Complete!
-- ============================================================
-- Database schema has been created successfully.
--
-- Next Steps:
-- 1. Update your .env file with database credentials
-- 2. Configure config/db.php to use .env variables
-- 3. Configure authManager in config/web.php
-- 4. Login with test credentials (superadmin/superadmin, admin/admin, etc.)
-- 5. For production: delete test users and create secure accounts!
--
-- Quick Commands:
--   Check RBAC: SELECT * FROM auth_item;
--   Check users: SELECT * FROM user;
--   Check assignments: SELECT * FROM auth_assignment;
--
-- Documentation: See CLAUDE.md for complete implementation guide
-- ============================================================
