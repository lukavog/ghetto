<?php

namespace app\helpers;

use Yii;

/**
 * CookieConsentHelper
 *
 * GDPR-compliant cookie consent management.
 * Handles cookie consent banner, user preferences, and consent tracking.
 *
 * Usage:
 *   // Check if consent is required
 *   if (CookieConsentHelper::isRequired()) { ... }
 *
 *   // Check if user has consented
 *   if (CookieConsentHelper::hasConsented()) { ... }
 *
 *   // Check specific consent type
 *   if (CookieConsentHelper::hasConsent('analytics')) { ... }
 *
 *   // Set consent (typically via AJAX)
 *   CookieConsentHelper::setConsent(['necessary' => true, 'analytics' => true]);
 *
 * Configuration (params.php):
 *   'cookieConsent' => [
 *       'enabled' => true,
 *       'position' => 'bottom',           // 'bottom', 'top', 'floating'
 *       'layout' => 'bar',                // 'bar', 'box', 'modal'
 *       'showPolicyLink' => true,
 *       'policyUrl' => '/privacy-policy',
 *       'cookieName' => 'cookie_consent',
 *       'cookieExpiry' => 365,            // days
 *       'categories' => [
 *           'necessary' => ['required' => true, 'default' => true],
 *           'analytics' => ['required' => false, 'default' => false],
 *           'marketing' => ['required' => false, 'default' => false],
 *       ],
 *   ]
 */
class CookieConsentHelper
{
    /**
     * Cookie name for storing consent
     */
    const DEFAULT_COOKIE_NAME = 'cookie_consent';

    /**
     * Default cookie expiry in days
     */
    const DEFAULT_COOKIE_EXPIRY = 365;

    /**
     * Default consent categories
     */
    const DEFAULT_CATEGORIES = [
        'necessary' => [
            'label' => 'Necessary',
            'description' => 'Essential cookies required for the website to function properly.',
            'required' => true,
            'default' => true,
        ],
        'analytics' => [
            'label' => 'Analytics',
            'description' => 'Cookies that help us understand how visitors interact with our website.',
            'required' => false,
            'default' => false,
        ],
        'marketing' => [
            'label' => 'Marketing',
            'description' => 'Cookies used to deliver personalized advertisements.',
            'required' => false,
            'default' => false,
        ],
    ];

    /**
     * Check if cookie consent feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featureEnabled = Yii::$app->params['features']['cookieConsent'] ?? false;
        $configEnabled = Yii::$app->params['cookieConsent']['enabled'] ?? true;

        return $featureEnabled && $configEnabled;
    }

    /**
     * Get configuration value
     *
     * @param string|null $key Dot notation supported (e.g., 'categories.analytics')
     * @param mixed $default
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['cookieConsent'] ?? [];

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
     * Check if consent banner should be shown
     *
     * @return bool
     */
    public static function shouldShowBanner()
    {
        if (!self::isEnabled()) {
            return false;
        }

        return !self::hasConsented();
    }

    /**
     * Check if user has given any consent (accepted or customized)
     *
     * @return bool
     */
    public static function hasConsented()
    {
        $cookieName = self::getCookieName();
        return isset($_COOKIE[$cookieName]);
    }

    /**
     * Check if user has consented to a specific category
     *
     * @param string $category Category name (e.g., 'analytics', 'marketing')
     * @return bool
     */
    public static function hasConsent($category)
    {
        // Necessary cookies are always allowed
        $categories = self::getCategories();
        if (isset($categories[$category]['required']) && $categories[$category]['required']) {
            return true;
        }

        $consent = self::getConsent();

        if ($consent === null) {
            return false;
        }

        return isset($consent[$category]) && $consent[$category] === true;
    }

