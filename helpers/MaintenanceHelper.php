<?php

namespace app\helpers;

use Yii;

/**
 * MaintenanceHelper
 *
 * Helper for maintenance mode operations and configuration.
 *
 * Usage:
 *   // Check if maintenance feature is enabled (not the mode itself)
 *   if (MaintenanceHelper::isEnabled()) { ... }
 *
 *   // Check if maintenance mode is currently active
 *   if (MaintenanceHelper::isActive()) { ... }
 *
 *   // Get maintenance message and end time
 *   $message = MaintenanceHelper::getMessage();
 *   $endTime = MaintenanceHelper::getFormattedEndTime();
 *
 *   // Enable/disable maintenance mode programmatically
 *   MaintenanceHelper::enable('Upgrading database', '2025-01-15 10:00');
 *   MaintenanceHelper::disable();
 *
 * CLI Usage:
 *   ./yii maintenance/enable "Custom message"
 *   ./yii maintenance/disable
 *   ./yii maintenance/status
 */
class MaintenanceHelper
{
    /**
     * Default maintenance message
     */
    const DEFAULT_MESSAGE = 'We are currently undergoing scheduled maintenance. We will be back shortly.';

    /**
     * Default bypass roles
     */
    const DEFAULT_BYPASS_ROLES = ['superadmin', 'admin'];

    /**
     * Check if maintenance feature is enabled (not the mode, the feature toggle)
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featuresEnabled = Yii::$app->params['features']['maintenance'] ?? true;
        $maintenanceEnabled = Yii::$app->params['maintenance']['enabled'] ?? true;

        return $featuresEnabled && $maintenanceEnabled;
    }

    /**
     * Check if maintenance mode is currently active
     *
     * @return bool
     */
    public static function isActive()
    {
        return ConfigHelper::isMaintenanceMode();
    }

    /**
     * Get maintenance configuration value
     *
     * @param string|null $key Configuration key (supports dot notation)
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['maintenance'] ?? [];

        if ($key === null) {
            return $config;
        }

        $keys = explode('.', $key);
        $value = $config;

        foreach ($keys as $k) {
            if (is_array($value) && isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Get bypass roles from config
     *
     * @return array
     */
    public static function getBypassRoles()
    {
        // First try database setting
        $dbRoles = ConfigHelper::getArray('maintenance_bypass_roles', []);
        if (!empty($dbRoles)) {
            return $dbRoles;
        }

        // Then try params.php
        return self::getConfig('bypassRoles', self::DEFAULT_BYPASS_ROLES);
    }

    /**
     * Get allowed routes during maintenance
     *
     * @return array
     */
    public static function getAllowedRoutes()
    {
        return self::getConfig('allowedRoutes', []);
    }

    /**
     * Get maintenance message
     *
     * @return string
     */
    public static function getMessage()
    {
        $message = ConfigHelper::getString('maintenance_message', '');

        if (empty($message)) {
            $message = T::t(self::DEFAULT_MESSAGE);
        }

        return $message;
    }

    /**
     * Get estimated end time (raw value)
     *
     * @return string|null
     */
    public static function getEndTime()
    {
        $endTime = ConfigHelper::getString('maintenance_end_time', '');
        return !empty($endTime) ? $endTime : null;
    }

    /**
     * Get formatted end time for display
     *
     * @return string|null
     */
    public static function getFormattedEndTime()
    {
        $endTime = self::getEndTime();
        if (!$endTime) {
            return null;
        }

        // Try to parse as timestamp or datetime string
        $timestamp = is_numeric($endTime) ? (int)$endTime : strtotime($endTime);
        if ($timestamp === false) {
            return $endTime; // Return as-is if parsing fails
        }

        return date(ConfigHelper::getDateTimeFormat(), $timestamp);
    }

    /**
     * Check if end time has passed
     *
     * @return bool
     */
    public static function hasEndTimePassed()
    {
        $endTime = self::getEndTime();
        if (!$endTime) {
            return false;
        }

        $timestamp = is_numeric($endTime) ? (int)$endTime : strtotime($endTime);
        if ($timestamp === false) {
            return false;
        }

        return time() > $timestamp;
    }

    /**
     * Enable maintenance mode
     *
     * @param string|null $message Custom message (null = keep existing or use default)
     * @param string|null $endTime Estimated end time (null = no end time)
     * @return bool
     */
    public static function enable($message = null, $endTime = null)
    {
        $success = ConfigHelper::set('maintenance_mode', true);

        if ($success && $message !== null) {
            ConfigHelper::set('maintenance_message', $message);
        }

        if ($success && $endTime !== null) {
            ConfigHelper::set('maintenance_end_time', $endTime);
        }

        if ($success) {
            // Log the maintenance mode change
            ActivityLogHelper::logMaintenanceMode(true, $message, $endTime);
        }

        return $success;
    }

