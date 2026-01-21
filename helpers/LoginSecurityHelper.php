<?php

namespace app\helpers;

use Yii;
use app\models\ActivityLog;
use yii\helpers\Json;

/**
 * LoginSecurityHelper
 *
 * Handles login security features including account lockout after failed attempts.
 * Uses activity_log table to track failed login attempts.
 *
 * Usage:
 *   LoginSecurityHelper::isLockedOut('username');
 *   LoginSecurityHelper::getRemainingLockoutTime('username');
 *   LoginSecurityHelper::getFailedAttemptCount('username');
 *   LoginSecurityHelper::clearLockout('username');
 */
class LoginSecurityHelper
{
    /**
     * Check if a username is currently locked out
     *
     * @param string $username Username or email to check
     * @return bool True if locked out
     */
    public static function isLockedOut($username)
    {
        if (empty($username)) {
            return false;
        }

        $maxAttempts = ConfigHelper::getMaxLoginAttempts();
        $lockoutMinutes = ConfigHelper::getLoginLockoutMinutes();

        // If lockout is disabled (set to 0), never lock out
        if ($maxAttempts <= 0 || $lockoutMinutes <= 0) {
            return false;
        }

        $failedCount = self::getFailedAttemptCount($username);

        return $failedCount >= $maxAttempts;
    }

    /**
     * Get the number of failed login attempts within the lockout window
     *
     * @param string $username Username or email to check
     * @return int Number of failed attempts
     */
    public static function getFailedAttemptCount($username)
    {
        if (empty($username)) {
            return 0;
        }

        $lockoutMinutes = ConfigHelper::getLoginLockoutMinutes();
        $windowStart = time() - ($lockoutMinutes * 60);

        // Query activity_log for failed login attempts with this username
        // The username is stored in metadata as JSON: {"attempted_username": "..."}
        $count = ActivityLog::find()
            ->where(['action' => 'login.failed'])
            ->andWhere(['>=', 'created_at', $windowStart])
            ->andWhere(['like', 'metadata', '"attempted_username":"' . self::escapeForLike($username) . '"'])
            ->count();

        return (int)$count;
    }

    /**
     * Get remaining lockout time in seconds
     *
     * @param string $username Username or email to check
     * @return int Seconds remaining (0 if not locked out)
     */
    public static function getRemainingLockoutTime($username)
    {
        if (empty($username) || !self::isLockedOut($username)) {
            return 0;
        }

        $lockoutMinutes = ConfigHelper::getLoginLockoutMinutes();
        $windowStart = time() - ($lockoutMinutes * 60);

        // Find the earliest failed attempt in the current window
        $firstAttempt = ActivityLog::find()
            ->where(['action' => 'login.failed'])
            ->andWhere(['>=', 'created_at', $windowStart])
            ->andWhere(['like', 'metadata', '"attempted_username":"' . self::escapeForLike($username) . '"'])
            ->orderBy(['created_at' => SORT_ASC])
            ->one();

        if (!$firstAttempt) {
            return 0;
        }

        // Calculate when the lockout expires
        $lockoutExpiry = $firstAttempt->created_at + ($lockoutMinutes * 60);
        $remaining = $lockoutExpiry - time();

        return max(0, $remaining);
    }

    /**
     * Get remaining lockout time as a human-readable string
     *
     * @param string $username Username or email to check
     * @return string Human-readable time (e.g., "5 minutes", "30 seconds")
     */
    public static function getRemainingLockoutTimeFormatted($username)
    {
        $seconds = self::getRemainingLockoutTime($username);

        if ($seconds <= 0) {
            return '';
        }

        if ($seconds >= 60) {
            $minutes = ceil($seconds / 60);
            return $minutes . ' ' . ($minutes === 1 ? T::t('minute') : T::t('minutes'));
        }

        return $seconds . ' ' . ($seconds === 1 ? T::t('second') : T::t('seconds'));
    }

