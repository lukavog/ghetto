<?php

namespace app\widgets;

use Yii;
use yii\base\Widget;
use app\helpers\NotificationHelper;
use app\models\Notification;

/**
 * NotificationBellWidget
 *
 * Displays a notification bell icon in the header with unread count badge
 * and a dropdown showing recent notifications.
 *
 * Usage:
 * ```php
 * // Basic usage in header (uses current user)
 * echo NotificationBellWidget::widget();
 *
 * // Custom max notifications in dropdown
 * echo NotificationBellWidget::widget([
 *     'maxInDropdown' => 10,
 * ]);
 *
 * // For specific user (admin viewing another user's notifications)
 * echo NotificationBellWidget::widget([
 *     'userId' => $userId,
 * ]);
 *
 * // Header style (for unified dropdown manager, no wrapper div)
 * echo NotificationBellWidget::widget([
 *     'headerStyle' => true,
 * ]);
 *
 * // Custom wrapper class for styling
 * echo NotificationBellWidget::widget([
 *     'wrapperClass' => 'notification-bell-widget my-custom-class',
 * ]);
 *
 * // Disable the widget conditionally
 * echo NotificationBellWidget::widget([
 *     'enabled' => Yii::$app->user->can('viewNotifications'),
 * ]);
 * ```
 *
 * Configuration via params.php 'notifications' section:
 * ```php
 * 'notifications' => [
 *     'enabled' => true,
 *     'bellInHeader' => true,      // Show bell icon in header
 *     'maxInDropdown' => 5,        // Max notifications shown in dropdown
 *     'markReadOnView' => true,    // Auto-mark as read when viewed
 *     'pollingInterval' => 30000,  // Check for new notifications (ms)
 * ],
 * ```
 *
 * Related:
 * - NotificationHelper - for programmatic notification creation
 * - Notification model - database model for notifications
 * - /notification - notification center page
 *
 * @see \app\helpers\NotificationHelper
 * @see \app\models\Notification
 */
class NotificationBellWidget extends Widget
{
    /**
     * @var int|null User ID (defaults to current user)
     */
    public $userId = null;

    /**
     * @var int Maximum notifications in dropdown
     */
    public $maxInDropdown = 5;

    /**
     * @var bool Show the widget (can be disabled)
     */
    public $enabled = true;

    /**
     * @var string CSS class for the widget wrapper
     */
    public $wrapperClass = 'notification-bell-widget';

    /**
     * @var bool Use header style (no wrapper div, for unified dropdown manager)
     */
    public $headerStyle = false;

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        // Check if notifications feature is enabled
        if (!NotificationHelper::isEnabled()) {
            $this->enabled = false;
            return;
        }

        // Check if bell in header is enabled
        if (!(Yii::$app->params['notifications']['bellInHeader'] ?? true)) {
            $this->enabled = false;
            return;
        }

        // Only show for authenticated users
        if (Yii::$app->user->isGuest) {
            $this->enabled = false;
            return;
        }

        // Set user ID
        if ($this->userId === null) {
            $this->userId = Yii::$app->user->id;
        }

        // Get max from config
        $this->maxInDropdown = Yii::$app->params['notifications']['maxInDropdown'] ?? 5;
    }

    /**
     * {@inheritdoc}
     */
    public function run()
    {
        if (!$this->enabled) {
            return '';
        }

        // Get unread count
        $unreadCount = NotificationHelper::getUnreadCount($this->userId);

        // Get recent notifications
        $notifications = NotificationHelper::getRecent($this->userId, $this->maxInDropdown);

        return $this->render('notification-bell', [
            'unreadCount' => $unreadCount,
            'notifications' => $notifications,
            'wrapperClass' => $this->wrapperClass,
            'headerStyle' => $this->headerStyle,
        ]);
    }
}
