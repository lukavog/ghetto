<?php

namespace app\helpers;

use Yii;
use app\models\Subscriber;
use app\helpers\ConfigHelper;

/**
 * SubscriberHelper
 *
 * Helper for newsletter subscriber-related operations
 *
 * Features:
 * - Check if newsletter feature is enabled
 * - Get newsletter configuration
 * - Send verification and welcome emails
 * - Get subscriber statistics
 * - Cleanup old unverified subscribers
 *
 * Usage:
 * // Check if newsletter is enabled
 * if (SubscriberHelper::isEnabled()) { ... }
 *
 * // Get configuration
 * $config = SubscriberHelper::getConfig('widget.footer');
 *
 * // Send verification email
 * SubscriberHelper::sendVerificationEmail($subscriber);
 */
class SubscriberHelper
{
    /**
     * Check if newsletter feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featuresEnabled = Yii::$app->params['features']['newsletter'] ?? false;
        $newsletterEnabled = Yii::$app->params['newsletter']['enabled'] ?? false;

        return $featuresEnabled && $newsletterEnabled;
    }

    /**
     * Get newsletter configuration value
     *
     * @param string $key Configuration key (supports dot notation: 'widget.footer.title')
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['newsletter'] ?? [];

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
     * Send verification email to subscriber
     *
     * @param Subscriber $subscriber
     * @return bool whether the email was sent
     */
    public static function sendVerificationEmail($subscriber)
    {
        if (!$subscriber || !$subscriber->verification_token) {
            return false;
        }

        // Get email configuration
        $config = self::getConfig('email', []);
        $fromEmail = $config['fromEmail'] ?? ConfigHelper::getEmailFromAddress();
        $fromName = $config['fromName'] ?? ConfigHelper::getEmailFromName();
        $subject = $config['verificationSubject'] ?? 'Confirm your subscription';

        // Generate verification URL
        $verifyUrl = Yii::$app->urlManager->createAbsoluteUrl([
            'site/verify-subscription',
            'token' => $subscriber->verification_token
        ]);

        try {
            return Yii::$app->mailer->compose(
                ['html' => 'newsletter-verification', 'text' => 'newsletter-verification-text'],
                [
                    'subscriber' => $subscriber,
                    'verifyUrl' => $verifyUrl,
                ]
            )
            ->setFrom([$fromEmail => $fromName])
            ->setTo($subscriber->email)
            ->setSubject($subject)
            ->send();
        } catch (\Exception $e) {
            Yii::error('Failed to send verification email: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Send welcome email to verified subscriber
     *
     * @param Subscriber $subscriber
     * @return bool whether the email was sent
     */
    public static function sendWelcomeEmail($subscriber)
    {
        if (!$subscriber || !$subscriber->isActive()) {
            return false;
        }

        // Get email configuration
        $config = self::getConfig('email', []);
        $fromEmail = $config['fromEmail'] ?? ConfigHelper::getEmailFromAddress();
        $fromName = $config['fromName'] ?? ConfigHelper::getEmailFromName();
        $subject = $config['welcomeSubject'] ?? 'Welcome to our newsletter!';

        // Ensure subscriber has a token for unsubscribe links
        // (handle legacy subscribers that might not have one)
        if (empty($subscriber->verification_token)) {
            $subscriber->generateVerificationToken();
            $subscriber->save(false);
        }

        // Generate unsubscribe URL
        $unsubscribeUrl = Yii::$app->urlManager->createAbsoluteUrl([
            'site/unsubscribe',
            'token' => $subscriber->verification_token
        ]);

        try {
            return Yii::$app->mailer->compose(
                ['html' => 'newsletter-welcome', 'text' => 'newsletter-welcome-text'],
                [
                    'subscriber' => $subscriber,
                    'unsubscribeUrl' => $unsubscribeUrl,
                ]
            )
            ->setFrom([$fromEmail => $fromName])
            ->setTo($subscriber->email)
            ->setSubject($subject)
            ->send();
        } catch (\Exception $e) {
            Yii::error('Failed to send welcome email: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Get total number of active subscribers
     *
     * @return int
     */
    public static function getSubscriberCount()
    {
        return Subscriber::findActive()->count();
    }

    /**
     * Get total number of pending subscribers
     *
     * @return int
     */
    public static function getPendingCount()
    {
        return Subscriber::findPending()->count();
    }

    /**
     * Cleanup old unverified subscribers
     *
     * @param int $days Number of days after which to delete unverified subscribers (default: 7)
     * @return int Number of deleted subscribers
     */
    public static function cleanupUnverified($days = null)
    {
        if ($days === null) {
            $days = self::getConfig('cleanup.unverifiedDays', 7);
        }

        $threshold = time() - ($days * 24 * 60 * 60);

        // Find old pending subscribers
        $subscribers = Subscriber::find()
            ->where(['status' => Subscriber::STATUS_PENDING])
            ->andWhere(['<', 'created_at', $threshold])
            ->andWhere(['deleted_at' => null])
            ->all();

        $count = 0;
        foreach ($subscribers as $subscriber) {
            if ($subscriber->softDelete()) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Check if email verification is required
     *
     * @return bool
     */
    public static function isVerificationRequired()
    {
        return self::getConfig('requireVerification', true);
    }

    /**
     * Get widget configuration for specified type
     *
     * @param string $type Widget type (footer, inline, floating)
     * @param string $key Specific key within widget config
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getWidgetConfig($type, $key = null, $default = null)
    {
        $widgetConfig = self::getConfig("widget.{$type}", []);

        if ($key === null) {
            return $widgetConfig;
        }

        return $widgetConfig[$key] ?? $default;
    }

    /**
     * Check if specific widget type is enabled
     *
     * @param string $type Widget type (footer, inline, floating)
     * @return bool
     */
    public static function isWidgetEnabled($type)
    {
        if (!self::isEnabled()) {
            return false;
        }

        return self::getWidgetConfig($type, 'enabled', true);
    }

    /**
     * Generate unsubscribe token for subscriber
     * Can be used when verification_token is null
     *
     * @param Subscriber $subscriber
     * @return string
     */
    public static function generateUnsubscribeToken($subscriber)
    {
        if ($subscriber->verification_token) {
            return $subscriber->verification_token;
        }

        // Generate a unique token based on subscriber ID and email
        return Yii::$app->security->hashData(
            $subscriber->id . '|' . $subscriber->email,
            Yii::$app->params['unsubscribeTokenKey'] ?? 'default-secret-key'
        );
    }

    /**
     * Get message with widget-specific override support
     *
     * @param string $key Message key (e.g., 'success', 'clientValidation.required')
     * @param string|null $widgetType Widget type for specific overrides (footer, inline, floating)
     * @param string $default Default value if not found
     * @return string
     */
    public static function getMessage($key, $widgetType = null, $default = '')
    {
        // Try widget-specific message first
        if ($widgetType) {
            $widgetMessage = self::getConfig("messages.{$widgetType}.{$key}");
            if ($widgetMessage !== null) {
                return $widgetMessage;
            }
        }

        // Fall back to general message
        return self::getConfig("messages.{$key}", $default);
    }
}