    /**
     * Clear lockout for a username by deleting failed attempt logs
     * Used by admins to manually unlock accounts
     *
     * @param string $username Username or email to unlock
     * @return int Number of deleted log entries
     */
    public static function clearLockout($username)
    {
        if (empty($username)) {
            return 0;
        }

        $lockoutMinutes = ConfigHelper::getLoginLockoutMinutes();
        $windowStart = time() - ($lockoutMinutes * 60);

        // Delete failed login attempts for this username within the lockout window
        $deleted = ActivityLog::deleteAll([
            'and',
            ['action' => 'login.failed'],
            ['>=', 'created_at', $windowStart],
            ['like', 'metadata', '"attempted_username":"' . self::escapeForLike($username) . '"'],
        ]);

        // Log the lockout clear action
        if ($deleted > 0) {
            ActivityLog::log('security.lockout_cleared', [
                'metadata' => [
                    'username' => $username,
                    'cleared_attempts' => $deleted,
                ],
            ]);
        }

        return $deleted;
    }

    /**
     * Get lockout status details for a username
     *
     * @param string $username Username or email to check
     * @return array Lockout details ['is_locked' => bool, 'attempts' => int, 'remaining_seconds' => int, 'remaining_formatted' => string]
     */
    public static function getLockoutStatus($username)
    {
        $isLocked = self::isLockedOut($username);
        $attempts = self::getFailedAttemptCount($username);
        $remainingSeconds = $isLocked ? self::getRemainingLockoutTime($username) : 0;
        $remainingFormatted = $isLocked ? self::getRemainingLockoutTimeFormatted($username) : '';

        return [
            'is_locked' => $isLocked,
            'attempts' => $attempts,
            'max_attempts' => ConfigHelper::getMaxLoginAttempts(),
            'remaining_seconds' => $remainingSeconds,
            'remaining_formatted' => $remainingFormatted,
            'lockout_minutes' => ConfigHelper::getLoginLockoutMinutes(),
        ];
    }

    /**
     * Get the last failed login attempt for a username
     *
     * @param string $username Username or email to check
     * @return ActivityLog|null The last failed attempt, or null
     */
    public static function getLastFailedAttempt($username)
    {
        if (empty($username)) {
            return null;
        }

        return ActivityLog::find()
            ->where(['action' => 'login.failed'])
            ->andWhere(['like', 'metadata', '"attempted_username":"' . self::escapeForLike($username) . '"'])
            ->orderBy(['created_at' => SORT_DESC])
            ->one();
    }

    /**
     * Check if a user should be warned about remaining attempts
     *
     * @param string $username Username or email to check
     * @return int|null Remaining attempts before lockout, or null if not near limit
     */
    public static function getWarningThreshold($username)
    {
        $maxAttempts = ConfigHelper::getMaxLoginAttempts();
        $currentAttempts = self::getFailedAttemptCount($username);

        // Warn when 2 or fewer attempts remain
        $warningAt = $maxAttempts - 2;

        if ($currentAttempts >= $warningAt && $currentAttempts < $maxAttempts) {
            return $maxAttempts - $currentAttempts;
        }

        return null;
    }

    /**
     * Escape a string for use in a LIKE condition
     *
     * @param string $value
     * @return string
     */
    protected static function escapeForLike($value)
    {
        // Escape special characters for LIKE pattern and JSON context
        return addslashes($value);
    }

    /**
     * Log a lockout event (called when lockout threshold is reached)
     *
     * @param string $username Username that got locked out
     * @return bool
     */
    public static function logLockout($username)
    {
        return ActivityLog::log('security.lockout', [
            'metadata' => [
                'username' => $username,
                'max_attempts' => ConfigHelper::getMaxLoginAttempts(),
                'lockout_minutes' => ConfigHelper::getLoginLockoutMinutes(),
            ],
        ]);
    }

    /**
     * Check if login security feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        // Check feature flag first
        if (!(Yii::$app->params['features']['loginSecurity'] ?? true)) {
            return false;
        }

        $maxAttempts = ConfigHelper::getMaxLoginAttempts();
        $lockoutMinutes = ConfigHelper::getLoginLockoutMinutes();

        return $maxAttempts > 0 && $lockoutMinutes > 0;
    }

    /**
     * Get login security config value
     *
     * @param string $key Config key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getConfig($key, $default = null)
    {
        return Yii::$app->params['loginSecurity'][$key] ?? $default;
    }
}
