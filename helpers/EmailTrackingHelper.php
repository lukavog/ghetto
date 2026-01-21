<?php

namespace app\helpers;

use Yii;
use yii\helpers\Html;
use app\models\EmailLog;

/**
 * Email Tracking Helper
 *
 * Provides email open/click tracking functionality via invisible pixels.
 * Works with EmailLog model to record tracking events.
 *
 * Usage:
 *   // Create tracking log before sending email
 *   $log = EmailTrackingHelper::createLog('welcome', $email, $subject, $userId);
 *
 *   // Inject tracking pixel into HTML content
 *   $htmlWithPixel = EmailTrackingHelper::injectTrackingPixel($html, $log->tracking_id);
 *
 *   // After successful send
 *   EmailTrackingHelper::markSent($log);
 *
 *   // Record open (called by EmailController when pixel is loaded)
 *   EmailTrackingHelper::recordOpen($trackingId);
 */
class EmailTrackingHelper
{
    /**
     * Check if email tracking feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        if (!(Yii::$app->params['features']['emailTracking'] ?? false)) {
            return false;
        }

        return Yii::$app->params['email']['tracking']['enabled'] ?? true;
    }

    /**
     * Check if open tracking is enabled
     *
     * @return bool
     */
    public static function isOpenTrackingEnabled()
    {
        if (!self::isEnabled()) {
            return false;
        }

        return Yii::$app->params['email']['tracking']['trackOpens'] ?? true;
    }

    /**
     * Get tracking configuration
     *
     * @param string|null $key Config key (null for all)
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['email']['tracking'] ?? [];

        if ($key === null) {
            return $config;
        }

        return $config[$key] ?? $default;
    }

    /**
     * Create a new email log entry for tracking
     *
     * @param string $templateKey Template key (e.g., 'welcome', 'password-reset')
     * @param string $recipientEmail Recipient email address
     * @param string $subject Email subject
     * @param int|null $userId Associated user ID (optional)
     * @param array $metadata Additional metadata (optional)
     * @return EmailLog|null The created log entry or null if tracking disabled
     */
    public static function createLog($templateKey, $recipientEmail, $subject, $userId = null, $metadata = [])
    {
        if (!self::isEnabled()) {
            return null;
        }

        return EmailLog::create($templateKey, $recipientEmail, $subject, [
            'user_id' => $userId,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Mark email as sent
     *
     * @param EmailLog|null $log Email log entry
     * @return bool
     */
    public static function markSent($log)
    {
        if (!$log) {
            return false;
        }

        return $log->markSent();
    }

    /**
     * Mark email as failed
     *
     * @param EmailLog|null $log Email log entry
     * @param string|null $errorMessage Error message
     * @return bool
     */
    public static function markFailed($log, $errorMessage = null)
    {
        if (!$log) {
            return false;
        }

        return $log->markFailed($errorMessage);
    }

    /**
     * Generate tracking pixel HTML
     *
     * @param string $trackingId Unique tracking ID
     * @return string HTML img tag for tracking pixel
     */
    public static function generateTrackingPixel($trackingId)
    {
        if (!self::isOpenTrackingEnabled()) {
            return '';
        }

        $pixelEndpoint = self::getConfig('pixelEndpoint', '/email/track');
        $pixelUrl = Yii::$app->urlManager->createAbsoluteUrl([
            $pixelEndpoint,
            'id' => $trackingId,
        ]);

        return Html::img($pixelUrl, [
            'width' => 1,
            'height' => 1,
            'alt' => '',
            'style' => 'display:none;width:1px;height:1px;border:0;',
            'border' => 0,
        ]);
    }

    /**
     * Inject tracking pixel into HTML email content
     *
     * Inserts tracking pixel just before the </body> tag.
     *
     * @param string $html HTML content
     * @param string $trackingId Unique tracking ID
     * @return string HTML with tracking pixel injected
     */
    public static function injectTrackingPixel($html, $trackingId)
    {
        if (!self::isOpenTrackingEnabled() || empty($trackingId)) {
            return $html;
        }

        $pixel = self::generateTrackingPixel($trackingId);

        // Try to inject before </body>
        if (stripos($html, '</body>') !== false) {
            return str_ireplace('</body>', $pixel . '</body>', $html);
        }

        // Fallback: append to end
        return $html . $pixel;
    }

    /**
     * Record an email open event
     *
     * @param string $trackingId Tracking ID from pixel URL
     * @param string|null $ip IP address (auto-detected if null)
     * @param string|null $userAgent User agent (auto-detected if null)
     * @return bool True if recorded successfully
     */
    public static function recordOpen($trackingId, $ip = null, $userAgent = null)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $log = EmailLog::findByTrackingId($trackingId);
        if (!$log) {
            return false;
        }

        return $log->recordOpen($ip, $userAgent);
    }

    /**
     * Record a link click event
     *
     * @param string $trackingId Tracking ID
     * @return bool True if recorded successfully
     */
    public static function recordClick($trackingId)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $log = EmailLog::findByTrackingId($trackingId);
        if (!$log) {
            return false;
        }

        return $log->recordClick();
    }

    /**
     * Get email statistics
     *
     * @param int|null $days Filter by last N days (null for all time)
     * @param string|null $templateKey Filter by template
     * @return array Statistics array
     */
    public static function getStats($days = null, $templateKey = null)
    {
        return EmailLog::getStats($days, $templateKey);
    }

    /**
     * Get stats grouped by template
     *
     * @param int|null $days Filter by last N days
     * @return array
     */
    public static function getStatsByTemplate($days = null)
    {
        return EmailLog::getStatsByTemplate($days);
    }

    /**
     * Get recent email logs
     *
     * @param int $limit Number of logs to return
     * @param array $filters Optional filters
     * @return EmailLog[]
     */
    public static function getRecentLogs($limit = 50, $filters = [])
    {
        $query = EmailLog::find()->orderBy(['created_at' => SORT_DESC])->limit($limit);

        if (!empty($filters['template_key'])) {
            $query->andWhere(['template_key' => $filters['template_key']]);
        }

        if (!empty($filters['status'])) {
            $query->andWhere(['status' => $filters['status']]);
        }

        if (!empty($filters['user_id'])) {
            $query->andWhere(['user_id' => $filters['user_id']]);
        }

        if (!empty($filters['email'])) {
            $query->andWhere(['like', 'recipient_email', $filters['email']]);
        }

        return $query->all();
    }

    /**
     * Clean up old email logs
     *
     * @param int|null $days Delete logs older than this (null = use config)
     * @return int Number of deleted records
     */
    public static function cleanup($days = null)
    {
        $days = $days ?? self::getConfig('retentionDays', 90);
        return EmailLog::deleteOldLogs($days);
    }

    /**
     * Get 1x1 transparent GIF image data
     *
     * @return string Binary GIF data
     */
    public static function getTrackingPixelImage()
    {
        // Smallest valid 1x1 transparent GIF (43 bytes)
        return base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    }
}
