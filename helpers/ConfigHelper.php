<?php

namespace app\helpers;

use app\models\SystemSetting;
use Yii;
use yii\helpers\Json;
use app\helpers\ActivityLogHelper;

/**
 * ConfigHelper - Configuration access with caching
 *
 * Provides easy, cached access to system settings stored in database.
 * Use this helper throughout the application instead of accessing SystemSetting directly.
 *
 * Usage:
 *   ConfigHelper::get('site_name', 'Default Name');
 *   ConfigHelper::set('maintenance_mode', true);
 *   ConfigHelper::getInt('max_upload_size_mb', 10);
 *   ConfigHelper::getBool('maintenance_mode', false);
 *   ConfigHelper::getArray('allowed_extensions', []);
 */
class ConfigHelper
{
    /**
     * Cache duration in seconds (5 minutes default)
     */
    const CACHE_DURATION = 300;

    /**
     * Cache key prefix
     */
    const CACHE_PREFIX = 'sys_config_';

    /**
     * In-memory cache for current request
     * @var array
     */
    private static $memoryCache = [];

    // =========================================================================
    // Core Get/Set Methods
    // =========================================================================

    /**
     * Get setting value with caching
     *
     * @param string $key Setting key
     * @param mixed $default Default value if not found
     * @return mixed
     */
    public static function get($key, $default = null)
    {
        // Check memory cache first (fastest)
        if (array_key_exists($key, self::$memoryCache)) {
            return self::$memoryCache[$key];
        }

        // Check application cache
        $cache = self::getCache();
        $cacheKey = self::CACHE_PREFIX . $key;

        if ($cache) {
            $cached = $cache->get($cacheKey);
            if ($cached !== false) {
                self::$memoryCache[$key] = $cached;
                return $cached;
            }
        }

        // Get from database
        $value = SystemSetting::get($key, $default);

        // Store in caches
        self::$memoryCache[$key] = $value;
        if ($cache && $value !== null) {
            $cache->set($cacheKey, $value, self::CACHE_DURATION);
        }

        return $value;
    }

    /**
     * Set setting value and clear cache
     *
     * @param string $key Setting key
     * @param mixed $value Setting value
     * @param string|null $type Setting type (auto-detected if null)
     * @param array $options Additional options
     * @return bool
     */
    public static function set($key, $value, $type = null, $options = [])
    {
        // Get old value for logging
        $oldValue = self::get($key);

        $result = SystemSetting::set($key, $value, $type, $options);

        if ($result) {
            self::invalidate($key);

            // Log config change
            ActivityLogHelper::log(
                'config_updated',
                'system_setting',
                $key,
                [
                    'key' => $key,
                    'old_value' => $oldValue,
                    'new_value' => $value,
                    'type' => $type,
                ]
            );
        }

        return $result;
    }

    /**
     * Remove setting
     *
     * @param string $key
     * @return bool
     */
    public static function remove($key)
    {
        // Get old value for logging
        $oldValue = self::get($key);

        $result = SystemSetting::remove($key);

        if ($result) {
            self::invalidate($key);

            // Log config removal
            ActivityLogHelper::log(
                'config_removed',
                'system_setting',
                $key,
                [
                    'key' => $key,
                    'old_value' => $oldValue,
                ]
            );
        }

        return $result;
    }

    /**
     * Check if setting exists
     *
     * @param string $key
     * @return bool
     */
    public static function has($key)
    {
        return SystemSetting::has($key);
    }

    // =========================================================================
    // Typed Getters
    // =========================================================================

    /**
     * Get as string
     *
     * @param string $key
     * @param string $default
     * @return string
     */
    public static function getString($key, $default = '')
    {
        $value = self::get($key, $default);
        return $value !== null ? (string) $value : $default;
    }

    /**
     * Get as integer
     *
     * @param string $key
     * @param int $default
     * @return int
     */
    public static function getInt($key, $default = 0)
    {
        $value = self::get($key, $default);
        return is_numeric($value) ? (int) $value : $default;
    }

