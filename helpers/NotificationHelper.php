<?php

namespace app\helpers;

use Yii;
use app\models\Notification;

/**
 * NotificationHelper
 *
 * Helper class for creating and managing in-app notifications.
 *
 * Usage:
 *   NotificationHelper::info($userId, 'Welcome!', 'Thank you for joining.');
 *   NotificationHelper::success($userId, 'Profile Updated', null, '/user/profile');
 *   NotificationHelper::warning($userId, 'Low Balance', 'Your balance is below $10.');
 *   NotificationHelper::error($userId, 'Payment Failed', 'Please update your card.');
 *   NotificationHelper::getUnreadCount($userId);
 *   NotificationHelper::markAllAsRead($userId);
 */
class NotificationHelper
{
    /**
     * Create a notification
     *
     * @param int $userId User ID to notify
     * @param string $title Notification title
     * @param string|null $message Notification message
     * @param array $options Additional options:
     *   - type: Notification type (info, success, warning, error)
     *   - icon: Font Awesome icon class
     *   - actionUrl: URL for action button
     *   - source: Notification source (system, admin, user)
     * @return Notification|null
     */
    public static function create($userId, $title, $message = null, $options = [])
    {
        if (!self::isEnabled()) {
            return null;
        }

        $notification = new Notification();
        $notification->user_id = $userId;
        $notification->title = $title;
        $notification->message = $message;
        $notification->type = $options['type'] ?? Notification::TYPE_INFO;
        $notification->icon = $options['icon'] ?? null;
        $notification->action_url = $options['actionUrl'] ?? null;
        $notification->source = $options['source'] ?? Notification::SOURCE_SYSTEM;

        if ($notification->save()) {
            return $notification;
        }

        Yii::error('Failed to create notification: ' . json_encode($notification->errors), __METHOD__);
        return null;
    }

    /**
     * Create an info notification
     *
     * @param int $userId
     * @param string $title
     * @param string|null $message
     * @param string|null $actionUrl
     * @return Notification|null
     */
    public static function info($userId, $title, $message = null, $actionUrl = null)
    {
        return self::create($userId, $title, $message, [
            'type' => Notification::TYPE_INFO,
            'actionUrl' => $actionUrl,
        ]);
    }

    /**
     * Create a success notification
     *
     * @param int $userId
     * @param string $title
     * @param string|null $message
     * @param string|null $actionUrl
     * @return Notification|null
     */
    public static function success($userId, $title, $message = null, $actionUrl = null)
    {
        return self::create($userId, $title, $message, [
            'type' => Notification::TYPE_SUCCESS,
            'actionUrl' => $actionUrl,
        ]);
    }

    /**
     * Create a warning notification
     *
     * @param int $userId
     * @param string $title
     * @param string|null $message
     * @param string|null $actionUrl
     * @return Notification|null
     */
    public static function warning($userId, $title, $message = null, $actionUrl = null)
    {
        return self::create($userId, $title, $message, [
            'type' => Notification::TYPE_WARNING,
            'actionUrl' => $actionUrl,
        ]);
    }

    /**
     * Create an error notification
     *
     * @param int $userId
     * @param string $title
     * @param string|null $message
     * @param string|null $actionUrl
     * @return Notification|null
     */
    public static function error($userId, $title, $message = null, $actionUrl = null)
    {
        return self::create($userId, $title, $message, [
            'type' => Notification::TYPE_ERROR,
            'actionUrl' => $actionUrl,
        ]);
    }