    /**
     * Disable maintenance mode
     *
     * @return bool
     */
    public static function disable()
    {
        $success = ConfigHelper::set('maintenance_mode', false);

        // Clear end time
        if ($success) {
            ConfigHelper::set('maintenance_end_time', '');
            ActivityLogHelper::logMaintenanceMode(false);
        }

        return $success;
    }

    /**
     * Update maintenance message (without toggling mode)
     *
     * @param string $message New message
     * @return bool
     */
    public static function setMessage($message)
    {
        return ConfigHelper::set('maintenance_message', $message);
    }

    /**
     * Update end time (without toggling mode)
     *
     * @param string $endTime New end time
     * @return bool
     */
    public static function setEndTime($endTime)
    {
        return ConfigHelper::set('maintenance_end_time', $endTime);
    }

    /**
     * Get view configuration for maintenance page
     *
     * @param string|null $key Specific config key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getViewConfig($key = null, $default = null)
    {
        $viewConfig = self::getConfig('view', [
            'showEndTime' => true,
            'showContactEmail' => true,
            'contactEmail' => '',
        ]);

        if ($key === null) {
            return $viewConfig;
        }

        return $viewConfig[$key] ?? $default;
    }

    /**
     * Get contact email for maintenance page
     *
     * @return string
     */
    public static function getContactEmail()
    {
        $email = self::getViewConfig('contactEmail', '');

        if (empty($email)) {
            $email = ConfigHelper::getAdminEmail();
        }

        return $email;
    }

    /**
     * Check if indicator feature is enabled
     *
     * @return bool
     */
    public static function isIndicatorEnabled()
    {
        return self::getConfig('indicator.enabled', true);
    }

    /**
     * Get indicator configuration
     *
     * @param string|null $key Specific key (supports dot notation)
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getIndicatorConfig($key = null, $default = null)
    {
        $indicatorConfig = self::getConfig('indicator', [
            'enabled' => true,
            'position' => 'top-right',
            'icon' => 'fas fa-tools',
            'showEndTime' => true,
            'dismissible' => false,
        ]);

        if ($key === null) {
            return $indicatorConfig;
        }

        // Support dot notation for nested keys
        $keys = explode('.', $key);
        $value = $indicatorConfig;

        foreach ($keys as $k) {
            if (is_array($value) && isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Check if current user can bypass maintenance mode
     *
     * @param int|null $userId User ID (null = current user)
     * @return bool
     */
    public static function canBypass($userId = null)
    {
        $user = Yii::$app->user;

        // Use provided userId or current user
        if ($userId === null) {
            if ($user->isGuest) {
                return false;
            }
            $userId = $user->id;
        }

        // Superadmins can always bypass
        if (RbacHelper::isSuperadmin($userId)) {
            return true;
        }

        // Check configurable bypass roles
        $bypassRoles = self::getBypassRoles();

        foreach ($bypassRoles as $role) {
            if (RbacHelper::hasRole($userId, $role)) {
                return true;
            }
        }

        return false;
    }

    // ============================================================
    // Background Configuration Methods
    // ============================================================

    /**
     * Get background type for maintenance page
     *
     * @return string animation, image, video, or color
     */
    public static function getBackgroundType()
    {
        // Database setting overrides params.php
        $dbType = ConfigHelper::getString('maintenance_background_type', '');
        if (!empty($dbType)) {
            return $dbType;
        }

        return self::getConfig('background.type', 'animation');
    }

    /**
     * Get background configuration
     *
     * @param string|null $key Configuration key (supports dot notation)
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    public static function getBackgroundConfig($key = null, $default = null)
    {
        $type = self::getBackgroundType();

        // Get DB config (JSON override)
        $dbConfig = ConfigHelper::getArray('maintenance_background_config', []);

        // Get params.php config for this type
        $paramsConfig = self::getConfig("background.{$type}", []);

        // Merge DB config over params config
        $config = array_merge($paramsConfig, $dbConfig);

        if ($key === null) {
            return $config;
        }

        // Support dot notation
        $keys = explode('.', $key);
        $value = $config;

        foreach ($keys as $k) {
            if (is_array($value) && isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Check if background feature is enabled
     *
     * @return bool
     */
    public static function isBackgroundEnabled()
    {
        return self::getConfig('background.enabled', true);
    }

    // ============================================================
    // Countdown Timer Methods
    // ============================================================

    /**
     * Check if countdown timer is enabled
     *
     * @return bool
     */
    public static function isCountdownEnabled()
    {
        $dbEnabled = ConfigHelper::getBool('maintenance_countdown_enabled', null);
        if ($dbEnabled !== null) {
            return $dbEnabled;
        }

        return self::getConfig('countdown.enabled', false);
    }

    /**
     * Get countdown end time
     *
     * @return string|null ISO 8601 datetime string
     */
    public static function getCountdownEndTime()
    {
        $dbEndTime = ConfigHelper::getString('maintenance_countdown_end_time', '');
        if (!empty($dbEndTime)) {
            return $dbEndTime;
        }

        return self::getConfig('countdown.endTime', null);
    }