    /**
     * Get as float
     *
     * @param string $key
     * @param float $default
     * @return float
     */
    public static function getFloat($key, $default = 0.0)
    {
        $value = self::get($key, $default);
        return is_numeric($value) ? (float) $value : $default;
    }

    /**
     * Get as boolean
     *
     * @param string $key
     * @param bool $default
     * @return bool
     */
    public static function getBool($key, $default = false)
    {
        $value = self::get($key, $default);

        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            return in_array(strtolower($value), ['true', '1', 'yes', 'on'], true);
        }

        return (bool) $value;
    }

    /**
     * Get as array (from JSON or comma-separated string)
     *
     * @param string $key
     * @param array $default
     * @return array
     */
    public static function getArray($key, $default = [])
    {
        $value = self::get($key, $default);

        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            // Try JSON first
            if (strpos($value, '[') === 0 || strpos($value, '{') === 0) {
                try {
                    return Json::decode($value);
                } catch (\Exception $e) {
                    // Fall through to comma-separated
                }
            }

            // Comma-separated string
            if (!empty($value)) {
                return array_map('trim', explode(',', $value));
            }
        }

        return $default;
    }

    // =========================================================================
    // Bulk Operations
    // =========================================================================

    /**
     * Get multiple settings at once
     *
     * @param array $keys Array of keys or ['key' => 'default'] pairs
     * @return array
     */
    public static function getMultiple(array $keys)
    {
        $result = [];
        foreach ($keys as $key => $default) {
            if (is_int($key)) {
                $result[$default] = self::get($default);
            } else {
                $result[$key] = self::get($key, $default);
            }
        }
        return $result;
    }

    /**
     * Get all settings in a group
     *
     * @param string $group Group name
     * @return array
     */
    public static function getGroup($group)
    {
        $cacheKey = self::CACHE_PREFIX . 'group_' . $group;
        $cache = self::getCache();

        if ($cache) {
            $cached = $cache->get($cacheKey);
            if ($cached !== false) {
                return $cached;
            }
        }

        $settings = SystemSetting::getByGroup($group);

        if ($cache) {
            $cache->set($cacheKey, $settings, self::CACHE_DURATION);
        }

        return $settings;
    }

    /**
     * Get all public settings (safe for frontend/API)
     *
     * @return array
     */
    public static function getPublic()
    {
        $cacheKey = self::CACHE_PREFIX . 'public_all';
        $cache = self::getCache();

        if ($cache) {
            $cached = $cache->get($cacheKey);
            if ($cached !== false) {
                return $cached;
            }
        }

        $settings = SystemSetting::getPublicSettings();

        if ($cache) {
            $cache->set($cacheKey, $settings, self::CACHE_DURATION);
        }

        return $settings;
    }

    // =========================================================================
    // Cache Management
    // =========================================================================

    /**
     * Invalidate cache for a specific key
     *
     * @param string $key
     */
    public static function invalidate($key)
    {
        // Clear memory cache
        unset(self::$memoryCache[$key]);

        // Clear application cache
        $cache = self::getCache();
        if ($cache) {
            $cache->delete(self::CACHE_PREFIX . $key);
            // Also clear group caches (we don't know which group it belongs to)
            self::clearGroupCaches();
        }
    }

    /**
     * Clear all config caches
     */
    public static function clearCache()
    {
        self::$memoryCache = [];

        $cache = self::getCache();
        if ($cache) {
            // Clear all known group caches
            foreach (SystemSetting::getGroupOptions() as $group => $label) {
                $cache->delete(self::CACHE_PREFIX . 'group_' . $group);
            }
            $cache->delete(self::CACHE_PREFIX . 'public_all');

            // Clear individual setting caches
            $settings = SystemSetting::find()->select('setting_key')->column();
            foreach ($settings as $key) {
                $cache->delete(self::CACHE_PREFIX . $key);
            }
        }
    }

    /**
     * Clear group-level caches
     */
    protected static function clearGroupCaches()
    {
        $cache = self::getCache();
        if ($cache) {
            foreach (SystemSetting::getGroupOptions() as $group => $label) {
                $cache->delete(self::CACHE_PREFIX . 'group_' . $group);
            }
            $cache->delete(self::CACHE_PREFIX . 'public_all');
        }
    }

    /**
     * Get cache component
     *
     * @return \yii\caching\CacheInterface|null
     */
    protected static function getCache()
    {
        if (Yii::$app && Yii::$app->has('cache')) {
            return Yii::$app->cache;
        }
        return null;
    }

    // =========================================================================
    // Common Settings Shortcuts
    // =========================================================================

    /**
     * Check if maintenance mode is enabled
     *
     * @return bool
     */
    public static function isMaintenanceMode()
    {
        return self::getBool('maintenance_mode', false);
    }

    /**
     * Get site name
     *
     * @return string
     */
    public static function getSiteName()
    {
        return self::getString('site_name', 'My Application');
    }

    /**
     * Get site tagline
     *
     * @return string
     */
    public static function getSiteTagline()
    {
        return self::getString('site_tagline', '');
    }

    /**
     * Get default language
     *
     * @return string
     */
    public static function getDefaultLanguage()
    {
        return self::getString('default_language', 'en');
    }

    /**
     * Get default timezone
     *
     * @return string
     */
    public static function getDefaultTimezone()
    {
        return self::getString('default_timezone', 'UTC');
    }

    /**
     * Get email sender address
     *
     * @return string
     */
    public static function getEmailFromAddress()
    {
        return self::getString('email_from_address', 'noreply@example.com');
    }

    /**
     * Get email sender name
     *
     * @return string
     */
    public static function getEmailFromName()
    {
        return self::getString('email_from_name', self::getSiteName());
    }

    /**
     * Get max upload size in MB
     *
     * @return int
     */
    public static function getMaxUploadSizeMb()
    {
        return self::getInt('max_upload_size_mb', 10);
    }

    /**
     * Get max upload size in bytes
     *
     * @return int
     */
    public static function getMaxUploadSizeBytes()
    {
        return self::getMaxUploadSizeMb() * 1024 * 1024;
    }

    /**
     * Get allowed file extensions
     *
     * @return array
     */
    public static function getAllowedFileExtensions()
    {
        return self::getArray('allowed_file_extensions', ['jpg', 'jpeg', 'png', 'gif', 'pdf']);
    }

    /**
     * Get items per page for pagination
     *
     * @return int
     */
    public static function getItemsPerPage()
    {
        return self::getInt('items_per_page', 20);
    }

    /**
     * Get date format
     *
     * @return string
     */
    public static function getDateFormat()
    {
        return self::getString('date_format', 'Y-m-d');
    }

    /**
     * Get datetime format
     *
     * @return string
     */
    public static function getDateTimeFormat()
    {
        return self::getString('datetime_format', 'Y-m-d H:i');
    }

    /**
     * Get default theme
     *
     * @return string
     */
    public static function getDefaultTheme()
    {
        return self::getString('default_theme', 'system');
    }

    /**
     * Get max login attempts
     *
     * @return int
     */
    public static function getMaxLoginAttempts()
    {
        return self::getInt('max_login_attempts', 5);
    }

    /**
     * Get login lockout duration in minutes
     *
     * @return int
     */
    public static function getLoginLockoutMinutes()
    {
        return self::getInt('login_lockout_minutes', 15);
    }

    /**
     * Get session timeout in minutes
     *
     * @return int
     */
    public static function getSessionTimeoutMinutes()
    {
        return self::getInt('session_timeout_minutes', 120);
    }

    /**
     * Get API rate limit
     *
     * @return int
     */
    public static function getApiRateLimit()
    {
        return self::getInt('api_rate_limit', 100);
    }

    // =========================================================================
    // Branding Shortcuts
    // =========================================================================

    /**
     * Get site logo path
     *
     * @return string
     */
    public static function getSiteLogo()
    {
        return self::getString('site_logo', '');
    }

    /**
     * Get site logo alt text
     *
     * @return string
     */
    public static function getSiteLogoAlt()
    {
        return self::getString('site_logo_alt', self::getSiteName());
    }

    /**
     * Get footer copyright text with placeholder replacement
     *
     * @return string
     */
    public static function getFooterCopyrightText()
    {
        $text = self::getString('footer_copyright_text', '© {year} {site_name}. All rights reserved.');

        return strtr($text, [
            '{year}' => date('Y'),
            '{site_name}' => self::getSiteName(),
        ]);
    }

    // =========================================================================
    // Email Shortcuts (additional)
    // =========================================================================

    /**
     * Get admin email address
     *
     * @return string
     */
    public static function getAdminEmail()
    {
        return self::getString('email_admin_address', 'admin@example.com');
    }

    // =========================================================================
    // Auth Shortcuts
    // =========================================================================

    /**
     * Get minimum password length
     *
     * @return int
     */
    public static function getPasswordMinLength()
    {
        return self::getInt('auth_password_min_length', 8);
    }

    /**
     * Get password hash cost (bcrypt)
     *
     * @return int
     */
    public static function getPasswordHashCost()
    {
        return self::getInt('auth_password_hash_cost', 13);
    }

    /**
     * Get remember me duration in seconds
     *
     * @return int
     */
    public static function getRememberMeDuration()
    {
        return self::getInt('auth_remember_me_duration', 2592000); // 30 days
    }

    /**
     * Get session timeout in seconds
     *
     * @return int
     */
    public static function getSessionTimeout()
    {
        return self::getInt('auth_session_timeout', 7200); // 2 hours
    }

    /**
     * Check if email verification is required on signup
     *
     * @return bool
     */
    public static function isEmailVerificationRequired()
    {
        return self::getBool('auth_email_verification_required', false);
    }

    /**
     * Check if welcome email should be sent after registration
     *
     * @return bool
     */
    public static function shouldSendWelcomeEmail()
    {
        return self::getBool('auth_send_welcome_email', true);
    }

    /**
     * Get email resend delay in seconds
     *
     * @return int
     */
    public static function getEmailResendDelay()
    {
        return self::getInt('auth_email_resend_delay', 60);
    }

    /**
     * Get password reset token expiry in seconds
     *
     * @return int
     */
    public static function getPasswordResetExpiry()
    {
        return self::getInt('auth_password_reset_expiry', 3600); // 1 hour
    }

    /**
     * Get email verification token expiry in seconds
     *
     * @return int
     */
    public static function getEmailVerificationExpiry()
    {
        return self::getInt('auth_email_verification_expiry', 86400); // 24 hours
    }

    /**
     * Get max password reset requests per day
     *
     * @return int
     */
    public static function getMaxPasswordResetRequests()
    {
        return self::getInt('auth_max_password_reset_requests', 3);
    }

    /**
     * Check if IP tracking is enabled
     *
     * @return bool
     */
    public static function isIpTrackingEnabled()
    {
        return self::getBool('auth_enable_ip_tracking', false);
    }

    // =========================================================================
    // Content Settings
    // =========================================================================

    /**
     * Get content section label
     *
     * @return string
     */
    public static function getContentSiteLabel()
    {
        return self::getString('content_site_label', 'Content');
    }

    /**
     * Check if content approval is required
     *
     * @return bool
     */
    public static function isContentApprovalRequired()
    {
        return self::getBool('content_require_approval', false);
    }

    /**
     * Get content comments moderation mode
     *
     * @return string all, guests, or none
     */
    public static function getContentCommentsModeration()
    {
        return self::getString('content_comments_moderation', 'all');
    }

    /**
     * Get content page size
     *
     * @return int
     */
    public static function getContentPageSize()
    {
        return self::getInt('content_page_size', 12);
    }

    // =========================================================================
    // Events Settings
    // =========================================================================

    /**
     * Get events section label
     *
     * @return string
     */
    public static function getEventsSiteLabel()
    {
        return self::getString('events_site_label', 'Events');
    }

    /**
     * Check if guest event registration is allowed
     *
     * @return bool
     */
    public static function isEventsGuestRegistration()
    {
        return self::getBool('events_guest_registration', true);
    }

    /**
     * Check if event confirmation email is required
     *
     * @return bool
     */
    public static function isEventsConfirmationRequired()
    {
        return self::getBool('events_require_confirmation', true);
    }

    /**
     * Get default currency for events
     *
     * @return string
     */
    public static function getEventsDefaultCurrency()
    {
        return self::getString('events_default_currency', 'EUR');
    }

    /**
     * Get event reminder hours
     *
     * @return int
     */
    public static function getEventsReminderHours()
    {
        return self::getInt('events_reminder_hours', 24);
    }

    // =========================================================================
    // Shop Settings
    // =========================================================================

    /**
     * Get shop default currency
     *
     * @return string
     */
    public static function getShopCurrency()
    {
        return self::getString('shop_currency', 'EUR');
    }

    /**
     * Get shop currency symbol
     *
     * @return string
     */
    public static function getShopCurrencySymbol()
    {
        return self::getString('shop_currency_symbol', '€');
    }

    /**
     * Get shop currency position
     *
     * @return string before or after
     */
    public static function getShopCurrencyPosition()
    {
        return self::getString('shop_currency_position', 'before');
    }

    /**
     * Get shop tax rate
     *
     * @return float
     */
    public static function getShopTaxRate()
    {
        return self::getFloat('shop_tax_rate', 20);
    }

    /**
     * Check if shop prices include tax
     *
     * @return bool
     */
    public static function isShopTaxIncluded()
    {
        return self::getBool('shop_tax_included', true);
    }

    /**
     * Get shop tax label
     *
     * @return string
     */
    public static function getShopTaxLabel()
    {
        return self::getString('shop_tax_label', 'VAT');
    }

    /**
     * Get shop order number prefix
     *
     * @return string
     */
    public static function getShopOrderPrefix()
    {
        return self::getString('shop_order_prefix', 'ORD');
    }

    /**
     * Get shop low stock threshold
     *
     * @return int
     */
    public static function getShopLowStockThreshold()
    {
        return self::getInt('shop_low_stock_threshold', 5);
    }

    /**
     * Check if shop guest checkout is allowed
     *
     * @return bool
     */
    public static function isShopGuestCheckout()
    {
        return self::getBool('shop_guest_checkout', true);
    }

    /**
     * Get shop free shipping threshold
     *
     * @return float 0 means disabled
     */
    public static function getShopFreeShippingThreshold()
    {
        return self::getFloat('shop_free_shipping_threshold', 0);
    }

    // =========================================================================
    // Booking Settings
    // =========================================================================

    /**
     * Get booking default currency
     *
     * @return string
     */
    public static function getBookingCurrency()
    {
        return self::getString('booking_currency', 'EUR');
    }

    /**
     * Get booking default timezone
     *
     * @return string
     */
    public static function getBookingTimezone()
    {
        return self::getString('booking_timezone', 'Europe/Ljubljana');
    }

    /**
     * Get booking slot interval in minutes
     *
     * @return int
     */
    public static function getBookingSlotInterval()
    {
        return self::getInt('booking_slot_interval', 30);
    }

    /**
     * Get booking default duration in minutes
     *
     * @return int
     */
    public static function getBookingDefaultDuration()
    {
        return self::getInt('booking_default_duration', 60);
    }

    /**
     * Get booking minimum advance hours
     *
     * @return int
     */
    public static function getBookingMinAdvanceHours()
    {
        return self::getInt('booking_min_advance_hours', 24);
    }

    /**
     * Get booking maximum advance days
     *
     * @return int
     */
    public static function getBookingMaxAdvanceDays()
    {
        return self::getInt('booking_max_advance_days', 90);
    }

    /**
     * Get booking cancellation policy
     *
     * @return string flexible, moderate, or strict
     */
    public static function getBookingCancellationPolicy()
    {
        return self::getString('booking_cancellation_policy', 'flexible');
    }

    /**
     * Get booking number prefix
     *
     * @return string
     */
    public static function getBookingNumberPrefix()
    {
        return self::getString('booking_number_prefix', 'BK');
    }

    // =========================================================================
    // CRM Settings
    // =========================================================================

    /**
     * Get CRM default currency
     *
     * @return string
     */
    public static function getCrmCurrency()
    {
        return self::getString('crm_currency', 'EUR');
    }

    /**
     * Get CRM default contact type
     *
     * @return string lead, customer, partner, or vendor
     */
    public static function getCrmDefaultContactType()
    {
        return self::getString('crm_default_contact_type', 'lead');
    }

    /**
     * Check if CRM auto-creates contacts from orders
     *
     * @return bool
     */
    public static function isCrmAutoCreateFromOrders()
    {
        return self::getBool('crm_auto_create_from_orders', true);
    }

    /**
     * Check if CRM lead scoring is enabled
     *
     * @return bool
     */
    public static function isCrmScoringEnabled()
    {
        return self::getBool('crm_scoring_enabled', true);
    }

    /**
     * Get CRM default deal stage
     *
     * @return string
     */
    public static function getCrmDefaultDealStage()
    {
        return self::getString('crm_default_deal_stage', 'lead');
    }

    /**
     * Get CRM activity retention days
     *
     * @return int
     */
    public static function getCrmActivityRetentionDays()
    {
        return self::getInt('crm_activity_retention_days', 365);
    }

    // =========================================================================
    // ChatBot Settings
    // =========================================================================

    /**
     * Get ChatBot default provider
     *
     * @return string openai or anthropic
     */
    public static function getChatbotDefaultProvider()
    {
        return self::getString('chatbot_default_provider', 'openai');
    }

    /**
     * Get ChatBot default temperature
     *
     * @return float
     */
    public static function getChatbotDefaultTemperature()
    {
        return self::getFloat('chatbot_default_temperature', 0.7);
    }

    /**
     * Get ChatBot max tokens
     *
     * @return int
     */
    public static function getChatbotMaxTokens()
    {
        return self::getInt('chatbot_max_tokens', 2000);
    }

    /**
     * Get ChatBot rate limit per hour
     *
     * @return int
     */
    public static function getChatbotRateLimitHour()
    {
        return self::getInt('chatbot_rate_limit_hour', 50);
    }

    /**
     * Get ChatBot rate limit per day
     *
     * @return int
     */
    public static function getChatbotRateLimitDay()
    {
        return self::getInt('chatbot_rate_limit_day', 200);
    }

    /**
     * Check if ChatBot streaming is enabled
     *
     * @return bool
     */
    public static function isChatbotStreamingEnabled()
    {
        return self::getBool('chatbot_streaming_enabled', true);
    }

    // =========================================================================
    // Payments Settings
    // =========================================================================

    /**
     * Get payments default currency
     *
     * @return string
     */
    public static function getPaymentsDefaultCurrency()
    {
        return self::getString('payments_default_currency', 'EUR');
    }

    /**
     * Get payments default provider
     *
     * @return string stripe or paypal
     */
    public static function getPaymentsDefaultProvider()
    {
        return self::getString('payments_default_provider', 'stripe');
    }

    /**
     * Check if payments test mode is enabled
     *
     * @return bool
     */
    public static function isPaymentsTestMode()
    {
        return self::getBool('payments_test_mode', true);
    }

    /**
     * Get payments max refund days
     *
     * @return int
     */
    public static function getPaymentsRefundMaxDays()
    {
        return self::getInt('payments_refund_max_days', 30);
    }

    /**
     * Check if partial refunds are allowed
     *
     * @return bool
     */
    public static function isPaymentsPartialRefund()
    {
        return self::getBool('payments_partial_refund', true);
    }

    /**
     * Get payments webhook tolerance in seconds
     *
     * @return int
     */
    public static function getPaymentsWebhookTolerance()
    {
        return self::getInt('payments_webhook_tolerance', 300);
    }

    // =========================================================================
    // Invoicing Settings
    // =========================================================================

    /**
     * Get invoicing number prefix
     *
     * @return string
     */
    public static function getInvoicingNumberPrefix()
    {
        return self::getString('invoicing_number_prefix', 'INV');
    }

    /**
     * Get invoicing due days
     *
     * @return int
     */
    public static function getInvoicingDueDays()
    {
        return self::getInt('invoicing_due_days', 30);
    }

    /**
     * Get invoicing default currency
     *
     * @return string
     */
    public static function getInvoicingCurrency()
    {
        return self::getString('invoicing_currency', 'EUR');
    }

    /**
     * Get invoicing default tax rate
     *
     * @return float
     */
    public static function getInvoicingTaxRate()
    {
        return self::getFloat('invoicing_tax_rate', 20);
    }

    /**
     * Get invoicing trial days
     *
     * @return int
     */
    public static function getInvoicingTrialDays()
    {
        return self::getInt('invoicing_trial_days', 14);
    }

    /**
     * Check if invoices auto-send on creation
     *
     * @return bool
     */
    public static function isInvoicingAutoSend()
    {
        return self::getBool('invoicing_auto_send', false);
    }

    /**
     * Get invoicing reminder days as array
     *
     * @return array
     */
    public static function getInvoicingReminderDays()
    {
        $days = self::getString('invoicing_reminder_days', '7,14,30');
        return array_map('intval', explode(',', $days));
    }

    // =========================================================================
    // Organizations Settings
    // =========================================================================

    /**
     * Get organizations tenancy mode
     *
     * @return string session, subdomain, or path
     */
    public static function getOrganizationsTenancyMode()
    {
        return self::getString('organizations_tenancy_mode', 'session');
    }

    /**
     * Check if organizations trial is enabled
     *
     * @return bool
     */
    public static function isOrganizationsTrialEnabled()
    {
        return self::getBool('organizations_trial_enabled', true);
    }

    /**
     * Get organizations trial days
     *
     * @return int
     */
    public static function getOrganizationsTrialDays()
    {
        return self::getInt('organizations_trial_days', 14);
    }

    /**
     * Get organizations invitation expiry days
     *
     * @return int
     */
    public static function getOrganizationsInvitationExpiryDays()
    {
        return self::getInt('organizations_invitation_expiry_days', 7);
    }

    /**
     * Get organizations max members (0 = unlimited)
     *
     * @return int
     */
    public static function getOrganizationsMaxMembers()
    {
        return self::getInt('organizations_max_members', 0);
    }

    // =========================================================================
    // Community Settings
    // =========================================================================

    /**
     * Get community default type
     *
     * @return string public, private, or secret
     */
    public static function getCommunityDefaultType()
    {
        return self::getString('community_default_type', 'public');
    }

    /**
     * Get community default join policy
     *
     * @return string open, approval, or invite
     */
    public static function getCommunityDefaultJoinPolicy()
    {
        return self::getString('community_default_join_policy', 'open');
    }

    /**
     * Check if community messaging is enabled
     *
     * @return bool
     */
    public static function isCommunityMessagingEnabled()
    {
        return self::getBool('community_messaging_enabled', true);
    }

    /**
     * Get community max posts per day
     *
     * @return int
     */
    public static function getCommunityMaxPostsDay()
    {
        return self::getInt('community_max_posts_day', 50);
    }

    /**
     * Check if community file sharing is enabled
     *
     * @return bool
     */
    public static function isCommunityFileSharing()
    {
        return self::getBool('community_file_sharing', true);
    }

    // =========================================================================
    // Affiliates Settings
    // =========================================================================

    /**
     * Get affiliates default currency
     *
     * @return string
     */
    public static function getAffiliatesCurrency()
    {
        return self::getString('affiliates_currency', 'EUR');
    }

    /**
     * Check if affiliates are auto-approved
     *
     * @return bool
     */
    public static function isAffiliatesAutoApprove()
    {
        return self::getBool('affiliates_auto_approve', false);
    }

    /**
     * Get affiliates default commission rate
     *
     * @return float
     */
    public static function getAffiliatesDefaultRate()
    {
        return self::getFloat('affiliates_default_rate', 10);
    }

    /**
     * Get affiliates commission type
     *
     * @return string percentage or fixed
     */
    public static function getAffiliatesCommissionType()
    {
        return self::getString('affiliates_commission_type', 'percentage');
    }

    /**
     * Get affiliates cookie days
     *
     * @return int
     */
    public static function getAffiliatesCookieDays()
    {
        return self::getInt('affiliates_cookie_days', 30);
    }

    /**
     * Get affiliates minimum payout
     *
     * @return float
     */
    public static function getAffiliatesMinPayout()
    {
        return self::getFloat('affiliates_min_payout', 50);
    }

    /**
     * Get affiliates payout methods as array
     *
     * @return array
     */
    public static function getAffiliatesPayoutMethods()
    {
        $methods = self::getString('affiliates_payout_methods', 'paypal,bank');
        return array_map('trim', explode(',', $methods));
    }

    // =========================================================================
    // Notifications Settings
    // =========================================================================

    /**
     * Get notifications retention days
     *
     * @return int
     */
    public static function getNotificationsRetentionDays()
    {
        return self::getInt('notifications_retention_days', 90);
    }

    /**
     * Get notifications max in dropdown
     *
     * @return int
     */
    public static function getNotificationsMaxDropdown()
    {
        return self::getInt('notifications_max_dropdown', 10);
    }

    /**
     * Check if notifications email digest is enabled
     *
     * @return bool
     */
    public static function isNotificationsEmailDigest()
    {
        return self::getBool('notifications_email_digest', false);
    }

    /**
     * Get notifications digest frequency
     *
     * @return string daily or weekly
     */
    public static function getNotificationsDigestFrequency()
    {
        return self::getString('notifications_digest_frequency', 'daily');
    }

    /**
     * Check if notifications auto-mark as read is enabled
     *
     * @return bool
     */
    public static function isNotificationsAutoMarkRead()
    {
        return self::getBool('notifications_auto_mark_read', false);
    }

    /**
     * Check if notifications play sound is enabled
     *
     * @return bool
     */
    public static function isNotificationsPlaySound()
    {
        return self::getBool('notifications_play_sound', false);
    }

    // =========================================================================
    // Content Additional Settings
    // =========================================================================

    /**
     * Check if content comments are allowed
     *
     * @return bool
     */
    public static function isContentCommentsAllowed()
    {
        return self::getBool('content_allow_comments', true);
    }

    /**
     * Get content excerpt length
     *
     * @return int
     */
    public static function getContentExcerptLength()
    {
        return self::getInt('content_excerpt_length', 200);
    }

    /**
     * Get content reading time words per minute
     *
     * @return int
     */
    public static function getContentReadingTimeWpm()
    {
        return self::getInt('content_reading_time_wpm', 200);
    }

    // =========================================================================
    // Events Additional Settings
    // =========================================================================

    /**
     * Check if events waitlist is enabled
     *
     * @return bool
     */
    public static function isEventsWaitlistEnabled()
    {
        return self::getBool('events_waitlist_enabled', true);
    }

    /**
     * Check if events check-in is enabled
     *
     * @return bool
     */
    public static function isEventsCheckInEnabled()
    {
        return self::getBool('events_check_in_enabled', true);
    }

    // =========================================================================
    // File Upload Settings
    // =========================================================================

    /**
     * Get files max size in MB
     *
     * @return int
     */
    public static function getFilesMaxSizeMb()
    {
        return self::getInt('files_max_size_mb', 10);
    }

    /**
     * Get files max size in bytes
     *
     * @return int
     */
    public static function getFilesMaxSizeBytes()
    {
        return self::getFilesMaxSizeMb() * 1024 * 1024;
    }

    /**
     * Get files allowed extensions
     *
     * @return array
     */
    public static function getFilesAllowedExtensions()
    {
        return self::getArray('files_allowed_extensions', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx']);
    }

    /**
     * Get files image max width
     *
     * @return int
     */
    public static function getFilesImageMaxWidth()
    {
        return self::getInt('files_image_max_width', 2048);
    }

    /**
     * Get files image max height
     *
     * @return int
     */
    public static function getFilesImageMaxHeight()
    {
        return self::getInt('files_image_max_height', 2048);
    }

    // =========================================================================
    // Newsletter Settings
    // =========================================================================

    /**
     * Check if newsletter double opt-in is required
     *
     * @return bool
     */
    public static function isNewsletterDoubleOptIn()
    {
        return self::getBool('newsletter_double_optin', true);
    }

    /**
     * Check if newsletter welcome email should be sent
     *
     * @return bool
     */
    public static function isNewsletterWelcomeEmail()
    {
        return self::getBool('newsletter_welcome_email', true);
    }
}
