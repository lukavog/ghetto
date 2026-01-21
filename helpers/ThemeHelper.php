<?php

namespace app\helpers;

use Yii;

/**
 * ThemeHelper
 *
 * Utility helper for theme system operations
 * Provides centralized access to theme configuration and utilities
 */
class ThemeHelper
{
    /**
     * Check if theme feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        return Yii::$app->params['features']['themeSwitching'] ?? false;
    }

    /**
     * Get theme configuration
     *
     * @param string|null $key Specific config key or null for all config
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['theme'] ?? [];

        if ($key === null) {
            return $config;
        }

        // Support nested keys with dot notation (e.g., 'widget.type')
        $keys = explode('.', $key);
        $value = $config;

        foreach ($keys as $k) {
            if (!is_array($value) || !array_key_exists($k, $value)) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    /**
     * Get widget configuration (backward compatible)
     *
     * @param string|null $key Specific widget config key
     * @param mixed $default Default value
     * @return mixed
     * @deprecated Use getLocationConfig() for location-specific settings
     */
    public static function getWidgetConfig($key = null, $default = null)
    {
        // For backward compatibility, try to get from floating config first
        $floatingConfig = self::getLocationConfig('floating');

        if ($key === null) {
            return $floatingConfig;
        }

        // Support dot notation for nested keys
        $keys = explode('.', $key);

        // Handle 'style.X' keys - map to root of floating config
        if ($keys[0] === 'style' && isset($keys[1])) {
            return $floatingConfig[$keys[1]] ?? $default;
        }

        return $floatingConfig[$key] ?? $default;
    }

    /**
     * Get location-specific widget configuration
     *
     * @param string $location Location name ('header', 'floating')
     * @param string|null $key Specific config key within location
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getLocationConfig($location, $key = null, $default = null)
    {
        $locationConfig = self::getConfig("widget.{$location}", []);

        if ($key === null) {
            return $locationConfig;
        }

        return $locationConfig[$key] ?? $default;
    }

    /**
     * Check if theme widget should show in header
     *
     * @return bool
     */
    public static function showInHeader()
    {
        return self::isEnabled() && (self::getConfig('showInHeader', true) === true);
    }

    /**
     * Check if floating theme widget should show
     *
     * @return bool
     */
    public static function showFloating()
    {
        return self::isEnabled() && (self::getConfig('showFloating', true) === true);
    }

    /**
     * Get default theme
     *
     * @return string 'light', 'dark', or 'system'
     */
    public static function getDefaultTheme()
    {
        return self::getConfig('default', 'system');
    }

    /**
     * Get theme icon
     *
     * @param string $theme Theme name ('light', 'dark', 'system')
     * @return string Icon representation
     */
    public static function getIcon($theme)
    {
        $icons = self::getConfig('icons', [
            'light' => '☀️',
            'dark' => '🌙',
            'system' => '💻'
        ]);

        return $icons[$theme] ?? '●';
    }

    /**
     * Get theme label
     *
     * @param string $theme Theme name ('light', 'dark', 'system')
     * @return string Label text
     */
    public static function getLabel($theme)
    {
        $labels = self::getConfig('labels', [
            'light' => 'Light',
            'dark' => 'Dark',
            'system' => 'System'
        ]);

        return $labels[$theme] ?? ucfirst($theme);
    }

    /**
     * Get icons configuration
     *
     * @return array
     */
    public static function getIcons()
    {
        return self::getConfig('icons', [
            'light' => '☀️',
            'dark' => '🌙',
            'system' => '💻'
        ]);
    }

    /**
     * Get labels configuration
     *
     * @return array
     */
    public static function getLabels()
    {
        return self::getConfig('labels', [
            'light' => 'Light',
            'dark' => 'Dark',
            'system' => 'System'
        ]);
    }

    /**
     * Get all available themes
     *
     * @return array Array of theme names
     */
    public static function getAvailableThemes()
    {
        return ['light', 'dark', 'system'];
    }

    /**
     * Get position class for floating widget
     *
     * @param string|null $position Position string or null to use config
     * @param string $location Widget location ('header', 'floating')
     * @return string CSS class for position
     */
    public static function getPositionClass($position = null, $location = 'floating')
    {
        if ($position === null) {
            $position = self::getLocationConfig($location, 'position', 'bottom-right');
        }

        return 'theme-switcher-' . $position;
    }

    /**
     * Get size class
     *
     * @param string|null $size Size string or null to use config
     * @param string $location Widget location ('header', 'floating')
     * @return string CSS class for size
     */
    public static function getSizeClass($size = null, $location = 'floating')
    {
        if ($size === null) {
            $size = self::getLocationConfig($location, 'size', 'medium');
        }

        return 'theme-switcher-size-' . $size;
    }

    /**
     * Get shape class
     *
     * @param string|null $shape Shape string or null to use config
     * @param string $location Widget location ('header', 'floating')
     * @return string CSS class for shape
     */
    public static function getShapeClass($shape = null, $location = 'floating')
    {
        if ($shape === null) {
            $shape = self::getLocationConfig($location, 'shape', 'circle');
        }

        return 'theme-switcher-shape-' . $shape;
    }

    /**
     * Build CSS classes for widget
     *
     * @param array $options Widget options
     * @param string $location Widget location ('header', 'floating')
     * @return string Combined CSS classes
     */
    public static function buildCssClasses($options = [], $location = 'floating')
    {
        $classes = [];

        // Base class
        $classes[] = 'theme-switcher';

        // Type
        $type = $options['type'] ?? self::getLocationConfig($location, 'type', 'floating');
        $classes[] = 'theme-switcher-' . $type;

        // Position (for floating type)
        if ($type === 'floating') {
            $classes[] = self::getPositionClass($options['position'] ?? null, $location);
        }

        // Size
        $classes[] = self::getSizeClass($options['size'] ?? null, $location);

        // Shape
        $classes[] = self::getShapeClass($options['shape'] ?? null, $location);

        // Shadow
        if ($options['shadow'] ?? self::getLocationConfig($location, 'shadow', true)) {
            $classes[] = 'theme-switcher-shadow';
        }

        // Animation
        if ($options['animation'] ?? self::getLocationConfig($location, 'animation', true)) {
            $classes[] = 'theme-switcher-animated';
        }

        // Custom class
        $customClass = $options['customClass'] ?? self::getLocationConfig($location, 'customClass', '');
        if (!empty($customClass)) {
            $classes[] = $customClass;
        }

        return implode(' ', array_filter($classes));
    }

    /**
     * Check if labels should be shown
     *
     * @param array $options Widget options
     * @param string $location Widget location ('header', 'floating')
     * @return bool
     */
    public static function shouldShowLabels($options = [], $location = 'floating')
    {
        return $options['showLabels'] ?? self::getLocationConfig($location, 'showLabels', true);
    }

    /**
     * Merge widget options with defaults from config
     *
     * @param array $options User-provided options
     * @param string $location Widget location ('header', 'floating')
     * @return array Merged options
     */
    public static function mergeOptions($options = [], $location = 'floating')
    {
        $defaults = self::getLocationConfig($location);
        return array_merge($defaults, $options);
    }

    /**
     * Generate unique widget ID
     *
     * @return string Unique ID for widget instance
     */
    public static function generateWidgetId()
    {
        return 'theme-widget-' . uniqid();
    }
}
