<?php
/**
 * Notifications Configuration
 * Part of params.php - see main file for DB override legend
 *
 * In-app notification system with bell icon in header.
 * Notifications persist in database and update on page refresh.
 *
 * INTEGRATION POINTS:
 *   - Helper: NotificationHelper (app\helpers\NotificationHelper)
 *   - Model: Notification (app\models\Notification)
 *   - Widget: NotificationBellWidget (header bell icon)
 *   - Controller: NotificationController (notification center)
 *   - Database: notification table
 *
 * HOW IT WORKS:
 *   1. System/admin creates notification: NotificationHelper::info($userId, $title)
 *   2. Bell icon shows unread count
 *   3. User clicks bell to see recent notifications
 *   4. User can mark as read or dismiss
 *   5. Old notifications auto-cleaned after retentionDays
 *
 * NOTIFICATION TYPES:
 *   - info: General information (blue)
 *   - success: Positive confirmation (green)
 *   - warning: Attention needed (yellow)
 *   - error: Problem occurred (red)
 */

return [
    'enabled' => true,                      // Enable notification system
    'bellInHeader' => true,                 // Show bell icon in header
    'maxInDropdown' => 10,                  // ⚙️ DB: notifications_max_dropdown
    'retentionDays' => 90,                  // ⚙️ DB: notifications_retention_days
    'autoMarkAsRead' => false,              // ⚙️ DB: notifications_auto_mark_read
    'playSound' => false,                   // ⚙️ DB: notifications_play_sound
    'emailDigest' => false,                 // ⚙️ DB: notifications_email_digest
    'digestFrequency' => 'daily',           // ⚙️ DB: notifications_digest_frequency
    'sources' => [                          // Enabled notification sources
        'system' => true,                   // System-generated notifications
        'admin' => true,                    // Admin-sent notifications
        'user' => false,                    // User-to-user notifications (future)
    ],
    // 📋 DB: activity_log_retention_days - Related cleanup setting for activity_log
];
