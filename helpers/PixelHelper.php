<?php

namespace app\helpers;

use Yii;
use app\models\Pixel;

/**
 * PixelHelper
 *
 * Marketing pixel management helper.
 * Handles pixel rendering with cookie consent integration.
 *
 * Usage:
 *   // Check if feature is enabled
 *   if (PixelHelper::isEnabled()) { ... }
 *
 *   // Check if we should render pixels (environment + feature check)
 *   if (PixelHelper::shouldRender()) { ... }
 *
 *   // Get all renderable pixels
 *   $pixels = PixelHelper::getActivePixels();
 *
 * Configuration (params.php):
 *   'features' => ['pixels' => true],
 *   'pixels' => [
 *       'enabled' => true,
 *       'productionOnly' => true,
 *       'respectCookieConsent' => true,
 *   ]
 */
class PixelHelper
{
    /**
     * Cached pixels
     */
    private static $_pixels = null;

    /**
     * Check if pixels feature is enabled (two-level check)
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featureEnabled = Yii::$app->params['features']['pixels'] ?? false;
        $configEnabled = self::getConfig('enabled', true);

        return $featureEnabled && $configEnabled;
    }

    /**
     * Get configuration value
     *
     * @param string|null $key Dot notation supported (e.g., 'defaultConsentCategory')
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['pixels'] ?? [];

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
     * Check if pixels should be rendered on current page
     *
     * @return bool
     */
    public static function shouldRender()
    {
        if (!self::isEnabled()) {
            return false;
        }

        // Check environment restriction
        if (self::getConfig('productionOnly', true) && !YII_ENV_PROD) {
            return false;
        }

        return true;
    }

    /**
     * Get all active pixels for current environment
     *
     * @param bool $checkConsent Whether to filter by consent
     * @return Pixel[]
     */
    public static function getActivePixels($checkConsent = true)
    {
        if (self::$_pixels === null) {
            self::$_pixels = Pixel::getActivePixels();
        }

        if (!$checkConsent || !self::getConfig('respectCookieConsent', true)) {
            return self::$_pixels;
        }

        // Filter by consent
        $pixels = [];
        foreach (self::$_pixels as $pixel) {
            if (self::hasConsentForPixel($pixel)) {
                $pixels[] = $pixel;
            }
        }

        return $pixels;
    }

    /**
     * Check if user has consent for a specific pixel
     *
     * @param Pixel $pixel
     * @return bool
     */
    public static function hasConsentForPixel(Pixel $pixel)
    {
        // No consent required
        if ($pixel->consent_category === Pixel::CONSENT_NONE) {
            return true;
        }

        // Check cookie consent if feature enabled
        if (CookieConsentHelper::isEnabled()) {
            return CookieConsentHelper::hasConsent($pixel->consent_category);
        }

        // If cookie consent is disabled, allow all pixels
        return true;
    }

    /**
     * Get pixels by consent category
     *
     * @param string $category 'analytics', 'marketing', or 'none'
     * @return Pixel[]
     */
    public static function getPixelsByConsent($category)
    {
        return array_filter(self::getActivePixels(false), function ($pixel) use ($category) {
            return $pixel->consent_category === $category;
        });
    }

    /**
     * Get total count of active pixels
     *
     * @return int
     */
    public static function getCount()
    {
        return Pixel::findActive()->count();
    }

    /**
     * Get count by provider
     *
     * @return array
     */
    public static function getCountByProvider()
    {
        return Pixel::findActive()
            ->select(['provider', 'COUNT(*) as count'])
            ->groupBy('provider')
            ->asArray()
            ->all();
    }

    /**
     * Clear cached pixels (useful after CRUD operations)
     */
    public static function clearCache()
    {
        self::$_pixels = null;
    }

    /**
     * Get providers grouped by category for admin dropdown
     *
     * @return array
     */
    public static function getProvidersByCategory()
    {
        return Pixel::getProvidersByCategory();
    }

    /**
     * Get help text for pixel ID field based on provider
     *
     * @param string $provider
     * @return string
     */
    public static function getPixelIdHelp($provider)
    {
        return Pixel::getPixelIdHelp($provider);
    }

    /**
     * Check if cookie consent feature respects marketing pixels
     *
     * @return bool
     */
    public static function respectsCookieConsent()
    {
        return self::getConfig('respectCookieConsent', true) && CookieConsentHelper::isEnabled();
    }
}
