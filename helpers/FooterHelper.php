<?php

namespace app\helpers;

use Yii;
use yii\helpers\ArrayHelper;
use app\helpers\ConfigHelper;

/**
 * FooterHelper
 *
 * Helper for footer-related operations
 *
 * Features:
 * - Get footer configuration
 * - Manage column content
 * - Social media links
 * - Copyright text generation
 * - Sitemap integration
 *
 * Usage:
 * // Check if footer is enabled
 * if (FooterHelper::isEnabled()) { ... }
 *
 * // Get configuration
 * $layout = FooterHelper::getLayoutConfig();
 *
 * // Get copyright text
 * $copyright = FooterHelper::getCopyrightText();
 */
class FooterHelper
{
    /**
     * @var int Counter for generating unique widget IDs
     */
    private static $_widgetCounter = 0;

    /**
     * Check if footer feature is enabled
     *
     * @return bool
     */
    public static function isEnabled()
    {
        $featuresEnabled = Yii::$app->params['features']['footer'] ?? false;
        $footerEnabled = Yii::$app->params['footer']['enabled'] ?? false;

        return $featuresEnabled && $footerEnabled;
    }

    /**
     * Get footer configuration value
     *
     * @param string $key Configuration key (supports dot notation: 'layout.columns')
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    public static function getConfig($key = null, $default = null)
    {
        $config = Yii::$app->params['footer'] ?? [];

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
     * Get layout configuration
     *
     * @param string|null $key Specific layout key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getLayoutConfig($key = null, $default = null)
    {
        $layout = self::getConfig('layout', []);

        if ($key === null) {
            return $layout;
        }

        return $layout[$key] ?? $default;
    }

    /**
     * Get UI effects configuration
     *
     * @param string|null $key Specific UI key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getUIConfig($key = null, $default = null)
    {
        $ui = self::getConfig('ui', []);

        if ($key === null) {
            return $ui;
        }

        return $ui[$key] ?? $default;
    }

    /**
     * Get glassmorphism configuration
     *
     * Supports both legacy boolean format and new object format:
     * Legacy: 'glassmorphism' => true
     * New:    'glassmorphism' => ['enabled' => true, 'opacity' => 80, 'blur' => 10, ...]
     *
     * @param string|null $key Specific glassmorphism key (enabled, opacity, blur, etc.)
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getGlassmorphismConfig($key = null, $default = null)
    {
        $glassmorphism = self::getUIConfig('glassmorphism', []);

        // Legacy support: convert boolean to array format
        if (is_bool($glassmorphism)) {
            $glassmorphism = ['enabled' => $glassmorphism];
        }

        if ($key === null) {
            return $glassmorphism;
        }

        return $glassmorphism[$key] ?? $default;
    }

    /**
     * Check if glassmorphism effect is enabled
     *
     * @return bool
     */
    public static function isGlassmorphismEnabled()
    {
        $config = self::getGlassmorphismConfig();
        return $config['enabled'] ?? false;
    }

    /**
     * Get inline styles for glassmorphism (dynamic values from params)
     *
     * These CSS custom properties are used by the glassmorphism CSS:
     * --glassmorphism-opacity: Background opacity (0.0-1.0)
     * --glassmorphism-blur: Blur intensity in pixels
     * --glassmorphism-border-opacity: Border opacity (0.0-1.0)
     *
     * @return string CSS inline style string
     */
    public static function getGlassmorphismStyles()
    {
        if (!self::isGlassmorphismEnabled()) {
            return '';
        }

        $config = self::getGlassmorphismConfig();
        $styles = [];

        // Opacity (0-100 in config, convert to 0.0-1.0 for CSS)
        $opacity = $config['opacity'] ?? 80;
        $styles[] = '--glassmorphism-opacity: ' . ($opacity / 100);

        // Blur intensity in pixels
        $blur = $config['blur'] ?? 10;
        $styles[] = '--glassmorphism-blur: ' . $blur . 'px';

        // Border opacity (0-100 in config, convert to 0.0-1.0 for CSS)
        $borderOpacity = $config['borderOpacity'] ?? 20;
        $styles[] = '--glassmorphism-border-opacity: ' . ($borderOpacity / 100);

        return implode('; ', $styles);
    }

    /**
     * Get column configuration
     *
     * @param int $index Column index (0-based)
     * @return array|null
     */
    public static function getColumnConfig($index)
    {
        $columns = self::getConfig('columns', []);
        return $columns[$index] ?? null;
    }

    /**
     * Get all column configurations
     *
     * @return array
     */
    public static function getColumnsConfig()
    {
        return self::getConfig('columns', []);
    }

