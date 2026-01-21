<?php

namespace app\helpers;

use Yii;

/**
 * CanvasAnimationsHelper
 *
 * Helper for background system (Three.js animations, images, videos)
 *
 * Features:
 * - Check if background feature is enabled
 * - Get per-page configuration with type detection
 * - Support for animation, image, and video backgrounds
 * - Route detection for page-specific settings
 * - URL alias resolution (@web paths)
 *
 * Usage:
 * // Check if enabled
 * if (CanvasAnimationsHelper::isEnabled()) { ... }
 *
 * // Get page-specific config
 * $config = CanvasAnimationsHelper::getPageConfig();
 *
 * // Get background type for current page
 * $type = CanvasAnimationsHelper::getBackgroundType(); // 'animation', 'image', or 'video'
 *
 * // Get image/video specific config
 * $imageConfig = CanvasAnimationsHelper::getImageConfig();
 * $videoConfig = CanvasAnimationsHelper::getVideoConfig();
 */
class CanvasAnimationsHelper
{
    /**
     * Check if canvas animations feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featuresEnabled = Yii::$app->params['features']['backgroundAnimations'] ?? false;
        $canvasEnabled = Yii::$app->params['canvasAnimations']['enabled'] ?? false;

        return $featuresEnabled && $canvasEnabled;
    }

    /**
     * Get global canvas configuration
     *
     * @param string $key Configuration key (supports dot notation)
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['canvasAnimations'] ?? [];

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
     * Get current route/page
     *
     * @return string
     */
    public static function getCurrentRoute()
    {
        if (Yii::$app instanceof \yii\web\Application && Yii::$app->controller) {
            $route = Yii::$app->controller->route;
            return $route;
        }

        return 'site/index';
    }

    /**
     * Get page-specific configuration
     *
     * @param string|null $route Route to get config for (null = current route)
     * @return array Page-specific config merged with defaults
     */
    public static function getPageConfig($route = null)
    {
        if ($route === null) {
            $route = self::getCurrentRoute();
        }

        // Get default configuration
        $defaultConfig = self::getConfig('default', []);

        // Get pages configuration
        $pagesConfig = self::getConfig('pages', []);

        // Check for exact route match
        if (isset($pagesConfig[$route])) {
            return array_merge($defaultConfig, $pagesConfig[$route]);
        }

        // Check for pattern matches
        $patterns = self::getConfig('patterns', []);
        foreach ($patterns as $pattern => $patternConfig) {
            if (self::matchPattern($route, $pattern)) {
                return array_merge($defaultConfig, $patternConfig);
            }
        }

        // Return default config
        return $defaultConfig;
    }

