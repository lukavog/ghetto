-- Database Schema (Compact Version)
-- 68 Tables - See db/schema-reference.md for documentation
-- For full schema with comments: db/schema.sql

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `user`;

CREATE TABLE `user` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `auth_key` VARCHAR(32) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `password_reset_token` VARCHAR(255) DEFAULT NULL,
  `email_verification_token` VARCHAR(255) DEFAULT NULL,
  `avatar_file_id` INT(11) DEFAULT NULL,
  `status` SMALLINT(6) NOT NULL DEFAULT 10,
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

DROP TABLE IF EXISTS `user_oauth`;

CREATE TABLE `user_oauth` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `provider` VARCHAR(50) NOT NULL,
  `provider_user_id` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) DEFAULT NULL,
  `username` VARCHAR(255) DEFAULT NULL,
  `access_token` TEXT DEFAULT NULL,
  `refresh_token` TEXT DEFAULT NULL,
  `token_expires_at` INT(11) DEFAULT NULL,
  `profile_data` TEXT DEFAULT NULL,
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `provider_user` (`provider`, `provider_user_id`),
  KEY `user_id` (`user_id`),
  KEY `provider` (`provider`),
  CONSTRAINT `user_oauth_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subscriber`;

CREATE TABLE `subscriber` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(255) NOT NULL,
  `user_id` INT(11) DEFAULT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 2,
  `verification_token` VARCHAR(255) DEFAULT NULL,
  `verified_at` INT(11) DEFAULT NULL,
  `unsubscribed_at` INT(11) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(500) DEFAULT NULL,
  `created_at` INT(11) NOT NULL,
  `created_ip` VARCHAR(45) DEFAULT NULL,
  `updated_at` INT(11) NOT NULL,
  `modified_ip` VARCHAR(45) DEFAULT NULL,
  `deleted_at` INT(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  KEY `deleted_at` (`deleted_at`),
  KEY `verified_at` (`verified_at`),
  CONSTRAINT `fk_subscriber_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `auth_rule`;

CREATE TABLE `auth_rule` (
  `name` VARCHAR(64) NOT NULL,
  `data` BLOB,
  `created_at` INT(11) DEFAULT NULL,
  `updated_at` INT(11) DEFAULT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `auth_item`;

CREATE TABLE `auth_item` (
  `name` VARCHAR(64) NOT NULL,
  `type` SMALLINT(6) NOT NULL,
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

DROP TABLE IF EXISTS `auth_item_child`;

CREATE TABLE `auth_item_child` (
  `parent` VARCHAR(64) NOT NULL,
  `child` VARCHAR(64) NOT NULL,
  PRIMARY KEY (`parent`,`child`),
  KEY `child` (`child`),
  CONSTRAINT `auth_item_child_ibfk_1` FOREIGN KEY (`parent`) REFERENCES `auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `auth_item_child_ibfk_2` FOREIGN KEY (`child`) REFERENCES `auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `auth_assignment`;

CREATE TABLE `auth_assignment` (
  `item_name` VARCHAR(64) NOT NULL,
  `user_id` VARCHAR(64) NOT NULL,
  `created_at` INT(11) DEFAULT NULL,
  PRIMARY KEY (`item_name`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `auth_assignment_ibfk_1` FOREIGN KEY (`item_name`) REFERENCES `auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `language`;

CREATE TABLE `language` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `lang_code` VARCHAR(10) NOT NULL,
  `enabled` TINYINT(1) DEFAULT 1,
  `is_default` TINYINT(1) DEFAULT 0,
  `sort_order` INT DEFAULT 0,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `translation`;

CREATE TABLE `translation` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `original_lang_code` VARCHAR(10) NOT NULL,
  `target_lang_code` VARCHAR(10) NOT NULL,
  `original_value` TEXT NOT NULL,
  `translated_value` TEXT NOT NULL,
  `method` ENUM('manual','google','ai','openai','anthropic','deepl') DEFAULT 'manual',
  `target` VARCHAR(100) NOT NULL,
  `target_id` INT(11) DEFAULT NULL,
  `column` VARCHAR(100) DEFAULT NULL,
  `created_at` DATETIME DEFAULT NULL,
  `created_by` INT(11) DEFAULT NULL,
  `created_ip` VARCHAR(45) DEFAULT NULL,
  `modified_at` DATETIME DEFAULT NULL,
  `updated_by` INT(11) DEFAULT NULL,
  `modified_ip` VARCHAR(45) DEFAULT NULL,
  `deleted_at` DATETIME DEFAULT NULL,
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

-- Initial Data - Test Users (4 users for role testing)
--
-- Test Credentials:
--   superadmin / superadmin  (Role: superadmin - Full system access)
--   admin / admin            (Role: admin - User and content management)
--   moderator / moderator    (Role: moderator - Content management only)
--   user / user              (Role: user - Basic access)
--
-- NOTE: These are TEST credentials for development/demo purposes.
--       For production, delete these users and create secure accounts!

-- Initial RBAC Data - Permissions

-- Initial RBAC Data - Roles

-- Role Hierarchy - Assign Permissions to Roles

-- Default Role Assignments - Assign roles to test users

-- Initial Language Data - Default Languages (EN, SL)

DROP TABLE IF EXISTS `system_setting`;

CREATE TABLE `system_setting` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT,
  `setting_type` ENUM('string','number','boolean','json','encrypted') NOT NULL DEFAULT 'string',
  `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general',
  `description` TEXT,
  `options` JSON,
  `is_public` TINYINT(1) NOT NULL DEFAULT 0,
  `is_system` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT(11) NOT NULL DEFAULT 0,
  `created_at` INT(11) DEFAULT NULL,
  `created_by` INT(11) DEFAULT NULL,
  `updated_at` INT(11) DEFAULT NULL,
  `updated_by` INT(11) DEFAULT NULL,
  `deleted_at` INT(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `idx_group` (`setting_group`),
  KEY `idx_public` (`is_public`),
  KEY `idx_deleted` (`deleted_at`),
  KEY `idx_system` (`is_system`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial System Settings

DROP TABLE IF EXISTS `activity_log`;

CREATE TABLE `activity_log` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(50) DEFAULT NULL,
  `entity_id` INT(11) DEFAULT NULL,
  `old_value` TEXT DEFAULT NULL,
  `new_value` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `referrer` VARCHAR(255) DEFAULT NULL,
  `metadata` TEXT DEFAULT NULL,
  `created_at` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_entity` (`entity_type`, `entity_id`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `activity_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `email_template`;

CREATE TABLE `email_template` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `template_key` VARCHAR(100) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `body_html` TEXT NOT NULL,
  `body_text` TEXT DEFAULT NULL,
  `placeholders` TEXT DEFAULT NULL,
  `lang_code` VARCHAR(10) DEFAULT 'en',
  `description` TEXT DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `is_system` TINYINT(1) DEFAULT 0,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `email_log`;

CREATE TABLE `email_log` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `tracking_id` VARCHAR(36) NOT NULL,
  `template_key` VARCHAR(100) DEFAULT NULL,
  `recipient_email` VARCHAR(255) NOT NULL,
  `recipient_name` VARCHAR(255) DEFAULT NULL,
  `user_id` INT(11) DEFAULT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 0,
  `opened_at` INT(11) DEFAULT NULL,
  `open_count` INT(11) NOT NULL DEFAULT 0,
  `last_opened_at` INT(11) DEFAULT NULL,
  `opened_ip` VARCHAR(45) DEFAULT NULL,
  `opened_user_agent` VARCHAR(255) DEFAULT NULL,
  `clicked_at` INT(11) DEFAULT NULL,
  `click_count` INT(11) NOT NULL DEFAULT 0,
  `error_message` TEXT DEFAULT NULL,
  `metadata` JSON DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_email_log_tracking_id` (`tracking_id`),
  KEY `idx_email_log_recipient_email` (`recipient_email`),
  KEY `idx_email_log_user_id` (`user_id`),
  KEY `idx_email_log_template_key` (`template_key`),
  KEY `idx_email_log_status` (`status`),
  KEY `idx_email_log_created_at` (`created_at`),
  CONSTRAINT `email_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `notification`;

CREATE TABLE `notification` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `type` VARCHAR(20) NOT NULL DEFAULT 'info',
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT,
  `icon` VARCHAR(100) DEFAULT NULL,
  `action_url` VARCHAR(500) DEFAULT NULL,
  `source` VARCHAR(100) DEFAULT 'system',
  `read_at` INT(11) DEFAULT NULL,
  `dismissed_at` INT(11) DEFAULT NULL,
  `created_at` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_read_at` (`read_at`),
  KEY `idx_dismissed_at` (`dismissed_at`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_type` (`type`),
  CONSTRAINT `notification_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `file`;

CREATE TABLE `file` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) DEFAULT NULL,
  `filename` VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(100) NOT NULL,
  `size` INT(11) NOT NULL,
  `path` VARCHAR(500) NOT NULL,
  `type` VARCHAR(50) NOT NULL DEFAULT 'document',
  `entity_type` VARCHAR(50) DEFAULT NULL,
  `entity_id` INT(11) DEFAULT NULL,
  `is_public` TINYINT(1) NOT NULL DEFAULT 1,
  `metadata` TEXT DEFAULT NULL,
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `deleted_at` INT(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_type` (`type`),
  KEY `idx_entity` (`entity_type`, `entity_id`),
  KEY `idx_deleted` (`deleted_at`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `file_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `content_type`;

CREATE TABLE `content_type` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `label` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `icon` VARCHAR(50) DEFAULT 'fas fa-file-alt',
  `description` TEXT,
  `default_blocks` JSON,
  `allowed_blocks` JSON,
  `settings` JSON,
  `sort_order` INT(11) DEFAULT 0,
  `status` SMALLINT(6) NOT NULL DEFAULT 10,
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_name` (`name`),
  UNIQUE KEY `idx_slug` (`slug`),
  KEY `idx_status` (`status`),
  KEY `idx_sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `content_category`;

CREATE TABLE `content_category` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `content_type_id` INT(11) DEFAULT NULL,
  `parent_id` INT(11) DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `image` VARCHAR(255) DEFAULT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` VARCHAR(500) DEFAULT NULL,
  `meta_keywords` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT(11) DEFAULT 0,
  `status` SMALLINT(6) NOT NULL DEFAULT 10,
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `deleted_at` INT(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_slug_type` (`slug`, `content_type_id`, `deleted_at`),
  KEY `idx_parent` (`parent_id`),
  KEY `idx_content_type` (`content_type_id`),
  KEY `idx_status` (`status`),
  KEY `idx_deleted` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `content_tag`;

CREATE TABLE `content_tag` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` VARCHAR(500) DEFAULT NULL,
  `usage_count` INT(11) DEFAULT 0,
  `created_at` INT(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_slug` (`slug`),
  KEY `idx_usage` (`usage_count`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `content`;

CREATE TABLE `content` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `content_type_id` INT(11) NOT NULL,
  `category_id` INT(11) DEFAULT NULL,
  `author_id` INT(11) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `excerpt` TEXT,
  `featured_image` VARCHAR(255) DEFAULT NULL,
  `blocks` JSON NOT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` VARCHAR(255) DEFAULT NULL,
  `meta_keywords` VARCHAR(255) DEFAULT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
  `is_featured` TINYINT(1) DEFAULT 0,
  `allow_comments` TINYINT(1) DEFAULT 1,
  `view_count` INT(11) DEFAULT 0,
  `reading_time` SMALLINT(6) DEFAULT NULL,
  `published_at` INT(11) DEFAULT NULL,
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `created_by` INT(11) DEFAULT NULL,
  `updated_by` INT(11) DEFAULT NULL,
  `deleted_at` INT(11) DEFAULT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `content_comment`;

CREATE TABLE `content_comment` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `content_id` INT(11) NOT NULL,
  `parent_id` INT(11) DEFAULT NULL,
  `user_id` INT(11) DEFAULT NULL,
  `author_name` VARCHAR(100) DEFAULT NULL,
  `author_email` VARCHAR(255) DEFAULT NULL,
  `body` TEXT NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `deleted_at` INT(11) DEFAULT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial Content Types (Default Templates)

-- Initial Content Categories (Sample)

-- Initial Content Tags (Sample)

-- Sample Blog Posts

-- Sample News Articles

-- Sample FAQ Items

-- Content-Tag Relations

-- Content RBAC Permissions

-- Assign content permissions to roles

DROP TABLE IF EXISTS `content_event`;

CREATE TABLE `content_event` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `content_id` INT(11) NOT NULL,
  `start_datetime` DATETIME NOT NULL,
  `end_datetime` DATETIME DEFAULT NULL,
  `timezone` VARCHAR(50) DEFAULT 'Europe/Ljubljana',
  `location_name` VARCHAR(255) DEFAULT NULL,
  `location_address` VARCHAR(500) DEFAULT NULL,
  `location_city` VARCHAR(100) DEFAULT NULL,
  `location_country` VARCHAR(100) DEFAULT NULL,
  `location_lat` DECIMAL(10,8) DEFAULT NULL,
  `location_lng` DECIMAL(11,8) DEFAULT NULL,
  `is_online` TINYINT(1) NOT NULL DEFAULT 0,
  `online_url` VARCHAR(500) DEFAULT NULL,
  `online_platform` VARCHAR(50) DEFAULT NULL,
  `visibility` ENUM('public','unlisted','private') NOT NULL DEFAULT 'public',
  `password` VARCHAR(255) DEFAULT NULL,
  `registration_type` ENUM('open','approval','invite_only','disabled') NOT NULL DEFAULT 'open',
  `registration_deadline` DATETIME DEFAULT NULL,
  `capacity` INT(11) DEFAULT NULL,
  `waitlist_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `post_register_message` TEXT,
  `attendee_instructions` TEXT,
  `instructions_reveal` ENUM('immediately','24h_before','1h_before','on_checkin') NOT NULL DEFAULT 'immediately',
  `registration_questions` JSON,
  `seat_layout_id` INT(11) DEFAULT NULL,
  `organizer_name` VARCHAR(255) DEFAULT NULL,
  `organizer_email` VARCHAR(255) DEFAULT NULL,
  `organizer_phone` VARCHAR(50) DEFAULT NULL,
  `event_status` ENUM('scheduled','postponed','cancelled','completed') NOT NULL DEFAULT 'scheduled',
  `cancellation_reason` TEXT,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `content_event_ticket`;

CREATE TABLE `content_event_ticket` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `event_id` INT(11) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `type` ENUM('free','fixed','donation','exchange') NOT NULL DEFAULT 'free',
  `price` DECIMAL(10,2) DEFAULT NULL,
  `currency` VARCHAR(3) DEFAULT 'EUR',
  `min_donation` DECIMAL(10,2) DEFAULT NULL,
  `exchange_description` TEXT,
  `quantity_total` INT(11) DEFAULT NULL,
  `quantity_sold` INT(11) NOT NULL DEFAULT 0,
  `per_order_min` INT(11) NOT NULL DEFAULT 1,
  `per_order_max` INT(11) DEFAULT NULL,
  `available_from` DATETIME DEFAULT NULL,
  `available_until` DATETIME DEFAULT NULL,
  `requires_approval` TINYINT(1) NOT NULL DEFAULT 0,
  `visibility` ENUM('visible','hidden','invite_only') NOT NULL DEFAULT 'visible',
  `invite_code` VARCHAR(50) DEFAULT NULL,
  `seat_category_id` INT(11) DEFAULT NULL,
  `sort_order` INT(11) NOT NULL DEFAULT 0,
  `status` SMALLINT(6) NOT NULL DEFAULT 10,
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
    REFERENCES `content_event` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `content_event_registration`;

CREATE TABLE `content_event_registration` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `event_id` INT(11) NOT NULL,
  `ticket_id` INT(11) NOT NULL,
  `user_id` INT(11) DEFAULT NULL,
  `guest_name` VARCHAR(100) DEFAULT NULL,
  `guest_email` VARCHAR(255) DEFAULT NULL,
  `guest_phone` VARCHAR(50) DEFAULT NULL,
  `quantity` INT(11) NOT NULL DEFAULT 1,
  `status` ENUM('pending','confirmed','waitlist','cancelled','attended','no_show') NOT NULL DEFAULT 'pending',
  `payment_status` ENUM('na','pending','paid','refunded','failed') NOT NULL DEFAULT 'na',
  `payment_method` VARCHAR(50) DEFAULT NULL,
  `payment_reference` VARCHAR(255) DEFAULT NULL,
  `amount_paid` DECIMAL(10,2) DEFAULT NULL,
  `currency` VARCHAR(3) DEFAULT 'EUR',
  `custom_answers` JSON,
  `seat_id` INT(11) DEFAULT NULL,
  `confirmation_token` VARCHAR(64) DEFAULT NULL,
  `confirmation_sent_at` INT(11) DEFAULT NULL,
  `confirmed_at` INT(11) DEFAULT NULL,
  `check_in_token` VARCHAR(32) DEFAULT NULL,
  `checked_in_at` INT(11) DEFAULT NULL,
  `checked_in_by` INT(11) DEFAULT NULL,
  `notes` TEXT,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `cancelled_at` INT(11) DEFAULT NULL,
  `cancellation_reason` TEXT,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `event_seat_layout`;

CREATE TABLE `event_seat_layout` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `layout_type` ENUM('grid','tables') NOT NULL DEFAULT 'grid',
  `layout_data` JSON,
  `default_categories` JSON,
  `total_seats` INT(11) NOT NULL DEFAULT 0,
  `rows` INT(11) DEFAULT NULL,
  `columns` INT(11) DEFAULT NULL,
  `is_template` TINYINT(1) NOT NULL DEFAULT 1,
  `status` SMALLINT(6) NOT NULL DEFAULT 10,
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `created_by` INT(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_layout_type` (`layout_type`),
  KEY `idx_is_template` (`is_template`),
  KEY `idx_status` (`status`),
  KEY `idx_created_by` (`created_by`),
  CONSTRAINT `fk_seat_layout_created_by` FOREIGN KEY (`created_by`)
    REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `event_seat_category`;

CREATE TABLE `event_seat_category` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `layout_id` INT(11) NOT NULL,
  `name` VARCHAR(50) NOT NULL,
  `color` VARCHAR(7) NOT NULL DEFAULT '#3498db',
  `sort_order` INT(11) NOT NULL DEFAULT 0,
  `status` SMALLINT(6) NOT NULL DEFAULT 10,
  PRIMARY KEY (`id`),
  KEY `idx_layout_id` (`layout_id`),
  KEY `idx_sort_order` (`sort_order`),
  CONSTRAINT `fk_seat_category_layout` FOREIGN KEY (`layout_id`)
    REFERENCES `event_seat_layout` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `event_seat`;

CREATE TABLE `event_seat` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `layout_id` INT(11) NOT NULL,
  `category_id` INT(11) DEFAULT NULL,
  `label` VARCHAR(20) NOT NULL,
  `row_name` VARCHAR(10) DEFAULT NULL,
  `seat_number` INT(11) DEFAULT NULL,
  `x_position` INT(11) NOT NULL DEFAULT 0,
  `y_position` INT(11) NOT NULL DEFAULT 0,
  `is_blocked` TINYINT(1) NOT NULL DEFAULT 0,
  `is_accessible` TINYINT(1) NOT NULL DEFAULT 0,
  `status` SMALLINT(6) NOT NULL DEFAULT 10,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Event Content Type (Add to content_type table)

-- Event RBAC Permissions

-- Event Permissions (type=2)

-- Assign event permissions to roles

-- Superadmin gets all event permissions

-- Admin gets most event permissions

-- Moderator can create and manage own events

-- Sample Event Data

-- First, insert a sample event content item

-- Insert event metadata

-- Insert ticket types for the sample event

-- Second sample event: Online webinar (free)

DROP TABLE IF EXISTS `chatbot_analytics`;
DROP TABLE IF EXISTS `chatbot`;

CREATE TABLE `chatbot` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `system_prompt` TEXT NOT NULL,
  `welcome_message` TEXT,
  `display_type` ENUM('floating','embedded','fullpage') NOT NULL DEFAULT 'floating',
  `provider` ENUM('openai','anthropic') NOT NULL DEFAULT 'openai',
  `model` VARCHAR(100) DEFAULT NULL,
  `temperature` DECIMAL(2,1) NOT NULL DEFAULT 0.7,
  `max_tokens_response` INT(11) NOT NULL DEFAULT 500,
  `max_tokens_conversation` INT(11) NOT NULL DEFAULT 4000,
  `rate_limit_hour` INT(11) NOT NULL DEFAULT 30,
  `rate_limit_day` INT(11) NOT NULL DEFAULT 100,
  `content_awareness` JSON,
  `url_patterns` JSON,
  `allowed_roles` JSON,
  `position` JSON,
  `appearance` JSON,
  `sort_order` INT(11) NOT NULL DEFAULT 0,
  `status` SMALLINT(6) NOT NULL DEFAULT 10,
  `created_at` INT(11) NOT NULL,
  `updated_at` INT(11) NOT NULL,
  `created_by` INT(11) DEFAULT NULL,
  `updated_by` INT(11) DEFAULT NULL,
  `deleted_at` INT(11) DEFAULT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `chatbot_analytics` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `chatbot_id` INT(11) NOT NULL,
  `date` DATE NOT NULL,
  `session_count` INT(11) NOT NULL DEFAULT 0,
  `message_count` INT(11) NOT NULL DEFAULT 0,
  `user_message_count` INT(11) NOT NULL DEFAULT 0,
  `bot_message_count` INT(11) NOT NULL DEFAULT 0,
  `token_input_count` INT(11) NOT NULL DEFAULT 0,
  `token_output_count` INT(11) NOT NULL DEFAULT 0,
  `estimated_cost` DECIMAL(10,4) NOT NULL DEFAULT 0,
  `avg_response_time_ms` INT(11) DEFAULT NULL,
  `error_count` INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_chatbot_date` (`chatbot_id`, `date`),
  KEY `idx_date` (`date`),
  KEY `idx_chatbot_id` (`chatbot_id`),
  CONSTRAINT `fk_analytics_chatbot` FOREIGN KEY (`chatbot_id`)
    REFERENCES `chatbot` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ChatBot RBAC Permissions

-- Assign chatbot permissions to superadmin

-- Assign chatbot permissions to admin

-- RBAC Permissions - Organizations

-- RBAC Permissions - Payments

-- RBAC Permissions - Shop

-- RBAC Permissions - Invoicing

-- RBAC Permissions - Booking

-- RBAC Permissions - CRM

-- RBAC Permissions - Community

-- RBAC Permissions - Affiliates

-- Sample ChatBot Data

-- Stores customer testimonials/reviews for display on the website.
-- Can be managed via admin panel at /admin/testimonials

CREATE TABLE IF NOT EXISTS `testimonial` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `author_name` VARCHAR(100) NOT NULL,
    `author_title` VARCHAR(100) DEFAULT NULL,
    `author_company` VARCHAR(100) DEFAULT NULL,
    `author_image` VARCHAR(255) DEFAULT NULL,
    `content` TEXT NOT NULL,
    `rating` TINYINT DEFAULT NULL,
    `source` VARCHAR(50) DEFAULT NULL,
    `source_url` VARCHAR(500) DEFAULT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `status` TINYINT NOT NULL DEFAULT 10,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_testimonial_status` (`status`),
    KEY `idx_testimonial_featured` (`is_featured`, `status`),
    KEY `idx_testimonial_sort` (`sort_order`),
    CONSTRAINT `fk_testimonial_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Testimonials

-- Stores pricing plans/tiers for display on pricing pages.
-- Can be managed via admin panel at /admin/pricing

CREATE TABLE IF NOT EXISTS `pricing_plan` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `price` DECIMAL(10,2) DEFAULT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `billing_period` VARCHAR(20) NOT NULL DEFAULT 'month',
    `features` TEXT DEFAULT NULL,
    `cta_text` VARCHAR(100) DEFAULT NULL,
    `cta_url` VARCHAR(500) DEFAULT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `is_popular` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `status` TINYINT NOT NULL DEFAULT 10,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_pricing_slug` (`slug`),
    KEY `idx_pricing_status` (`status`),
    KEY `idx_pricing_sort` (`sort_order`),
    CONSTRAINT `fk_pricing_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Pricing Plans

-- Gallery albums (optional feature for organizing images/videos)

CREATE TABLE IF NOT EXISTS `gallery` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `cover_image` VARCHAR(500) DEFAULT NULL,
    `is_public` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `status` TINYINT NOT NULL DEFAULT 10,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_gallery_slug` (`slug`),
    KEY `idx_gallery_status` (`status`),
    KEY `idx_gallery_sort` (`sort_order`),
    CONSTRAINT `fk_gallery_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Gallery items (images/videos within galleries)

CREATE TABLE IF NOT EXISTS `gallery_item` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `gallery_id` INT(11) DEFAULT NULL,
    `file_id` INT(11) DEFAULT NULL,
    `type` ENUM('image', 'video') NOT NULL DEFAULT 'image',
    `url` VARCHAR(500) DEFAULT NULL,
    `video_provider` VARCHAR(50) DEFAULT NULL,
    `video_id` VARCHAR(100) DEFAULT NULL,
    `thumbnail_url` VARCHAR(500) DEFAULT NULL,
    `caption` VARCHAR(500) DEFAULT NULL,
    `alt_text` VARCHAR(255) DEFAULT NULL,
    `is_public` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `status` TINYINT NOT NULL DEFAULT 10,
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

-- Core entity for SaaS multi-tenancy. Organizations can have subscriptions,
-- members with different roles, and own resources like products, content, etc.
-- Managed via admin panel at /admin/organizations

CREATE TABLE IF NOT EXISTS `organization` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `logo_file_id` INT(11) DEFAULT NULL,
    `email` VARCHAR(255) DEFAULT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `website` VARCHAR(255) DEFAULT NULL,
    `description` TEXT,
    `address` JSON,
    `meta_title` VARCHAR(255) DEFAULT NULL,
    `meta_description` VARCHAR(500) DEFAULT NULL,
    `meta_keywords` VARCHAR(255) DEFAULT NULL,
    `timezone` VARCHAR(50) DEFAULT 'UTC',
    `currency` VARCHAR(3) DEFAULT 'EUR',
    `locale` VARCHAR(10) DEFAULT 'en',
    `settings` JSON,
    `features` JSON,
    `subscription_plan_id` INT(11) DEFAULT NULL,
    `subscription_status` ENUM('trialing','active','past_due','canceled','unpaid') DEFAULT 'trialing',
    `subscription_ends_at` INT(11) DEFAULT NULL,
    `stripe_customer_id` VARCHAR(255) DEFAULT NULL,
    `stripe_subscription_id` VARCHAR(255) DEFAULT NULL,
    `trial_ends_at` INT(11) DEFAULT NULL,
    `status` SMALLINT(6) NOT NULL DEFAULT 10,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    `deleted_at` INT(11) DEFAULT NULL,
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

-- Links users to organizations with role-based access.
-- Supports: owner (full control), admin, member, billing (payment only)

CREATE TABLE IF NOT EXISTS `organization_member` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `role` ENUM('owner','admin','member','billing') NOT NULL DEFAULT 'member',
    `title` VARCHAR(100) DEFAULT NULL,
    `permissions` JSON,
    `invited_by` INT(11) DEFAULT NULL,
    `invited_at` INT(11) DEFAULT NULL,
    `joined_at` INT(11) DEFAULT NULL,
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

-- Manages pending invitations to join organizations.
-- Token-based acceptance/decline with expiration.

CREATE TABLE IF NOT EXISTS `organization_invitation` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `role` ENUM('owner','admin','member','billing') NOT NULL DEFAULT 'member',
    `token` VARCHAR(64) NOT NULL,
    `message` TEXT,
    `invited_by` INT(11) NOT NULL,
    `expires_at` INT(11) NOT NULL,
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

-- Stores payment provider configurations (Stripe, PayPal, etc.)
-- Supports both platform-level and organization-level providers.

CREATE TABLE IF NOT EXISTS `payment_provider` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `provider` ENUM('stripe','paypal','manual') NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `is_default` TINYINT(1) NOT NULL DEFAULT 0,
    `is_test_mode` TINYINT(1) NOT NULL DEFAULT 1,
    `config` JSON,
    `supported_currencies` JSON,
    `supported_methods` JSON,
    `webhook_secret` VARCHAR(255) DEFAULT NULL,
    `status` SMALLINT(6) NOT NULL DEFAULT 10,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_provider_org` (`organization_id`),
    KEY `idx_provider_type` (`provider`),
    KEY `idx_provider_status` (`status`),
    KEY `idx_provider_default` (`is_default`),
    CONSTRAINT `fk_provider_organization` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Logs all payment transactions for audit and tracking.
-- Links to orders, subscriptions, bookings via entity_type/entity_id.

CREATE TABLE IF NOT EXISTS `payment_transaction` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `provider_id` INT(11) NOT NULL,
    `external_id` VARCHAR(255) DEFAULT NULL,
    `type` ENUM('payment','refund','subscription','payout') NOT NULL DEFAULT 'payment',
    `status` ENUM('pending','processing','succeeded','failed','canceled','refunded','partially_refunded') NOT NULL DEFAULT 'pending',
    `amount` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `fee` DECIMAL(10,2) DEFAULT NULL,
    `net_amount` DECIMAL(10,2) DEFAULT NULL,
    `payment_method` VARCHAR(50) DEFAULT NULL,
    `payment_method_details` JSON,
    `description` VARCHAR(500) DEFAULT NULL,
    `metadata` JSON,
    `entity_type` VARCHAR(50) DEFAULT NULL,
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

-- Logs all incoming webhooks from payment providers for debugging.

CREATE TABLE IF NOT EXISTS `payment_webhook_log` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `provider` VARCHAR(50) NOT NULL,
    `event_type` VARCHAR(100) NOT NULL,
    `event_id` VARCHAR(255) DEFAULT NULL,
    `payload` MEDIUMTEXT NOT NULL,
    `processed` TINYINT(1) NOT NULL DEFAULT 0,
    `process_result` TEXT,
    `created_at` INT(11) NOT NULL,
    `processed_at` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_webhook_provider_event` (`provider`, `event_type`),
    KEY `idx_webhook_event_id` (`event_id`),
    KEY `idx_webhook_processed` (`processed`),
    KEY `idx_webhook_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hierarchical categories for shop products.
-- Supports nested categories with parent_id.

CREATE TABLE IF NOT EXISTS `product_category` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `parent_id` INT(11) DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `image` VARCHAR(500) DEFAULT NULL,
    `meta_title` VARCHAR(255) DEFAULT NULL,
    `meta_description` VARCHAR(500) DEFAULT NULL,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
    `product_count` INT(11) NOT NULL DEFAULT 0,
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

-- Main products table supporting physical, digital, and service types.
-- Features: variants, inventory tracking, SEO, digital downloads.

CREATE TABLE IF NOT EXISTS `product` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `category_id` INT(11) DEFAULT NULL,
    `sku` VARCHAR(100) DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `short_description` VARCHAR(500) DEFAULT NULL,
    `description` TEXT,
    `type` ENUM('physical','digital','service') NOT NULL DEFAULT 'physical',
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `compare_price` DECIMAL(10,2) DEFAULT NULL,
    `cost_price` DECIMAL(10,2) DEFAULT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `tax_rate` DECIMAL(5,2) DEFAULT NULL,
    `tax_included` TINYINT(1) NOT NULL DEFAULT 1,
    `track_inventory` TINYINT(1) NOT NULL DEFAULT 0,
    `quantity` INT(11) NOT NULL DEFAULT 0,
    `low_stock_threshold` INT(11) DEFAULT 5,
    `allow_backorder` TINYINT(1) NOT NULL DEFAULT 0,
    `weight` DECIMAL(10,3) DEFAULT NULL,
    `length` DECIMAL(10,2) DEFAULT NULL,
    `width` DECIMAL(10,2) DEFAULT NULL,
    `height` DECIMAL(10,2) DEFAULT NULL,
    `images` JSON,
    `featured_image` VARCHAR(500) DEFAULT NULL,
    `digital_file` VARCHAR(500) DEFAULT NULL,
    `download_limit` INT(11) DEFAULT NULL,
    `download_expiry` INT(11) DEFAULT NULL,
    `service_duration` INT(11) DEFAULT NULL,
    `has_variants` TINYINT(1) NOT NULL DEFAULT 0,
    `variant_options` JSON,
    `attributes` JSON,
    `meta_title` VARCHAR(255) DEFAULT NULL,
    `meta_description` VARCHAR(500) DEFAULT NULL,
    `meta_keywords` VARCHAR(255) DEFAULT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
    `sales_count` INT(11) NOT NULL DEFAULT 0,
    `view_count` INT(11) NOT NULL DEFAULT 0,
    `average_rating` DECIMAL(3,2) DEFAULT NULL,
    `review_count` INT(11) NOT NULL DEFAULT 0,
    `status` SMALLINT(6) NOT NULL DEFAULT 10,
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

-- Product variants for different sizes, colors, etc.
-- Each variant can have its own price, SKU, and inventory.

CREATE TABLE IF NOT EXISTS `product_variant` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `product_id` INT(11) NOT NULL,
    `sku` VARCHAR(100) DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL,
    `options` JSON NOT NULL,
    `price` DECIMAL(10,2) DEFAULT NULL,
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

-- Shopping cart items. Links to user_id for logged-in users
-- or session_id for guests. Cart persists across sessions.

CREATE TABLE IF NOT EXISTS `cart` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `user_id` INT(11) DEFAULT NULL,
    `session_id` VARCHAR(64) DEFAULT NULL,
    `product_id` INT(11) NOT NULL,
    `variant_id` INT(11) DEFAULT NULL,
    `quantity` INT(11) NOT NULL DEFAULT 1,
    `price` DECIMAL(10,2) NOT NULL,
    `options` JSON,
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

-- Customer orders with shipping, billing, and payment info.
-- Status workflow: pending → processing → shipped → delivered/completed.

CREATE TABLE IF NOT EXISTS `shop_order` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `order_number` VARCHAR(50) NOT NULL,
    `user_id` INT(11) DEFAULT NULL,
    `customer_email` VARCHAR(255) NOT NULL,
    `customer_name` VARCHAR(255) DEFAULT NULL,
    `customer_phone` VARCHAR(50) DEFAULT NULL,
    `billing_address` JSON NOT NULL,
    `shipping_address` JSON,
    `shipping_method` VARCHAR(100) DEFAULT NULL,
    `shipping_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `subtotal` DECIMAL(10,2) NOT NULL,
    `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `coupon_code` VARCHAR(50) DEFAULT NULL,
    `coupon_id` INT(11) DEFAULT NULL,
    `payment_status` ENUM('pending','paid','partially_paid','refunded','failed') NOT NULL DEFAULT 'pending',
    `payment_method` VARCHAR(50) DEFAULT NULL,
    `transaction_id` INT(11) DEFAULT NULL,
    `status` ENUM('pending','confirmed','processing','shipped','delivered','completed','canceled','refunded') NOT NULL DEFAULT 'pending',
    `notes` TEXT,
    `admin_notes` TEXT,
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

-- Line items for each order. Stores snapshot of product data
-- at time of purchase (price, name) for historical accuracy.

CREATE TABLE IF NOT EXISTS `shop_order_item` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `order_id` INT(11) NOT NULL,
    `product_id` INT(11) DEFAULT NULL,
    `variant_id` INT(11) DEFAULT NULL,
    `sku` VARCHAR(100) DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL,
    `variant_name` VARCHAR(255) DEFAULT NULL,
    `quantity` INT(11) NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10,2) NOT NULL,
    `discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `tax_rate` DECIMAL(5,2) DEFAULT NULL,
    `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `subtotal` DECIMAL(10,2) NOT NULL,
    `total` DECIMAL(10,2) NOT NULL,
    `options` JSON,
    `type` ENUM('physical','digital','service') NOT NULL DEFAULT 'physical',
    `digital_file` VARCHAR(500) DEFAULT NULL,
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

-- Discount coupons and promotional codes.
-- Supports percentage, fixed amount, and free shipping discounts.

CREATE TABLE IF NOT EXISTS `shop_coupon` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `code` VARCHAR(50) NOT NULL,
    `name` VARCHAR(255) DEFAULT NULL,
    `description` TEXT,
    `type` ENUM('percentage','fixed','free_shipping') NOT NULL DEFAULT 'percentage',
    `value` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) DEFAULT 'EUR',
    `minimum_order` DECIMAL(10,2) DEFAULT NULL,
    `maximum_discount` DECIMAL(10,2) DEFAULT NULL,
    `usage_limit` INT(11) DEFAULT NULL,
    `usage_limit_per_user` INT(11) DEFAULT 1,
    `used_count` INT(11) NOT NULL DEFAULT 0,
    `applies_to` ENUM('all','categories','products') NOT NULL DEFAULT 'all',
    `applicable_ids` JSON,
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

-- Invoices for billing. Can be standalone or linked to orders.
-- Supports recurring invoices from subscriptions.

CREATE TABLE IF NOT EXISTS `invoice` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `invoice_number` VARCHAR(50) NOT NULL,
    `reference` VARCHAR(100) DEFAULT NULL,
    `user_id` INT(11) DEFAULT NULL,
    `order_id` INT(11) DEFAULT NULL,
    `subscription_id` INT(11) DEFAULT NULL,
    `customer_email` VARCHAR(255) NOT NULL,
    `customer_name` VARCHAR(255) DEFAULT NULL,
    `customer_company` VARCHAR(255) DEFAULT NULL,
    `customer_tax_id` VARCHAR(50) DEFAULT NULL,
    `billing_address` JSON NOT NULL,
    `subtotal` DECIMAL(10,2) NOT NULL,
    `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `paid_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `due_amount` DECIMAL(10,2) NOT NULL,
    `status` ENUM('draft','sent','viewed','paid','partially_paid','overdue','canceled','void') NOT NULL DEFAULT 'draft',
    `notes` TEXT,
    `terms` TEXT,
    `footer` TEXT,
    `issue_date` INT(11) NOT NULL,
    `due_date` INT(11) DEFAULT NULL,
    `sent_at` INT(11) DEFAULT NULL,
    `viewed_at` INT(11) DEFAULT NULL,
    `paid_at` INT(11) DEFAULT NULL,
    `canceled_at` INT(11) DEFAULT NULL,
    `pdf_path` VARCHAR(500) DEFAULT NULL,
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

-- Line items for invoices.

CREATE TABLE IF NOT EXISTS `invoice_item` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `invoice_id` INT(11) NOT NULL,
    `product_id` INT(11) DEFAULT NULL,
    `description` VARCHAR(500) NOT NULL,
    `quantity` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
    `unit` VARCHAR(20) DEFAULT NULL,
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

-- Payment records for invoices. Supports partial payments.

CREATE TABLE IF NOT EXISTS `invoice_payment` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `invoice_id` INT(11) NOT NULL,
    `transaction_id` INT(11) DEFAULT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `method` VARCHAR(50) NOT NULL,
    `reference` VARCHAR(255) DEFAULT NULL,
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

-- Recurring subscriptions for products or services.
-- Integrated with Stripe subscriptions for automatic billing.

CREATE TABLE IF NOT EXISTS `subscription` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `user_id` INT(11) NOT NULL,
    `product_id` INT(11) DEFAULT NULL,
    `plan_name` VARCHAR(255) NOT NULL,
    `external_id` VARCHAR(255) DEFAULT NULL,
    `external_customer_id` VARCHAR(255) DEFAULT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `interval` ENUM('day','week','month','year') NOT NULL DEFAULT 'month',
    `interval_count` INT(11) NOT NULL DEFAULT 1,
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

-- Bookable services with duration, pricing, and capacity settings.
-- Links to products for integrated shop experience.

CREATE TABLE IF NOT EXISTS `booking_service` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `product_id` INT(11) DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `short_description` VARCHAR(500) DEFAULT NULL,
    `description` TEXT,
    `meta_title` VARCHAR(255) DEFAULT NULL,
    `meta_description` VARCHAR(500) DEFAULT NULL,
    `meta_keywords` VARCHAR(255) DEFAULT NULL,
    `duration` INT(11) NOT NULL,
    `buffer_before` INT(11) NOT NULL DEFAULT 0,
    `buffer_after` INT(11) NOT NULL DEFAULT 0,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `price_type` ENUM('fixed','hourly','free','donation') NOT NULL DEFAULT 'fixed',
    `min_price` DECIMAL(10,2) DEFAULT NULL,
    `max_participants` INT(11) NOT NULL DEFAULT 1,
    `min_advance` INT(11) NOT NULL DEFAULT 0,
    `max_advance` INT(11) NOT NULL DEFAULT 720,
    `cancellation_policy` ENUM('flexible','moderate','strict','none') NOT NULL DEFAULT 'flexible',
    `cancellation_hours` INT(11) NOT NULL DEFAULT 24,
    `requires_confirmation` TINYINT(1) NOT NULL DEFAULT 0,
    `requires_payment` TINYINT(1) NOT NULL DEFAULT 0,
    `deposit_amount` DECIMAL(10,2) DEFAULT NULL,
    `color` VARCHAR(7) DEFAULT NULL,
    `image` VARCHAR(500) DEFAULT NULL,
    `location` VARCHAR(500) DEFAULT NULL,
    `location_type` ENUM('physical','online','hybrid') NOT NULL DEFAULT 'physical',
    `online_meeting_url` VARCHAR(500) DEFAULT NULL,
    `notification_email` VARCHAR(255) DEFAULT NULL,
    `confirmation_message` TEXT,
    `reminder_hours` JSON,
    `custom_questions` JSON,
    `metadata` JSON,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
    `status` SMALLINT(6) NOT NULL DEFAULT 10,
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

-- Weekly recurring availability schedules for services.
-- Each row represents one time slot on a specific weekday.

CREATE TABLE IF NOT EXISTS `booking_availability` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `service_id` INT(11) NOT NULL,
    `day_of_week` TINYINT(1) NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `max_participants` INT(11) DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `valid_from` DATE DEFAULT NULL,
    `valid_until` DATE DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_availability_service` (`service_id`),
    KEY `idx_availability_day` (`day_of_week`),
    KEY `idx_availability_active` (`is_active`),
    KEY `idx_availability_valid` (`valid_from`, `valid_until`),
    CONSTRAINT `fk_availability_service` FOREIGN KEY (`service_id`) REFERENCES `booking_service` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Exceptions to regular availability: holidays, special hours, blocked dates.
-- Can represent closures or modified hours on specific dates.

CREATE TABLE IF NOT EXISTS `booking_exception` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `service_id` INT(11) DEFAULT NULL,
    `organization_id` INT(11) DEFAULT NULL,
    `date` DATE NOT NULL,
    `type` ENUM('closed','modified','special') NOT NULL DEFAULT 'closed',
    `reason` VARCHAR(255) DEFAULT NULL,
    `start_time` TIME DEFAULT NULL,
    `end_time` TIME DEFAULT NULL,
    `max_participants` INT(11) DEFAULT NULL,
    `all_day` TINYINT(1) NOT NULL DEFAULT 1,
    `is_recurring` TINYINT(1) NOT NULL DEFAULT 0,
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

-- Customer bookings/appointments for services.
-- Supports user and guest bookings with payment integration.

CREATE TABLE IF NOT EXISTS `booking` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `service_id` INT(11) NOT NULL,
    `booking_number` VARCHAR(50) NOT NULL,
    `user_id` INT(11) DEFAULT NULL,
    `customer_email` VARCHAR(255) NOT NULL,
    `customer_name` VARCHAR(255) NOT NULL,
    `customer_phone` VARCHAR(50) DEFAULT NULL,
    `customer_notes` TEXT,
    `custom_answers` JSON,
    `date` DATE NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `duration` INT(11) NOT NULL,
    `participants` INT(11) NOT NULL DEFAULT 1,
    `price` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `payment_status` ENUM('pending','paid','partially_paid','refunded','free') NOT NULL DEFAULT 'pending',
    `payment_method` VARCHAR(50) DEFAULT NULL,
    `transaction_id` INT(11) DEFAULT NULL,
    `deposit_paid` DECIMAL(10,2) DEFAULT NULL,
    `status` ENUM('pending','confirmed','canceled','completed','no_show','rescheduled') NOT NULL DEFAULT 'pending',
    `confirmation_token` VARCHAR(64) DEFAULT NULL,
    `confirmed_at` INT(11) DEFAULT NULL,
    `canceled_at` INT(11) DEFAULT NULL,
    `cancel_reason` VARCHAR(500) DEFAULT NULL,
    `canceled_by` ENUM('customer','admin','system') DEFAULT NULL,
    `refund_amount` DECIMAL(10,2) DEFAULT NULL,
    `completed_at` INT(11) DEFAULT NULL,
    `check_in_at` INT(11) DEFAULT NULL,
    `check_in_token` VARCHAR(64) DEFAULT NULL,
    `admin_notes` TEXT,
    `location` VARCHAR(500) DEFAULT NULL,
    `online_meeting_url` VARCHAR(500) DEFAULT NULL,
    `reminder_sent_at` INT(11) DEFAULT NULL,
    `feedback_sent_at` INT(11) DEFAULT NULL,
    `rating` TINYINT(1) DEFAULT NULL,
    `feedback` TEXT,
    `original_booking_id` INT(11) DEFAULT NULL,
    `rescheduled_to_id` INT(11) DEFAULT NULL,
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

-- Tags for categorizing and segmenting contacts.
-- Examples: VIP, Newsletter, Lead Source, etc.

CREATE TABLE IF NOT EXISTS `crm_contact_tag` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `color` VARCHAR(7) DEFAULT '#6c757d',
    `description` VARCHAR(255) DEFAULT NULL,
    `usage_count` INT(11) NOT NULL DEFAULT 0,
    `status` TINYINT(1) NOT NULL DEFAULT 10,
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

-- Main contact records for leads, customers, and partners.
-- Can link to user accounts and shop orders.

CREATE TABLE IF NOT EXISTS `crm_contact` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `user_id` INT(11) DEFAULT NULL,
    `type` ENUM('lead','customer','partner','vendor','other') NOT NULL DEFAULT 'lead',
    `status` ENUM('active','inactive','unsubscribed','bounced','deleted') NOT NULL DEFAULT 'active',
    `source` VARCHAR(100) DEFAULT NULL,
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
    `country` VARCHAR(2) DEFAULT NULL,
    `timezone` VARCHAR(50) DEFAULT NULL,
    `language` VARCHAR(5) DEFAULT NULL,
    `avatar_url` VARCHAR(500) DEFAULT NULL,
    `score` INT(11) NOT NULL DEFAULT 0,
    `lifetime_value` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `order_count` INT(11) NOT NULL DEFAULT 0,
    `last_order_at` INT(11) DEFAULT NULL,
    `last_contacted_at` INT(11) DEFAULT NULL,
    `last_activity_at` INT(11) DEFAULT NULL,
    `newsletter_subscribed` TINYINT(1) NOT NULL DEFAULT 0,
    `marketing_consent` TINYINT(1) NOT NULL DEFAULT 0,
    `gdpr_consent_at` INT(11) DEFAULT NULL,
    `notes` TEXT,
    `custom_fields` JSON,
    `social_profiles` JSON,
    `assigned_to` INT(11) DEFAULT NULL,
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

-- Activity log for contacts: calls, emails, meetings, notes, etc.

CREATE TABLE IF NOT EXISTS `crm_contact_activity` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `contact_id` INT(11) NOT NULL,
    `deal_id` INT(11) DEFAULT NULL,
    `type` ENUM('note','call','email','meeting','task','order','payment','other') NOT NULL DEFAULT 'note',
    `direction` ENUM('inbound','outbound','internal') DEFAULT 'internal',
    `subject` VARCHAR(255) DEFAULT NULL,
    `description` TEXT,
    `outcome` VARCHAR(100) DEFAULT NULL,
    `scheduled_at` INT(11) DEFAULT NULL,
    `completed_at` INT(11) DEFAULT NULL,
    `duration_minutes` INT(11) DEFAULT NULL,
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `entity_type` VARCHAR(50) DEFAULT NULL,
    `entity_id` INT(11) DEFAULT NULL,
    `metadata` JSON,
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

-- Sales deals/opportunities with pipeline stages.
-- Tracks potential revenue and sales progress.

CREATE TABLE IF NOT EXISTS `crm_deal` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `contact_id` INT(11) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `value` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `stage` ENUM('lead','qualified','proposal','negotiation','won','lost') NOT NULL DEFAULT 'lead',
    `probability` TINYINT(3) NOT NULL DEFAULT 50,
    `expected_close_date` DATE DEFAULT NULL,
    `actual_close_date` DATE DEFAULT NULL,
    `source` VARCHAR(100) DEFAULT NULL,
    `description` TEXT,
    `lost_reason` VARCHAR(255) DEFAULT NULL,
    `product_ids` JSON,
    `assigned_to` INT(11) DEFAULT NULL,
    `last_activity_at` INT(11) DEFAULT NULL,
    `won_value` DECIMAL(12,2) DEFAULT NULL,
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

-- Communities within organizations for discussions, files, and messaging.
-- Supports configurable features per community.

CREATE TABLE IF NOT EXISTS `community` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `meta_title` VARCHAR(255) DEFAULT NULL,
    `meta_description` VARCHAR(500) DEFAULT NULL,
    `meta_keywords` VARCHAR(255) DEFAULT NULL,
    `cover_image` VARCHAR(500) DEFAULT NULL,
    `icon` VARCHAR(50) DEFAULT NULL,
    `color` VARCHAR(7) DEFAULT '#0d6efd',
    `type` ENUM('public','private','secret') NOT NULL DEFAULT 'public',
    `join_policy` ENUM('open','approval','invite') NOT NULL DEFAULT 'open',
    `features` JSON,
    `settings` JSON,
    `member_count` INT(11) NOT NULL DEFAULT 0,
    `post_count` INT(11) NOT NULL DEFAULT 0,
    `status` TINYINT(1) NOT NULL DEFAULT 10,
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

-- Membership records with roles and permissions.

CREATE TABLE IF NOT EXISTS `community_member` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `community_id` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `role` ENUM('owner','admin','moderator','member') NOT NULL DEFAULT 'member',
    `status` ENUM('active','pending','muted','banned') NOT NULL DEFAULT 'active',
    `notifications` TINYINT(1) NOT NULL DEFAULT 1,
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

-- Discussion posts and threads within communities.

CREATE TABLE IF NOT EXISTS `community_post` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `community_id` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `parent_id` INT(11) DEFAULT NULL,
    `type` ENUM('discussion','question','announcement','poll','file') NOT NULL DEFAULT 'discussion',
    `title` VARCHAR(255) DEFAULT NULL,
    `content` TEXT NOT NULL,
    `content_html` TEXT,
    `attachments` JSON,
    `poll_data` JSON,
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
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
    KEY `idx_community_post_user` (`user_id`),
    KEY `idx_community_post_parent` (`parent_id`),
    KEY `idx_community_post_type` (`type`),
    KEY `idx_community_post_status` (`status`),
    KEY `idx_community_post_pinned` (`is_pinned`),
    KEY `idx_community_post_created` (`created_at`),
    KEY `idx_community_post_last_reply` (`last_reply_at`),
    CONSTRAINT `fk_community_post_community` FOREIGN KEY (`community_id`) REFERENCES `community` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_post_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_post_parent` FOREIGN KEY (`parent_id`) REFERENCES `community_post` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_post_last_reply_by` FOREIGN KEY (`last_reply_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Likes/reactions on posts.

CREATE TABLE IF NOT EXISTS `community_post_like` (
    `post_id` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `reaction` VARCHAR(20) NOT NULL DEFAULT 'like',
    `created_at` INT(11) NOT NULL,
    PRIMARY KEY (`post_id`, `user_id`),
    KEY `idx_community_like_user` (`user_id`),
    CONSTRAINT `fk_community_like_post` FOREIGN KEY (`post_id`) REFERENCES `community_post` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_community_like_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Private messages between community members.

CREATE TABLE IF NOT EXISTS `community_message` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `community_id` INT(11) DEFAULT NULL,
    `sender_id` INT(11) NOT NULL,
    `recipient_id` INT(11) NOT NULL,
    `thread_id` INT(11) DEFAULT NULL,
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

-- Affiliate/referral accounts for tracking referrals and commissions.

CREATE TABLE IF NOT EXISTS `affiliate` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `user_id` INT(11) NOT NULL,
    `code` VARCHAR(50) NOT NULL,
    `status` ENUM('pending','active','suspended','terminated') NOT NULL DEFAULT 'pending',
    `commission_rate` DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    `commission_type` ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
    `fixed_amount` DECIMAL(10,2) DEFAULT NULL,
    `cookie_days` INT(11) NOT NULL DEFAULT 30,
    `payment_method` VARCHAR(50) DEFAULT NULL,
    `payment_details` JSON,
    `minimum_payout` DECIMAL(10,2) NOT NULL DEFAULT 50.00,
    `total_clicks` INT(11) NOT NULL DEFAULT 0,
    `total_conversions` INT(11) NOT NULL DEFAULT 0,
    `total_earned` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `total_paid` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `pending_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `approved_at` INT(11) DEFAULT NULL,
    `approved_by` INT(11) DEFAULT NULL,
    `notes` TEXT,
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
    `conversion_id` INT(11) DEFAULT NULL,
    `conversion_type` VARCHAR(50) DEFAULT NULL,
    `converted_at` INT(11) DEFAULT NULL,
    `created_at` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_affiliate_click_affiliate` (`affiliate_id`),
    KEY `idx_affiliate_click_ip` (`ip_address`),
    KEY `idx_affiliate_click_converted` (`converted`),
    KEY `idx_affiliate_click_created` (`created_at`),
    CONSTRAINT `fk_affiliate_click_affiliate` FOREIGN KEY (`affiliate_id`) REFERENCES `affiliate` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Earned commissions from referral conversions.

CREATE TABLE IF NOT EXISTS `affiliate_commission` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `affiliate_id` INT(11) NOT NULL,
    `click_id` INT(11) DEFAULT NULL,
    `order_id` INT(11) DEFAULT NULL,
    `subscription_id` INT(11) DEFAULT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `order_amount` DECIMAL(12,2) NOT NULL,
    `commission_rate` DECIMAL(5,2) NOT NULL,
    `commission_amount` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `status` ENUM('pending','approved','rejected','paid') NOT NULL DEFAULT 'pending',
    `approved_at` INT(11) DEFAULT NULL,
    `approved_by` INT(11) DEFAULT NULL,
    `rejection_reason` VARCHAR(255) DEFAULT NULL,
    `payout_id` INT(11) DEFAULT NULL,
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

-- Affiliate payout records.

CREATE TABLE IF NOT EXISTS `affiliate_payout` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `affiliate_id` INT(11) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'EUR',
    `payment_method` VARCHAR(50) NOT NULL,
    `payment_details` JSON,
    `transaction_id` VARCHAR(255) DEFAULT NULL,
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

-- Variables - Entity-Scoped Custom Fields
-- This system allows defining custom fields/metadata for different
-- entity types (users, organizations, communities).
--
-- Unlike system_setting (global config), variables are per-entity-instance.
-- Example: User #5 can have newsletter_frequency = "weekly"

CREATE TABLE IF NOT EXISTS `variable` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `variable_key` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(50) NOT NULL,
    `data_type` VARCHAR(20) NOT NULL DEFAULT 'string',
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `placeholder` VARCHAR(255) DEFAULT NULL,
    `default_value` TEXT,
    `options` JSON,
    `validation_rules` JSON,
    `ui_config` JSON,
    `variable_group` VARCHAR(50) NOT NULL DEFAULT 'general',
    `view_roles` JSON,
    `edit_roles` JSON,
    `show_in_settings` TINYINT(1) NOT NULL DEFAULT 1,
    `show_in_admin` TINYINT(1) NOT NULL DEFAULT 1,
    `is_required` TINYINT(1) NOT NULL DEFAULT 0,
    `is_system` TINYINT(1) NOT NULL DEFAULT 0,
    `is_encrypted` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT(11) NOT NULL DEFAULT 0,
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    `updated_at` INT(11) NOT NULL,
    `updated_by` INT(11) DEFAULT NULL,
    `deleted_at` INT(11) DEFAULT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `variable_value` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `variable_id` INT(11) NOT NULL,
    `entity_type` VARCHAR(50) NOT NULL,
    `entity_id` INT(11) NOT NULL,
    `value` TEXT,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- RBAC Permissions - Variables

-- Initial Variable Data - Sample User Variables

-- ============================================================
-- EMAIL CAMPAIGN TABLES
-- ============================================================

DROP TABLE IF EXISTS `email_campaign_list_campaign`;
DROP TABLE IF EXISTS `email_campaign_recipient`;
DROP TABLE IF EXISTS `email_campaign_list`;
DROP TABLE IF EXISTS `email_campaign`;

CREATE TABLE `email_campaign` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `preview_text` VARCHAR(255) DEFAULT NULL,
    `from_name` VARCHAR(255) DEFAULT NULL,
    `from_email` VARCHAR(255) DEFAULT NULL,
    `reply_to` VARCHAR(255) DEFAULT NULL,
    `content_blocks` JSON,
    `content_html` LONGTEXT,
    `content_text` LONGTEXT,
    `linked_entity_type` VARCHAR(50) DEFAULT NULL,
    `linked_entity_id` INT(11) DEFAULT NULL,
    `type` ENUM('manual','scheduled','automated') NOT NULL DEFAULT 'manual',
    `status` ENUM('draft','scheduled','sending','sent','paused','cancelled') NOT NULL DEFAULT 'draft',
    `scheduled_at` DATETIME DEFAULT NULL,
    `started_at` DATETIME DEFAULT NULL,
    `completed_at` DATETIME DEFAULT NULL,
    `total_recipients` INT(11) NOT NULL DEFAULT 0,
    `sent_count` INT(11) NOT NULL DEFAULT 0,
    `failed_count` INT(11) NOT NULL DEFAULT 0,
    `opened_count` INT(11) NOT NULL DEFAULT 0,
    `clicked_count` INT(11) NOT NULL DEFAULT 0,
    `unsubscribed_count` INT(11) NOT NULL DEFAULT 0,
    `bounced_count` INT(11) NOT NULL DEFAULT 0,
    `settings` JSON,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    `updated_by` INT(11) DEFAULT NULL,
    `deleted_at` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_campaign_org` (`organization_id`),
    KEY `idx_campaign_status` (`status`),
    KEY `idx_campaign_type` (`type`),
    KEY `idx_campaign_scheduled` (`scheduled_at`),
    KEY `idx_campaign_deleted` (`deleted_at`),
    KEY `idx_campaign_entity` (`linked_entity_type`, `linked_entity_id`),
    CONSTRAINT `fk_campaign_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_campaign_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_campaign_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_campaign_list` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `organization_id` INT(11) DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `criteria` JSON,
    `recipient_count` INT(11) NOT NULL DEFAULT 0,
    `last_synced_at` DATETIME DEFAULT NULL,
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` INT(11) NOT NULL,
    `updated_at` INT(11) NOT NULL,
    `created_by` INT(11) DEFAULT NULL,
    `deleted_at` INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_campaign_list_org` (`organization_id`),
    KEY `idx_campaign_list_status` (`status`),
    KEY `idx_campaign_list_deleted` (`deleted_at`),
    CONSTRAINT `fk_campaign_list_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_campaign_list_created_by` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_campaign_recipient` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `campaign_id` INT(11) NOT NULL,
    `subscriber_id` INT(11) DEFAULT NULL,
    `contact_id` INT(11) DEFAULT NULL,
    `user_id` INT(11) DEFAULT NULL,
    `email` VARCHAR(255) NOT NULL,
    `name` VARCHAR(255) DEFAULT NULL,
    `merge_data` JSON,
    `status` ENUM('pending','queued','sent','failed','bounced','unsubscribed') NOT NULL DEFAULT 'pending',
    `email_log_id` INT(11) DEFAULT NULL,
    `queued_at` DATETIME DEFAULT NULL,
    `sent_at` DATETIME DEFAULT NULL,
    `opened_at` DATETIME DEFAULT NULL,
    `clicked_at` DATETIME DEFAULT NULL,
    `error_message` TEXT,
    PRIMARY KEY (`id`),
    KEY `idx_recipient_campaign` (`campaign_id`),
    KEY `idx_recipient_email` (`email`),
    KEY `idx_recipient_status` (`status`),
    KEY `idx_recipient_subscriber` (`subscriber_id`),
    KEY `idx_recipient_contact` (`contact_id`),
    KEY `idx_recipient_user` (`user_id`),
    CONSTRAINT `fk_recipient_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `email_campaign` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_recipient_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscriber` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_recipient_contact` FOREIGN KEY (`contact_id`) REFERENCES `crm_contact` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_recipient_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_recipient_email_log` FOREIGN KEY (`email_log_id`) REFERENCES `email_log` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_campaign_list_campaign` (
    `campaign_id` INT(11) NOT NULL,
    `list_id` INT(11) NOT NULL,
    PRIMARY KEY (`campaign_id`, `list_id`),
    KEY `idx_list_campaign_list` (`list_id`),
    CONSTRAINT `fk_list_campaign_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `email_campaign` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_list_campaign_list` FOREIGN KEY (`list_id`) REFERENCES `email_campaign_list` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Setup Complete!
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
