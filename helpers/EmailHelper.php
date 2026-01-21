<?php

namespace app\helpers;

use Yii;
use app\models\User;
use app\models\EmailLog;
use app\helpers\ConfigHelper;
use app\helpers\EmailTrackingHelper;
use app\helpers\T;

/**
 * Email Helper
 *
 * Provides utility methods for sending various types of emails.
 * All emails respect feature toggles in params.php and use the branded layout.
 *
 * Features:
 *   - Branded HTML layout with design tokens
 *   - Plain text fallback versions
 *   - Email open/click tracking via invisible pixel
 *   - Rate limiting and resend delay
 *   - Activity logging
 *
 * Usage:
 *   EmailHelper::sendWelcome($user);
 *   EmailHelper::sendPasswordReset($user);
 */
class EmailHelper
{
    /**
     * Default layout for HTML emails
     */
    const LAYOUT_HTML = 'layouts/branded';

    /**
     * Default layout for text emails
     */
    const LAYOUT_TEXT = 'layouts/branded-text';

    /**
     * Send welcome email to new user
     *
     * @param User $user The user model
     * @return bool True on success, false on failure
     */
    public static function sendWelcome(User $user)
    {
        if (!self::isFeatureEnabled('userRegistration')) {
            return false;
        }

        if (!ConfigHelper::shouldSendWelcomeEmail()) {
            return false;
        }

        $subject = T::t('Welcome to {siteName}!', ['siteName' => Yii::$app->name]);

        return self::send(
            'welcome',
            $user->email,
            $subject,
            ['user' => $user],
            ['user_id' => $user->id]
        );
    }

    /**
     * Send email verification link
     *
     * @param User $user The user model
     * @return bool True on success, false on failure
     */
    public static function sendEmailVerification(User $user)
    {
        if (!self::isFeatureEnabled('emailVerification')) {
            return false;
        }

        $verifyLink = Yii::$app->urlManager->createAbsoluteUrl([
            'site/verify-email',
            'token' => $user->email_verification_token,
        ]);

        $subject = T::t('Verify your email address - {siteName}', ['siteName' => Yii::$app->name]);

        return self::send(
            'email-verification',
            $user->email,
            $subject,
            [
                'user' => $user,
                'verifyLink' => $verifyLink,
            ],
            ['user_id' => $user->id]
        );
    }

    /**
     * Send password reset email
     *
     * @param User $user The user model
     * @return bool True on success, false on failure
     */
    public static function sendPasswordReset(User $user)
    {
        if (!self::isFeatureEnabled('passwordReset')) {
            return false;
        }

        $resetLink = Yii::$app->urlManager->createAbsoluteUrl([
            'site/reset-password',
            'token' => $user->password_reset_token,
        ]);

        $expireTime = ConfigHelper::getPasswordResetExpiry();
        $expireMinutes = round($expireTime / 60);

        $subject = T::t('Reset your password - {siteName}', ['siteName' => Yii::$app->name]);

        return self::send(
            'password-reset',
            $user->email,
            $subject,
            [
                'user' => $user,
                'resetLink' => $resetLink,
                'expireMinutes' => $expireMinutes,
            ],
            ['user_id' => $user->id]
        );
    }

    /**
     * Send password changed notification
     *
     * @param User $user The user model
     * @return bool True on success, false on failure
     */
    public static function sendPasswordChanged(User $user)
    {
        $subject = T::t('Your password was changed - {siteName}', ['siteName' => Yii::$app->name]);

        return self::send(
            'password-changed',
            $user->email,
            $subject,
            ['user' => $user],
            ['user_id' => $user->id]
        );
    }

    /**
     * Send email change verification
     *
     * @param User $user The user model
     * @param string $newEmail The new email address
     * @param string $token Verification token
     * @return bool True on success, false on failure
     */
    public static function sendEmailChangeVerification(User $user, $newEmail, $token)
    {
        $verifyLink = Yii::$app->urlManager->createAbsoluteUrl([
            'profile/verify-email-change',
            'token' => $token,
        ]);

        $subject = T::t('Verify your new email address - {siteName}', ['siteName' => Yii::$app->name]);

        return self::send(
            'email-change-verification',
            $newEmail,
            $subject,
            [
                'user' => $user,
                'newEmail' => $newEmail,
                'verifyLink' => $verifyLink,
            ],
            ['user_id' => $user->id]
        );
    }