    /**
     * Get current consent preferences
     *
     * @return array|null
     */
    public static function getConsent()
    {
        $cookieName = self::getCookieName();

        if (!isset($_COOKIE[$cookieName])) {
            return null;
        }

        $value = $_COOKIE[$cookieName];

        // Try to decode as JSON
        $decoded = json_decode($value, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // Legacy format: simple 'accepted' value means all accepted
        if ($value === 'accepted') {
            return self::getAllCategoriesAccepted();
        }

        return null;
    }

    /**
     * Set consent preferences
     *
     * @param array $preferences Associative array of category => bool
     * @return bool
     */
    public static function setConsent($preferences)
    {
        $cookieName = self::getCookieName();
        $expiry = self::getCookieExpiry();

        // Ensure necessary cookies are always true
        $categories = self::getCategories();
        foreach ($categories as $name => $config) {
            if (!empty($config['required'])) {
                $preferences[$name] = true;
            }
        }

        // Encode preferences as JSON
        $value = json_encode($preferences);

        // Set cookie
        $options = [
            'expires' => time() + ($expiry * 86400),
            'path' => '/',
            'secure' => Yii::$app->request->isSecureConnection,
            'httponly' => false, // Must be accessible by JavaScript
            'samesite' => 'Lax',
        ];

        return setcookie($cookieName, $value, $options);
    }

    /**
     * Accept all cookies
     *
     * @return bool
     */
    public static function acceptAll()
    {
        return self::setConsent(self::getAllCategoriesAccepted());
    }

    /**
     * Accept only necessary cookies
     *
     * @return bool
     */
    public static function acceptNecessary()
    {
        $categories = self::getCategories();
        $preferences = [];

        foreach ($categories as $name => $config) {
            $preferences[$name] = !empty($config['required']);
        }

        return self::setConsent($preferences);
    }

    /**
     * Revoke consent (remove cookie)
     *
     * @return bool
     */
    public static function revokeConsent()
    {
        $cookieName = self::getCookieName();

        $options = [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => Yii::$app->request->isSecureConnection,
            'httponly' => false,
            'samesite' => 'Lax',
        ];

        unset($_COOKIE[$cookieName]);
        return setcookie($cookieName, '', $options);
    }

    /**
     * Get all categories with 'accepted' = true
     *
     * @return array
     */
    public static function getAllCategoriesAccepted()
    {
        $categories = self::getCategories();
        $preferences = [];

        foreach ($categories as $name => $config) {
            $preferences[$name] = true;
        }

        return $preferences;
    }

    /**
     * Get configured cookie categories
     *
     * @return array
     */
    public static function getCategories()
    {
        return self::getConfig('categories', self::DEFAULT_CATEGORIES);
    }

    /**
     * Get category configuration
     *
     * @param string $category
     * @return array|null
     */
    public static function getCategory($category)
    {
        $categories = self::getCategories();
        return $categories[$category] ?? null;
    }

    /**
     * Get cookie name
     *
     * @return string
     */
    public static function getCookieName()
    {
        return self::getConfig('cookieName', self::DEFAULT_COOKIE_NAME);
    }

    /**
     * Get cookie expiry in days
     *
     * @return int
     */
    public static function getCookieExpiry()
    {
        return self::getConfig('cookieExpiry', self::DEFAULT_COOKIE_EXPIRY);
    }

    /**
     * Get banner position
     *
     * @return string
     */
    public static function getPosition()
    {
        return self::getConfig('position', 'bottom');
    }

    /**
     * Get banner layout
     *
     * @return string
     */
    public static function getLayout()
    {
        return self::getConfig('layout', 'bar');
    }

    /**
     * Check if policy link should be shown
     *
     * @return bool
     */
    public static function showPolicyLink()
    {
        return self::getConfig('showPolicyLink', true);
    }

    /**
     * Get privacy policy URL
     *
     * @return string
     */
    public static function getPolicyUrl()
    {
        return self::getConfig('policyUrl', '/privacy-policy');
    }

    /**
     * Get banner message text
     *
     * @return string
     */
    public static function getMessage()
    {
        $default = 'We use cookies to enhance your experience. By continuing to visit this site you agree to our use of cookies.';
        return T::t(self::getConfig('message', $default));
    }

    /**
     * Get accept button text
     *
     * @return string
     */
    public static function getAcceptButtonText()
    {
        return T::t(self::getConfig('acceptButtonText', 'Accept All'));
    }

    /**
     * Get decline button text
     *
     * @return string
     */
    public static function getDeclineButtonText()
    {
        return T::t(self::getConfig('declineButtonText', 'Necessary Only'));
    }

    /**
     * Get customize button text
     *
     * @return string
     */
    public static function getCustomizeButtonText()
    {
        return T::t(self::getConfig('customizeButtonText', 'Customize'));
    }

    /**
     * Check if customize button should be shown
     *
     * @return bool
     */
    public static function showCustomizeButton()
    {
        return self::getConfig('showCustomizeButton', true);
    }

    /**
     * Check if decline button should be shown
     *
     * @return bool
     */
    public static function showDeclineButton()
    {
        return self::getConfig('showDeclineButton', true);
    }
}
