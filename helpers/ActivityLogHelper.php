<?php

namespace app\helpers;

use Yii;
use app\models\ActivityLog;
use app\models\User;
use yii\db\ActiveRecord;

/**
 * ActivityLogHelper
 *
 * Convenience methods for logging common activity patterns.
 *
 * Usage:
 *   ActivityLogHelper::logLogin($userId, true);
 *   ActivityLogHelper::logLogout($userId);
 *   ActivityLogHelper::logUserChange($userId, 'user.update', $oldData, $newData);
 *   ActivityLogHelper::logSettingChange('site_name', 'Old Name', 'New Name');
 *   ActivityLogHelper::log('custom.action', ['metadata' => [...]]); // Generic log
 */
class ActivityLogHelper
{
    /**
     * Generic log method - proxies to ActivityLog::log()
     *
     * This method exists for API consistency and to maintain backward compatibility
     * with code that calls ActivityLogHelper::log() instead of ActivityLog::log().
     *
     * @param string $action Action identifier (e.g., 'user.update', 'file.upload')
     * @param array $data Additional data for the log entry
     * @return bool Whether the log was saved successfully
     */
    public static function log($action, $data = [])
    {
        return ActivityLog::log($action, $data);
    }

    /**
     * Log login attempt
     *
     * @param int|null $userId User ID (null for failed attempts)
     * @param bool $success Whether login was successful
     * @param string|null $username Username attempted (for failed logins)
     * @param string|null $ip IP address (auto-detected if not provided)
     * @param string|null $userAgent User agent (auto-detected if not provided)
     * @param string|null $referrer HTTP referrer (auto-detected if not provided)
     * @return bool
     */
    public static function logLogin($userId, $success, $username = null, $ip = null, $userAgent = null, $referrer = null)
    {
        $action = $success ? 'login' : 'login.failed';

        $metadata = [];
        if (!$success && $username) {
            $metadata['attempted_username'] = $username;
        }

        return ActivityLog::log($action, [
            'user_id' => $userId,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'referrer' => $referrer,
            'metadata' => !empty($metadata) ? $metadata : null,
        ]);
    }

    /**
     * Log logout
     *
     * @param int $userId
     * @return bool
     */
    public static function logLogout($userId)
    {
        return ActivityLog::log('logout', [
            'user_id' => $userId,
        ]);
    }

    /**
     * Log OAuth login
     *
     * @param int $userId
     * @param string $provider OAuth provider (google, github, etc.)
     * @param string|null $ip IP address (auto-detected if not provided)
     * @param string|null $userAgent User agent (auto-detected if not provided)
     * @param string|null $referrer HTTP referrer (auto-detected if not provided)
     * @return bool
     */
    public static function logOAuthLogin($userId, $provider, $ip = null, $userAgent = null, $referrer = null)
    {
        return ActivityLog::log('oauth.login', [
            'user_id' => $userId,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'referrer' => $referrer,
            'metadata' => ['provider' => $provider],
        ]);
    }

    /**
     * Log anonymous visit
     *
     * @param string $route Route visited (e.g., 'site/index')
     * @param string|null $ip IP address (auto-detected if not provided)
     * @param string|null $userAgent User agent (auto-detected if not provided)
     * @param string|null $referrer HTTP referrer (auto-detected if not provided)
     * @return bool
     */
    public static function logAnonymousVisit($route, $ip = null, $userAgent = null, $referrer = null)
    {
        return ActivityLog::log('anonymous.visit', [
            'user_id' => null,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'referrer' => $referrer,
            'metadata' => ['route' => $route],
        ]);
    }

    /**
     * Log user account change
     *
     * @param int $userId User ID being modified
     * @param string $action Action type ('user.create', 'user.update', 'user.delete', etc.)
     * @param array|null $oldData Old values (for updates)
     * @param array|null $newData New values
     * @return bool
     */
    public static function logUserChange($userId, $action, $oldData = null, $newData = null)
    {
        // Filter out sensitive data (passwords, tokens)
        $sensitiveFields = ['password', 'password_hash', 'password_reset_token', 'email_verification_token', 'auth_key'];

        if ($oldData) {
            foreach ($sensitiveFields as $field) {
                if (isset($oldData[$field])) {
                    $oldData[$field] = '[REDACTED]';
                }
            }
        }

        if ($newData) {
            foreach ($sensitiveFields as $field) {
                if (isset($newData[$field])) {
                    $newData[$field] = '[REDACTED]';
                }
            }
        }

        return ActivityLog::log($action, [
            'entity_type' => 'User',
            'entity_id' => $userId,
            'old_value' => $oldData,
            'new_value' => $newData,
        ]);
    }