    /**
     * Send notification to multiple users
     *
     * @param array $userIds Array of user IDs
     * @param string $title
     * @param string|null $message
     * @param array $options
     * @return int Number of notifications created
     */
    public static function broadcast(array $userIds, $title, $message = null, $options = [])
    {
        if (!self::isEnabled()) {
            return 0;
        }

        $count = 0;
        foreach ($userIds as $userId) {
            if (self::create($userId, $title, $message, $options)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Send notification from admin
     *
     * @param int $userId
     * @param string $title
     * @param string|null $message
     * @param array $options
     * @return Notification|null
     */
    public static function fromAdmin($userId, $title, $message = null, $options = [])
    {
        $options['source'] = Notification::SOURCE_ADMIN;
        return self::create($userId, $title, $message, $options);
    }

    /**
     * Get unread notification count for a user
     *
     * @param int|null $userId User ID (defaults to current user)
     * @return int
     */
    public static function getUnreadCount($userId = null)
    {
        if (!self::isEnabled()) {
            return 0;
        }

        if ($userId === null) {
            $userId = Yii::$app->user->isGuest ? null : Yii::$app->user->id;
        }

        if ($userId === null) {
            return 0;
        }

        return Notification::getUnreadCount($userId);
    }

    /**
     * Get recent notifications for a user
     *
     * @param int|null $userId User ID (defaults to current user)
     * @param int $limit Number of notifications to return
     * @return Notification[]
     */
    public static function getRecent($userId = null, $limit = 10)
    {
        if (!self::isEnabled()) {
            return [];
        }

        if ($userId === null) {
            $userId = Yii::$app->user->isGuest ? null : Yii::$app->user->id;
        }

        if ($userId === null) {
            return [];
        }

        return Notification::forUser($userId)->limit($limit)->all();
    }

    /**
     * Mark all notifications as read for a user
     *
     * @param int|null $userId User ID (defaults to current user)
     * @return int Number of updated records
     */
    public static function markAllAsRead($userId = null)
    {
        if ($userId === null) {
            $userId = Yii::$app->user->isGuest ? null : Yii::$app->user->id;
        }

        if ($userId === null) {
            return 0;
        }

        return Notification::markAllAsRead($userId);
    }

    /**
     * Mark a single notification as read
     *
     * @param int $notificationId
     * @return bool
     */
    public static function markAsRead($notificationId)
    {
        $notification = Notification::findOne($notificationId);
        if (!$notification) {
            return false;
        }

        return $notification->markAsRead();
    }

    /**
     * Dismiss a notification
     *
     * @param int $notificationId
     * @return bool
     */
    public static function dismiss($notificationId)
    {
        $notification = Notification::findOne($notificationId);
        if (!$notification) {
            return false;
        }

        return $notification->dismiss();
    }

    /**
     * Check if notification feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['notifications'] ?? true;
    }

    /**
     * Get notification settings from params
     *
     * @param string|null $key Specific setting key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['notifications'] ?? [];

        if ($key === null) {
            return $config;
        }

        // For simple keys, check DB first
        $dbKey = 'notifications_' . self::camelToSnake($key);
        $dbValue = ConfigHelper::get($dbKey);
        if ($dbValue !== null) {
            return $dbValue;
        }

        // Fall back to params
        return $config[$key] ?? $default;
    }

    /**
     * Convert camelCase to snake_case
     *
     * @param string $input
     * @return string
     */
    private static function camelToSnake($input)
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $input));
    }

    /**
     * Cleanup old notifications
     *
     * @param int|null $days Days to keep (defaults to config)
     * @return int Number of deleted records
     */
    public static function cleanup($days = null)
    {
        if ($days === null) {
            $days = self::getConfig('retentionDays', 30);
        }

        return Notification::deleteOldNotifications($days);
    }

    /**
     * Notify user of account lockout
     *
     * @param int $userId
     * @param int $lockoutMinutes
     * @return Notification|null
     */
    public static function notifyLockout($userId, $lockoutMinutes)
    {
        return self::warning($userId, T::t('Account Temporarily Locked'), strtr(T::t('Too many failed login attempts. Your account is locked for {minutes} minutes.'), [
            '{minutes}' => $lockoutMinutes,
        ]));
    }

    /**
     * Notify user of successful file upload
     *
     * @param int $userId
     * @param string $filename
     * @return Notification|null
     */
    public static function notifyFileUploaded($userId, $filename)
    {
        return self::success($userId, T::t('File Uploaded'), strtr(T::t('"{filename}" has been uploaded successfully.'), [
            '{filename}' => $filename,
        ]));
    }

    /**
     * Notify user of role change
     *
     * @param int $userId
     * @param string $newRole
     * @return Notification|null
     */
    public static function notifyRoleChanged($userId, $newRole)
    {
        return self::info($userId, T::t('Role Updated'), strtr(T::t('Your role has been changed to {role}.'), [
            '{role}' => $newRole,
        ]));
    }

    /**
     * Send welcome notification to new user
     *
     * @param int $userId
     * @param string $username
     * @return Notification|null
     */
    public static function notifyWelcome($userId, $username)
    {
        return self::success($userId, T::t('Welcome!'), strtr(T::t('Hello {username}, welcome to our platform! Explore your profile to get started.'), [
            '{username}' => $username,
        ]), '/user/profile');
    }
}