    /**
     * Get column widths (Bootstrap grid)
     *
     * @return array
     */
    public static function getColumnWidths()
    {
        return self::getLayoutConfig('columnWidths', [4, 4, 4]);
    }

    /**
     * Get social media links configuration
     *
     * @param string|null $key Specific social key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getSocialConfig($key = null, $default = null)
    {
        $social = self::getConfig('social', []);

        if ($key === null) {
            return $social;
        }

        return $social[$key] ?? $default;
    }

    /**
     * Get filtered social media links (only visible ones)
     *
     * @return array
     */
    public static function getSocialLinks()
    {
        $links = self::getSocialConfig('links', []);

        return array_filter($links, function ($link) {
            return $link['visible'] ?? true;
        });
    }

    /**
     * Get copyright configuration
     *
     * @param string|null $key Specific copyright key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getCopyrightConfig($key = null, $default = null)
    {
        $copyright = self::getConfig('copyright', []);

        if ($key === null) {
            return $copyright;
        }

        return $copyright[$key] ?? $default;
    }

    /**
     * Get copyright text with year replacement
     *
     * Database value takes priority over params.php configuration.
     *
     * @return string
     */
    public static function getCopyrightText()
    {
        // Try database first (ConfigHelper already handles {year} and {site_name} placeholders)
        $dbText = ConfigHelper::get('footer_copyright_text');
        if (!empty($dbText)) {
            return strtr($dbText, [
                '{year}' => date('Y'),
                '{site_name}' => ConfigHelper::getSiteName(),
            ]);
        }

        // Fall back to params.php
        $text = self::getCopyrightConfig('text', '© {year} ' . Yii::$app->name . '. All rights reserved.');

        // Replace {year} placeholder with current year
        return str_replace('{year}', date('Y'), $text);
    }

    /**
     * Get newsletter configuration
     *
     * @param string|null $key Specific newsletter key
     * @param mixed $default Default value
     * @return mixed
     */
    public static function getNewsletterConfig($key = null, $default = null)
    {
        $newsletter = self::getConfig('newsletter', []);

        if ($key === null) {
            return $newsletter;
        }

        return $newsletter[$key] ?? $default;
    }

    /**
     * Check if newsletter is enabled
     *
     * @return bool
     */
    public static function isNewsletterEnabled()
    {
        $featuresEnabled = Yii::$app->params['features']['newsletter'] ?? false;
        $newsletterEnabled = self::getNewsletterConfig('enabled', false);

        return $featuresEnabled && $newsletterEnabled;
    }


    /**
     * Get header sitemap items for footer
     *
     * @return array
     */
    public static function getHeaderSitemapItems()
    {
        return HeaderHelper::getFooterSitemapItems();
    }

    /**
     * Get CSS classes for footer based on UI configuration
     *
     * @return string
     */
    public static function getFooterCssClasses()
    {
        $classes = ['footer-widget'];

        // Border top
        if (self::getUIConfig('borderTop', true)) {
            $classes[] = 'footer-border-top';
        }

        // Shadow
        if (self::getUIConfig('shadow', false)) {
            $classes[] = 'footer-shadow';
        }

        // Glassmorphism effect (supports both boolean and array config)
        if (self::isGlassmorphismEnabled()) {
            $classes[] = 'footer-glassmorphism';
        }

        // Elevated effect
        if (self::getUIConfig('elevated', false)) {
            $classes[] = 'footer-elevated';
        }

        // Sticky footer
        if (self::getUIConfig('sticky', false)) {
            $classes[] = 'footer-sticky';
        }

        // Padding variant (small, medium, large)
        $padding = self::getUIConfig('padding', 'medium');
        $classes[] = 'footer-padding-' . $padding;

        // Background variant (default, dark, light, gradient, transparent)
        $background = self::getUIConfig('background', 'default');
        if ($background !== 'default') {
            $classes[] = 'footer-bg-' . $background;
        }

        return implode(' ', $classes);
    }


    /**
     * Check if container should be fluid
     *
     * @return bool
     */
    public static function isContainerFluid()
    {
        return self::getLayoutConfig('containerFluid', false);
    }

    /**
     * Get container CSS class
     *
     * @return string
     */
    public static function getContainerClass()
    {
        return self::isContainerFluid() ? 'container-fluid' : 'container';
    }

    /**
     * Generate unique widget ID
     *
     * @return string
     */
    public static function generateWidgetId()
    {
        self::$_widgetCounter++;
        return 'footer-widget-' . self::$_widgetCounter;
    }
}