    /**
     * Check if page has custom configuration
     *
     * @param string|null $route Route to check (null = current route)
     * @return bool
     */
    public static function hasPageConfig($route = null)
    {
        if ($route === null) {
            $route = self::getCurrentRoute();
        }

        $pagesConfig = self::getConfig('pages', []);

        // Check exact match
        if (isset($pagesConfig[$route])) {
            return true;
        }

        // Check pattern matches
        $patterns = self::getConfig('patterns', []);
        foreach ($patterns as $pattern => $patternConfig) {
            if (self::matchPattern($route, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get canvas ID for current page
     *
     * @param string|null $route Route (null = current route)
     * @return string
     */
    public static function getCanvasId($route = null)
    {
        $pageConfig = self::getPageConfig($route);
        return $pageConfig['canvasId'] ?? 'background-canvas';
    }

    /**
     * Check if canvas is enabled for current page
     *
     * @param string|null $route Route (null = current route)
     * @return bool
     */
    public static function isEnabledForPage($route = null)
    {
        if (!self::isEnabled()) {
            return false;
        }

        $pageConfig = self::getPageConfig($route);
        return $pageConfig['enabled'] ?? true;
    }

    /**
     * Match route against pattern (supports wildcards)
     *
     * @param string $route The route to match
     * @param string $pattern The pattern (supports * wildcard)
     * @return bool
     */
    protected static function matchPattern($route, $pattern)
    {
        // Convert wildcard pattern to regex
        $regex = '/^' . str_replace('*', '.*', preg_quote($pattern, '/')) . '$/';
        return (bool)preg_match($regex, $route);
    }

    /**
     * Get default configuration
     *
     * @return array
     */
    public static function getDefaultConfig()
    {
        return self::getConfig('default', []);
    }

    /**
     * Merge page config with default config
     *
     * @param array $pageConfig Page-specific configuration
     * @param array $defaultConfig Default configuration
     * @return array Merged configuration
     */
    public static function mergeConfigs($pageConfig, $defaultConfig)
    {
        return array_merge($defaultConfig, $pageConfig);
    }

    /**
     * Get background type for current page
     *
     * @param string|null $route Route (null = current route)
     * @return string Background type: 'animation', 'image', or 'video'
     */
    public static function getBackgroundType($route = null)
    {
        $pageConfig = self::getPageConfig($route);
        return $pageConfig['type'] ?? 'animation';
    }

    /**
     * Check if background type is animation
     *
     * @param string|null $route Route (null = current route)
     * @return bool
     */
    public static function isAnimationType($route = null)
    {
        return self::getBackgroundType($route) === 'animation';
    }

    /**
     * Check if background type is image
     *
     * @param string|null $route Route (null = current route)
     * @return bool
     */
    public static function isImageType($route = null)
    {
        return self::getBackgroundType($route) === 'image';
    }

    /**
     * Check if background type is video
     *
     * @param string|null $route Route (null = current route)
     * @return bool
     */
    public static function isVideoType($route = null)
    {
        return self::getBackgroundType($route) === 'video';
    }

    /**
     * Get image configuration for current page
     *
     * @param string|null $route Route (null = current route)
     * @return array Image config merged with defaults
     */
    public static function getImageConfig($route = null)
    {
        $defaultConfig = self::getConfig('default.image', []);
        $pageConfig = self::getPageConfig($route);
        $pageImageConfig = $pageConfig['image'] ?? [];

        $merged = array_merge($defaultConfig, $pageImageConfig);

        // Resolve theme-aware assets
        $merged = self::resolveThemeAwareConfig($merged);

        return $merged;
    }

    /**
     * Get video configuration for current page
     *
     * @param string|null $route Route (null = current route)
     * @return array Video config merged with defaults
     */
    public static function getVideoConfig($route = null)
    {
        $defaultConfig = self::getConfig('default.video', []);
        $pageConfig = self::getPageConfig($route);
        $pageVideoConfig = $pageConfig['video'] ?? [];

        $merged = array_merge($defaultConfig, $pageVideoConfig);

        // Resolve theme-aware assets
        $merged = self::resolveThemeAwareConfig($merged);

        return $merged;
    }

    /**
     * Resolve URL alias (@web, @webroot) to actual URL
     *
     * @param string $path Path with potential alias
     * @return string Resolved URL
     */
    public static function resolveUrl($path)
    {
        if (empty($path)) {
            return '';
        }

        // Handle @web alias
        if (strpos($path, '@web/') === 0) {
            $webUrl = Yii::getAlias('@web');
            return $webUrl . substr($path, 4); // Remove '@web' prefix
        }

        // Handle @webroot alias (convert to @web)
        if (strpos($path, '@webroot/') === 0) {
            $webUrl = Yii::getAlias('@web');
            return $webUrl . substr($path, 8); // Remove '@webroot' prefix
        }

        // Return as-is if no alias
        return $path;
    }

    /**
     * Check if video should be disabled on mobile
     *
     * @param string|null $route Route (null = current route)
     * @return bool
     */
    public static function isVideoMobileDisabled($route = null)
    {
        $videoConfig = self::getVideoConfig($route);
        return $videoConfig['mobileDisabled'] ?? false;
    }

    /**
     * Get overlay color for current page
     *
     * @param string|null $route Route (null = current route)
     * @return string Overlay color (empty if none)
     */
    public static function getOverlay($route = null)
    {
        $type = self::getBackgroundType($route);

        if ($type === 'image') {
            $config = self::getImageConfig($route);
            return $config['overlay'] ?? '';
        }

        if ($type === 'video') {
            $config = self::getVideoConfig($route);
            return $config['overlay'] ?? '';
        }

        return '';
    }

    /**
     * Check if a value is theme-aware (array with 'light'/'dark' keys)
     *
     * @param mixed $value Value to check
     * @return bool
     */
    public static function isThemeAware($value)
    {
        return is_array($value) && (isset($value['light']) || isset($value['dark']));
    }

    /**
     * Resolve theme-aware configuration
     * Converts theme-aware values (arrays with light/dark keys) to a format
     * that includes both values for client-side theme switching
     *
     * @param array $config Configuration array
     * @return array Resolved configuration with _themeAware keys
     */
    protected static function resolveThemeAwareConfig($config)
    {
        $resolved = [];

        foreach ($config as $key => $value) {
            if (self::isThemeAware($value)) {
                // Store both light and dark values
                $resolved[$key . '_light'] = $value['light'] ?? '';
                $resolved[$key . '_dark'] = $value['dark'] ?? '';
                // Mark this key as theme-aware
                $resolved[$key . '_themeAware'] = true;
                // Set current value (will be swapped by JS based on theme)
                $resolved[$key] = $value['light'] ?? $value['dark'] ?? '';
            } else {
                $resolved[$key] = $value;
            }
        }

        return $resolved;
    }

    /**
     * Get raw image configuration without theme resolution
     * Used by widget to pass theme-aware data to JavaScript
     *
     * @param string|null $route Route (null = current route)
     * @return array Raw image config
     */
    public static function getRawImageConfig($route = null)
    {
        $defaultConfig = self::getConfig('default.image', []);
        $pageConfig = self::getPageConfig($route);
        $pageImageConfig = $pageConfig['image'] ?? [];

        return array_merge($defaultConfig, $pageImageConfig);
    }

    /**
     * Get raw video configuration without theme resolution
     * Used by widget to pass theme-aware data to JavaScript
     *
     * @param string|null $route Route (null = current route)
     * @return array Raw video config
     */
    public static function getRawVideoConfig($route = null)
    {
        $defaultConfig = self::getConfig('default.video', []);
        $pageConfig = self::getPageConfig($route);
        $pageVideoConfig = $pageConfig['video'] ?? [];

        return array_merge($defaultConfig, $pageVideoConfig);
    }
}