    /**
     * Check if maintenance mode should auto-disable when countdown reaches zero
     *
     * @return bool
     */
    public static function shouldAutoDisable()
    {
        return self::getConfig('countdown.autoDisable', true);
    }

    /**
     * Set countdown end time
     *
     * @param string $endTime ISO 8601 datetime string
     * @return bool
     */
    public static function setCountdownEndTime($endTime)
    {
        // Validate datetime format
        if (strtotime($endTime) === false) {
            return false;
        }

        $success = ConfigHelper::set('maintenance_countdown_end_time', $endTime);

        // Auto-enable countdown if setting end time
        if ($success && !self::isCountdownEnabled()) {
            ConfigHelper::set('maintenance_countdown_enabled', true);
        }

        return $success;
    }

    /**
     * Clear countdown (disable and remove end time)
     *
     * @return bool
     */
    public static function clearCountdown()
    {
        ConfigHelper::set('maintenance_countdown_enabled', false);
        return ConfigHelper::set('maintenance_countdown_end_time', '');
    }

    /**
     * Check if countdown has ended and auto-disable if configured
     *
     * @return bool True if auto-disabled, false otherwise
     */
    public static function checkAutoDisable()
    {
        if (!self::isCountdownEnabled() || !self::shouldAutoDisable()) {
            return false;
        }

        $endTime = self::getCountdownEndTime();
        if (empty($endTime)) {
            return false;
        }

        $timestamp = strtotime($endTime);
        if ($timestamp === false || $timestamp > time()) {
            return false;
        }

        // Countdown has ended - disable maintenance mode
        self::disable();

        return true;
    }

    // ============================================================
    // Progress Bar Methods
    // ============================================================

    /**
     * Check if progress bar is enabled
     *
     * @return bool
     */
    public static function isProgressBarEnabled()
    {
        $dbEnabled = ConfigHelper::getBool('maintenance_progress_enabled', null);
        if ($dbEnabled !== null) {
            return $dbEnabled;
        }

        return self::getConfig('progressBar.enabled', false);
    }

    /**
     * Get progress percentage
     *
     * @return int 0-100
     */
    public static function getProgressPercentage()
    {
        $dbPercentage = ConfigHelper::getInt('maintenance_progress_percentage', null);
        if ($dbPercentage !== null) {
            return max(0, min(100, $dbPercentage));
        }

        return max(0, min(100, self::getConfig('progressBar.percentage', 0)));
    }

    /**
     * Set progress percentage
     *
     * @param int $percentage 0-100
     * @return bool
     */
    public static function setProgressPercentage($percentage)
    {
        $percentage = max(0, min(100, (int)$percentage));

        $success = ConfigHelper::set('maintenance_progress_percentage', $percentage);

        // Auto-enable progress bar if setting percentage > 0
        if ($success && $percentage > 0 && !self::isProgressBarEnabled()) {
            ConfigHelper::set('maintenance_progress_enabled', true);
        }

        return $success;
    }

    /**
     * Increment progress percentage
     *
     * @param int $amount Amount to increment (can be negative)
     * @return bool
     */
    public static function incrementProgressPercentage($amount)
    {
        $current = self::getProgressPercentage();
        $new = $current + $amount;

        return self::setProgressPercentage($new);
    }

    // ============================================================
    // Social Links Methods
    // ============================================================

    /**
     * Check if social links are enabled
     *
     * @return bool
     */
    public static function isSocialLinksEnabled()
    {
        $dbEnabled = ConfigHelper::getBool('maintenance_social_enabled', null);
        if ($dbEnabled !== null) {
            return $dbEnabled;
        }

        return self::getConfig('socialLinks.enabled', false);
    }

    /**
     * Get social links
     *
     * @return array
     */
    public static function getSocialLinks()
    {
        $dbLinks = ConfigHelper::getArray('maintenance_social_links', []);
        if (!empty($dbLinks)) {
            return $dbLinks;
        }

        return self::getConfig('socialLinks.links', []);
    }

    /**
     * Get social links configuration
     *
     * @param string|null $key Configuration key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getSocialLinksConfig($key = null, $default = null)
    {
        $config = self::getConfig('socialLinks', []);

        if ($key === null) {
            return $config;
        }

        return $config[$key] ?? $default;
    }

    // ============================================================
    // Subscribe Form Methods
    // ============================================================

    /**
     * Check if subscribe form is enabled
     *
     * @return bool
     */
    public static function isSubscribeFormEnabled()
    {
        $dbEnabled = ConfigHelper::getBool('maintenance_subscribe_enabled', null);
        if ($dbEnabled !== null) {
            return $dbEnabled;
        }

        return self::getConfig('subscribeForm.enabled', false);
    }

    /**
     * Get subscribe form configuration
     *
     * @param string|null $key Configuration key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getSubscribeFormConfig($key = null, $default = null)
    {
        $config = self::getConfig('subscribeForm', []);

        if ($key === null) {
            return $config;
        }

        return $config[$key] ?? $default;
    }
}