    /**
     * Send OAuth account linked notification
     *
     * @param User $user The user model
     * @param string $provider OAuth provider name (google, github, etc.)
     * @return bool True on success, false on failure
     */
    public static function sendOAuthLinked(User $user, $provider)
    {
        if (!self::isFeatureEnabled('oauth')) {
            return false;
        }

        $providerLabel = Yii::$app->params['oauth']['providers'][$provider]['label'] ?? ucfirst($provider);
        $subject = T::t('{provider} account linked - {siteName}', [
            'provider' => $providerLabel,
            'siteName' => Yii::$app->name,
        ]);

        return self::send(
            'oauth-linked',
            $user->email,
            $subject,
            [
                'user' => $user,
                'provider' => $provider,
                'providerLabel' => $providerLabel,
            ],
            ['user_id' => $user->id]
        );
    }

    /**
     * Core send method with tracking integration
     *
     * @param string $templateKey Template key (e.g., 'welcome', 'password-reset')
     * @param string $recipientEmail Recipient email address
     * @param string $subject Email subject
     * @param array $viewParams View parameters for template
     * @param array $options Additional options (user_id, metadata)
     * @return bool True on success, false on failure
     */
    public static function send($templateKey, $recipientEmail, $subject, $viewParams = [], $options = [])
    {
        // Create tracking log
        $log = EmailTrackingHelper::createLog(
            $templateKey,
            $recipientEmail,
            $subject,
            $options['user_id'] ?? null,
            $options['metadata'] ?? []
        );

        // Add tracking pixel to view params if tracking enabled
        $trackingPixel = '';
        if ($log && EmailTrackingHelper::isOpenTrackingEnabled()) {
            $trackingPixel = EmailTrackingHelper::generateTrackingPixel($log->tracking_id);
        }
        $viewParams['trackingPixel'] = $trackingPixel;

        try {
            // Compose email with branded layouts
            $message = Yii::$app->mailer->compose(
                [
                    'html' => $templateKey . '-html',
                    'text' => $templateKey . '-text',
                ],
                $viewParams
            );

            // Set HTML layout
            $mailer = Yii::$app->mailer;
            $mailer->htmlLayout = self::LAYOUT_HTML;
            $mailer->textLayout = self::LAYOUT_TEXT;

            // Configure message
            $message->setFrom([ConfigHelper::getEmailFromAddress() => ConfigHelper::getEmailFromName()])
                ->setTo($recipientEmail)
                ->setSubject($subject);

            // Send email
            $result = $message->send();

            // Update tracking log
            if ($log) {
                if ($result) {
                    EmailTrackingHelper::markSent($log);
                } else {
                    EmailTrackingHelper::markFailed($log, 'Send returned false');
                }
            }

            return $result;

        } catch (\Exception $e) {
            Yii::error("Failed to send {$templateKey} email: " . $e->getMessage(), __METHOD__);

            // Update tracking log with error
            if ($log) {
                EmailTrackingHelper::markFailed($log, $e->getMessage());
            }

            return false;
        }
    }

    /**
     * Check if a feature is enabled
     *
     * @param string $feature Feature name
     * @return bool
     */
    protected static function isFeatureEnabled($feature)
    {
        return Yii::$app->params['features'][$feature] ?? false;
    }

    /**
     * Check rate limit for sending emails
     *
     * @param string $type Email type (e.g., 'verification', 'password_reset')
     * @param string $email User email
     * @return bool True if allowed, false if rate limit exceeded
     */
    public static function checkRateLimit($type, $email)
    {
        $cacheKey = "email_rate_limit_{$type}_{$email}";
        $attempts = Yii::$app->cache->get($cacheKey);

        if ($attempts === false) {
            // First attempt
            Yii::$app->cache->set($cacheKey, 1, 86400); // 24 hours
            return true;
        }

        $maxAttempts = ConfigHelper::getMaxPasswordResetRequests();

        if ($attempts >= $maxAttempts) {
            return false;
        }

        Yii::$app->cache->set($cacheKey, $attempts + 1, 86400);
        return true;
    }

    /**
     * Get remaining time until user can resend email
     *
     * @param string $type Email type
     * @param string $email User email
     * @return int Seconds remaining, 0 if can resend now
     */
    public static function getResendDelay($type, $email)
    {
        $cacheKey = "email_last_sent_{$type}_{$email}";
        $lastSent = Yii::$app->cache->get($cacheKey);

        if ($lastSent === false) {
            return 0;
        }

        $delay = ConfigHelper::getEmailResendDelay();
        $elapsed = time() - $lastSent;

        return max(0, $delay - $elapsed);
    }

    /**
     * Mark email as sent (for resend delay)
     *
     * @param string $type Email type
     * @param string $email User email
     */
    public static function markAsSent($type, $email)
    {
        $cacheKey = "email_last_sent_{$type}_{$email}";
        $delay = ConfigHelper::getEmailResendDelay();
        Yii::$app->cache->set($cacheKey, time(), $delay * 2);
    }
}