    /**
     * Log system setting change
     *
     * @param string $settingKey Setting key
     * @param mixed $oldValue Old value
     * @param mixed $newValue New value
     * @return bool
     */
    public static function logSettingChange($settingKey, $oldValue, $newValue)
    {
        // Redact sensitive settings (API keys, passwords, SMTP credentials)
        $sensitiveKeys = ['smtp_password', 'api_key', 'secret_key', 'encryption_key'];
        $isSensitive = false;

        foreach ($sensitiveKeys as $key) {
            if (stripos($settingKey, $key) !== false) {
                $isSensitive = true;
                break;
            }
        }

        return ActivityLog::log('setting.update', [
            'entity_type' => 'SystemSetting',
            'entity_id' => null,
            'old_value' => $isSensitive ? '[REDACTED]' : $oldValue,
            'new_value' => $isSensitive ? '[REDACTED]' : $newValue,
            'metadata' => ['setting_key' => $settingKey],
        ]);
    }

    /**
     * Log generic model change (create/update/delete)
     *
     * @param ActiveRecord $model The model being changed
     * @param string $action Action type ('create', 'update', 'delete')
     * @param array|null $oldData Old values (for updates)
     * @return bool
     */
    public static function logModelChange(ActiveRecord $model, $action, $oldData = null)
    {
        $className = (new \ReflectionClass($model))->getShortName();
        $fullAction = strtolower($className) . '.' . $action;

        $data = [
            'entity_type' => $className,
            'entity_id' => $model->getPrimaryKey(),
        ];

        if ($action === 'update' && $oldData) {
            $data['old_value'] = $oldData;
            $data['new_value'] = $model->attributes;
        } elseif ($action === 'create') {
            $data['new_value'] = $model->attributes;
        }

        return ActivityLog::log($fullAction, $data);
    }

    /**
     * Log password change (without logging the actual password)
     *
     * @param int $userId
     * @return bool
     */
    public static function logPasswordChange($userId)
    {
        return ActivityLog::log('user.password_change', [
            'entity_type' => 'User',
            'entity_id' => $userId,
            'metadata' => ['note' => 'Password changed successfully'],
        ]);
    }

    /**
     * Log email change
     *
     * @param int $userId
     * @param string $oldEmail
     * @param string $newEmail
     * @return bool
     */
    public static function logEmailChange($userId, $oldEmail, $newEmail)
    {
        return ActivityLog::log('user.email_change', [
            'entity_type' => 'User',
            'entity_id' => $userId,
            'old_value' => $oldEmail,
            'new_value' => $newEmail,
        ]);
    }

    /**
     * Log maintenance mode change
     *
     * @param bool $enabled Whether maintenance mode was enabled or disabled
     * @param string|null $message Maintenance message
     * @param string|null $endTime Estimated end time
     * @return bool
     */
    public static function logMaintenanceMode($enabled, $message = null, $endTime = null)
    {
        $action = $enabled ? 'maintenance.enable' : 'maintenance.disable';

        $metadata = [];
        if ($message) {
            $metadata['message'] = $message;
        }
        if ($endTime) {
            $metadata['end_time'] = $endTime;
        }

        return ActivityLog::log($action, [
            'metadata' => !empty($metadata) ? $metadata : null,
        ]);
    }

    /**
     * Log email template change
     *
     * @param int $templateId
     * @param string $action Action type ('create', 'update', 'delete')
     * @param string|null $templateKey Template key
     * @return bool
     */
    public static function logTemplateChange($templateId, $action, $templateKey = null)
    {
        $fullAction = 'template.' . $action;

        return ActivityLog::log($fullAction, [
            'entity_type' => 'EmailTemplate',
            'entity_id' => $templateId,
            'metadata' => $templateKey ? ['template_key' => $templateKey] : null,
        ]);
    }

    /**
     * Get client IP address
     *
     * @return string|null
     */
    public static function getClientIp()
    {
        if (Yii::$app->has('request')) {
            return Yii::$app->request->userIP;
        }
        return null;
    }

    /**
     * Get user agent string
     *
     * @return string|null
     */
    public static function getUserAgent()
    {
        if (Yii::$app->has('request')) {
            return Yii::$app->request->userAgent;
        }
        return null;
    }

    /**
     * Get HTTP referrer
     *
     * @return string|null
     */
    public static function getReferrer()
    {
        if (Yii::$app->has('request')) {
            return Yii::$app->request->referrer;
        }
        return null;
    }

    /**
     * Check if activity logging is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['activityLog'] ?? true;
    }

    /**
     * Check if anonymous visit logging is enabled
     *
     * @return bool
     */
    public static function isAnonymousLoggingEnabled()
    {
        return ConfigHelper::getBool('activity_log_anonymous_visits', false);
    }
}
