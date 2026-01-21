<?php

namespace app\helpers;

use Yii;

/**
 * ScrollNavigationHelper
 *
 * Helper class for scroll navigation features including scroll-to-top
 * button and section navigation.
 *
 * Usage:
 *   ScrollNavigationHelper::isScrollToTopEnabled();
 *   ScrollNavigationHelper::isSectionNavEnabled();
 *   ScrollNavigationHelper::getScrollToTopConfig('position', 'bottom-right');
 *   ScrollNavigationHelper::getSectionNavConfig('sectionSelector', '[data-section]');
 */
class ScrollNavigationHelper
{
    /**
     * Check if scroll-to-top feature is enabled
     *
     * @return bool
     */
    public static function isScrollToTopEnabled()
    {
        $featureEnabled = Yii::$app->params['features']['scrollToTop'] ?? false;
        $configEnabled = Yii::$app->params['scrollNavigation']['scrollToTop']['enabled'] ?? false;
        return $featureEnabled && $configEnabled;
    }

    /**
     * Check if section navigation feature is enabled
     *
     * @return bool
     */
    public static function isSectionNavEnabled()
    {
        $featureEnabled = Yii::$app->params['features']['sectionNav'] ?? false;
        $configEnabled = Yii::$app->params['scrollNavigation']['sectionNav']['enabled'] ?? false;
        return $featureEnabled && $configEnabled;
    }

    /**
     * Get scroll-to-top configuration
     *
     * @param string|null $key Dot-notation key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getScrollToTopConfig($key = null, $default = null)
    {
        return self::getConfig('scrollToTop', $key, $default);
    }

    /**
     * Get section navigation configuration
     *
     * @param string|null $key Dot-notation key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getSectionNavConfig($key = null, $default = null)
    {
        return self::getConfig('sectionNav', $key, $default);
    }

    /**
     * Get configuration with dot-notation support
     *
     * @param string $section Configuration section (scrollToTop or sectionNav)
     * @param string|null $key Dot-notation key
     * @param mixed $default Default value
     * @return mixed
     */
    protected static function getConfig($section, $key = null, $default = null)
    {
        $config = Yii::$app->params['scrollNavigation'][$section] ?? [];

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
     * Get position class for scroll-to-top button
     *
     * @param string|null $position Position override
     * @return string CSS class
     */
    public static function getScrollToTopPositionClass($position = null)
    {
        $position = $position ?? self::getScrollToTopConfig('position', 'bottom-right');
        return 'scroll-to-top-position-' . $position;
    }

    /**
     * Get size class for scroll-to-top button
     *
     * @param string|null $size Size override
     * @return string CSS class
     */
    public static function getScrollToTopSizeClass($size = null)
    {
        $size = $size ?? self::getScrollToTopConfig('size', 'medium');
        return 'scroll-to-top-size-' . $size;
    }

    /**
     * Get shape class for scroll-to-top button
     *
     * @param string|null $shape Shape override
     * @return string CSS class
     */
    public static function getScrollToTopShapeClass($shape = null)
    {
        $shape = $shape ?? self::getScrollToTopConfig('shape', 'circle');
        return 'scroll-to-top-shape-' . $shape;
    }

    /**
     * Get position class for section navigation
     *
     * @param string|null $position Position override
     * @return string CSS class
     */
    public static function getSectionNavPositionClass($position = null)
    {
        $position = $position ?? self::getSectionNavConfig('position', 'right');
        return 'section-nav-position-' . $position;
    }

    /**
     * Get size class for section navigation
     *
     * @param string|null $size Size override
     * @return string CSS class
     */
    public static function getSectionNavSizeClass($size = null)
    {
        $size = $size ?? self::getSectionNavConfig('size', 'medium');
        return 'section-nav-size-' . $size;
    }

    /**
     * Build CSS classes for scroll-to-top widget
     *
     * @param array $options Widget options
     * @return string Combined CSS classes
     */
    public static function buildScrollToTopClasses($options = [])
    {
        $classes = ['scroll-to-top'];

        // Position
        $classes[] = self::getScrollToTopPositionClass($options['position'] ?? null);

        // Size
        $classes[] = self::getScrollToTopSizeClass($options['size'] ?? null);

        // Shape
        $classes[] = self::getScrollToTopShapeClass($options['shape'] ?? null);

        // Shadow
        if (self::getScrollToTopConfig('style.shadow', true)) {
            $classes[] = 'scroll-to-top-shadow';
        }

        // Animation
        if (self::getScrollToTopConfig('style.animation', true)) {
            $classes[] = 'scroll-to-top-animated';
        }

        // Custom class
        $customClass = $options['customClass'] ?? self::getScrollToTopConfig('style.customClass', '');
        if (!empty($customClass)) {
            $classes[] = $customClass;
        }

        return implode(' ', array_filter($classes));
    }

    /**
     * Build CSS classes for section navigation widget
     *
     * @param array $options Widget options
     * @return string Combined CSS classes
     */
    public static function buildSectionNavClasses($options = [])
    {
        $classes = ['section-nav'];

        // Position
        $classes[] = self::getSectionNavPositionClass($options['position'] ?? null);

        // Size
        $classes[] = self::getSectionNavSizeClass($options['size'] ?? null);

        // Shadow
        if (self::getSectionNavConfig('style.shadow', true)) {
            $classes[] = 'section-nav-shadow';
        }

        // Animation
        if (self::getSectionNavConfig('style.animation', true)) {
            $classes[] = 'section-nav-animated';
        }

        // Custom class
        $customClass = $options['customClass'] ?? self::getSectionNavConfig('style.customClass', '');
        if (!empty($customClass)) {
            $classes[] = $customClass;
        }

        return implode(' ', array_filter($classes));
    }

    /**
     * Get client-side configuration for scroll-to-top
     *
     * @return array Configuration for JavaScript
     */
    public static function getScrollToTopClientConfig()
    {
        return [
            'showAfterPx' => self::getScrollToTopConfig('showAfterPx', 300),
            'scrollDuration' => self::getScrollToTopConfig('scrollDuration', 400),
            'offset' => self::getScrollToTopConfig('offset', 0),
        ];
    }

    /**
     * Get client-side configuration for section navigation
     *
     * @return array Configuration for JavaScript
     */
    public static function getSectionNavClientConfig()
    {
        return [
            'sectionSelector' => self::getSectionNavConfig('sectionSelector', '[data-section]'),
            'sectionClass' => self::getSectionNavConfig('sectionClass', null),
            'sectionAttribute' => self::getSectionNavConfig('sectionAttribute', 'data-section'),
            'scrollDuration' => self::getSectionNavConfig('scrollDuration', 500),
            'offset' => self::getSectionNavConfig('offset', 80),
            'activeThreshold' => self::getSectionNavConfig('activeThreshold', 0.5),
            'showDots' => self::getSectionNavConfig('showDots', true),
            'showLabels' => self::getSectionNavConfig('showLabels', false),
            'showArrows' => self::getSectionNavConfig('showArrows', true),
            'mobile' => self::getSectionNavMobileConfig(),
        ];
    }

    /**
     * Get mobile-specific configuration for section navigation
     *
     * @return array Mobile configuration
     */
    public static function getSectionNavMobileConfig()
    {
        return [
            'enabled' => self::getSectionNavConfig('mobile.enabled', false),
            'breakpoint' => self::getSectionNavConfig('mobile.breakpoint', 768),
            'position' => self::getSectionNavConfig('mobile.position', 'bottom-center'),
            'scale' => self::getSectionNavConfig('mobile.scale', 0.85),
            'showDots' => self::getSectionNavConfig('mobile.showDots', true),
            'showArrows' => self::getSectionNavConfig('mobile.showArrows', true),
            'compact' => self::getSectionNavConfig('mobile.compact', true),
        ];
    }

    /**
     * Build inline CSS variables for mobile configuration
     *
     * @return string CSS variable declarations
     */
    public static function getSectionNavMobileStyles()
    {
        $mobile = self::getSectionNavMobileConfig();
        $styles = [];

        $styles[] = '--section-nav-mobile-scale: ' . $mobile['scale'];
        $styles[] = '--section-nav-mobile-breakpoint: ' . $mobile['breakpoint'] . 'px';

        return implode('; ', $styles);
    }
}
